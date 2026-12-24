<?php
/**
 * Aplicativo de leitura: banner com os selos das lojas, os três passos, as
 * telas com as funcionalidades e as dúvidas. Os nomes de botões citados são os
 * que aparecem no app.
 */

if (! defined('ABSPATH')) {
    exit;
}

$img = get_template_directory_uri().'/assets/img/guias/';
$telas = [
    'tela-abertura.png' => 'Abertura do aplicativo Conexão Editora',
    'tela-livro.png' => 'Página de um livro no aplicativo, com os botões para ler e baixar',
    'tela-estante.png' => 'Minha estante, com a leitura em andamento e os livros comprados',
    'tela-leitura.png' => 'Página de um livro aberta para leitura',
];
$funcoes = [
    'Vá direto ao capítulo' => 'Abra o sumário durante a leitura e toque no capítulo que você procura.',
    'Marque páginas para rever' => 'Toque no marcador para guardar a página e volte a ela quando quiser em “Marcadores”.',
    'Ajuste a tela' => 'Escolha o tema claro ou escuro, ajuste a orientação da tela e decida se prefere ver uma ou duas páginas por vez.',
];
$duvidas = [
    'Meu e-book não apareceu. O que faço?' => 'Confira se o pagamento foi confirmado e se você entrou com a conta usada na compra. Se o livro ainda não aparecer, acesse “Ajuda e suporte” em “Minha conta”.',
    'Como leio um livro sem internet?' => 'Enquanto estiver conectado, abra o livro na estante e toque em “Baixar para ler offline”. Depois disso, ele abre no aplicativo mesmo sem conexão.',
    'Como desconecto um aparelho?' => 'Em “Minha conta”, vá até “Aparelhos conectados” e toque em “Desconectar” ao lado do aparelho que você não usa mais.',
    'Onde encontro o e-book?' => 'Os livros digitais comprados na Conexão Editora ficam em “Minha estante”, na tela inicial do aplicativo. No site, eles ficam na biblioteca da sua conta.',
];

get_header();
?>
<div class="container pagina pagina--guia pagina--aplicativo">
    <?php conexao_trilha_ajuda('Aplicativo de leitura'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Seus livros da <strong>Conexão</strong><br> sempre à mão</h1>
            <p>Reúna seus e-books na estante, retome a leitura de onde parou e baixe livros para ler mesmo sem internet.</p>
            <?php conexao_selos_app('branco', true); ?>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url($img.'aplicativo.png'); ?>" alt="" width="514" height="342">
    </section>

    <section class="direitos">
        <?php conexao_secao_titulo('Da compra à primeira leitura'); ?>
        <p class="direitos__intro">Acesse sua conta, encontre seus livros e comece a ler em poucos passos, onde e quando quiser, mesmo sem conexão com a internet.</p>

        <?php get_template_part('template-parts/trio', null, ['itens' => [
            ['titulo' => 'Acesse sua conta', 'texto' => 'Entre no aplicativo com a mesma conta que usou para comprar o e-book na Conexão Editora.'],
            ['titulo' => 'Encontre seu livro', 'texto' => 'Abra “Minha estante” e busque pelo título. Toque na capa para ver os detalhes da obra.'],
            ['titulo' => 'Comece a ler', 'texto' => 'Toque em “Ler livro”. Para ler sem internet, escolha “Baixar para ler offline” enquanto estiver conectado.'],
        ]]); ?>
    </section>
</div>

<section class="guia-faixa guia-faixa--azul">
    <div class="container app-telas">
        <ul class="app-telas__lista">
            <?php foreach ($telas as $arquivo => $descricao) : ?>
                <li><img src="<?php echo esc_url($img.$arquivo); ?>" alt="<?php echo esc_attr($descricao); ?>" width="193" height="438" loading="lazy"></li>
            <?php endforeach; ?>
        </ul>

        <div class="app-telas__funcoes">
            <?php conexao_secao_titulo('Funcionalidades'); ?>
            <?php foreach ($funcoes as $titulo => $texto) : ?>
                <div class="app-telas__funcao">
                    <h3><?php echo esc_html($titulo); ?></h3>
                    <p><?php echo esc_html($texto); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="container direitos guia-duvidas">
    <?php conexao_secao_titulo('Dúvidas sobre o app'); ?>

    <div class="faq">
        <?php $n = 0; foreach ($duvidas as $pergunta => $resposta) : $n++; ?>
            <details class="faq__item"<?php echo $n === 1 ? ' open' : ''; ?>>
                <summary class="faq__pergunta">
                    <span class="faq__numero"><?php echo esc_html((string) $n); ?>.</span>
                    <span class="faq__texto"><?php echo esc_html($pergunta); ?></span>
                    <?php conexao_the_icon('seta-baixo', 20); ?>
                </summary>

                <div class="faq__resposta">
                    <p><?php echo esc_html($resposta); ?></p>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
</section>
<?php
get_footer();
