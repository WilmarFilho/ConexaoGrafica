<?php
/**
 * Catálogo: cabeçalho com o banner, categorias em destaque, filtros à esquerda
 * e a grade de livros à direita.
 */

if (! defined('ABSPATH')) {
    exit;
}

get_header();

global $wp_query;

$destaques = ['biografia', 'cronica', 'direito', 'educacao-familiar', 'historia', 'medicina', 'literatura', 'religiao'];
$categorias_destaque = get_terms([
    'taxonomy' => 'product_cat',
    'slug' => $destaques,
    'hide_empty' => true, // sem livro publicado, o atalho levaria a uma página vazia
    'orderby' => 'name',
]);

$ordem_atual = conexao_ordem_atual();
$busca = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$visao = (isset($_GET['visao']) && $_GET['visao'] === 'lista') ? 'lista' : 'grade'; // phpcs:ignore WordPress.Security.NonceVerification
$img = get_template_directory_uri().'/assets/img/';
$faixa = conexao_faixa_precos();
$publique = get_page_by_path('publique-conosco');

// com busca ou filtro a página vira "Resultados para ...", como no layout
$rotulo_filtro = '';

foreach (conexao_filtros_taxonomia() as $chave => $grupo) {
    $escolhidos = conexao_filtro_selecionado($chave);

    if (! $escolhidos || ! taxonomy_exists($grupo['taxonomia'])) {
        continue;
    }

    $termo = get_term_by('slug', $escolhidos[0], $grupo['taxonomia']);

    if ($termo) {
        $rotulo_filtro = $termo->name;
        break;
    }
}

// vitrine do menu (Pré-vendas, Lançamentos, Mais vendidos) também dá nome à página
if (! $rotulo_filtro && ($vitrines_escolhidas = conexao_destaques_selecionados())) {
    $rotulo_filtro = conexao_destaques_catalogo()[$vitrines_escolhidas[0]];
}

// a série também: "Resultados para Oftalmologia CBO 2023"
if (! $rotulo_filtro && ($series_escolhidas = conexao_series_marcadas())) {
    $rotulo_filtro = conexao_series()[$series_escolhidas[0]]['nome'];
}

// página própria da categoria (/product-category/...): título, trilha e introdução dela
$arquivo = conexao_categoria_do_arquivo();
if ($arquivo && ! $busca && ! conexao_filtro_selecionado('cat')) {
    $rotulo_filtro = '';
}

// perfil de autor (/autores/<slug>/): nome no título e biografia (auditoria de SEO, P1·06)
$autor_arquivo = conexao_autor_do_arquivo();
if ($autor_arquivo && ! $busca && ! conexao_filtro_selecionado('autor')) {
    $rotulo_filtro = '';
}

$procurado = $busca ?: $rotulo_filtro;
$encontrados = (int) $wp_query->found_posts;
$arte_banner = get_template_directory().'/assets/img/catalogo-banner.png';
?>
<div class="container pagina pagina--catalogo">
    <?php
    if ($autor_arquivo && ! $procurado) {
        $pagina_autores = get_page_by_path('autores');
        conexao_trilha($autor_arquivo->name, [[
            'url' => $pagina_autores ? get_permalink($pagina_autores) : home_url('/autores/'),
            'texto' => 'Autores',
        ]]);
    } elseif ($arquivo && ! $procurado) {
        $passos = [['url' => wc_get_page_permalink('shop'), 'texto' => 'Catálogo']];
        foreach (array_reverse(get_ancestors($arquivo->term_id, 'product_cat', 'taxonomy')) as $ancestral) {
            $pai = get_term($ancestral, 'product_cat');
            $link = $pai instanceof WP_Term ? get_term_link($pai) : '';
            if ($link && ! is_wp_error($link)) {
                $passos[] = ['url' => $link, 'texto' => $pai->name];
            }
        }
        conexao_trilha($arquivo->name, $passos);
    } elseif ($procurado) {
        conexao_trilha($procurado, [[
            'url' => wc_get_page_permalink('shop'),
            'texto' => 'Busca',
        ]]);
    } else {
        conexao_trilha('Catálogo');
    }
    ?>

    <div class="catalogo-topo">
        <div class="catalogo-topo__texto">
            <div class="catalogo-topo__linha">
                <h1<?php echo $procurado ? ' class="catalogo-topo__resultado"' : ''; ?>>
                    <?php
                    if ($procurado) {
                        echo esc_html(sprintf('Resultados para “%s”', $procurado));
                    } elseif ($autor_arquivo) {
                        echo esc_html($autor_arquivo->name);
                    } elseif ($arquivo) {
                        echo esc_html(conexao_titulo_categoria($arquivo));
                    } else {
                        echo 'Catálogo';
                    }
                    ?>
                </h1>

                <button class="catalogo-funil" type="button" data-abrir-filtros aria-label="Filtros">
                    <?php conexao_the_icon('funil', 26); ?>
                </button>
            </div>

            <?php if ($procurado) : ?>
                <p class="catalogo-topo__conta">
                    <?php printf('%02d %s', $encontrados, $encontrados === 1 ? 'livro encontrado' : 'livros encontrados'); ?>
                </p>
            <?php elseif ($autor_arquivo) : ?>
                <?php $bio = trim(wp_strip_all_tags((string) $autor_arquivo->description)); ?>
                <?php if ($bio !== '') : ?>
                    <p class="catalogo-topo__bio"><?php echo esc_html($bio); ?></p>
                <?php endif; ?>
                <p class="catalogo-topo__conta">
                    <?php printf('%02d %s', $encontrados, $encontrados === 1 ? 'livro publicado pela Conexão Editora' : 'livros publicados pela Conexão Editora'); ?>
                </p>
            <?php elseif ($arquivo) : ?>
                <?php $intro = trim(wp_strip_all_tags((string) $arquivo->description)); ?>
                <p><?php
                    echo esc_html($intro ?: sprintf(
                        '%s publicados pela Conexão Editora, em impresso e e-book. Use os filtros para refinar por formato, autor ou série.',
                        conexao_titulo_categoria($arquivo)
                    ));
                ?></p>
                <p class="catalogo-topo__conta">
                    <?php printf('%02d %s', $encontrados, $encontrados === 1 ? 'livro' : 'livros'); ?>
                </p>
            <?php else : ?>
                <p>Explore nosso catálogo completo e encontre livros por tema, autor, série ou palavra-chave.<br>
                    Use os filtros para refinar sua busca e descobrir conteúdos que conectam conhecimento e pessoas.</p>
            <?php endif; ?>
        </div>

        <?php if (file_exists($arte_banner)) : ?>
            <a class="catalogo-banner" href="<?php echo esc_url($publique ? get_permalink($publique) : home_url('/publique-conosco/')); ?>">
                <img src="<?php echo esc_url(get_template_directory_uri().'/assets/img/catalogo-banner.png'); ?>"
                     alt="Publique conosco: transforme seu original em livro com a Conexão Editora"
                     width="702" height="152" decoding="async">
            </a>
        <?php endif; ?>
    </div>

    <?php if ($categorias_destaque && ! is_wp_error($categorias_destaque)) : ?>
        <?php
        // sem outro filtro na tela, a categoria leva direto à página dela (sem passar pelo 301)
        $sem_outros_filtros = array_diff(array_keys(array_filter($_GET, static fn ($v) => $v !== '' && $v !== [])), ['cat']) === []; // phpcs:ignore WordPress.Security.NonceVerification
        ?>
        <section class="catalogo-destaques">
            <h2>Categorias em destaque</h2>

            <ul>
                <?php foreach ($categorias_destaque as $categoria) : ?>
                    <?php $ativa = in_array($categoria->slug, conexao_categorias_marcadas(), true); ?>
                    <li>
                        <a class="catalogo-destaque<?php echo $ativa ? ' catalogo-destaque--ativa' : ''; ?>"
                           href="<?php echo esc_url($sem_outros_filtros ? (string) get_term_link($categoria) : conexao_link_catalogo(['cat' => [$categoria->slug]])); ?>">
                            <?php
                            $svg = conexao_svg_categoria($categoria->slug);
                            echo $svg ?: conexao_icon(conexao_icone_categoria($categoria->slug), 34); // phpcs:ignore WordPress.Security.EscapeOutput
                            ?>
                            <span><?php echo esc_html($categoria->name); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <div class="catalogo" id="resultados">
        <?php get_template_part('template-parts/catalogo/filtros'); ?>

        <div class="catalogo__conteudo">
            <div class="catalogo__barra">
                <form class="busca busca--catalogo" role="search" method="get" action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">
                    <label class="tela-leitor" for="busca-catalogo">Buscar no catálogo</label>
                    <input type="search" id="busca-catalogo" name="s" value="<?php echo esc_attr($busca); ?>" placeholder="Buscar no catálogo...">
                    <input type="hidden" name="post_type" value="product">
                    <button type="submit" aria-label="Buscar"><?php conexao_the_icon('lupa', 18); ?></button>
                </form>

                <form class="catalogo__ordem" method="get" action="<?php echo esc_url(($arquivo ?: $autor_arquivo) ? (string) get_term_link($arquivo ?: $autor_arquivo) : wc_get_page_permalink('shop')); ?>">
                    <label class="tela-leitor" for="catalogo-ordem">Ordenar por</label>
                    <select class="campo__entrada campo__entrada--select" id="catalogo-ordem" name="orderby" onchange="this.form.submit()">
                        <?php foreach (conexao_ordenacoes() as $valor => $rotulo) : ?>
                            <option value="<?php echo esc_attr($valor); ?>" <?php selected($ordem_atual, $valor); ?>><?php echo esc_html($rotulo); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <?php foreach ($_GET as $chave => $valor) : // phpcs:ignore WordPress.Security.NonceVerification ?>
                        <?php if ($chave === 'orderby' || $chave === 'paged') { continue; } ?>
                        <?php foreach ((array) $valor as $item) : ?>
                            <input type="hidden" name="<?php echo esc_attr(is_array($valor) ? $chave.'[]' : $chave); ?>" value="<?php echo esc_attr(sanitize_text_field(wp_unslash($item))); ?>">
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </form>

                <button class="catalogo-funil catalogo-funil--barra" type="button" data-abrir-filtros aria-label="Filtros">
                    <?php conexao_the_icon('funil', 24); ?>
                </button>

                <div class="catalogo__visao" role="group" aria-label="Modo de exibição">
                    <a class="catalogo__visao-botao<?php echo $visao === 'grade' ? ' catalogo__visao-botao--ativa' : ''; ?>"
                       href="<?php echo esc_url(conexao_link_catalogo(['visao' => null])); ?>" aria-label="Ver em grade">
                        <?php conexao_the_icon('grade', 18); ?>
                    </a>
                    <a class="catalogo__visao-botao<?php echo $visao === 'lista' ? ' catalogo__visao-botao--ativa' : ''; ?>"
                       href="<?php echo esc_url(conexao_link_catalogo(['visao' => 'lista'])); ?>" aria-label="Ver em lista">
                        <?php conexao_the_icon('lista', 18); ?>
                    </a>
                </div>
            </div>

            <?php if (woocommerce_product_loop() && have_posts()) : ?>
                <div class="catalogo__grade catalogo__grade--<?php echo esc_attr($visao); ?>">
                    <?php
                    while (have_posts()) {
                        the_post();
                        get_template_part('template-parts/catalogo/card');
                    }
                    ?>
                </div>

                <?php
                $paginas = max(1, (int) $wp_query->max_num_pages);
                $atual = max(1, (int) get_query_var('paged'));
                ?>

                <?php if ($paginas > 1) : ?>
                    <nav class="navigation pagination" aria-label="Navegação do catálogo">
                        <div class="nav-links">
                            <?php if ($atual > 1) : ?>
                                <a class="prev page-numbers" href="<?php echo esc_url(get_pagenum_link($atual - 1)); ?>">Anterior</a>
                            <?php else : ?>
                                <span class="prev page-numbers desativado" aria-hidden="true">Anterior</span>
                            <?php endif; ?>

                            <?php
                            echo wp_kses_post((string) paginate_links([
                                'mid_size' => 4,
                                'prev_next' => false,
                                'type' => 'plain',
                                'total' => $paginas,
                                'current' => $atual,
                            ]));
                            ?>

                            <?php if ($atual < $paginas) : ?>
                                <a class="next page-numbers" href="<?php echo esc_url(get_pagenum_link($atual + 1)); ?>">Próxima</a>
                            <?php else : ?>
                                <span class="next page-numbers desativado" aria-hidden="true">Próxima</span>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>

                <p class="catalogo__contador"><?php echo esc_html(conexao_resumo_resultados()); ?></p>
            <?php else : ?>
                <div class="catalogo-vazio">
                    <img src="<?php echo esc_url($img.'sem-resultados.png'); ?>" alt="" aria-hidden="true"
                         width="390" height="328" decoding="async">

                    <p>Ops! Não encontramos o que você procura.<br>
                        Tente buscar por outro título, autor, ISBN ou palavra-chave.</p>

                    <p class="catalogo-vazio__acao">
                        <a class="btn btn--contorno btn--pequeno" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Limpar filtros</a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
get_footer();
