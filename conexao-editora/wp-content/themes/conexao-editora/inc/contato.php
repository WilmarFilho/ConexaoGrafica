<?php
/**
 * Recebe o formulário de contato e manda por e-mail para a editora.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Opções do campo "Tipo de serviço". */
function conexao_assuntos_contato(): array
{
    return apply_filters('conexao_assuntos_contato', [
        'Quero publicar meu livro',
        'Organizar meu evento ou Masterclass',
        'Compra corporativa',
        'Dúvida sobre um pedido',
        'Imprensa',
        'Uso de conteúdo e direitos autorais',
        'Questão editorial',
        'Outro assunto',
    ]);
}

/**
 * Assunto que já vem escolhido quando o link traz ?assunto= (o botão da página
 * de eventos manda "evento"). Aceita o apelido curto ou o nome da opção.
 */
function conexao_assunto_escolhido(): string
{
    $pedido = sanitize_title(wp_unslash($_GET['assunto'] ?? ''));

    if ($pedido === '') {
        return '';
    }

    $apelidos = ['evento' => 'Organizar meu evento ou Masterclass', 'publicar' => 'Quero publicar meu livro', 'corporativa' => 'Compra corporativa', 'uso' => 'Uso de conteúdo e direitos autorais', 'questao' => 'Questão editorial'];

    if (isset($apelidos[$pedido])) {
        return $apelidos[$pedido];
    }

    foreach (conexao_assuntos_contato() as $assunto) {
        if (sanitize_title($assunto) === $pedido) {
            return $assunto;
        }
    }

    return '';
}

add_action('admin_post_nopriv_conexao_contato', 'conexao_recebe_contato');
add_action('admin_post_conexao_contato', 'conexao_recebe_contato');

function conexao_recebe_contato(): void
{
    $volta = wp_get_referer() ?: home_url('/contato/');

    // página longa: volta para o formulário, onde aparece o aviso
    if (! empty($_POST['ancora'])) { // phpcs:ignore WordPress.Security.NonceVerification
        $volta = strtok($volta, '#').'#envie-sua-mensagem';
    }

    if (! isset($_POST['conexao_contato_nonce']) || ! wp_verify_nonce(sanitize_key(wp_unslash($_POST['conexao_contato_nonce'])), 'conexao_contato')) {
        wp_safe_redirect(add_query_arg('contato', 'erro', $volta));
        exit;
    }

    // campo escondido: se veio preenchido, é robô
    if (! empty($_POST['site'])) {
        wp_safe_redirect(add_query_arg('contato', 'ok', $volta));
        exit;
    }

    $nome = sanitize_text_field(wp_unslash($_POST['nome'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $telefone = sanitize_text_field(wp_unslash($_POST['telefone'] ?? ''));
    $assunto = sanitize_text_field(wp_unslash($_POST['assunto'] ?? ''));
    $mensagem = sanitize_textarea_field(wp_unslash($_POST['mensagem'] ?? ''));

    if ($nome === '' || ! is_email($email)) {
        wp_safe_redirect(add_query_arg('contato', 'dados', $volta));
        exit;
    }

    $destino = conexao_email_formularios();
    $titulo = sprintf('[Site] %s', $assunto ?: 'Contato pelo site');

    $corpo = implode("\n", array_filter([
        'Nome: '.$nome,
        'E-mail: '.$email,
        $telefone ? 'Telefone: '.$telefone : '',
        $assunto ? 'Tipo de serviço: '.$assunto : '',
        '',
        $mensagem,
    ], static fn ($linha) => $linha !== ''));

    $enviado = wp_mail(
        $destino,
        $titulo,
        $corpo,
        [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: '.$nome.' <'.$email.'>',
        ]
    );

    wp_safe_redirect(add_query_arg('contato', $enviado ? 'ok' : 'erro', $volta));
    exit;
}

// remetente e "Responder para" dos e-mails do site: inc/emails.php

/**
 * Em desenvolvimento, os e-mails vão para o Mailpit (http://localhost:8026),
 * em vez de tentarem sair pela internet. Em produção, nada muda.
 */
add_action('phpmailer_init', function ($phpmailer) {
    $host = getenv('CONEXAO_SMTP_HOST');

    if (! $host) {
        return;
    }

    $phpmailer->isSMTP();
    $phpmailer->Host = $host;
    $phpmailer->Port = (int) (getenv('CONEXAO_SMTP_PORT') ?: 1025);
    $phpmailer->SMTPAuth = false;
    $phpmailer->SMTPAutoTLS = false;
});
