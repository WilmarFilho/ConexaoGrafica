<?php
/**
 * Limite de exemplares físicos por pedido. Conta o pedido inteiro: o impresso
 * avulso e o impresso de cada combo (Impresso + E-book); o e-book não entra.
 * Passou do limite, o carrinho fica como estava e o leitor recebe o caminho
 * de Vendas Corporativas.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Quantos exemplares físicos cabem num pedido. */
const CONEXAO_LIMITE_FISICOS = 5;

/**
 * Exemplares físicos no carrinho. $troca simula uma nova quantidade para uma
 * linha (chave do item => quantidade), para validar antes de gravar.
 *
 * @param array<string, int> $troca
 */
function conexao_fisicos_no_carrinho(array $troca = []): int
{
    if (! function_exists('WC') || ! WC()->cart) {
        return 0;
    }

    $total = 0;

    foreach (WC()->cart->get_cart() as $chave => $item) {
        $produto = $item['data'] ?? null;

        if (! $produto instanceof WC_Product || $produto->is_virtual()) {
            continue;
        }

        $total += (int) ($troca[$chave] ?? $item['quantity']);
    }

    return $total;
}

/** O aviso do limite; sem link onde o texto vai como texto puro (finalização da compra). */
function conexao_aviso_limite_fisicos(bool $com_link = true): string
{
    $corporativo = $com_link
        ? sprintf('<a href="%s">Vendas Corporativas</a>', esc_url(home_url('/vendas-corporativas/')))
        : 'Vendas Corporativas';

    return sprintf(
        'Você pode comprar até %d exemplares físicos por pedido. Para quantidades maiores ou licenças digitais em grupo, solicite uma proposta em %s.',
        CONEXAO_LIMITE_FISICOS,
        $corporativo
    );
}

/** Na página do livro: a unidade que passaria do limite não entra no carrinho. */
add_filter('woocommerce_add_to_cart_validation', function ($passou, $produto_id, $quantidade, $variacao_id = 0) {
    if (! $passou) {
        return $passou;
    }

    $produto = wc_get_product($variacao_id ?: $produto_id);

    if (! $produto || $produto->is_virtual()) {
        return $passou;
    }

    if (conexao_fisicos_no_carrinho() + (int) $quantidade > CONEXAO_LIMITE_FISICOS) {
        wc_add_notice(conexao_aviso_limite_fisicos(), 'error');

        return false;
    }

    return $passou;
}, 10, 4);

/** No carrinho: a quantidade nova só vale se o pedido continuar dentro do limite. */
add_filter('woocommerce_update_cart_validation', function ($passou, $chave, $item, $quantidade) {
    if (! $passou) {
        return $passou;
    }

    $produto = $item['data'] ?? null;

    if (! $produto instanceof WC_Product || $produto->is_virtual()) {
        return $passou;
    }

    if (conexao_fisicos_no_carrinho([$chave => (int) $quantidade]) > CONEXAO_LIMITE_FISICOS) {
        // uma linha recusada basta para explicar: sem repetir o aviso a cada linha
        if (! wc_has_notice(conexao_aviso_limite_fisicos(), 'error')) {
            wc_add_notice(conexao_aviso_limite_fisicos(), 'error');
        }

        return false;
    }

    return $passou;
}, 10, 4);

/**
 * Antes de finalizar (carrinho e pagamento): um carrinho que já estava acima
 * do limite, montado antes da regra, por exemplo, não segue para o pedido.
 */
add_action('woocommerce_check_cart_items', function (): void {
    if (conexao_fisicos_no_carrinho() <= CONEXAO_LIMITE_FISICOS) {
        return;
    }

    // a finalização da compra mostra o erro como texto puro
    $aviso = conexao_aviso_limite_fisicos(! WC()->is_rest_api_request());

    if (! wc_has_notice($aviso, 'error')) {
        wc_add_notice($aviso, 'error');
    }
});

/**
 * Erros da loja na caixa de compra do livro (o limite de exemplares, a falta
 * de estoque...). Só os erros saem da fila; os outros avisos seguem para onde
 * já apareciam.
 */
function conexao_erros_da_compra(): void
{
    if (! function_exists('wc_get_notices') || ! WC()->session) {
        return;
    }

    $erros = wc_get_notices('error');

    if (! $erros) {
        return;
    }

    echo '<div class="compra__erros" role="alert">';

    foreach ($erros as $erro) {
        echo '<p>'.wc_kses_notice((string) ($erro['notice'] ?? '')).'</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
    }

    echo '</div>';

    $fila = (array) WC()->session->get('wc_notices', []);
    unset($fila['error']);
    WC()->session->set('wc_notices', $fila);
}
