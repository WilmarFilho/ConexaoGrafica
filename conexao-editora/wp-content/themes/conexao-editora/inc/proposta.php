<?php
/**
 * Vendas corporativas: o pedido de proposta, que vai por e-mail para a editora.
 */

if (! defined('ABSPATH')) {
    exit;
}

function conexao_proposta_formatos(): array
{
    return ['Livros impressos', 'Livros digitais (e-book)', 'Impressos e digitais', 'Ainda não sei'];
}

function conexao_proposta_quantidades(): array
{
    return ['Até 5', 'De 6 a 20', 'De 21 a 50', 'De 51 a 100', 'De 101 a 500', 'Mais de 500'];
}

/** Sugestões do campo "Quais obras ou assuntos": as categorias e os livros à venda. */
function conexao_proposta_sugestoes(): array
{
    $categorias = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'name', 'fields' => 'names', 'exclude' => [(int) get_option('default_product_cat')]]);
    $livros = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);

    return array_values(array_unique(array_merge(is_wp_error($categorias) ? [] : $categorias, wp_list_pluck($livros, 'post_title'))));
}

add_action('admin_post_nopriv_conexao_proposta', 'conexao_recebe_proposta');
add_action('admin_post_conexao_proposta', 'conexao_recebe_proposta');

function conexao_recebe_proposta(): void
{
    $volta = strtok(wp_get_referer() ?: home_url('/vendas-corporativas/'), '#');

    $responde = static function (string $estado) use ($volta): void {
        wp_safe_redirect(add_query_arg('proposta', $estado, $volta).'#proposta');
        exit;
    };

    if (! isset($_POST['conexao_proposta_nonce']) || ! wp_verify_nonce(sanitize_key(wp_unslash($_POST['conexao_proposta_nonce'])), 'conexao_proposta')) {
        $responde('erro');
    }

    // campo escondido: se veio preenchido, é robô
    if (! empty($_POST['site'])) {
        $responde('ok');
    }

    $campo = static fn (string $nome): string => mb_substr(sanitize_text_field(wp_unslash((string) ($_POST[$nome] ?? ''))), 0, 300);
    $email = sanitize_email(wp_unslash((string) ($_POST['email'] ?? '')));

    if ($campo('instituicao') === '' || $campo('nome') === '' || ! is_email($email)
        || ! in_array($campo('formato'), conexao_proposta_formatos(), true)
        || ! in_array($campo('quantidade'), conexao_proposta_quantidades(), true)) {
        $responde('dados');
    }

    $corpo = implode("\n", array_filter([
        'Instituição: '.$campo('instituicao'),
        'Nome: '.$campo('nome'),
        'E-mail: '.$email,
        $campo('telefone') !== '' ? 'Telefone: '.$campo('telefone') : '',
        'Formato: '.$campo('formato'),
        'Exemplares ou leitores: '.$campo('quantidade'),
        $campo('obras') !== '' ? 'Obras ou assuntos: '.$campo('obras') : '',
        $campo('prazo') !== '' ? 'Para quando: '.$campo('prazo') : '',
    ]));

    $enviado = wp_mail(
        conexao_email_formularios(),
        sprintf('[Site] Proposta corporativa: %s', $campo('instituicao')),
        $corpo,
        [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: '.trim(preg_replace('/[<>",;:]+/', ' ', $campo('nome'))).' <'.$email.'>',
        ]
    );

    $responde($enviado ? 'ok' : 'erro');
}
