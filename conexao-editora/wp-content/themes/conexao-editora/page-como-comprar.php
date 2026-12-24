<?php
/**
 * Como comprar: os quatro passos, a compra na Conexão ou em lojas parceiras
 * (com um livro da loja de exemplo) e as formas de pagamento.
 */

if (! defined('ABSPATH')) {
    exit;
}

$exemplo = conexao_livro_exemplo();
$regra = preg_replace(['/de (\d+) a (\d+) vezes/', '/(\d+) vezes/'], ['de $1x a $2x', '$1x'], conexao_regra_parcelas());
$selos = get_template_directory_uri().'/assets/img/selos/';
$pagamentos = [
    ['pix', 'Pix', 'Código e QR Code', 'Pague pelo QR Code ou utilize o Pix Copia e Cola dentro do prazo indicado no pedido.'],
    ['boleto', 'Boleto', 'Boleto bancário', 'Realize o pagamento até a data de vencimento. A compensação bancária ocorre em dias úteis.'],
    ['cartao', 'Cartão', 'Parcelamento', ($regra ? 'Parcele '.$regra.'.' : 'As opções de parcelamento aparecem no pagamento.').' Confira o valor das parcelas e o total antes de finalizar a compra.'],
];

get_header();
?>
<div class="container pagina pagina--guia">
    <?php conexao_trilha_ajuda('Como Comprar'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Como comprar na<br> <strong>Conexão Editora</strong></h1>
            <p>Encontre a obra que procura, escolha o formato ideal e saiba como concluir sua compra de forma simples e segura.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/guias/comprar.png'); ?>" alt="" width="441" height="294">
    </section>

    <section class="guia-secao">
        <?php conexao_secao_titulo('Do catálogo à leitura'); ?>
        <p class="guia-intro">Escolha entre livro impresso, e-book ou a combinação dos dois formatos, conforme a disponibilidade de cada obra.</p>

        <?php get_template_part('template-parts/trio', null, ['classe' => 'trio--quatro', 'itens' => [
            ['titulo' => 'Encontre o livro', 'texto' => 'Busque pelo título, autor ou ISBN e confira os detalhes da edição.'],
            ['titulo' => 'Escolha o formato', 'texto' => 'Compare os formatos disponíveis e selecione a opção que preferir.'],
            ['titulo' => 'Revise e pague', 'texto' => 'Confira os itens, o frete, as condições de pagamento e o valor total.'],
            ['titulo' => 'Acompanhe ou leia', 'texto' => 'Acompanhe a entrega do seu pedido ou acesse o e-book após a confirmação do pagamento.'],
        ]]); ?>
    </section>
</div>

<section class="guia-faixa">
    <div class="container parceiras">
        <div class="parceiras__texto">
            <h2>Compre na <strong>Conexão</strong> ou<br> em <strong>lojas parceiras</strong></h2>
            <p>Na página de cada livro, você encontra a identificação do vendedor próximo ao botão de compra. Caso escolha uma oferta de um parceiro, informaremos para qual site você será direcionado antes de continuar.</p>
        </div>

        <?php if ($exemplo) : ?>
            <div class="parceiras__livro">
                <?php echo $exemplo->get_image('woocommerce_single', ['class' => 'parceiras__capa', 'alt' => '', 'loading' => 'lazy']); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                <div>
                    <h3><?php echo esc_html(conexao_titulo_curto($exemplo)); ?></h3>
                    <p class="parceiras__formato">Formato: Impresso</p>
                    <p class="parceiras__preco"><?php echo wp_kses_post(conexao_preco_impresso($exemplo)); ?></p>
                    <p class="parceiras__vendedor">Vendido por Conexão Editora</p>
                    <a class="btn btn--escuro" href="<?php echo esc_url($exemplo->get_permalink()); ?>">Comprar agora</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="container pagina pagina--guia">
    <section class="direitos">
        <?php conexao_secao_titulo('Formas de pagamento'); ?>
        <p class="direitos__intro">Na loja da Conexão Editora, você pode pagar com Pix, boleto bancário ou cartão de crédito.<br class="so-computador"> Confira as condições disponíveis ao finalizar sua compra.</p>

        <ul class="trio trio--pagamento">
            <?php foreach ($pagamentos as [$icone, $nome, $titulo, $texto]) : ?>
                <li class="trio__cartao">
                    <span class="trio__rotulo"><img src="<?php echo esc_url($selos.$icone.'.png'); ?>" alt="" height="33"> <?php echo esc_html($nome); ?></span>
                    <strong><?php echo esc_html($titulo); ?></strong>
                    <span class="trio__texto"><?php echo esc_html($texto); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="guia-nota guia-nota--recuada">
            <strong>Após a confirmação do pagamento</strong>
            <p>Os e-books adquiridos diretamente na Conexão Editora ficam disponíveis em <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Minha Conta</a>. Para compras realizadas na Amazon, acesse a biblioteca Kindle da conta utilizada na compra.</p>
        </div>
    </section>
</div>
<?php
get_footer();
