<?php
/**
 * Imprensa: banner, canais de atendimento com o mapa, arquivos da marca e a
 * notícia em destaque. O formulário só aparece no celular, como no layout;
 * no computador, o botão leva à página de contato.
 */

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$img = get_template_directory_uri().'/assets/img/';
$marca = conexao_imprensa_marca();
?>
<div class="container pagina pagina--imprensa">
    <?php conexao_trilha('Imprensa'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Contatos e materiais para<br> a <strong>imprensa</strong></h1>
            <p>Para solicitar entrevistas, informações sobre uma obra ou materiais para uma reportagem, fale com a Conexão Editora. Informe o nome do veículo, a pauta e o prazo de fechamento para que possamos encaminhar sua solicitação.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url($img.'imprensa/hero.png'); ?>" alt="" width="613" height="314">
    </section>

    <div class="contato">
        <div class="contato__coluna">
            <h2 class="contato__titulo">Fale com a Conexão Editora</h2>
            <p class="contato__texto">Estamos prontos para entender seu projeto e entregar resultados que conectam.</p>

            <?php get_template_part('template-parts/canais'); ?>

            <a class="btn btn--azul imprensa__falar" href="<?php echo esc_url(add_query_arg('assunto', 'imprensa', home_url('/contato/'))); ?>">Falar com a editora</a>

            <div class="imprensa__form">
                <?php get_template_part('template-parts/form-contato', null, ['assunto' => 'Imprensa', 'ancora' => true]); ?>
            </div>
        </div>

        <div class="contato__coluna contato__coluna--mapa">
            <?php get_template_part('template-parts/mapa', null, ['estilo' => 'cinza']); ?>
        </div>
    </div>
</div>

<section class="imprensa-marca" aria-labelledby="imprensa-marca-titulo">
    <div class="container">
        <h2 id="imprensa-marca-titulo">Marca da Conexão Editora</h2>
        <p>Use os arquivos oficiais da Conexão Editora e consulte o manual para preservar as cores, proporções e área de proteção da marca.</p>

        <div class="trio">
            <?php foreach ($marca as $cartao) : ?>
                <a class="trio__cartao" href="<?php echo esc_url($cartao['url']); ?>"<?php echo $cartao['pronto'] ? ' download' : ''; ?>>
                    <span class="trio__rotulo"><?php echo esc_html($cartao['tipo']); ?></span>
                    <strong><?php echo esc_html($cartao['titulo']); ?></strong>
                    <span class="trio__texto"><?php echo esc_html($cartao['texto']); ?></span>
                    <span class="trio__icone"><?php conexao_a_icone_arte('baixar', 35); ?></span>
                    <span class="tela-leitor"><?php echo $cartao['pronto'] ? 'Baixar o arquivo' : 'Pedir o arquivo à editora'; ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="container imprensa-noticia">
    <img class="imprensa-noticia__selo" src="<?php echo esc_url($img.'imprensa/selo-jabuti.png'); ?>" alt="Selo Jabuti Acadêmico, premiado, CBL" width="447" height="447" loading="lazy">

    <div class="imprensa-noticia__texto">
        <span class="imprensa-noticia__rotulo">Notícia</span>
        <h2>Livro da Conexão vence o<br> Jabuti Acadêmico</h2>
        <p><em>Do Achado ao Laudo: Estratégias de Diagnóstico por Imagem em Endometriose</em> conquistou o primeiro lugar na categoria Medicina do Prêmio Jabuti Acadêmico 2026. Conheça a obra e os responsáveis pela publicação.</p>

        <a class="btn btn--azul" href="<?php echo esc_url(home_url('/premios-e-selos/')); ?>">Ler notícia</a>
    </div>
</section>
<?php
get_footer();
