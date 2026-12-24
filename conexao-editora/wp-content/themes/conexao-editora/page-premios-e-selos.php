<?php
/**
 * Prêmios e selos: o Jabuti Acadêmico 2026 de "Do Achado ao Laudo", com a
 * foto da premiação, o texto, o livro e a entrega das estatuetas.
 */

if (! defined('ABSPATH')) {
    exit;
}

$img = get_template_directory_uri().'/assets/img/premios/';
$livro = get_page_by_path('do-achado-ao-laudo', OBJECT, 'product');
$livro_url = $livro && $livro->post_status === 'publish' ? get_permalink($livro) : '';

get_header();
?>
<div class="container pagina pagina--premio">
    <div class="premio">
        <?php conexao_trilha('Prêmios e Selos', [['url' => home_url('/a-editora/'), 'texto' => 'A Editora']]); ?>

        <header class="premio__topo">
            <h1>Livro da Conexão Editora vence o Jabuti Acadêmico 2026 na categoria Medicina</h1>
            <ul class="premio__etiquetas">
                <li>1º lugar</li>
                <li>Categoria Medicina</li>
                <li>Eixo Ciência e Cultura</li>
            </ul>
        </header>

        <figure class="premio__foto">
            <img src="<?php echo esc_url($img.'jabuti-romario-ana-luiza.jpg'); ?>" alt="Romario Torres e Ana Luiza Santos Marques com as estatuetas do Jabuti Acadêmico" width="1323" height="963" fetchpriority="high">
            <figcaption>Romario Torres, CEO da Conexão Editora, e Ana Luiza Santos Marques, organizadora da obra, com as estatuetas do Jabuti Acadêmico 2026. Foto: CBL.</figcaption>
        </figure>

        <section class="premio__premiacao">
            <?php conexao_secao_titulo('A premiação'); ?>

            <div class="premio__texto">
                <p>O livro <em>Do Achado ao Laudo: Estratégias de Diagnóstico por Imagem em Endometriose</em> conquistou o primeiro lugar na categoria Medicina do Prêmio Jabuti Acadêmico 2026, concedido pela Câmara Brasileira do Livro.<br> Publicada em Goiás pela Conexão Editora, a obra é uma realização da Sociedade Brasileira de Ultrassonografia (SBUS).</p>
                <p>Ana Luiza Santos Marques, Pedro Pires Ferreira Neto, Rui Gilberto Ferreira e Waldemar Naves do Amaral reuniram experiências de diferentes centros brasileiros para responder a uma questão prática. Como organizar os achados de imagem da endometriose e comunicá-los em um laudo?</p>
                <p>O livro aproxima anatomia, protocolos de exame e correlação cirúrgica para apoiar a formação de especialistas.</p>
                <p>Para a Conexão, o prêmio reconhece o trabalho de uma editora goiana que reuniu autores e instituições de várias regiões do Brasil em uma publicação de alcance nacional.</p>
            </div>
        </section>
    </div>
</div>

<section class="premio-livro" aria-labelledby="premio-livro-titulo">
    <div class="container">
        <div class="premio premio-livro__grade">
            <div class="premio-livro__capa">
                <img src="<?php echo esc_url($img.'capa-do-achado-ao-laudo.png'); ?>" alt="Capa do livro Do Achado ao Laudo" width="304" height="418" loading="lazy">
            </div>

            <div class="premio-livro__texto">
                <h2 id="premio-livro-titulo">Do Achado ao Laudo</h2>
                <p class="premio-livro__subtitulo">Estratégias de Diagnóstico por Imagem em Endometriose</p>
                <p class="premio-livro__credito">Conexão Editora · Sociedade Brasileira de Ultrassonografia</p>

                <?php if ($livro_url) : ?>
                    <a class="btn btn--escuro" href="<?php echo esc_url($livro_url); ?>">Conhecer o livro</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="container premio-entrega">
    <div class="premio">
        <?php conexao_secao_titulo('A entrega das estatuetas'); ?>

        <div class="premio-entrega__fotos">
            <figure class="premio__foto">
                <img src="<?php echo esc_url($img.'jabuti-entrega.jpg'); ?>" alt="Entrega do prêmio no palco, com a capa do livro no telão" width="629" height="419" loading="lazy">
                <figcaption>Romario Torres e Ana Luiza Santos Marques durante a entrega das estatuetas. Foto: CBL.</figcaption>
            </figure>
            <figure class="premio__foto">
                <img src="<?php echo esc_url($img.'jabuti-romario.jpg'); ?>" alt="Romario Torres segurando a estatueta do Jabuti Acadêmico" width="629" height="419" loading="lazy">
                <figcaption>Romario Torres com a estatueta conquistada por <em>Do Achado ao Laudo</em>. Foto: CBL.</figcaption>
            </figure>
        </div>
    </div>
</section>
<?php
get_footer();
