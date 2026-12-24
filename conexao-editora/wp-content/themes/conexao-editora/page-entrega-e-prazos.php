<?php
/**
 * Entrega e prazos: cotação por CEP, consulta do pedido, as etapas até a
 * entrega e o que muda no e-book.
 */

if (! defined('ABSPATH')) {
    exit;
}

$exemplo = conexao_livro_exemplo();
$acompanhar = get_page_by_path('acompanhe-seu-pedido');
$url_acompanhar = $acompanhar ? get_permalink($acompanhar) : home_url('/acompanhe-seu-pedido/');
$marca = get_template_directory_uri().'/assets/img/logo.png';

get_header();
?>
<div class="container pagina pagina--guia">
    <?php conexao_trilha_ajuda('Entregas e prazos'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Quando meu livro<br> será <strong>enviado</strong>?</h1>
            <p>Entregamos impressos em todo o Brasil. O preparo leva um dia após a confirmação do pagamento.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/guias/entrega.png'); ?>" alt="" width="517" height="345">
    </section>
</div>

<section class="guia-faixa">
    <div class="container consultas">
        <div class="consultas__bloco">
            <h2>Veja valor e previsão para<br> seu <strong>CEP</strong></h2>
            <p>Modalidade, peso, dimensões e região definem a cotação apresentada antes do pagamento.</p>

            <?php if ($exemplo) : ?>
                <div class="consultas__cep" data-frete data-produto="<?php echo esc_attr($exemplo->get_id()); ?>"
                     data-nonce="<?php echo esc_attr(wp_create_nonce('conexao_frete')); ?>">
                    <div class="consultas__linha">
                        <label class="tela-leitor" for="frete-cep">CEP</label>
                        <input class="campo__entrada" type="text" id="frete-cep" inputmode="numeric" placeholder="CEP" maxlength="9" autocomplete="postal-code" data-frete-cep>
                        <button class="btn btn--azul" type="button" data-frete-calcular>Calcular frete</button>
                    </div>

                    <div class="frete__resposta" data-frete-resposta role="status"></div>
                    <p class="consultas__nota">Cotação para um exemplar de “<?php echo esc_html(conexao_titulo_curto($exemplo)); ?>”. O valor do seu pedido aparece no carrinho.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="consultas__bloco">
            <h2>Consulte o seu <strong>pedido</strong></h2>
            <p>Depois da postagem, o código de rastreio chega por e-mail e aparece no acompanhamento.</p>

            <form class="consultas__pedido" method="post" action="<?php echo esc_url($url_acompanhar.'#acompanhar'); ?>">
                <?php wp_nonce_field('conexao_acompanhar', 'conexao_acompanhar_nonce'); ?>

                <label class="tela-leitor" for="entrega-pedido">Número do pedido</label>
                <input class="campo__entrada" type="text" id="entrega-pedido" name="pedido" placeholder="Número do pedido" required inputmode="numeric">

                <label class="tela-leitor" for="entrega-email">E-mail da compra</label>
                <input class="campo__entrada" type="email" id="entrega-email" name="email" placeholder="E-mail" required autocomplete="email">

                <button class="btn btn--azul" type="submit">Acompanhar meu pedido</button>
            </form>
        </div>
    </div>
</section>

<div class="container pagina pagina--guia">
    <section class="guia-secao">
        <?php conexao_secao_titulo('Da aprovação à entrega'); ?>
        <p class="guia-intro">A preparação e o tempo de transporte são etapas diferentes da previsão.</p>

        <?php get_template_part('template-parts/trio', null, ['classe' => 'trio--quatro trio--baixo', 'itens' => [
            ['titulo' => 'Pagamento confirmado', 'texto' => 'A compra foi aprovada.'],
            ['titulo' => 'Preparação', 'texto' => 'Um dia para separar o pedido.'],
            ['titulo' => 'Postagem', 'texto' => 'Código de rastreio enviado.'],
            ['titulo' => 'Entrega', 'texto' => 'Acompanhe tentativas ou retirada.'],
        ]]); ?>
    </section>

    <section class="guia-secao">
        <?php conexao_secao_titulo('E se eu comprei um e-book?'); ?>
        <p class="guia-intro guia-intro--curta">O acesso digital segue o vendedor e não exige CEP nem frete.</p>

        <div class="guia-dupla">
            <?php foreach (['Minha conta' => 'Biblioteca disponível após a confirmação do pagamento.', 'Digital + Impresso' => 'Leia o e-book no app e acompanhe o envio do físico.'] as $titulo => $texto) : ?>
                <div class="trio__cartao">
                    <img src="<?php echo esc_url($marca); ?>" alt="" width="138" height="37" loading="lazy">
                    <strong><?php echo esc_html($titulo); ?></strong>
                    <span class="trio__texto"><?php echo esc_html($texto); ?></span>
                </div>
            <?php endforeach; ?>

            <div class="guia-nota">
                <strong>Se a previsão passou</strong>
                <p>Consulte o rastreio e <a href="<?php echo esc_url(home_url('/contato/')); ?>">fale com a editora</a> informando o número do pedido.</p>
            </div>
        </div>
    </section>
</div>
<?php
get_footer();
