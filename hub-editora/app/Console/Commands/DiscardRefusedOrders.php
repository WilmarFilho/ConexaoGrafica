<?php

namespace App\Console\Commands;

use App\Integrations\WooCommerce\ImportOrders;
use Illuminate\Console\Command;

/**
 * php artisan hub:discard-refused           (só conta)
 * php artisan hub:discard-refused --apply   (apaga)
 *
 * Tira do hub os pedidos da loja com pagamento recusado e nunca pago que
 * entraram antes de o importador passar a ignorá-los (ataque de teste de
 * cartão). Não toca em pedido com pagamento, etapa manual, envio ou comissão
 * repassada. Na loja o pedido continua existindo.
 */
class DiscardRefusedOrders extends Command
{
    protected $signature = 'hub:discard-refused {--apply : Apaga de fato (sem isso, só conta)}';

    protected $description = 'Remove do hub os pedidos da loja com pagamento recusado e nunca pago';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $result = ImportOrders::make()->discardStored($apply);

        if (! $apply) {
            $this->info("{$result['found']} pedido(s) recusado(s) e nunca pago(s). Nada foi apagado; rode com --apply.");

            return self::SUCCESS;
        }

        $kept = $result['found'] - $result['discarded'];
        $this->info("{$result['discarded']} pedido(s) removido(s) do hub.".($kept ? " {$kept} ficaram (já tinham sido mexidos no hub)." : ''));

        return self::SUCCESS;
    }
}
