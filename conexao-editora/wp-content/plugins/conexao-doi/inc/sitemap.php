<?php
/**
 * Sitemap XML do Rank Math (auditoria de SEO, P1·03).
 *
 * - Capítulos entram, um por URL /livro/<slug>/capitulo/NN/, só os de livro publicado.
 *   O lastmod é a última gravação vinda do Hub; visita não altera.
 * - Livros não ganham sitemap próprio: o produto da loja já aponta para /livro/<slug>/.
 * - Categorias de produto entram (arquivo editorial por especialidade).
 * - Carrinho, checkout, minha conta e a página de exemplo do WordPress saem, e /loja/
 *   fica só no XML de produtos (o arquivo da loja), não repetida no de páginas.
 *
 * Fica em código, não nas opções do Rank Math, para valer igual em todo ambiente.
 */

if (! defined('ABSPATH')) {
    exit;
}

add_filter('option_rank-math-options-sitemap', function ($opcoes) {
    if (! is_array($opcoes)) {
        return $opcoes;
    }

    $opcoes['pt_capitulo_sitemap'] = 'on';
    $opcoes['pt_publicacao_sitemap'] = 'off';
    $opcoes['tax_product_cat_sitemap'] = 'on';

    return $opcoes;
});

/** Páginas utilitárias que não são destino de busca. */
function conexao_doi_sitemap_fora(): array
{
    $ids = [];

    if (function_exists('wc_get_page_id')) {
        foreach (['shop', 'cart', 'checkout', 'myaccount'] as $pagina) {
            $ids[] = (int) wc_get_page_id($pagina);
        }
    }

    $exemplo = get_page_by_path('pagina-exemplo');
    if ($exemplo instanceof WP_Post) {
        $ids[] = (int) $exemplo->ID;
    }

    return array_values(array_filter($ids, fn ($id) => $id > 0));
}

add_filter('rank_math/sitemap/posts_to_exclude', function ($ids) {
    return array_values(array_unique(array_merge(wp_parse_id_list($ids), conexao_doi_sitemap_fora())));
});

// capítulo só entra se o livro dele estiver publicado (fora de catálogo segue no ar, como a página)
add_filter('rank_math/sitemap/entry', function ($url, $tipo, $objeto) {
    if (! $url || ! $objeto instanceof WP_Post || $objeto->post_type !== 'capitulo') {
        return $url;
    }

    $livro = conexao_doi_livro_do_capitulo($objeto);

    if (! $livro || $livro->post_status !== 'publish') {
        return false;
    }

    return $url;
}, 10, 3);

// a página de exemplo do WordPress não deve ser indexada
add_filter('rank_math/frontend/robots', function ($robots) {
    if (is_page('pagina-exemplo')) {
        $robots['index'] = 'noindex';
    }

    return $robots;
});
