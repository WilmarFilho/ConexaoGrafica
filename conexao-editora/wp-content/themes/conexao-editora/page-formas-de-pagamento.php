<?php
/**
 * Formas de pagamento: Pix, boleto e cartão, com os prazos e as condições de
 * cada um, e as dúvidas do mesmo tema da Central de Ajuda. Validade do Pix,
 * vencimento do boleto, bandeiras e parcelas saem da configuração da loja.
 */

if (! defined('ABSPATH')) {
    exit;
}

$selos = get_template_directory_uri().'/assets/img/selos/';
$regra = preg_replace(['/de (\d+) a (\d+) vezes/', '/(\d+) vezes/'], ['de $1x a $2x', '$1x'], conexao_regra_parcelas());
$pix = conexao_pix_validade();
$boleto = conexao_boleto_prazo();
$bandeiras = conexao_cartao_bandeiras();
$minimo = 'R$ '.number_format(CONEXAO_CARTAO_MINIMO, 2, ',', '.');

$formas = [
    ['pix', 'Pix', 'QR Code ou Copia e Cola', 'Ao finalizar o pedido, abra o aplicativo do seu banco e leia o QR Code ou cole o código Pix.'],
    ['boleto', 'Boleto', 'Boleto bancário', 'Pague pelo aplicativo do banco, no internet banking ou em uma agência, até a data de vencimento.'],
    ['cartao', 'Cartão', 'Cartão de crédito', ($bandeiras ? 'Aceitamos '.$bandeiras.'. ' : '').($regra ? 'Parcele '.$regra.'.' : 'As opções de parcelamento aparecem no pagamento.')],
];

$condicoes = [
    'Pix' => [
        'Prazo para pagar' => $pix ? $pix.' após finalizar o pedido' : 'O indicado no pedido',
        'Confirmação' => 'Após o retorno do banco',
        'Parcelamento' => 'À vista',
        'Valor do pedido' => 'Sem mínimo',
    ],
    'Boleto' => [
        'Prazo para pagar' => $boleto ? $boleto.', até a data indicada no boleto' : 'Até a data indicada no boleto',
        'Confirmação' => 'Após a compensação, em dias úteis',
        'Parcelamento' => 'À vista',
        'Valor do pedido' => 'Sem mínimo',
    ],
    'Cartão de crédito' => [
        'Prazo para pagar' => 'Na finalização da compra',
        'Confirmação' => 'Após a aprovação da cobrança',
        'Parcelamento' => $regra ? ucfirst(preg_replace('/^em /', '', $regra)) : 'Opções no pagamento',
        'Valor do pedido' => 'A partir de '.$minimo,
    ],
];

$duvidas = [];

foreach (conexao_ajuda_topicos() as $topico) {
    if (($topico['slug'] ?? '') === 'pagamento') {
        $duvidas = array_values(array_filter($topico['perguntas'], static fn ($item): bool => is_array($item) && ! empty($item['resposta'])));
    }
}

get_header();
?>
<div class="container pagina pagina--guia">
    <?php conexao_trilha_ajuda('Formas de pagamento'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Escolha a melhor<br> <strong>forma de pagamento</strong></h1>
            <p>Pague com Pix, boleto bancário ou cartão de crédito. Veja como cada opção funciona e quando o seu pedido é confirmado.</p>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/guias/pagamento.svg'); ?>" alt="" width="480" height="320">
    </section>

    <section class="direitos">
        <?php conexao_secao_titulo('Como você pode pagar'); ?>
        <p class="direitos__intro">Você escolhe a forma de pagamento na última etapa da compra, depois de conferir os itens, o frete e o valor total.</p>

        <ul class="trio trio--pagamento">
            <?php foreach ($formas as [$icone, $nome, $titulo, $texto]) : ?>
                <li class="trio__cartao">
                    <span class="trio__rotulo"><img src="<?php echo esc_url($selos.$icone.'.png'); ?>" alt="" height="33"> <?php echo esc_html($nome); ?></span>
                    <strong><?php echo esc_html($titulo); ?></strong>
                    <span class="trio__texto"><?php echo esc_html($texto); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<section class="guia-faixa">
    <div class="container condicoes">
        <h2>Prazos e <strong>condições</strong></h2>

        <table class="condicoes__tabela">
            <thead>
                <tr>
                    <th scope="col">Forma</th>
                    <?php foreach (array_keys(reset($condicoes)) as $coluna) : ?>
                        <th scope="col"><?php echo esc_html($coluna); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($condicoes as $nome => $linha) : ?>
                    <tr>
                        <th scope="row"><?php echo esc_html($nome); ?></th>
                        <?php foreach ($linha as $coluna => $valor) : ?>
                            <td data-coluna="<?php echo esc_attr($coluna); ?>"><?php echo esc_html($valor); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="container pagina pagina--guia">
    <section class="direitos">
        <?php conexao_secao_titulo('Depois do pagamento'); ?>

        <div class="condicoes__notas">
            <div class="guia-nota">
                <strong>Quando o pedido é liberado</strong>
                <p>Confirmado o pagamento, o e-book aparece em <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Minha conta</a> e o livro impresso segue para preparação. Veja as etapas em <a href="<?php echo esc_url(home_url('/entrega-e-prazos/')); ?>">Entrega e prazos</a>.</p>
            </div>

            <div class="guia-nota">
                <strong>Pagou e o pedido continua pendente?</strong>
                <p>Confira o status em <a href="<?php echo esc_url(home_url('/acompanhe-seu-pedido/')); ?>">Acompanhe seu pedido</a>. Se ele não mudar, <a href="<?php echo esc_url(home_url('/contato/')); ?>">fale com a editora</a> e informe o número do pedido.</p>
            </div>
        </div>
    </section>

    <?php if ($duvidas) : ?>
        <section class="direitos guia-duvidas guia-duvidas--junta">
            <?php conexao_secao_titulo('Dúvidas sobre pagamento'); ?>

            <div class="faq">
                <?php foreach ($duvidas as $i => $item) : ?>
                    <details class="faq__item"<?php echo $i === 0 ? ' open' : ''; ?>>
                        <summary class="faq__pergunta">
                            <span class="faq__numero"><?php echo esc_html((string) ($i + 1)); ?>.</span>
                            <span class="faq__texto"><?php echo esc_html($item['pergunta']); ?></span>
                            <?php conexao_the_icon('seta-baixo', 20); ?>
                        </summary>

                        <div class="faq__resposta">
                            <p><?php echo wp_kses_post(conexao_ajuda_resposta($item['resposta'])); ?></p>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php
get_footer();
