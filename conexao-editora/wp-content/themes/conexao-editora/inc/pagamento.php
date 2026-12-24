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

/** Opção de uma forma da Pagar.me (WooCommerce › Pagamentos), ou o padrão se não houver. */
function conexao_pagarme_opcao(string $forma, string $chave, $padrao = null)
{
    $opcoes = get_option('woocommerce_woo-pagarme-payments-'.$forma.'_settings');

    return is_array($opcoes) && ! empty($opcoes[$chave]) ? $opcoes[$chave] : $padrao;
}

/** Validade do código Pix, por extenso ("1 hora"). Vazio se não estiver definida. */
function conexao_pix_validade(): string
{
    $minutos = intdiv((int) conexao_pagarme_opcao('pix', 'pix_qrcode_expiration_time', 0), 60);

    if ($minutos < 1) {
        return '';
    }

    foreach ([1440 => ['dia', 'dias'], 60 => ['hora', 'horas']] as $divisor => [$um, $varios]) {
        if ($minutos % $divisor === 0) {
            $n = intdiv($minutos, $divisor);

            return $n.' '.($n === 1 ? $um : $varios);
        }
    }

    return $minutos.' '.($minutos === 1 ? 'minuto' : 'minutos');
}

/** Prazo de vencimento do boleto, por extenso ("5 dias"). Vazio se não estiver definido. */
function conexao_boleto_prazo(): string
{
    $dias = (int) conexao_pagarme_opcao('billet', 'billet_deadline_days', 0);

    return $dias < 1 ? '' : $dias.' '.($dias === 1 ? 'dia' : 'dias');
}

/** Bandeiras aceitas no cartão, na frase: "Visa, Mastercard, Hipercard e Elo". */
function conexao_cartao_bandeiras(): string
{
    $nomes = [
        'visa' => 'Visa', 'mastercard' => 'Mastercard', 'elo' => 'Elo', 'hipercard' => 'Hipercard',
        'amex' => 'American Express', 'diners' => 'Diners', 'discover' => 'Discover', 'aura' => 'Aura',
        'jcb' => 'JCB',
    ];
    $aceitas = array_map('strtolower', array_filter((array) conexao_pagarme_opcao('credit_card', 'cc_flags', []), 'is_string'));
    $lista = array_values(array_intersect_key($nomes, array_flip($aceitas)));
    $ultima = array_pop($lista);

    return $lista ? implode(', ', $lista).' e '.$ultima : (string) $ultima;
}

/**
 * "Pagar pedido" com um número que não existe: o plugin da Pagar.me consulta o
 * pedido sem conferir se ele veio, e a página dava erro 500. Vira o 404 da loja.
 */
add_action('parse_request', function ($wp) {
    $pedido = $wp->query_vars['order-pay'] ?? null;

    if ($pedido !== null && function_exists('wc_get_order') && ! wc_get_order(absint($pedido))) {
        $wp->query_vars = ['error' => '404'];
    }
}, 20);
