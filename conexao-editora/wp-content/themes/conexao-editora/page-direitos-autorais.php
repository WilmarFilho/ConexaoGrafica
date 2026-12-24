<?php
/**
 * Direitos autorais e integridade editorial: como consultar a licença, um
 * exemplo de onde ela aparece e como comunicar uma questão editorial.
 */

if (! defined('ABSPATH')) {
    exit;
}

$img = get_template_directory_uri().'/assets/img/direitos/';
$contato = home_url('/contato/');

$licenca = [
    ['titulo' => 'Abra a publicação', 'texto' => 'Acesse a ficha do livro ou do capítulo específico.'],
    ['titulo' => 'Encontre “Licença”', 'texto' => 'Identifique a licença atribuída e confira os créditos de autoria.'],
    ['titulo' => 'Leia as condições', 'texto' => 'Verifique as regras de compartilhamento e adaptação. Fotografias, ilustrações e conteúdos de terceiros podem ter condições próprias.'],
];

$integridade = [
    ['titulo' => 'Autoria e fontes', 'texto' => 'Reconheça a contribuição de cada pessoa, identifique as fontes e respeite as permissões de uso de textos e imagens.'],
    ['titulo' => 'Avaliação editorial', 'texto' => 'Preserve os materiais recebidos durante a avaliação e informe relações que possam influenciar uma decisão editorial.'],
    ['titulo' => 'Comunicar um problema', 'texto' => 'Se identificar uma questão de autoria, crédito ou conduta, informe o título da obra, descreva o ocorrido e, quando possível, indique a página ou o trecho.'],
];

get_header();
?>
<div class="container pagina pagina--direitos">
    <?php conexao_trilha('Direitos Autorais e Integridade Editorial'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Direitos autorais e<br> <strong>integridade editorial</strong></h1>
            <p>Saiba como consultar a licença de um livro ou capítulo e como comunicar uma questão relacionada à produção editorial.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url($img.'hero.png'); ?>" alt="">
    </section>

    <section class="direitos direitos--licenca">
        <?php conexao_secao_titulo('Como consultar a licença de um livro ou capítulo'); ?>
        <p class="direitos__intro">A licença pode variar entre o livro e seus capítulos. Antes de compartilhar, adaptar ou reproduzir um conteúdo, consulte a seção Licença na ficha da publicação que você pretende utilizar.</p>
        <?php get_template_part('template-parts/trio', null, ['itens' => $licenca]); ?>
    </section>
</div>

<section class="direitos-exemplo" aria-label="Onde encontrar a licença">
    <div class="container direitos-exemplo__grade">
        <div class="direitos-exemplo__ficha">
            <img class="direitos-exemplo__capa" src="<?php echo esc_url($img.'capa.png'); ?>" alt="Capa do livro O Vácuo do Poder, de Edemundo Dias" loading="lazy">

            <svg class="direitos-exemplo__seta" viewBox="0 0 134 16" preserveAspectRatio="xMaxYMid slice" fill="none" aria-hidden="true"><path d="M0 8h132M125 1.5L132 8l-7 6.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>

            <div class="direitos-exemplo__texto">
                <p class="direitos-exemplo__rotulo">Ficha do livro ou capítulo</p>
                <p class="direitos-exemplo__licenca">LICENÇA · [Nome da licença atribuída]<br>Créditos de autoria e condições de uso</p>
            </div>
        </div>

        <div class="direitos-exemplo__acao">
            <a class="btn btn--azul" href="<?php echo esc_url(add_query_arg('assunto', 'uso', $contato)); ?>">Consultar a editoria sobre um uso</a>
        </div>
    </div>
</section>

<section class="container direitos direitos--integridade">
    <?php conexao_secao_titulo('Como cuidamos da integridade editorial'); ?>
    <p class="direitos__intro">Autores, avaliadores, colaboradores e parceiros participam da produção dos livros com responsabilidade sobre autoria, fontes e materiais confiados à editora.</p>
    <?php get_template_part('template-parts/trio', null, ['itens' => $integridade]); ?>

    <a class="btn btn--azul direitos__relatar" href="<?php echo esc_url(add_query_arg('assunto', 'questao', $contato)); ?>">Relatar uma questão editorial</a>
</section>
<?php
get_footer();
