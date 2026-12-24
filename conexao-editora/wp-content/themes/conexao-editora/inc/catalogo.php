<?php
/**
 * Filtros e ordenação do catálogo. Tudo por GET, para o estado do catálogo
 * caber num link e funcionar sem JavaScript.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Grupos de filtro por taxonomia, na ordem do layout. */
function conexao_filtros_taxonomia(): array
{
    return apply_filters('conexao_filtros_taxonomia', [
        'cat' => ['taxonomia' => 'product_cat', 'titulo' => 'Categorias'],
        'autor' => ['taxonomia' => 'autor', 'titulo' => 'Autores', 'busca' => true],
        'formato' => ['taxonomia' => 'pa_formato', 'titulo' => 'Formato'],
    ]);
}

/**
 * Vitrines do menu "Livros" (Pré-vendas, Lançamentos, Mais vendidos) como filtro
 * do catálogo. A chave é também o endereço da página do menu.
 */
function conexao_destaques_catalogo(): array
{
    return [
        'pre-vendas' => 'Pré-vendas',
        'lancamentos' => 'Lançamentos',
        'mais-vendidos' => 'Mais vendidos',
    ];
}

/** Quantos livros a vitrine "Lançamentos" mostra enquanto nenhum estiver marcado. */
const CONEXAO_LANCAMENTOS_PADRAO = 15;

/**
 * Livros de uma vitrine:
 *  - pré-vendas: os marcados como "Livro em pré-venda" no produto;
 *  - lançamentos: os marcados como "Lançamento"; sem nenhum marcado, os mais recentes;
 *  - mais vendidos: os que já têm venda, do que mais vendeu para o que menos.
 *
 * @return int[]
 */
function conexao_ids_destaque(string $chave): array
{
    static $cache = [];

    if (isset($cache[$chave])) {
        return $cache[$chave];
    }

    $base = ['post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => -1, 'no_found_rows' => true];

    if ($chave === 'pre-vendas') {
        $ids = get_posts($base + ['meta_key' => '_conexao_pre_venda', 'meta_value' => 'yes']);
    } elseif ($chave === 'lancamentos') {
        $ids = get_posts($base + ['meta_key' => '_conexao_lancamento', 'meta_value' => 'yes', 'orderby' => 'date', 'order' => 'DESC']);

        if (! $ids) {
            $ids = get_posts(array_merge($base, ['numberposts' => CONEXAO_LANCAMENTOS_PADRAO, 'orderby' => 'date', 'order' => 'DESC']));
        }
    } elseif ($chave === 'mais-vendidos') {
        $ids = get_posts($base + [
            'meta_key' => 'total_sales',
            'meta_value' => 0,
            'meta_compare' => '>',
            'meta_type' => 'NUMERIC',
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
        ]);
    } else {
        $ids = [];
    }

    return $cache[$chave] = array_map('intval', $ids);
}

/** Vitrines escolhidas no filtro, só as que existem. */
function conexao_destaques_selecionados(): array
{
    return array_values(array_intersect(conexao_filtro_selecionado('destaque'), array_keys(conexao_destaques_catalogo())));
}

/** Ordenação em uso: a escolhida ou, na vitrine de mais vendidos, a por vendas; na série, por título (volume 1, 2, 3...). */
function conexao_ordem_atual(): string
{
    $escolhida = isset($_GET['orderby']) ? sanitize_key(wp_unslash($_GET['orderby'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

    if ($escolhida !== '') {
        return $escolhida;
    }

    return conexao_ordem_padrao('date');
}

function conexao_ordem_padrao(string $ordem): string
{
    if (conexao_destaques_selecionados() === ['mais-vendidos']) {
        return 'popularity';
    }

    return conexao_series_marcadas() ? 'title' : $ordem;
}

add_filter('woocommerce_default_catalog_orderby', fn ($ordem) => conexao_ordem_padrao((string) $ordem));

/**
 * As páginas do menu (Livros → Pré-vendas, Lançamentos, Mais vendidos, e as
 * mesmas no rodapé) levam ao catálogo já filtrado.
 */
add_action('template_redirect', function (): void {
    foreach (array_keys(conexao_destaques_catalogo()) as $chave) {
        if (is_page($chave) && function_exists('wc_get_page_permalink')) {
            wp_safe_redirect(add_query_arg('destaque[]', $chave, wc_get_page_permalink('shop')), 302);
            exit;
        }
    }
});

/** Valores escolhidos num filtro, já limpos. */
function conexao_filtro_selecionado(string $chave): array
{
    $bruto = $_GET[$chave] ?? []; // phpcs:ignore WordPress.Security.NonceVerification

    if (! is_array($bruto)) {
        $bruto = explode(',', (string) $bruto);
    }

    return array_values(array_filter(array_map('sanitize_title', wp_unslash($bruto))));
}

/** Faixa de preço do catálogo inteiro, para as pontas do controle. */
function conexao_faixa_precos(): array
{
    $faixa = get_transient('conexao_faixa_precos');

    if (is_array($faixa)) {
        return $faixa;
    }

    global $wpdb;

    $maximo = (float) $wpdb->get_var(
        "SELECT MAX(max_price) FROM {$wpdb->wc_product_meta_lookup}"
    );

    $faixa = ['min' => 0, 'max' => max(100, (int) ceil($maximo / 50) * 50)];
    set_transient('conexao_faixa_precos', $faixa, HOUR_IN_SECONDS);

    return $faixa;
}

/**
 * Aplica os filtros na consulta da loja. Preço fica com o WooCommerce, que já
 * entende min_price/max_price.
 */
add_action('pre_get_posts', function (WP_Query $query): void {
    if (is_admin() || ! $query->is_main_query()) {
        return;
    }

    if (! (function_exists('is_shop') && (is_shop() || is_product_taxonomy()))) {
        return;
    }

    // 15 livros por página: 5 colunas por 3 linhas, como no layout
    $query->set('posts_per_page', 15);

    $tax_query = (array) $query->get('tax_query');

    foreach (conexao_filtros_taxonomia() as $chave => $grupo) {
        $termos = conexao_filtro_selecionado($chave);

        if (! $termos || ! taxonomy_exists($grupo['taxonomia'])) {
            continue;
        }

        $tax_query[] = [
            'taxonomy' => $grupo['taxonomia'],
            'field' => 'slug',
            'terms' => $termos,
            'operator' => 'IN',
        ];
    }

    if (count($tax_query) > 1) {
        $tax_query['relation'] = 'AND';
    }

    if ($tax_query) {
        $query->set('tax_query', $tax_query);
    }

    // vitrines e séries são listas de livros: dentro de cada uma soma, entre as duas cruza
    foreach ([
        'conexao_ids_destaque' => conexao_destaques_selecionados(),
        'conexao_serie_ids' => conexao_series_marcadas(),
    ] as $livros_de => $escolhidas) {
        if (! $escolhidas) {
            continue;
        }

        $ids = array_values(array_unique(array_merge(...array_map($livros_de, $escolhidas))));
        $ja = array_filter(array_map('intval', (array) $query->get('post__in')));

        if ($ja) {
            $ids = array_values(array_intersect($ids, $ja));
        }

        // lista vazia: nenhum resultado, em vez de o catálogo inteiro
        $query->set('post__in', $ids ?: [0]);
    }

    // sem ordenação escolhida, a coleção completa da série vem antes dos volumes
    if (empty($_GET['orderby'])) { // phpcs:ignore WordPress.Security.NonceVerification
        $query->set('conexao_primeiro', conexao_series_completas(conexao_series_marcadas()));
    }

    $estoque = conexao_filtro_selecionado('estoque');

    if ($estoque) {
        $meta_query = (array) $query->get('meta_query');
        $meta_query[] = [
            'key' => '_stock_status',
            'value' => array_intersect($estoque, ['instock', 'onbackorder', 'outofstock']),
            'compare' => 'IN',
        ];
        $query->set('meta_query', $meta_query);
    }
});

/** Opções do seletor de ordenação, com os rótulos do layout. */
function conexao_ordenacoes(): array
{
    return [
        'date' => 'Lançamentos: Mais recentes',
        'popularity' => 'Mais vendidos',
        'price' => 'Preço: menor para maior',
        'price-desc' => 'Preço: maior para menor',
        'title' => 'Título: A a Z',
    ];
}

/** "Pág. 1-15 de 37 resultados", como no layout. */
function conexao_resumo_resultados(): string
{
    global $wp_query;

    $total = (int) $wp_query->found_posts;

    if (! $total) {
        return '';
    }

    $por_pagina = (int) $wp_query->get('posts_per_page');
    $pagina = max(1, (int) $wp_query->get('paged'));
    $primeiro = ($pagina - 1) * $por_pagina + 1;
    $ultimo = min($total, $pagina * $por_pagina);

    return sprintf(
        'Pág. %d-%d de %d %s',
        $primeiro,
        $ultimo,
        $total,
        $total === 1 ? 'resultado' : 'resultados'
    );
}

/** Link mantendo os filtros atuais e trocando só um parâmetro. */
function conexao_link_catalogo(array $trocas): string
{
    $atual = $_GET; // phpcs:ignore WordPress.Security.NonceVerification
    unset($atual['paged']);

    // na página da categoria (ou do autor), os outros filtros continuam dentro dela
    foreach (['cat' => conexao_categoria_do_arquivo(), 'autor' => conexao_autor_do_arquivo()] as $chave => $arquivo) {
        if ($arquivo && ! array_key_exists($chave, $trocas) && empty($atual[$chave])) {
            $atual[$chave] = [$arquivo->slug];
        }
    }

    foreach ($trocas as $chave => $valor) {
        if ($valor === null) {
            unset($atual[$chave]);
            continue;
        }

        $atual[$chave] = $valor;
    }

    $base = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/loja/');

    return $atual ? add_query_arg(array_map('rawurlencode_deep', $atual), $base) : $base;
}

/** Categoria de produto da página de arquivo (/product-category/...), se for o caso. */
function conexao_categoria_do_arquivo(): ?WP_Term
{
    if (! (function_exists('is_product_category') && is_product_category())) {
        return null;
    }

    $termo = get_queried_object();

    return $termo instanceof WP_Term ? $termo : null;
}

/** Categorias marcadas na tela: as do filtro ou, na página da categoria, ela mesma. */
function conexao_categorias_marcadas(): array
{
    $escolhidas = conexao_filtro_selecionado('cat');
    $arquivo = conexao_categoria_do_arquivo();

    return ($escolhidas || ! $arquivo) ? $escolhidas : [$arquivo->slug];
}

/** Termos marcados num grupo de filtro; na página da categoria ou do autor, ele mesmo. */
function conexao_marcados(string $chave): array
{
    if ($chave === 'cat') {
        return conexao_categorias_marcadas();
    }

    $escolhidos = conexao_filtro_selecionado($chave);
    $autor = $chave === 'autor' ? conexao_autor_do_arquivo() : null;

    return ($escolhidos || ! $autor) ? $escolhidos : [$autor->slug];
}

/** "Livros de ultrassonografia", "Livros de história de Goiás". */
function conexao_titulo_categoria(WP_Term $termo): string
{
    $nome = mb_strtolower($termo->name);
    $nome = strtr($nome, ['goiás' => 'Goiás', 'brasil' => 'Brasil', 'ufg' => 'UFG']);

    return 'Livros de '.$nome;
}

/** Só o filtro de uma categoria (sem busca, preço, formato...) na loja. */
function conexao_filtro_so_categoria(): ?WP_Term
{
    if (! (function_exists('is_shop') && is_shop()) || is_search()) {
        return null;
    }

    $parametros = array_filter($_GET, static fn ($v) => $v !== '' && $v !== []); // phpcs:ignore WordPress.Security.NonceVerification
    $cats = conexao_filtro_selecionado('cat');

    if (array_keys($parametros) !== ['cat'] || count($cats) !== 1) {
        return null;
    }

    $termo = get_term_by('slug', $cats[0], 'product_cat');

    return $termo instanceof WP_Term ? $termo : null;
}

/*
 * Auditoria de SEO (P1·04): a especialidade tem um endereço só. /loja/?cat[]=x sem
 * outro filtro vai (301) para /product-category/.../x/, mantendo a página; com outros
 * filtros a listagem fica, mas a canonical aponta para a categoria.
 */
add_action('template_redirect', function (): void {
    $termo = conexao_filtro_so_categoria();

    if (! $termo) {
        return;
    }

    $destino = get_term_link($termo);

    if (is_wp_error($destino)) {
        return;
    }

    $pagina = max(1, (int) get_query_var('paged'));
    if ($pagina > 1) {
        $destino = trailingslashit($destino).'page/'.$pagina.'/';
    }

    wp_safe_redirect($destino, 301);
    exit;
});

add_filter('rank_math/frontend/canonical', function ($canonical) {
    if (! (function_exists('is_shop') && is_shop()) || is_search()) {
        return $canonical;
    }

    $cats = conexao_filtro_selecionado('cat');

    if (count($cats) !== 1) {
        return $canonical;
    }

    $termo = get_term_by('slug', $cats[0], 'product_cat');
    $link = $termo ? get_term_link($termo) : '';

    return ($link && ! is_wp_error($link)) ? $link : $canonical;
});
