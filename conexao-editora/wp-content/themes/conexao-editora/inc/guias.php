<?php
/**
 * Páginas de ajuda com banner próprio (Aplicativo de leitura, Como comprar,
 * Entrega e prazos e Trocas e devoluções): dados que elas mostram.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Endereço do app em cada loja. */
function conexao_lojas_app(): array
{
    return apply_filters('conexao_lojas_app', [
        'google-play' => ['Baixe o app no Google Play', 'https://play.google.com/store/apps/details?id=br.com.conexaoeditora.leitor'],
        'app-store' => ['Baixe o app na App Store', 'https://apps.apple.com/br/app/id6827244720'],
    ]);
}

/** Selos das lojas. $cor: 'azul' ou 'branco'. */
function conexao_selos_app(string $cor = 'azul', bool $apple_primeiro = false): void
{
    $lojas = conexao_lojas_app();

    echo '<ul class="selos-app">';

    foreach ($apple_primeiro ? array_reverse($lojas, true) : $lojas as $loja => [$rotulo, $url]) {
        printf(
            '<li><a href="%s" target="_blank" rel="noopener"><img src="%s" alt="%s" width="179" height="53"></a></li>',
            esc_url($url),
            esc_url(get_template_directory_uri().'/assets/img/selos/'.$loja.($cor === 'branco' ? '-branco' : '').'.png'),
            esc_attr($rotulo)
        );
    }

    echo '</ul>';
}

/** Caminho no topo dessas páginas: Home › Ajuda › página. */
function conexao_trilha_ajuda(string $atual): void
{
    conexao_trilha($atual, [['url' => home_url('/central-de-ajuda/'), 'texto' => 'Ajuda']]);
}

/**
 * Livro impresso que serve de exemplo no cartão de "Como comprar" e na cotação
 * por CEP: O Vácuo do Poder, o do layout, ou o impresso mais vendido.
 */
function conexao_livro_exemplo(): ?WC_Product
{
    static $livro = false;

    if ($livro !== false) {
        return $livro;
    }

    $ids = get_posts([
        'post_type' => 'product',
        'post_status' => 'publish',
        'numberposts' => 30,
        'fields' => 'ids',
        'meta_key' => 'total_sales',
        'orderby' => 'meta_value_num',
        'order' => 'DESC',
    ]);
    $preferido = get_page_by_path('o-vacuo-do-poder', OBJECT, 'product');

    if ($preferido && $preferido->post_status === 'publish') {
        array_unshift($ids, $preferido->ID);
    }

    foreach ($ids as $id) {
        $produto = wc_get_product($id);

        if ($produto && conexao_fisico_a_venda($produto) && ! conexao_venda_externa($produto)) {
            return $livro = $produto;
        }
    }

    return $livro = null;
}

/** Nome do livro sem o subtítulo. */
function conexao_titulo_curto(WC_Product $produto): string
{
    return trim(strtok($produto->get_name(), ':'));
}

/** Preço do impresso, sem o "a partir de" dos outros formatos. */
function conexao_preco_impresso(WC_Product $produto): string
{
    foreach ($produto->is_type('variable') ? $produto->get_children() : [] as $id) {
        $variacao = wc_get_product($id);

        if ($variacao && conexao_formato_variacao($variacao) === 'impresso' && $variacao->get_price() !== '') {
            return wc_price((float) $variacao->get_price());
        }
    }

    return conexao_preco_livro($produto);
}
