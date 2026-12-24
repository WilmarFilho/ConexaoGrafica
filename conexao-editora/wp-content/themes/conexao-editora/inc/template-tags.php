<?php
/**
 * Peças que se repetem pelo tema.
 */

if (! defined('ABSPATH')) {
    exit;
}

require_once get_template_directory().'/inc/post-types.php';

/**
 * Versão de um arquivo do tema pela data de gravação: editou o CSS, salvou,
 * atualizou a página e a mudança aparece, sem limpar cache.
 */
function conexao_versao_arquivo(string $relativo): string
{
    $caminho = get_template_directory().$relativo;

    return file_exists($caminho) ? (string) filemtime($caminho) : CONEXAO_VERSION;
}

/** Marca no cabeçalho e no rodapé. */
function conexao_logo(string $variacao = 'topo'): void
{
    $arquivo = $variacao === 'rodape' ? 'logo-rodape.png' : 'logo.png';
    $caminho = get_template_directory().'/assets/img/'.$arquivo;

    if (has_custom_logo() && $variacao === 'topo') {
        the_custom_logo();

        return;
    }

    printf('<a class="marca marca--%1$s" href="%2$s" rel="home">', esc_attr($variacao), esc_url(home_url('/')));

    if (file_exists($caminho)) {
        $medidas = @getimagesize($caminho);
        $url = add_query_arg('v', filemtime($caminho), get_template_directory_uri().'/assets/img/'.$arquivo);

        printf(
            '<img src="%s" alt="%s"%s>',
            esc_url($url),
            esc_attr(get_bloginfo('name')),
            $medidas ? sprintf(' width="%d" height="%d"', $medidas[0], $medidas[1]) : ''
        );
    } else {
        // Sem o logo oficial ainda; o nome segura o lugar dele.
        printf('<span class="marca__texto">%s</span>', esc_html(get_bloginfo('name')));
    }

    echo '</a>';
}

/** Caminho curto no topo da página: Home / página atual. */
/**
 * @param array<int, array{url: string, texto: string}> $meio
 */
function conexao_trilha(?string $atual = null, array $meio = []): void
{
    if ($atual === null) {
        if (function_exists('is_account_page') && is_account_page()) {
            $atual = is_user_logged_in() ? 'Minha conta' : 'Login / Cadastro';
        } elseif (is_singular() || is_page()) {
            $atual = get_the_title();
        } else {
            $atual = wp_strip_all_tags(get_the_archive_title());
        }
    }

    echo '<nav class="trilha" aria-label="Você está em">';
    printf('<a href="%s">Home</a>', esc_url(home_url('/')));

    // níveis intermediários (o post passa pelo blog, por exemplo)
    foreach ($meio as $passo) {
        echo '<span aria-hidden="true">›</span>';
        printf('<a href="%s">%s</a>', esc_url($passo['url']), esc_html($passo['texto']));
    }

    printf('<span aria-hidden="true">›</span><span class="trilha__atual">%s</span></nav>', esc_html($atual));
}

/**
 * Links da barra do topo que o menu do celular ainda não tem (lá a barra some).
 * Vêm do mesmo menu do painel; "A Editora", que já está no menu principal, não repete.
 *
 * @return WP_Post[]
 */
function conexao_atalhos_topo(): array
{
    $locais = get_nav_menu_locations();
    $itens = static fn (string $local): array => ! empty($locais[$local]) ? (wp_get_nav_menu_items($locais[$local]) ?: []) : [];
    $ja_estao = array_map(static fn ($item) => untrailingslashit($item->url), $itens('principal'));

    return array_values(array_filter(
        $itens('topo'),
        static fn ($item) => ! (int) $item->menu_item_parent && ! in_array(untrailingslashit($item->url), $ja_estao, true)
    ));
}

/**
 * Valor do frete no resumo do carrinho. Com uma única opção disponível, mostra
 * só o preço (como no layout); com mais de uma, devolve a lista do WooCommerce
 * para o cliente escolher.
 */
function conexao_frete_resumo(): void
{
    $pacotes = WC()->shipping() ? WC()->shipping()->get_packages() : [];

    if (count($pacotes) === 1) {
        $taxas = $pacotes[0]['rates'] ?? [];

        if (count($taxas) === 1) {
            $taxa = reset($taxas);
            $custo = (float) $taxa->get_cost() + (float) array_sum($taxa->get_taxes());

            echo wp_kses_post($custo > 0 ? wc_price($custo) : '<span class="resumo__gratis">Grátis</span>');

            return;
        }
    }

    wc_cart_totals_shipping_html();
}

/** Tempo de leitura em minutos, a 200 palavras por minuto. */
function conexao_tempo_leitura(int $post_id): int
{
    $palavras = str_word_count(wp_strip_all_tags((string) get_post_field('post_content', $post_id)));

    return max(1, (int) ceil($palavras / 200));
}

/** Botão do carrinho no cabeçalho; também é usado para atualizá-lo por AJAX. */
function conexao_cart_button(): void
{
    $itens = 0;
    $url = home_url('/carrinho/');

    if (function_exists('WC') && WC()->cart) {
        $itens = WC()->cart->get_cart_contents_count();
        $url = wc_get_cart_url();
    }

    printf(
        '<a class="hdr-acao hdr-acao--carrinho" href="%1$s"><span class="hdr-acao__icone">%2$s</span><span class="hdr-acao__texto"><b>Meu carrinho</b><span>%3$s</span></span></a>',
        esc_url($url),
        conexao_icon('carrinho', 22), // phpcs:ignore WordPress.Security.EscapeOutput
        esc_html($itens === 1 ? '1 item' : $itens.' itens')
    );
}

/** Cabeçalho de seção: título, régua e botão "ver todos". */
function conexao_secao_titulo(string $titulo, string $url = '', string $rotulo = 'Ver todos'): void
{
    echo '<div class="secao-topo">';
    printf('<h2 class="secao-titulo">%s</h2>', esc_html($titulo));
    echo '<span class="secao-regua" aria-hidden="true"></span>';

    if ($url) {
        printf('<a class="btn btn--contorno btn--pequeno" href="%s">%s</a>', esc_url($url), esc_html($rotulo));
    }

    echo '</div>';
}

/**
 * No celular o "ver todos" sai do cabeçalho da seção e vira um botão largo
 * embaixo da vitrine, como no layout.
 */
function conexao_secao_rodape(string $url, string $rotulo = 'Ver todos'): void
{
    if (! $url) {
        return;
    }

    printf(
        '<div class="secao-rodape"><a class="btn btn--contorno btn--bloco" href="%s">%s</a></div>',
        esc_url($url),
        esc_html($rotulo)
    );
}

/** Lista de autores de um livro, já formatada. */
function conexao_autores(WC_Product $produto): string
{
    $termos = get_the_terms($produto->get_id(), 'autor');

    if (! $termos || is_wp_error($termos)) {
        return '';
    }

    return implode(', ', wp_list_pluck($termos, 'name'));
}

/**
 * Rótulo e nomes de quem responde pelo livro no card. Com a página do livro (Hub), segue
 * o papel registrado lá: obra coletiva mostra os organizadores (auditoria de SEO, P1·06).
 *
 * @return array{0: string, 1: string}
 */
function conexao_responsaveis_card(WC_Product $produto): array
{
    if (function_exists('conexao_doi_publicacao_do_produto') && function_exists('conexao_doi_livro')
        && ($livro_id = conexao_doi_publicacao_do_produto($produto->get_id()))) {
        $livro = conexao_doi_livro($livro_id);
        $pessoas = conexao_doi_organizadores($livro);

        if ($pessoas) {
            return [conexao_doi_rotulo_responsaveis($livro), implode(', ', wp_list_pluck($pessoas, 'name'))];
        }
    }

    $termos = get_the_terms($produto->get_id(), 'autor');
    $nomes = ($termos && ! is_wp_error($termos)) ? wp_list_pluck($termos, 'name') : [];

    return [count($nomes) > 1 ? 'Autores' : 'Autor', implode(', ', $nomes)];
}

/** Cartão de livro usado na home e nas listagens. */
function conexao_card_produto(WC_Product $produto, bool $com_preco_antigo = true): void
{
    [$rotulo_autores, $autores] = conexao_responsaveis_card($produto);
    $imagem = $produto->get_image('woocommerce_thumbnail', ['class' => 'card-livro__capa']);
    ?>
    <article class="card-livro">
        <a class="card-livro__imagem" href="<?php echo esc_url($produto->get_permalink()); ?>" tabindex="-1" aria-hidden="true">
            <?php echo $imagem; // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </a>
        <h3 class="card-livro__titulo">
            <a href="<?php echo esc_url($produto->get_permalink()); ?>"><?php echo esc_html($produto->get_name()); ?></a>
        </h3>
        <?php if ($autores) : ?>
            <p class="card-livro__autores"><?php echo esc_html($rotulo_autores); ?>: <?php echo esc_html($autores); ?></p>
        <?php endif; ?>
        <p class="card-livro__preco">
            <?php echo wp_kses_post($produto->get_price_html()); ?>
        </p>
    </article>
    <?php
}

/** Cartão de post, com a legenda sobre a foto. */
function conexao_card_post(WP_Post $post_item, bool $grande = false): void
{
    $categorias = get_the_category($post_item->ID);
    $categoria = $categorias ? $categorias[0]->name : '';
    ?>
    <article class="card-post<?php echo $grande ? ' card-post--grande' : ''; ?>">
        <a class="card-post__foto" href="<?php echo esc_url(get_permalink($post_item)); ?>" tabindex="-1" aria-hidden="true">
            <?php
            if (has_post_thumbnail($post_item)) {
                echo get_the_post_thumbnail($post_item, $grande ? 'large' : 'medium_large', ['loading' => 'lazy']);
            }
            ?>
        </a>

        <?php /* a data e a legenda formam um bloco só: a data fica sempre rente à legenda, de qualquer altura */ ?>
        <div class="card-post__base">
            <p class="card-post__data"><?php conexao_the_icon('calendario', 16); ?> <?php echo esc_html(get_the_date('j \d\e F, Y', $post_item)); ?></p>

            <div class="card-post__legenda">
                <?php if ($categoria) : ?>
                    <span class="card-post__categoria"><?php echo esc_html($categoria); ?></span>
                <?php endif; ?>
                <h3><a href="<?php echo esc_url(get_permalink($post_item)); ?>"><?php echo esc_html(get_the_title($post_item)); ?></a></h3>
            </div>
        </div>

        <a class="card-post__mais" href="<?php echo esc_url(get_permalink($post_item)); ?>" aria-label="<?php echo esc_attr('Ler: '.get_the_title($post_item)); ?>">
            <?php conexao_the_icon('mais', 20); ?>
        </a>
    </article>
    <?php
}

/** Produtos para as vitrines da home. */
function conexao_produtos(string $tipo, int $quantidade = 5): array
{
    $args = [
        'status' => 'publish',
        'limit' => $quantidade,
        'return' => 'objects',
    ];

    if ($tipo === 'mais-vendidos') {
        $args['orderby'] = 'popularity';
    } elseif ($tipo === 'destaque') {
        // a editora define a ordem pelo campo de ordenação do produto
        $args['featured'] = true;
        $args['orderby'] = 'menu_order';
        $args['order'] = 'ASC';
    } else {
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
    }

    if (! function_exists('wc_get_products')) {
        return [];
    }

    $produtos = wc_get_products($args);

    // Poucos destaques cadastrados: a vitrine completa com os mais recentes,
    // para o filtro por categoria ter o que mostrar.
    if ($tipo === 'destaque' && count($produtos) < $quantidade) {
        unset($args['featured']);
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
        $args['exclude'] = array_map(fn (WC_Product $p) => $p->get_id(), $produtos);
        $args['limit'] = $quantidade - count($produtos);

        $produtos = array_merge($produtos, wc_get_products($args));
    }

    return $produtos;
}

/**
 * Capas do carrossel do topo da página inicial. Valem os livros escolhidos em
 * Aparência › Personalizar › Página inicial: topo, na ordem das posições;
 * sem nenhum escolhido, entram os destaques (e os mais recentes para completar).
 *
 * @return WC_Product[]
 */
function conexao_hero_livros(int $quantidade = 8): array
{
    $escolhidos = [];

    if (function_exists('wc_get_product')) {
        for ($i = 1; $i <= $quantidade; $i++) {
            $id = (int) get_theme_mod('conexao_hero_livro_'.$i, 0);

            if ($id < 1 || isset($escolhidos[$id])) {
                continue;
            }

            $produto = wc_get_product($id);

            // livro despublicado ou apagado depois da escolha sai sozinho do carrossel
            if ($produto && $produto->get_status() === 'publish') {
                $escolhidos[$id] = $produto;
            }
        }
    }

    return $escolhidos ? array_values($escolhidos) : conexao_produtos('destaque', $quantidade);
}

/** Estrelas da avaliação, no formato do layout. */
function conexao_estrelas(WC_Product $produto): void
{
    $nota = (float) $produto->get_average_rating();
    $quantidade = (int) $produto->get_rating_count();

    if ($quantidade < 1) {
        return;
    }

    echo '<span class="estrelas" role="img" aria-label="'.esc_attr(sprintf('%s de 5 estrelas', number_format_i18n($nota, 1))).'">';
    for ($i = 1; $i <= 5; $i++) {
        printf(
            '<span class="estrela%s">%s</span>',
            $i <= round($nota) ? ' estrela--cheia' : '',
            conexao_icone_arte('estrela', 15) // phpcs:ignore WordPress.Security.EscapeOutput
        );
    }
    echo '</span>';

    printf(
        '<span class="avaliacoes">%s</span>',
        esc_html(sprintf(_n('%s Avaliação', '%s Avaliações', $quantidade, 'conexao'), number_format_i18n($quantidade)))
    );
}

/**
 * Avatar do autor do post: a logo da Conexão Editora (a mesma do favicon),
 * já que os posts saem em nome da editora. Um autor com foto própria no perfil
 * (plugin de avatar, por exemplo) continua com a dele.
 */
function conexao_avatar_autor(int $tamanho = 26): string
{
    $autor_id = (int) get_the_author_meta('ID');
    $nome = (string) get_the_author_meta('display_name');
    $proprio = (int) get_user_meta($autor_id, 'conexao_avatar', true);

    if ($proprio && wp_attachment_is_image($proprio)) {
        return wp_get_attachment_image($proprio, [$tamanho * 2, $tamanho * 2], false, ['class' => 'post-card__avatar', 'alt' => $nome]);
    }

    return sprintf(
        '<img class="post-card__avatar post-card__avatar--marca" src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async">',
        esc_url(get_template_directory_uri().'/assets/img/favicon.png'),
        esc_attr($nome),
        $tamanho,
        $tamanho
    );
}
