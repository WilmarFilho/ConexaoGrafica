<?php
/**
 * Contato: canais e formulário à esquerda, mapa à direita.
 */

if (! defined('ABSPATH')) {
    exit;
}

get_header();
?>
<div class="container pagina pagina--contato">
    <?php conexao_trilha('Contato'); ?>

    <div class="contato">
        <div class="contato__coluna">
            <h1 class="contato__titulo">Fale com a Conexão Editora</h1>
            <p class="contato__texto">Estamos prontos para entender seu projeto e entregar resultados que conectam.</p>

            <?php /* o endereço fica por conta do mapa, como no layout */ ?>
            <?php get_template_part('template-parts/canais'); ?>

            <?php get_template_part('template-parts/form-contato'); ?>
        </div>

        <div class="contato__coluna contato__coluna--mapa">
            <?php get_template_part('template-parts/mapa'); ?>
        </div>
    </div>
</div>
<?php
get_footer();
