<?php
/**
 * Quem somos: banner, a apresentação da editora, as quatro áreas do catálogo,
 * como um original vira livro e o convite para a página da missão.
 */

if (! defined('ABSPATH')) {
    exit;
}

$loja = class_exists('WooCommerce') ? wc_get_page_permalink('shop') : home_url('/loja/');

$areas = [
    ['titulo' => 'Saúde', 'texto' => 'Para estudar um exame de imagem ou consultar uma técnica, explore os livros de ultrassonografia e oftalmologia.'],
    ['titulo' => 'Educação', 'texto' => 'Conheça obras que aproximam a pesquisa em educação das experiências de quem ensina e aprende.'],
    ['titulo' => 'Direito', 'texto' => 'Encontre leituras para estudar questões jurídicas e entender como elas se relacionam com a vida em sociedade.'],
    ['titulo' => 'Humanidades', 'texto' => 'Descubra a história dos municípios goianos por meio de relatos, documentos e memórias de seus moradores.'],
];

$etapas = [
    ['titulo' => 'Leitura e organização', 'texto' => 'Um autor pode trazer anos de pesquisa. Um organizador pode reunir capítulos de vários especialistas. Nos dois casos, a primeira tarefa é encontrar o fio que liga os textos.'],
    ['titulo' => 'Revisão e projeto gráfico', 'texto' => 'A revisão esclarece passagens e uniformiza termos. O projeto gráfico aproxima imagens e legendas dos trechos que elas ajudam a explicar.'],
    ['titulo' => 'Edição e distribuição', 'texto' => 'O formato muda a experiência de leitura. No impresso, importa o que o leitor vê ao abrir duas páginas. No digital, importa também como ele encontra um capítulo e volta a ele.'],
];

get_header();
?>
<div class="container pagina pagina--inst pagina--quem">
    <?php conexao_trilha('Quem somos', [['url' => home_url('/a-editora/'), 'texto' => 'A Editora']]); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <p class="faixa-hero__olho">Quem somos</p>
            <h1>Livros feitos em <strong>Goiás,</strong> com autores de diferentes regiões do <strong>Brasil.</strong></h1>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/quem-somos/hero.png'); ?>" alt="" width="444" height="295">
    </section>

    <section class="inst-texto" aria-label="Sobre a editora">
        <p>A Conexão Editora, sediada em Goiás, publica livros que nascem da pesquisa, da experiência profissional e da memória de pessoas e instituições. Nosso catálogo reúne obras de saúde, educação, direito e humanidades. Nele, um especialista encontra material para sua prática e um leitor pode descobrir a história da cidade onde vive.</p>
        <p>Trabalhamos ao lado de autores e organizadores desde a leitura do original. A revisão dá clareza ao texto. O projeto gráfico organiza a leitura. A preparação das edições impressa e digital respeita as necessidades de cada obra e de quem vai usá-la. Esse cuidado acompanha o livro até sua publicação e distribuição.</p>
    </section>

    <div class="inst-botoes">
        <a class="btn btn--azul inst-botao" href="<?php echo esc_url($loja); ?>">Conhecer o catálogo <span aria-hidden="true">→</span></a>
        <a class="btn inst-botao inst-botao--vazado" href="<?php echo esc_url(home_url('/publique-conosco/')); ?>">Publicar com a Conexão <span aria-hidden="true">→</span></a>
    </div>
</div>

<section class="inst-faixa">
    <div class="container">
        <p class="inst-olho">Nosso catálogo</p>
        <h2 class="inst-titulo">Quatro áreas para explorar</h2>

        <ol class="inst-faixa__grade inst-faixa__grade--quatro">
            <?php foreach ($areas as $i => $item) : ?>
                <li class="inst-faixa__cartao">
                    <span class="inst-faixa__numero" aria-hidden="true"><?php echo esc_html(sprintf('%02d', $i + 1)); ?></span>
                    <h3><?php echo esc_html($item['titulo']); ?></h3>
                    <p><?php echo esc_html($item['texto']); ?></p>
                </li>
            <?php endforeach; ?>
        </ol>

        <div class="inst-botoes">
            <a class="btn inst-botao inst-botao--vazado" href="<?php echo esc_url(home_url('/colecoes-e-series/')); ?>">Explorar coleções e séries <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="container inst-leitura">
    <div class="inst-leitura__abre">
        <p class="inst-olho">Trabalho editorial</p>
        <h2 class="inst-titulo">Como um original vira livro</h2>
        <p>Cada projeto começa com a leitura do material que o autor ou organizador reuniu. A partir daí, algumas escolhas dão forma à obra.</p>
    </div>

    <div class="inst-leitura__lista">
        <?php foreach ($etapas as $item) : ?>
            <div class="inst-leitura__item">
                <h3><?php echo esc_html($item['titulo']); ?></h3>
                <p><?php echo esc_html($item['texto']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="inst-convite">
    <div class="container inst-convite__grade">
        <div>
            <p class="inst-olho">Nossa missão</p>
            <h2 class="inst-titulo">Para quem fazemos livros?</h2>
            <p class="inst-convite__nota">Conheça a pergunta que orienta nosso trabalho com autores e organizadores.</p>
        </div>

        <a class="btn btn--azul" href="<?php echo esc_url(home_url('/nossa-missao/')); ?>">Conhecer nossa missão <span aria-hidden="true">→</span></a>
    </div>
</section>
<?php
get_footer();
