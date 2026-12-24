<?php
/**
 * Título e descrição de busca por tipo de página (auditoria de SEO, P1·06): a home, a
 * página de cada especialidade e o perfil de autor tinham título genérico e nenhuma
 * descrição. Livro e capítulo ficam com o plugin conexao-doi.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Corta em ~160 caracteres, sem partir palavra. */
function conexao_seo_curto(string $texto, int $limite = 160): string
{
    $texto = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($texto)));

    if (mb_strlen($texto) <= $limite) {
        return $texto;
    }

    $corte = mb_substr($texto, 0, $limite - 1);
    $espaco = mb_strrpos($corte, ' ');

    return rtrim($espaco ? mb_substr($corte, 0, $espaco) : $corte, ' ,;:.').'…';
}

/** Perfil de autor (/autores/<slug>/), se for o caso. */
function conexao_autor_do_arquivo(): ?WP_Term
{
    if (! is_tax('autor')) {
        return null;
    }

    $termo = get_queried_object();

    return $termo instanceof WP_Term ? $termo : null;
}

function conexao_seo_titulo(): string
{
    $editora = 'Conexão Editora';

    if (is_404()) {
        return 'Página não encontrada | '.$editora;
    }

    if (is_front_page()) {
        return $editora.' | Livros de medicina, história e literatura';
    }

    if ($categoria = conexao_categoria_do_arquivo()) {
        return conexao_titulo_categoria($categoria).' | '.$editora;
    }

    if ($autor = conexao_autor_do_arquivo()) {
        return $autor->name.': livros e biografia | '.$editora;
    }

    if (is_page('imprensa')) {
        return 'Imprensa: contatos e materiais | '.$editora;
    }

    if (is_page('aplicativo-de-leitura')) {
        return 'Aplicativo de leitura: seus e-books no celular | '.$editora;
    }

    if (is_page('como-comprar')) {
        return 'Como comprar livros na loja | '.$editora;
    }

    if (is_page('formas-de-pagamento')) {
        return 'Formas de pagamento: Pix, boleto e cartão | '.$editora;
    }

    if (is_page('entrega-e-prazos')) {
        return 'Entrega e prazos: frete por CEP e rastreio | '.$editora;
    }

    if (is_page('trocas-e-devolucoes')) {
        return 'Trocas e devoluções de livros | '.$editora;
    }

    if (is_page('colecoes-e-series')) {
        return 'Coleções e séries de livros | '.$editora;
    }

    if (is_page('vendas-corporativas')) {
        return 'Vendas corporativas: livros para empresas e instituições | '.$editora;
    }

    if (is_page('premios-e-selos')) {
        return 'Jabuti Acadêmico 2026: Do Achado ao Laudo | '.$editora;
    }

    if (is_page('direitos-autorais')) {
        return 'Direitos autorais e integridade editorial | '.$editora;
    }

    if (is_page('quem-somos')) {
        return 'Quem somos: livros feitos em Goiás | '.$editora;
    }

    if (is_page('nossa-missao')) {
        return 'Nossa missão: transformar conhecimento em livros | '.$editora;
    }

    if (is_page('trabalhe-conosco')) {
        return 'Trabalhe conosco: envie seu currículo | '.$editora;
    }

    return '';
}

function conexao_seo_descricao(): string
{
    if (is_front_page()) {
        return 'Livros de medicina, história, literatura, direito e educação da Conexão Editora, em Goiânia. Impressos e e-books, e publicação de originais.';
    }

    if ($categoria = conexao_categoria_do_arquivo()) {
        $texto = trim(wp_strip_all_tags((string) $categoria->description));

        return conexao_seo_curto($texto !== ''
            ? conexao_titulo_categoria($categoria).': '.$texto
            : conexao_titulo_categoria($categoria).' publicados pela Conexão Editora, em impresso e e-book.');
    }

    if ($autor = conexao_autor_do_arquivo()) {
        $bio = trim(wp_strip_all_tags((string) $autor->description));

        return conexao_seo_curto($bio !== '' ? $bio : sprintf('Livros de %s publicados pela Conexão Editora.', $autor->name));
    }

    if (is_page('imprensa')) {
        return 'Contatos da Conexão Editora para a imprensa: entrevistas, informações sobre as obras, marca da editora e notícias.';
    }

    if (is_page('aplicativo-de-leitura')) {
        return 'Leia seus e-books da Conexão Editora no celular ou tablet, mesmo sem internet. Baixe o aplicativo no Google Play ou na App Store.';
    }

    if (is_page('como-comprar')) {
        return 'Veja como encontrar o livro, escolher o formato e pagar com Pix, boleto ou cartão na loja da Conexão Editora.';
    }

    if (is_page('formas-de-pagamento')) {
        return 'Pague com Pix, boleto ou cartão de crédito na loja da Conexão Editora: prazos, parcelamento e quando o pedido é confirmado.';
    }

    if (is_page('entrega-e-prazos')) {
        return 'Calcule o frete pelo CEP, acompanhe seu pedido e veja as etapas de entrega dos livros da Conexão Editora em todo o Brasil.';
    }

    if (is_page('trocas-e-devolucoes')) {
        return 'Desistência, defeito ou livro trocado: registre sua solicitação de troca ou devolução na Conexão Editora e receba um número de protocolo.';
    }

    if (is_page('colecoes-e-series')) {
        return 'Conheça as coleções da Conexão Editora: Oftalmologia CBO 2023, Atualidades SBUS, Municípios Goianos e Traços e Histórias de Goiás.';
    }

    if (is_page('vendas-corporativas')) {
        return 'Condições personalizadas para a compra de livros impressos e digitais para equipes, bibliotecas e instituições. Peça sua proposta à Conexão Editora.';
    }

    if (is_page('premios-e-selos')) {
        return 'Do Achado ao Laudo, publicado pela Conexão Editora, conquistou o primeiro lugar na categoria Medicina do Prêmio Jabuti Acadêmico 2026.';
    }

    if (is_page('direitos-autorais')) {
        return 'Saiba como consultar a licença de um livro ou capítulo da Conexão Editora e como comunicar uma questão relacionada à produção editorial.';
    }

    if (is_page('quem-somos')) {
        return 'Conheça a Conexão Editora: livros de saúde, educação, direito e humanidades feitos em Goiás, com autores de diferentes regiões do Brasil.';
    }

    if (is_page('nossa-missao')) {
        return 'A Conexão Editora transforma em livros o que as pessoas descobrem na pesquisa, no trabalho e na vida em comunidade. Conheça nossa missão.';
    }

    if (is_page('trabalhe-conosco')) {
        return 'Envie seu currículo à Conexão Editora: editorial, revisão, design e produção gráfica, comercial ou atendimento.';
    }

    return '';
}

add_filter('rank_math/frontend/title', function ($titulo) {
    return conexao_seo_titulo() ?: $titulo;
});

add_filter('rank_math/frontend/description', function ($descricao) {
    return conexao_seo_descricao() ?: $descricao;
});

// Open Graph acompanha
add_filter('rank_math/opengraph/facebook/og_title', function ($titulo) {
    return conexao_seo_titulo() ?: $titulo;
});

add_filter('rank_math/opengraph/facebook/og_description', function ($descricao) {
    return conexao_seo_descricao() ?: $descricao;
});
