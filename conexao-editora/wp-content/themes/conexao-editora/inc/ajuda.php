<?php
/**
 * Central de ajuda: seis temas, cada um com suas perguntas e respostas.
 * Alimentam os atalhos do topo, a sanfona e a busca da própria página.
 * O filtro conexao_ajuda_topicos permite trocar os textos sem editar o tema.
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * @return array<int, array{slug: string, titulo: string, atalho: string, resumo: string, perguntas: array<int, array{pergunta: string, resposta: string}>}>
 */
function conexao_ajuda_topicos(): array
{
    $topicos = [
        [
            'slug' => 'central',
            'titulo' => 'Central de ajuda',
            'atalho' => 'Central de ajuda',
            'resumo' => 'Encontre respostas para as dúvidas mais comuns.',
            'perguntas' => [
                [
                    'pergunta' => 'Como faço uma compra?',
                    'resposta' => 'Abra a página do livro, escolha o formato e confira o preço. Em “Comprar agora”, você segue para o pagamento na Conexão ou para o parceiro indicado. Antes de finalizar, confira título, formato e valor total.',
                ],
                [
                    'pergunta' => 'Como acompanho meu pedido?',
                    'resposta' => 'Em Acompanhe seu pedido, informe o número do pedido e o e-mail usado na compra. Se concluiu a compra na Amazon ou na SBUS, consulte o pedido no respectivo site.',
                ],
                [
                    'pergunta' => 'Posso trocar um produto?',
                    'resposta' => 'Sim. Para uma compra feita na Conexão, abra Trocas e devoluções e envie o formulário. Se o livro veio com defeito ou você recebeu outro título, indique o que aconteceu. Para desistência de compra online, escolha essa opção e envie a solicitação. Você receberá um protocolo.',
                ],
                [
                    'pergunta' => 'Como entro em contato?',
                    'resposta' => 'Escreva para contato@conexaoeditora.com.br, chame no WhatsApp (62) 99412-8344 ou use o formulário em Contato. Atendemos de segunda a sexta, das 8h às 18h.',
                ],
            ],
        ],
        [
            'slug' => 'comprar',
            'titulo' => 'Como comprar',
            'atalho' => 'Como Comprar',
            'resumo' => 'Confira o passo a passo para encontrar seu livro, finalizar seu pedido e receber sua compra.',
            'perguntas' => [
                [
                    'pergunta' => 'Como encontro um livro no site?',
                    'resposta' => 'Digite o título, autor ou ISBN na busca do topo. Você também pode explorar o catálogo por categoria, coleção ou formato. Se houver mais de uma edição, confira o ISBN na ficha.',
                ],
                [
                    'pergunta' => 'Preciso criar uma conta para comprar?',
                    'resposta' => 'Na loja da Conexão, você pode começar a compra antes de entrar na conta. Ao chegar ao pagamento, acesse uma conta existente ou siga os campos de cadastro. O procedimento é o mesmo para impresso, e-book e combo.',
                ],
                [
                    'pergunta' => 'Como finalizo meu pedido?',
                    'resposta' => 'Abra o carrinho, confira os itens e escolha “Ir para o pagamento”. Revise os dados e, quando houver envio, o endereço. Selecione o meio de pagamento e confira o resumo antes de clicar em “Finalizar pedido”.',
                ],
                [
                    'pergunta' => 'Posso comprar vários exemplares do mesmo título?',
                    'resposta' => 'Sim. Cada pedido pode incluir até cinco exemplares físicos ao todo. Para mais unidades ou licenças digitais para grupos, fale com Vendas Corporativas e informe os títulos e as quantidades desejadas.',
                ],
            ],
        ],
        [
            'slug' => 'pagamento',
            'titulo' => 'Formas de pagamento',
            'atalho' => 'Formas de Pgto',
            'resumo' => 'Aceitamos diferentes formas de pagamento para facilitar sua experiência.',
            'perguntas' => [
                [
                    'pergunta' => 'Quais formas de pagamento são aceitas?',
                    'resposta' => 'Você pode pagar com Pix, boleto ou cartão de crédito na loja da Conexão. Se finalizar em um parceiro, consulte as opções oferecidas no site dele.',
                ],
                [
                    'pergunta' => 'Posso parcelar a compra?',
                    // a frase sai do que a Pagar.me oferece de fato, não de um número fixo
                    'resposta' => conexao_ajuda_parcelas(),
                ],
                [
                    'pergunta' => 'Quando o pagamento é confirmado?',
                    'resposta' => 'No Pix, aguardamos o retorno do sistema após o pagamento. No cartão, o pedido é confirmado após a aprovação da cobrança. O boleto depende da compensação bancária em dias úteis. A validade do Pix e a data de vencimento do boleto são as exibidas no seu pedido. Se você já pagou e o status continua pendente, entre em contato com o número do pedido.',
                ],
                [
                    'pergunta' => 'Recebo nota fiscal?',
                    'resposta' => 'Sim. Na compra de um livro impresso, a nota fiscal acompanha o produto. Para solicitar uma segunda via ou consultar a nota de uma compra digital, escreva para contato@conexaoeditora.com.br e informe o número do pedido.',
                ],
            ],
        ],
        [
            'slug' => 'entrega',
            'titulo' => 'Entrega e prazos',
            'atalho' => 'Entrega e Prazos',
            'resumo' => 'Após a confirmação do pagamento, seu pedido será preparado e enviado.',
            'perguntas' => [
                [
                    'pergunta' => 'Qual é o prazo de entrega?',
                    'resposta' => 'O preparo do pedido leva 1 dia após a confirmação do pagamento. Para ver a previsão para a sua região, informe o CEP na compra e confira a modalidade de envio escolhida.',
                ],
                [
                    'pergunta' => 'Como o frete é calculado?',
                    'resposta' => 'O cálculo considera a modalidade de envio, o peso, as dimensões da encomenda e a região de destino. Informe seu CEP para conferir o valor aplicável antes de pagar.',
                ],
                [
                    'pergunta' => 'Vocês entregam em todo o Brasil?',
                    'resposta' => 'Sim. Enviamos livros impressos para todo o Brasil. Informe seu CEP para consultar o valor e a previsão de entrega. Se o site não conseguir mostrar a cotação, fale com o atendimento.',
                ],
                [
                    'pergunta' => 'E se eu não estiver em casa na entrega?',
                    'resposta' => 'Consulte o rastreamento dos Correios. Conforme o serviço contratado e o registro da entrega, haverá orientação sobre nova tentativa ou retirada em unidade. Quando houver retirada, confira a unidade e o prazo informado. Se o prazo de guarda terminar sem retirada, o objeto entra em devolução ao remetente.',
                ],
            ],
        ],
        [
            'slug' => 'trocas',
            'titulo' => 'Trocas e devoluções',
            'atalho' => 'Trocas e Devoluções',
            'resumo' => 'Caso precise solicitar uma troca ou devolução, nossa equipe está pronta para orientar você.',
            'perguntas' => [
                [
                    'pergunta' => 'Qual é o prazo para pedir troca ou devolução?',
                    'resposta' => 'Para desistir da compra online de um impresso, comunique a decisão em até 7 dias corridos do recebimento. Para vício aparente em livro impresso, o prazo legal para reclamar é de 90 dias a partir da entrega. Se o vício for oculto, o prazo começa quando ele se torna evidente. Para conteúdo digital ou livro enviado por engano, veja as orientações em Trocas e devoluções.',
                ],
                [
                    'pergunta' => 'O que fazer se o livro chegou com defeito?',
                    'resposta' => 'Use o formulário em Trocas e devoluções. Informe o pedido, o título e o problema. Se puder, inclua uma foto para ajudar na identificação. Guarde o protocolo e aguarde as instruções para o seu caso.',
                ],
                [
                    'pergunta' => 'Quem paga o frete da devolução?',
                    'resposta' => 'A Conexão Editora assume o frete de devolução das compras feitas nesta loja. Abra a solicitação para receber as instruções de postagem ou coleta.',
                ],
                [
                    'pergunta' => 'Como recebo o reembolso?',
                    'resposta' => 'No arrependimento integral, os valores pagos, inclusive o frete de envio, devem ser devolvidos de imediato. Comunicamos a desistência imediatamente ao meio de pagamento. No cartão, a visualização do estorno depende da fatura do emissor. No Pix, a devolução retorna à conta de origem. No boleto, o atendimento orienta a restituição ao titular. Use o protocolo para acompanhar.',
                ],
            ],
        ],
        [
            'slug' => 'pedido',
            'titulo' => 'Acompanhe seu pedido',
            'atalho' => 'Acompanhe o Pedido',
            'resumo' => 'Após finalizar seu pedido, você poderá acompanhar as informações de envio e entrega.',
            'perguntas' => [
                [
                    'pergunta' => 'Onde vejo o status do meu pedido?',
                    'resposta' => 'Use Acompanhe seu pedido com o número do pedido e o e-mail da compra ou consulte seus pedidos em Minha conta. Para compras concluídas em um parceiro, consulte o respectivo site.',
                ],
                [
                    'pergunta' => 'Como recebo o código de rastreio?',
                    'resposta' => 'Depois da postagem, enviamos o código por e-mail e também o disponibilizamos em Acompanhe seu pedido. Se não encontrar a mensagem, confira a pasta de spam.',
                ],
                [
                    'pergunta' => 'Meu pedido está atrasado, e agora?',
                    'resposta' => 'Consulte a atualização mais recente do rastreio. Se a previsão de entrega passou, use a página Contato e informe o número do pedido para verificarmos o envio.',
                ],
                [
                    'pergunta' => 'Posso mudar o endereço de entrega?',
                    'resposta' => 'Após finalizar o pedido, o endereço de entrega não pode ser alterado. Confira o CEP, número e complemento antes de confirmar a compra. Se perceber um erro depois, entre em contato com o número do pedido para receber orientação.',
                ],
            ],
        ],
    ];

    /**
     * @param array<int, array{slug: string, titulo: string, atalho: string, resumo: string, perguntas: array<int, array{pergunta: string, resposta: string}>}> $topicos
     */
    return apply_filters('conexao_ajuda_topicos', $topicos);
}

/**
 * Regra do parcelamento, montada com as parcelas que a Pagar.me oferece de fato
 * no pagamento (WooCommerce › Pagamentos › Cartão de crédito). Mudou a
 * configuração lá, o texto acompanha: até N vezes sem juros, ou até X sem juros
 * e de X+1 a N com juros. Vazio quando não cabe numa frase só.
 */
function conexao_regra_parcelas(): string
{
    static $regra = null;

    if ($regra !== null) {
        return $regra;
    }

    // sem a Pagar.me, ou com parcelas definidas por bandeira
    $regra = '';

    if (! class_exists('\Woocommerce\Pagarme\Model\CardInstallments')) {
        return $regra;
    }

    try {
        // um valor alto, para a parcela mínima (se houver) não encurtar a lista
        $opcoes = (array) (new \Woocommerce\Pagarme\Model\CardInstallments())->getInstallmentsByType(1000.0);
    } catch (\Throwable $erro) {
        return $regra;
    }

    $vezes = array_filter(array_map(static fn ($opcao): int => (int) ($opcao['value'] ?? 0), $opcoes));
    $maximo = $vezes ? max($vezes) : 0;

    if ($maximo < 2) {
        return $regra;
    }

    // até onde vai sem juros: as primeiras opções marcadas "s/juros" pelo plugin
    $sem_juros = 0;

    foreach ($opcoes as $opcao) {
        if (strpos((string) ($opcao['extraText'] ?? ''), 's/juros') === false) {
            break;
        }

        $sem_juros = (int) $opcao['value'];
    }

    if ($sem_juros >= $maximo) {
        $regra = sprintf('em até %d vezes sem juros', $maximo);
    } elseif ($sem_juros < 2) {
        $regra = sprintf('em até %d vezes, com juros no parcelamento', $maximo);
    } elseif ($sem_juros + 1 === $maximo) {
        $regra = sprintf('em até %d vezes sem juros ou em %d vezes com juros', $sem_juros, $maximo);
    } else {
        $regra = sprintf('em até %d vezes sem juros ou de %d a %d vezes com juros', $sem_juros, $sem_juros + 1, $maximo);
    }

    return $regra;
}

/** Resposta da Central de Ajuda sobre o parcelamento. */
function conexao_ajuda_parcelas(): string
{
    $regra = conexao_regra_parcelas();
    $fim = ' Confira os valores das parcelas e o total antes de confirmar.';

    return $regra === ''
        ? 'Sim. No cartão de crédito, você pode parcelar a compra. As opções de parcelamento aparecem no pagamento.'.$fim
        : 'Sim. No cartão de crédito, você pode pagar '.$regra.'.'.$fim;
}

/** Texto pronto para comparar na busca: minúsculas, sem acento, espaços simples. */
function conexao_ajuda_normaliza(string $texto): string
{
    return trim((string) preg_replace('/\s+/u', ' ', remove_accents(mb_strtolower($texto))));
}

/**
 * A resposta com os nomes das páginas da loja virando link, na primeira vez em
 * que aparecem. Os textos ficam em texto puro; os destinos moram aqui.
 */
function conexao_ajuda_resposta(string $texto): string
{
    $destinos = [
        'Acompanhe seu pedido' => home_url('/acompanhe-seu-pedido/'),
        'Trocas e devoluções' => home_url('/trocas-e-devolucoes/'),
        'Vendas Corporativas' => home_url('/vendas-corporativas/'),
        'Minha conta' => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/minha-conta/'),
        'Contato' => home_url('/contato/'),
        'contato@conexaoeditora.com.br' => 'mailto:contato@conexaoeditora.com.br',
    ];

    $padrao = '/'.implode('|', array_map(static fn (string $nome): string => preg_quote($nome, '/'), array_keys($destinos))).'/u';
    $ligados = [];

    return (string) preg_replace_callback($padrao, static function (array $achado) use ($destinos, &$ligados): string {
        $nome = $achado[0];

        if (isset($ligados[$nome])) {
            return $nome;
        }

        $ligados[$nome] = true;

        return sprintf('<a href="%s">%s</a>', esc_url($destinos[$nome]), $nome);
    }, esc_html($texto));
}
