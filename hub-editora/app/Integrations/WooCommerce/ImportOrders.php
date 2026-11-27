<?php

namespace App\Integrations\WooCommerce;

use App\Models\Channel;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductChannelRef;
use App\Models\SyncLog;
use App\Models\VendorCommission;
use App\Support\IntegrationAlerts;
use App\Vendors\Commissions;
use Illuminate\Support\Facades\DB;

/**
 * Importa/atualiza pedidos do WooCommerce no hub.
 *
 * Regras que vieram da operação real da loja:
 * - O plugin multi-vendor (MVX) cria pedidos-filho por vendedor. Só o pedido
 *   pai (parent_id = 0) entra; senão a fila conta em dobro.
 * - Idempotente por (canal, external_id): webhook repetido ou varredura
 *   sobreposta nunca duplica.
 * - Status é sempre recalculado a partir do que o canal manda, exceto quando o
 *   hub já avançou o pedido na expedição (não regredimos "etiqueta gerada"
 *   para "pago" só porque o Woo ainda diz "processing").
 * - Pagamento recusado que nunca foi pago ("failed" na loja) não é pedido para
 *   expedir e não fica no hub: ataque de teste de cartão gera centenas por dia.
 *   Se o cliente pagar depois, a loja muda o status e o pedido entra normalmente.
 */
class ImportOrders
{
    public function __construct(
        private readonly WooCommerceClient $client,
        private readonly Channel $channel,
    ) {}

    public static function make(): self
    {
        return new self(WooCommerceClient::fromConfig(), Channel::bySlug(Channel::WOOCOMMERCE));
    }

    /** Varredura periódica: tudo que mudou nos últimos N dias (padrão: WOO_LOOKBACK_DAYS). */
    public function sinceLookback(?int $days = null): int
    {
        $since = now()->subDays($days ?? (int) config('hub.woocommerce.lookback_days', 3));
        $count = 0;

        try {
            foreach ($this->client->ordersModifiedSince($since) as $payload) {
                if ($this->upsert($payload)) {
                    $count++;
                }
            }

            $this->channel->update([
                'last_sync_at' => now(),
                'last_sync_status' => 'ok',
                'last_sync_message' => "{$count} pedido(s) processado(s)",
            ]);
            IntegrationAlerts::recovered(Channel::WOOCOMMERCE);
        } catch (\Throwable $e) {
            $this->channel->update([
                'last_sync_at' => now(),
                'last_sync_status' => 'error',
                'last_sync_message' => $e->getMessage(),
            ]);
            SyncLog::record($this->channel, 'in', 'orders.sync', null, $e->getMessage(), [], 'error');
            IntegrationAlerts::down(Channel::WOOCOMMERCE, $e->getMessage());
            throw $e;
        }

        return $count;
    }

    /** Um pedido específico (usado pelo webhook). */
    public function one(int $wooId): ?Order
    {
        $payload = $this->client->order($wooId);

        return $this->upsert($payload);
    }

    /** Grava o pedido; devolve null quando ele foi ignorado (pedido-filho). */
    public function upsert(array $payload): ?Order
    {
        if ((int) ($payload['parent_id'] ?? 0) > 0) {
            return null; // pedido-filho de vendor: o pai já representa a venda
        }

        if (self::isRefused($payload)) {
            $stored = Order::query()
                ->where('channel_id', $this->channel->id)
                ->where('external_id', (string) $payload['id'])
                ->first();

            if (! $stored || $this->discard($stored)) {
                return null;
            }
            // Alguém já mexeu nele no hub: segue a atualização normal.
        }

        return DB::transaction(function () use ($payload) {
            $customer = Customer::findOrCreateFrom(OrderMapper::customer($payload));
            $data = OrderMapper::order($payload);

            $order = Order::firstOrNew([
                'channel_id' => $this->channel->id,
                'external_id' => $data['external_id'],
            ]);

            $isNew = ! $order->exists;
            $from = $isNew ? null : $order->status;

            // Não regride um pedido que o hub já levou adiante na expedição,
            // nem mexe numa etapa definida à mão no painel.
            if (! $isNew && $order->status->value !== $data['status']->value && ($order->status_manual || $this->hubIsAhead($order))) {
                unset($data['status']);
            }

            $order->fill([...$data, 'customer_id' => $customer->id])->save();
            $changed = $from && $from !== $order->status;

            $order->items()->delete();

            foreach (OrderMapper::items($payload) as $item) {
                $ref = ProductChannelRef::query()
                    ->where('channel_id', $this->channel->id)
                    ->where('external_id', $item['external_product_id'])
                    ->first(['product_id', 'format']);

                unset($item['external_product_id']);
                $order->items()->create([...$item, 'product_id' => $ref?->product_id, 'format' => $ref?->format]);
            }

            Commissions::make()->syncOrder($order);

            // Atualização sem mudança de etapa não vira ruído no histórico.
            if ($isNew || $changed) {
                SyncLog::record(
                    $this->channel,
                    SyncLog::IN,
                    $isNew ? 'order.imported' : 'order.updated',
                    $order,
                    $isNew
                        ? "#{$order->external_number} · {$order->status->label()}"
                        : "#{$order->external_number} · {$from->label()} → {$order->status->label()}",
                    ['from' => $from?->value, 'to' => $order->status->value, 'channel_status' => $order->channel_status],
                );
            }

            return $order;
        });
    }

    /** Recusado na loja e nunca pago: tentativa de pagamento, não pedido. */
    public static function isRefused(array $payload): bool
    {
        return ($payload['status'] ?? null) === 'failed'
            && empty($payload['date_paid_gmt'])
            && empty($payload['date_paid']);
    }

    /**
     * Tira do hub um pedido recusado em que ninguém tocou, junto com o cliente
     * que só existia por causa dele. Devolve false (e não apaga nada) quando o
     * pedido tem pagamento, etapa definida à mão, envio ou comissão já repassada.
     */
    public function discard(Order $order): bool
    {
        if ($order->paid_at !== null || $order->status_manual || $order->shipment()->exists()) {
            return false;
        }

        $commissions = VendorCommission::query()->where('order_id', $order->id)->get();

        if ($commissions->contains(fn (VendorCommission $c) => $c->isLocked())) {
            return false;
        }

        DB::transaction(function () use ($order, $commissions) {
            $number = $order->external_number;
            $customerId = $order->customer_id;

            $commissions->each->delete();
            $order->items()->delete();
            $order->delete();

            if ($customerId && ! Order::query()->where('customer_id', $customerId)->exists()) {
                Customer::query()->whereKey($customerId)->delete();
            }

            SyncLog::record($this->channel, SyncLog::IN, 'order.discarded', null,
                "#{$number} descartado: pagamento recusado na loja, nunca pago");
        });

        return true;
    }

    /**
     * Limpeza do que entrou antes da regra: pedidos da loja guardados como
     * recusados e sem pagamento. Com $apply = false só conta.
     *
     * @return array{found: int, discarded: int}
     */
    public function discardStored(bool $apply): array
    {
        $orders = Order::query()
            ->where('channel_id', $this->channel->id)
            ->where('channel_status', 'failed')
            ->whereNull('paid_at')
            ->get();

        $discarded = $apply ? $orders->filter(fn (Order $o) => $this->discard($o))->count() : 0;

        return ['found' => $orders->count(), 'discarded' => $discarded];
    }

    private function hubIsAhead(Order $order): bool
    {
        return in_array($order->status->value, [
            'picking', 'checked', 'label_generated', 'ready_to_ship', 'shipped', 'delivered',
        ], true);
    }
}
