<?php

namespace Tests\Feature;

use App\Integrations\WooCommerce\ImportOrders;
use App\Integrations\WooCommerce\WooCommerceClient;
use App\Models\Channel;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SyncLog;
use Database\Seeders\ChannelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pagamento recusado e nunca pago ("failed" na loja) não fica no hub: é o que
 * um ataque de teste de cartão produz às centenas.
 */
class WooRefusedOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChannelSeeder::class);
    }

    private function importer(): ImportOrders
    {
        return new ImportOrders(new WooCommerceClient('https://loja.test', 'k', 's'), Channel::bySlug(Channel::WOOCOMMERCE));
    }

    private function payload(int $id, string $status, array $extra = []): array
    {
        return [
            'id' => $id, 'number' => (string) $id, 'parent_id' => 0, 'status' => $status,
            'currency' => 'BRL', 'total' => '1.00', 'shipping_total' => '0.00', 'discount_total' => '0.00',
            'payment_method' => 'woo-pagarme-payments-credit_card', 'customer_id' => 0,
            'date_created_gmt' => '2026-11-26T09:00:00', 'date_paid_gmt' => null,
            'billing' => ['first_name' => 'Yfoypg', 'last_name' => 'Kictedzp', 'email' => "c{$id}@exemplo.test", 'city' => 'Sao Paulo', 'state' => 'SP'],
            'shipping' => [], 'shipping_lines' => [], 'meta_data' => [],
            'line_items' => [['name' => 'E-book', 'sku' => '', 'product_id' => 900, 'variation_id' => 0, 'quantity' => 1, 'total' => '1.00']],
            ...$extra,
        ];
    }

    public function test_refused_order_never_enters_the_hub(): void
    {
        $this->assertNull($this->importer()->upsert($this->payload(8497, 'failed')));

        $this->assertSame(0, Order::count());
        $this->assertSame(0, Customer::count());
    }

    public function test_order_that_arrived_pending_leaves_when_the_payment_is_refused(): void
    {
        $this->importer()->upsert($this->payload(8497, 'pending'));
        $this->assertSame(1, Order::count());

        $this->assertNull($this->importer()->upsert($this->payload(8497, 'failed')));

        $this->assertSame(0, Order::count());
        $this->assertSame(0, Customer::count());
        $this->assertSame(1, SyncLog::where('action', 'order.discarded')->count());
    }

    public function test_customer_with_another_order_is_kept(): void
    {
        $mesmoCliente = ['billing' => ['first_name' => 'Ana', 'last_name' => 'Lima', 'email' => 'ana@exemplo.test']];

        $this->importer()->upsert($this->payload(8100, 'processing', [...$mesmoCliente, 'date_paid_gmt' => '2026-11-20T10:00:00']));
        $this->importer()->upsert($this->payload(8497, 'pending', $mesmoCliente));
        $this->importer()->upsert($this->payload(8497, 'failed', $mesmoCliente));

        $this->assertSame(['8100'], Order::pluck('external_id')->all());
        $this->assertSame(1, Customer::count());
    }

    public function test_refused_order_already_handled_in_the_hub_stays(): void
    {
        $order = $this->importer()->upsert($this->payload(8497, 'pending'));
        $order->update(['status_manual' => true]);

        $this->assertNotNull($this->importer()->upsert($this->payload(8497, 'failed')));
        $this->assertSame('failed', $order->fresh()->channel_status);
    }

    public function test_refused_order_paid_later_enters_normally(): void
    {
        $this->importer()->upsert($this->payload(8497, 'failed'));
        $order = $this->importer()->upsert($this->payload(8497, 'processing', ['date_paid_gmt' => '2026-11-26T09:05:00']));

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(1, Order::count());
    }

    public function test_command_only_counts_until_apply_is_passed(): void
    {
        $woo = Channel::bySlug(Channel::WOOCOMMERCE);
        $novo = fn (string $id, string $channelStatus, array $extra = []) => Order::create([
            'channel_id' => $woo->id, 'external_id' => $id, 'external_number' => $id,
            'customer_id' => Customer::create(['name' => "Cliente {$id}"])->id,
            'status' => 'cancelled', 'payment_status' => 'failed', 'channel_status' => $channelStatus,
            'requires_shipping' => false, 'placed_at' => now(), ...$extra,
        ]);

        $novo('8400', 'failed');
        $novo('8401', 'failed');
        $novo('8402', 'cancelled');                                    // cancelado na loja: fica
        $novo('8403', 'failed', ['status_manual' => true]);            // mexido no hub: fica

        $this->artisan('hub:discard-refused')->assertSuccessful();
        $this->assertSame(4, Order::count());

        $this->artisan('hub:discard-refused', ['--apply' => true])->assertSuccessful();

        $this->assertEqualsCanonicalizing(['8402', '8403'], Order::pluck('external_id')->all());
        $this->assertSame(2, Customer::count());
    }
}
