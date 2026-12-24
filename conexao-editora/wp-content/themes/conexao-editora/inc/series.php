<?php
/**
 * Séries: quais são e quais livros entram em cada uma. Valem na página
 * "Coleções e séries" e no filtro "Séries" do catálogo. Vale o começo do título
 * ('titulo') ou a coleção marcada no produto ('colecoes'), para um volume novo
 * entrar sozinho. 'completa' é o produto que reúne todos os volumes: entra na
 * série e vem primeiro. 'links' são as coleções que, em link antigo, abrem a série.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Livros por página na grade: 5 colunas por 3 linhas, como no catálogo. */
const CONEXAO_SERIES_POR_PAGINA = 15;

function conexao_series(): array
{
    return apply_filters('conexao_series', [
        'oftalmologia-cbo' => [
            'nome' => 'Oftalmologia CBO 2023',
            'texto' => 'Obras do Conselho Brasileiro de Oftalmologia dedicadas à formação, atualização e prática profissional em oftalmologia.',
            'titulo' => 'Série CBO', // os 15 volumes; os avulsos do CBO ficam fora
            'completa' => 'Série Oftalmologia CBO',
            'links' => ['cbo'],
            'capa' => 'Série Oftalmologia CBO',
        ],
        'atualidades-sbus' => [
            'nome' => 'Atualidades SBUS',
            'texto' => 'Publicações da Sociedade Brasileira de Ultrassonografia que abordam avanços, técnicas e aplicações do diagnóstico por imagem.',
            'titulo' => 'Atualidades em Ultrassonografia', // os demais livros da SBUS ficam fora
            'links' => ['sbus', 'serie-atualidades'],
            'capa' => 'Atualidades em Ultrassonografia',
        ],
        'municipios-goianos' => [
            'nome' => 'Escrevendo a História dos Municípios Goianos',
            'texto' => 'Uma viagem pela história dos municípios de Goiás, resgatando suas origens, transformações e memórias.',
            'titulo' => 'Escrevendo a História dos Municípios Goianos',
        ],
        'tracos-e-historias-de-goias' => [
            'nome' => 'Traços e Histórias de Goiás',
            'texto' => 'Conheça os lugares, personagens e acontecimentos que ajudam a construir a identidade cultural de Goiás.',
            'titulo' => 'Traços e Histórias de Goiás',
        ],
    ]);
}

/**
 * Livros publicados de uma série, em ordem de título.
 *
 * @return int[]
 */
function conexao_serie_ids(string $slug): array
{
    static $cache = [];

    if (isset($cache[$slug])) {
        return $cache[$slug];
    }

    $serie = conexao_series()[$slug] ?? null;

    if (! $serie) {
        return [];
    }

    global $wpdb;

    $ids = [];

    if (! empty($serie['colecoes'])) {
        $ids = get_posts([
            'post_type' => 'product',
            'post_status' => 'publish',
            'fields' => 'ids',
            'numberposts' => -1,
            'tax_query' => [['taxonomy' => 'colecao', 'field' => 'slug', 'terms' => $serie['colecoes']]],
        ]);
    }

    foreach (array_filter([$serie['titulo'] ?? '', $serie['completa'] ?? '']) as $comeco) {
        $ids = array_merge($ids, $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND post_title LIKE %s",
            $wpdb->esc_like($comeco).'%'
        )));
    }

    if (! $ids) {
        return $cache[$slug] = [];
    }

    // os escondidos do catálogo também ficam fora daqui
    return $cache[$slug] = array_map('intval', get_posts([
        'post_type' => 'product',
        'post_status' => 'publish',
        'fields' => 'ids',
        'numberposts' => -1,
        'post__in' => array_map('intval', $ids),
        'orderby' => 'title',
        'order' => 'ASC',
        'tax_query' => [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'exclude-from-catalog', 'operator' => 'NOT IN']],
    ]));
}

/**
 * Coleções completas das séries escolhidas, que abrem a lista em vez de cair
 * na segunda página pela ordem de título.
 *
 * @return int[]
 */
function conexao_series_completas(array $slugs): array
{
    $completas = [];

    foreach ($slugs as $slug) {
        $comeco = conexao_series()[$slug]['completa'] ?? '';

        foreach ($comeco !== '' ? conexao_serie_ids($slug) : [] as $id) {
            if (str_starts_with(get_post_field('post_title', $id), $comeco)) {
                $completas[] = $id;
            }
        }
    }

    return $completas;
}

add_filter('posts_orderby', function (string $ordem, WP_Query $query): string {
    global $wpdb;

    $primeiro = implode(',', array_map('intval', (array) $query->get('conexao_primeiro')));

    return $primeiro ? "({$wpdb->posts}.ID IN ({$primeiro})) DESC".($ordem ? ', '.$ordem : '') : $ordem;
}, 20, 2);

/** Livro que empresta a capa ao cartão: o indicado em 'capa' (mesmo fora da série) ou o primeiro com imagem. */
function conexao_serie_capa(string $slug): int
{
    $ids = array_filter(conexao_serie_ids($slug), 'has_post_thumbnail');
    $comeco = conexao_series()[$slug]['capa'] ?? '';

    if ($comeco !== '') {
        global $wpdb;

        $indicados = $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND post_title LIKE %s ORDER BY post_title",
            $wpdb->esc_like($comeco).'%'
        ));

        foreach ($indicados as $id) {
            if (has_post_thumbnail((int) $id)) {
                return (int) $id;
            }
        }
    }

    return (int) (reset($ids) ?: 0);
}

/**
 * Séries marcadas no filtro, só as que existem. Link antigo do catálogo com a
 * coleção (?colecao[]=cbo) marca a série que tem aquela coleção.
 */
function conexao_series_marcadas(): array
{
    $escolhidas = conexao_filtro_selecionado('serie');
    $colecoes = conexao_filtro_selecionado('colecao');

    return array_keys(array_filter(
        conexao_series(),
        static fn ($serie, $slug) => in_array($slug, $escolhidas, true) || array_intersect($serie['links'] ?? $serie['colecoes'] ?? [], $colecoes),
        ARRAY_FILTER_USE_BOTH
    ));
}

/** Catálogo só com os livros de uma série. */
function conexao_serie_catalogo(string $slug): string
{
    return add_query_arg('serie[]', $slug, wc_get_page_permalink('shop')).'#resultados';
}

/** Ordenações da grade: rótulo e como consultar. */
function conexao_series_ordenacoes(): array
{
    return [
        'titulo' => ['Ordem por título', ['orderby' => 'title', 'order' => 'ASC']],
        'recentes' => ['Mais recentes', ['orderby' => 'date', 'order' => 'DESC']],
        'vendidos' => ['Mais vendidos', ['orderby' => ['meta_value_num' => 'DESC', 'title' => 'ASC'], 'meta_key' => 'total_sales']],
    ];
}

/** Estado da página, lido do endereço (funciona sem JavaScript e cabe num link). */
function conexao_series_estado(): array
{
    // phpcs:disable WordPress.Security.NonceVerification
    $ordem = isset($_GET['ordem']) ? sanitize_key(wp_unslash($_GET['ordem'])) : '';

    return [
        'serie' => conexao_series_marcadas(),
        'busca' => isset($_GET['busca']) && is_string($_GET['busca']) ? sanitize_text_field(wp_unslash($_GET['busca'])) : '',
        'ordem' => isset(conexao_series_ordenacoes()[$ordem]) ? $ordem : 'titulo',
        'visao' => ($_GET['visao'] ?? '') === 'lista' ? 'lista' : 'grade',
        'pagina' => max(1, (int) ($_GET['pagina'] ?? 1)),
    ];
    // phpcs:enable
}

/** Link da página mantendo o estado e trocando só o que veio em $trocas. */
function conexao_series_link(array $trocas = []): string
{
    $estado = array_merge(conexao_series_estado(), ['pagina' => 1], $trocas);
    $padrao = ['serie' => [], 'busca' => '', 'ordem' => 'titulo', 'visao' => 'grade', 'pagina' => 1];
    $partes = array_filter($estado, static fn ($valor, $chave) => $valor !== $padrao[$chave], ARRAY_FILTER_USE_BOTH);

    return get_permalink(get_queried_object_id()).($partes ? '?'.http_build_query($partes) : '').'#livros-da-serie';
}

/** Campos escondidos que levam o resto do estado junto com um formulário. */
function conexao_series_campos(array $menos): void
{
    $estado = array_diff_key(conexao_series_estado(), array_flip($menos), ['pagina' => 0]);

    foreach ($estado as $chave => $valor) {
        foreach ((array) $valor as $item) {
            if ($item !== '') {
                printf('<input type="hidden" name="%s" value="%s">', esc_attr(is_array($valor) ? $chave.'[]' : $chave), esc_attr($item));
            }
        }
    }
}

/** Consulta da grade. */
function conexao_series_consulta(array $estado): WP_Query
{
    $ids = [];

    foreach ($estado['serie'] ?: array_keys(conexao_series()) as $slug) {
        $ids = array_merge($ids, conexao_serie_ids($slug));
    }

    return new WP_Query([
        'post_type' => 'product',
        'post_status' => 'publish',
        'post__in' => array_values(array_unique($ids)) ?: [0],
        'posts_per_page' => CONEXAO_SERIES_POR_PAGINA,
        'paged' => $estado['pagina'],
        's' => $estado['busca'],
        'conexao_primeiro' => $estado['ordem'] === 'titulo' ? conexao_series_completas($estado['serie']) : [],
    ] + conexao_series_ordenacoes()[$estado['ordem']][1]);
}
