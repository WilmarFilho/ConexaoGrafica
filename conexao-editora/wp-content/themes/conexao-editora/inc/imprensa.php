<?php
/**
 * Página Imprensa: arquivos da marca para baixar e a notícia em destaque.
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Arquivos oficiais da marca, guardados em assets/marca/. Os três cartões
 * aparecem sempre; enquanto o arquivo não está na pasta, o cartão leva ao
 * contato, com o assunto Imprensa já escolhido, para a pessoa pedir.
 */
function conexao_imprensa_marca(): array
{
    $cartoes = [
        ['arquivo' => 'marca-conexao-editora.svg', 'tipo' => 'SVG', 'titulo' => 'Marca em vetor', 'texto' => 'Arquivo vetorial para aplicações digitais e impressas.'],
        ['arquivo' => 'marca-conexao-editora.png', 'tipo' => 'PNG', 'titulo' => 'Marca em imagem', 'texto' => 'Arquivo com fundo transparente, pronto para uso digital.'],
        ['arquivo' => 'manual-da-marca-conexao-editora.pdf', 'tipo' => 'PDF', 'titulo' => 'Manual da marca', 'texto' => 'Orientações para aplicar a identidade visual corretamente.'],
    ];

    foreach ($cartoes as $i => $cartao) {
        $caminho = '/assets/marca/'.$cartao['arquivo'];
        $cartoes[$i]['pronto'] = is_file(get_template_directory().$caminho);
        $cartoes[$i]['url'] = $cartoes[$i]['pronto']
            ? get_template_directory_uri().$caminho
            : add_query_arg('assunto', 'imprensa', home_url('/contato/'));
    }

    return $cartoes;
}
