<?php
/**
 * Tema da Conexão Editora.
 */

if (! defined('ABSPATH')) {
    exit;
}

define('CONEXAO_VERSION', '0.1.3');

require_once get_template_directory().'/inc/icons.php';
require_once get_template_directory().'/inc/template-tags.php';
require_once get_template_directory().'/inc/conta.php';
require_once get_template_directory().'/inc/conta-telas.php';
require_once get_template_directory().'/inc/cpf.php';
require_once get_template_directory().'/inc/contato.php';
require_once get_template_directory().'/inc/emails.php';
require_once get_template_directory().'/inc/menu.php';
require_once get_template_directory().'/inc/faq.php';
require_once get_template_directory().'/inc/ajuda.php';
require_once get_template_directory().'/inc/manuscrito.php';
require_once get_template_directory().'/inc/imprensa.php';
require_once get_template_directory().'/inc/candidatura.php';
require_once get_template_directory().'/inc/catalogo.php';
require_once get_template_directory().'/inc/series.php';
require_once get_template_directory().'/inc/proposta.php';
require_once get_template_directory().'/inc/guias.php';
require_once get_template_directory().'/inc/trocas.php';
require_once get_template_directory().'/inc/seo.php';
require_once get_template_directory().'/inc/categorias.php';
require_once get_template_directory().'/inc/produto.php';
require_once get_template_directory().'/inc/limite.php';
require_once get_template_directory().'/inc/pagamento.php';
require_once get_template_directory().'/inc/livro.php';
require_once get_template_directory().'/inc/migracao.php';
require_once get_template_directory().'/inc/autores.php';
require_once get_template_directory().'/inc/eventos.php';
require_once get_template_directory().'/inc/acompanhar.php';
require_once get_template_directory().'/inc/opcoes.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('customize-selective-refresh-widgets');
    add_theme_support('responsive-embeds');

    add_theme_support('woocommerce', [
        'thumbnail_image_width' => 400,
        'single_image_width' => 800,
    ]);
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');

    // capa de livro não é quadrada: a miniatura mantém a proporção do arquivo
    // (o padrão da loja cortava 400×400 e sumia com o alto e o pé da capa)
    add_filter('woocommerce_get_image_size_thumbnail', static fn (): array => ['width' => 400, 'height' => '', 'crop' => 0]);

    register_nav_menus([
        'principal' => 'Menu principal',
        'topo' => 'Barra do topo',
        'rodape-catalogo' => 'Rodapé · Catálogo',
        'rodape-editora' => 'Rodapé · Editora',
        'rodape-ajuda' => 'Rodapé · Ajuda',
        'rodape-politicas' => 'Rodapé · Políticas',
    ]);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'conexao-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Nunito:ital,wght@0,300..900;1,400&display=swap',
        [],
        null
    );

    wp_enqueue_style(
        'conexao',
        get_template_directory_uri().'/assets/css/theme.css',
        ['conexao-fonts'],
        conexao_versao_arquivo('/assets/css/theme.css')
    );

    wp_enqueue_script(
        'conexao',
        get_template_directory_uri().'/assets/js/theme.js',
        [],
        conexao_versao_arquivo('/assets/js/theme.js'),
        true
    );

    // endereço do admin-ajax para o cálculo de frete da página do livro
    wp_localize_script('conexao', 'conexaoTema', ['ajax' => admin_url('admin-ajax.php')]);

    // mapa estilizado: só nas páginas que têm mapa e só com a chave do Google Maps salva
    if (is_page(['contato', 'imprensa']) && get_theme_mod('conexao_maps_chave', '') !== '') {
        wp_enqueue_script('conexao-mapa', get_template_directory_uri().'/assets/js/mapa.js', [], conexao_versao_arquivo('/assets/js/mapa.js'), true);
    }
}, 20);

/** O carrinho do cabeçalho atualiza sem recarregar a página. */
add_filter('woocommerce_add_to_cart_fragments', function (array $fragments) {
    ob_start();
    conexao_cart_button();

    $fragments['a.hdr-acao--carrinho'] = ob_get_clean();

    return $fragments;
});

/** Enquanto as capas reais não são migradas, o lugar delas fica marcado. */
add_filter('woocommerce_placeholder_img_src', fn () => get_template_directory_uri().'/assets/img/capa-placeholder.png');

/** Produtos por página na listagem da loja. */
add_filter('loop_shop_per_page', fn () => 12, 20);

/** Sem a barra do admin atrapalhando o layout durante o desenvolvimento. */
add_filter('show_admin_bar', '__return_false');
