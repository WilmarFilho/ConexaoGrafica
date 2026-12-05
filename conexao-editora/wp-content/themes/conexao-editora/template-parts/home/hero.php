<?php
/**
 * Faixa de abertura: chamada, botão e capas em destaque. Os textos e os livros
 * do carrossel são definidos em Aparência › Personalizar › Página inicial: topo
 * (inc/opcoes.php); sem nada salvo, valem os padrões abaixo.
 */

if (! defined('ABSPATH')) {
    exit;
}

$destaques = conexao_hero_livros(8);
$titulo = (string) get_theme_mod('conexao_hero_titulo', 'Grandes histórias');
$titulo_forte = (string) get_theme_mod('conexao_hero_titulo_forte', 'conectam pessoas.');
$texto = (string) get_theme_mod(
    'conexao_hero_texto',
    'Descubra livros que inspiram conhecimento, despertam novas ideias e aproximam leitores de histórias que fazem a diferença.'
);
?>
<section class="hero">
    <div class="container hero__grade">
        <div class="hero__texto">
            <?php // linha apagada no painel não deixa título nem parágrafo vazio ?>
            <?php if ($titulo !== '' || $titulo_forte !== '') : ?>
                <h1><?php echo esc_html($titulo); ?><?php echo $titulo !== '' && $titulo_forte !== '' ? '<br>' : ''; ?><?php if ($titulo_forte !== '') : ?><strong><?php echo esc_html($titulo_forte); ?></strong><?php endif; ?></h1>
            <?php endif; ?>
            <?php if ($texto !== '') : ?>
                <p><?php echo esc_html($texto); ?></p>
            <?php endif; ?>
            <a class="btn btn--branco" href="<?php echo esc_url(class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/livros/')); ?>">Explorar livros</a>
        </div>

        <?php if ($destaques) : ?>
            <div class="hero__capas" data-carrossel="hero">
                <div class="hero__trilho" data-carrossel-trilho>
                    <?php foreach ($destaques as $produto) : ?>
                        <a class="hero__capa" href="<?php echo esc_url($produto->get_permalink()); ?>">
                            <?php echo $produto->get_image('woocommerce_thumbnail'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                            <span class="tela-leitor"><?php echo esc_html($produto->get_name()); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="hero__pontos" data-carrossel-pontos></div>
            </div>
        <?php endif; ?>
    </div>
</section>
