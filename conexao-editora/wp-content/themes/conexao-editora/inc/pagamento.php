<?php
/**
 * Valor mínimo para pagar com cartão: abaixo dele o pedido só pode ser pago
 * por Pix ou boleto. Teste de cartões roubados depende de valores baixos; na
 * Pubcon foram 427 tentativas de R$ 1 no cartão entre 13/11 e 19/12/2026,
 * todas no mesmo e-book, que esta loja também vende a R$ 1.
 *
 * O checkout em blocos só mostra as formas que este filtro devolve, e a API
 * da loja recusa no servidor a forma que não estiver na lista.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** A partir de quanto o cartão é aceito. */
const CONEXAO_CARTAO_MINIMO = 10.00;

/** Total que está sendo pago: o do pedido na página "pagar pedido", senão o do carrinho. */
function conexao_total_em_pagamento(): ?float
{
    global $wp;

    if (is_object($wp) && ! empty($wp->query_vars['order-pay']) && function_exists('wc_get_order')) {
        $pedido = wc_get_order(absint($wp->query_vars['order-pay']));

        return $pedido ? (float) $pedido->get_total() : null;
    }

    if (! function_exists('WC') || ! WC()->cart) {
        return null;
    }

    return (float) WC()->cart->get_total('edit');
}

/** Cartão de crédito, dois cartões, boleto + cartão, voucher e carteiras que usam cartão. */
function conexao_forma_e_cartao(string $id): bool
{
    return 1 === preg_match('/credit|card|cartao|voucher|google|apple/i', $id);
}

add_filter('woocommerce_available_payment_gateways', function ($formas) {
    if (! is_array($formas) || (is_admin() && ! wp_doing_ajax())) {
        return $formas;
    }

    $total = conexao_total_em_pagamento();

    if ($total === null || $total <= 0 || $total >= CONEXAO_CARTAO_MINIMO) {
        return $formas;
    }

    foreach (array_keys($formas) as $id) {
        if (conexao_forma_e_cartao((string) $id)) {
            unset($formas[$id]);
        }
    }

    return $formas;
}, 100);
