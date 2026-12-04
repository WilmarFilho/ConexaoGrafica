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

    if (is_front_page()) {
        return $editora.' | Livros de medicina, história e literatura';
    }

    if ($categoria = conexao_categoria_do_arquivo()) {
        return conexao_titulo_categoria($categoria).' | '.$editora;
    }

    if ($autor = conexao_autor_do_arquivo()) {
        return $autor->name.': livros e biografia | '.$editora;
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
