<?php
/**
 * Coleções e séries: um cartão por série e, embaixo, a grade de livros com
 * filtro por série, busca e ordenação.
 */

if (! defined('ABSPATH')) {
    exit;
}

$estado = conexao_series_estado();
$livros = conexao_series_consulta($estado);
$paginas = (int) $livros->max_num_pages;
$aqui = get_permalink(get_queried_object_id()).'#livros-da-serie';
$series = array_filter(conexao_series(), 'conexao_serie_ids', ARRAY_FILTER_USE_KEY);

get_header();
?>
<div class="container pagina pagina--series">
    <?php conexao_trilha('Coleções e séries', [['url' => wc_get_page_permalink('shop'), 'texto' => 'Catálogo']]); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Explore os livros de cada série</h1>
            <p>Conheça as coleções da Conexão Editora e encontre os volumes disponíveis por área de conhecimento, tema ou sequência de publicação.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/series/hero.png'); ?>" alt="" width="635" height="317">
    </section>

    <section class="series-temas">
        <?php conexao_secao_titulo('Escolha por tema'); ?>
        <p class="series__intro">Da formação médica à preservação da memória regional, explore publicações que aprofundam conhecimentos e contam histórias.</p>

        <div class="series-temas__grade">
            <?php $n = 0; foreach ($series as $slug => $serie) : $n++; $capa = conexao_serie_capa($slug); ?>
                <article class="serie">
                    <div class="serie__capa"><?php echo $capa ? get_the_post_thumbnail($capa, 'woocommerce_single', ['alt' => '', 'loading' => 'lazy']) : ''; ?></div>
                    <div class="serie__topo">
                        <span class="serie__numero">Série <?php echo esc_html((string) $n); ?></span>
                        <h3><?php echo esc_html($serie['nome']); ?></h3>
                    </div>
                    <p class="serie__texto"><?php echo esc_html($serie['texto']); ?></p>
                    <a class="btn btn--contorno" href="<?php echo esc_url(conexao_series_link(['serie' => [$slug], 'busca' => ''])); ?>">Ver livros da série<span class="tela-leitor"> <?php echo esc_html($serie['nome']); ?></span></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="series-livros" id="livros-da-serie">
        <?php conexao_secao_titulo('Livros da série'); ?>
        <p class="series__intro">Explore os títulos disponíveis, conheça cada volume e escolha o formato ideal para sua leitura.</p>

        <div class="catalogo">
            <details class="filtros-caixa" open>
                <summary class="filtros-caixa__resumo" aria-label="Filtros"><?php conexao_the_icon('funil', 20); ?></summary>

                <form class="filtros filtros--series" method="get" action="<?php echo esc_url($aqui); ?>">
                    <h2>Filtro por séries</h2>

                    <ul class="filtros__lista">
                        <?php foreach ($series as $slug => $serie) : ?>
                            <li>
                                <label class="caixa caixa--quadrada">
                                    <input type="checkbox" name="serie[]" value="<?php echo esc_attr($slug); ?>" <?php checked(in_array($slug, $estado['serie'], true)); ?>>
                                    <span><?php echo esc_html($serie['nome']); ?> <span class="filtros__conta">(<?php echo esc_html((string) count(conexao_serie_ids($slug))); ?>)</span></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php conexao_series_campos(['serie']); ?>
                    <button class="btn btn--azul btn--bloco" type="submit">Aplicar filtros</button>
                </form>
            </details>

            <div class="catalogo__conteudo">
                <div class="catalogo__barra">
                    <form class="busca busca--catalogo" role="search" method="get" action="<?php echo esc_url($aqui); ?>">
                        <label class="tela-leitor" for="busca-serie">Buscar nos livros da série</label>
                        <input type="search" id="busca-serie" name="busca" value="<?php echo esc_attr($estado['busca']); ?>" placeholder="Livros da série">
                        <?php conexao_series_campos(['busca']); ?>
                        <button type="submit" aria-label="Buscar"><?php conexao_the_icon('lupa', 18); ?></button>
                    </form>

                    <form class="catalogo__ordem" method="get" action="<?php echo esc_url($aqui); ?>">
                        <label class="tela-leitor" for="series-ordem">Ordenar por</label>
                        <select class="campo__entrada campo__entrada--select" id="series-ordem" name="ordem" onchange="this.form.submit()">
                            <?php foreach (conexao_series_ordenacoes() as $valor => [$rotulo]) : ?>
                                <option value="<?php echo esc_attr($valor); ?>" <?php selected($estado['ordem'], $valor); ?>><?php echo esc_html($rotulo); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php conexao_series_campos(['ordem']); ?>
                    </form>

                    <button class="catalogo-funil catalogo-funil--barra" type="button" data-abrir-filtros aria-label="Filtros">
                        <?php conexao_the_icon('funil', 24); ?>
                    </button>

                    <div class="catalogo__visao" role="group" aria-label="Modo de exibição">
                        <?php foreach (['grade' => 'Ver em grade', 'lista' => 'Ver em lista'] as $modo => $rotulo) : ?>
                            <a class="catalogo__visao-botao" href="<?php echo esc_url(conexao_series_link(['visao' => $modo])); ?>" aria-label="<?php echo esc_attr($rotulo); ?>"<?php echo $estado['visao'] === $modo ? ' aria-current="true"' : ''; ?>>
                                <?php conexao_the_icon($modo, 18); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($livros->have_posts()) : ?>
                    <div class="catalogo__grade catalogo__grade--<?php echo esc_attr($estado['visao']); ?>">
                        <?php
                        while ($livros->have_posts()) {
                            $livros->the_post();
                            get_template_part('template-parts/catalogo/card', null, ['serie' => true]);
                        }
                        wp_reset_postdata();
                        ?>
                    </div>

                    <?php if ($paginas > 1) : ?>
                        <nav class="navigation pagination" aria-label="Páginas de livros da série">
                            <div class="nav-links">
                                <?php for ($i = 1; $i <= $paginas; $i++) : ?>
                                    <?php if ($i === $estado['pagina']) : ?>
                                        <span class="page-numbers current" aria-current="page"><?php echo esc_html((string) $i); ?></span>
                                    <?php else : ?>
                                        <a class="page-numbers" href="<?php echo esc_url(conexao_series_link(['pagina' => $i])); ?>"><?php echo esc_html((string) $i); ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        </nav>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="catalogo-vazio">
                        <p>Nenhum livro encontrado nessa série.</p>
                        <p class="catalogo-vazio__acao"><a class="btn btn--contorno btn--pequeno" href="<?php echo esc_url($aqui); ?>">Ver todas as séries</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php
get_footer();
