<?php
/**
 * Nossa missão: banner, a pergunta que abre cada livro, dois exemplos de
 * legenda, o que o leitor precisa fazer e o convite para o catálogo.
 */

if (! defined('ABSPATH')) {
    exit;
}

$loja = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/loja/');

$legendas = [
    ['titulo' => 'Em uma obra médica', 'texto' => 'O que o leitor deve observar em uma imagem de ultrassom? Uma legenda pode indicar a estrutura em destaque e explicar como ela se relaciona com o achado descrito no texto.'],
    ['titulo' => 'Em um livro de história', 'texto' => 'Quem aparece na fotografia de uma praça? Registrar os nomes, a data e a origem da imagem ajuda o leitor a relacionar a cena aos depoimentos de quem viveu ali.'],
];

$leitura = [
    ['titulo' => 'Localizar uma informação', 'texto' => 'Títulos precisos e um sumário claro ajudam o leitor a chegar ao assunto que procura, mesmo quando abre o livro pela primeira vez.'],
    ['titulo' => 'Compreender uma ideia', 'texto' => 'Um exemplo ao lado de uma explicação permite comparar o conceito com uma situação concreta sem interromper a leitura.'],
    ['titulo' => 'Voltar à fonte', 'texto' => 'Créditos, notas e referências mostram de onde vieram imagens, dados e relatos. Assim, quem quiser aprofundar o estudo sabe por onde começar.'],
];

get_header();
?>
<div class="container pagina pagina--inst">
    <?php conexao_trilha('Nossa missão', [['url' => home_url('/a-editora/'), 'texto' => 'A Editora']]); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1><strong>Nossa missão</strong> é transformar<br> <strong>conhecimento em livros.</strong></h1>
            <p>Publicamos o que as pessoas descobrem na pesquisa, no trabalho e na vida em comunidade para que outras possam aprender com elas.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/missao/hero.png'); ?>" alt="" width="635" height="317">
    </section>

    <section class="inst-pergunta">
        <h2><span>Essa missão começa com uma pergunta ao autor:</span> quem precisa deste livro e como vai usá-lo?</h2>
        <p>Em uma obra médica, a resposta orienta a sequência dos capítulos, as legendas e a organização das imagens. Em um livro de história, orienta o cuidado com os documentos, os depoimentos e as pessoas retratadas.</p>
    </section>
</div>

<section class="inst-faixa">
    <div class="container">
        <p class="inst-olho">Na prática</p>
        <h2 class="inst-titulo">O que uma legenda pode revelar?</h2>

        <ol class="inst-faixa__grade">
            <?php foreach ($legendas as $i => $item) : ?>
                <li class="inst-faixa__cartao">
                    <span class="inst-faixa__numero" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
                    <h3><?php echo esc_html($item['titulo']); ?></h3>
                    <p><?php echo esc_html($item['texto']); ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="container inst-leitura">
    <div class="inst-leitura__abre">
        <p class="inst-olho">A experiência de leitura</p>
        <h2 class="inst-titulo">O que o leitor precisa fazer?</h2>
        <p>Quem abre um livro para consultar um detalhe percorre as páginas de um jeito diferente de quem acompanha uma história do início ao fim.</p>
    </div>

    <div class="inst-leitura__lista">
        <?php foreach ($leitura as $item) : ?>
            <div class="inst-leitura__item">
                <h3><?php echo esc_html($item['titulo']); ?></h3>
                <p><?php echo esc_html($item['texto']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="inst-convite" aria-label="Conheça o catálogo">
    <div class="container inst-convite__grade">
        <p class="inst-convite__frase">Revisar, desenhar e publicar são partes do mesmo compromisso: fazer com que a experiência de quem escreve chegue com clareza a quem lê.</p>
        <a class="btn btn--azul" href="<?php echo esc_url($loja); ?>">Conhecer nossas obras <span aria-hidden="true">→</span></a>
    </div>
</section>
<?php
get_footer();
