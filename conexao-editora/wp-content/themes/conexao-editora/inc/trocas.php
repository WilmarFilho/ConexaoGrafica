<?php
/**
 * Trocas e devoluções: recebe a solicitação, gera o protocolo e avisa a
 * editora e o cliente. O anexo vai junto do e-mail, sem passar pela pasta
 * pública do site.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Envios por endereço de internet a cada hora (a página manda e-mail a quem preenche). */
const CONEXAO_TROCAS_POR_HORA = 5;

function conexao_trocas_motivos(): array
{
    return ['Desistência da compra', 'Defeito ou avaria', 'Título diferente do comprado'];
}

function conexao_trocas_solucoes(): array
{
    return ['Trocar por outro exemplar', 'Devolver e receber o valor pago', 'Quero orientação'];
}

function conexao_trocas_arquivo(): array
{
    return [
        'tipos' => ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'],
        'limite' => 10 * MB_IN_BYTES,
    ];
}

add_action('admin_post_nopriv_conexao_troca', 'conexao_recebe_troca');
add_action('admin_post_conexao_troca', 'conexao_recebe_troca');

function conexao_recebe_troca(): void
{
    $volta = remove_query_arg(['solicitacao', 'protocolo'], strtok(wp_get_referer() ?: home_url('/trocas-e-devolucoes/'), '#'));

    $responde = static function (string $estado, string $protocolo = '') use ($volta): void {
        wp_safe_redirect(add_query_arg(array_filter(['solicitacao' => $estado, 'protocolo' => $protocolo]), $volta).'#solicitacao');
        exit;
    };

    if (! isset($_POST['conexao_troca_nonce']) || ! wp_verify_nonce(sanitize_key(wp_unslash($_POST['conexao_troca_nonce'])), 'conexao_troca')) {
        $responde('erro');
    }

    // campo escondido: se veio preenchido, é robô
    if (! empty($_POST['site'])) {
        $responde('ok');
    }

    $campo = static fn (string $nome): string => mb_substr(sanitize_text_field(wp_unslash((string) ($_POST[$nome] ?? ''))), 0, 300);
    $email = sanitize_email(wp_unslash((string) ($_POST['email'] ?? '')));
    $ajuda = $campo('ajuda');

    if (! is_email($email) || $campo('livro') === ''
        || ! in_array($campo('motivo'), conexao_trocas_motivos(), true)
        || ($ajuda !== '' && ! in_array($ajuda, conexao_trocas_solucoes(), true))) {
        $responde('dados');
    }

    [$erro, $nome_arquivo, $caminho] = conexao_confere_arquivo('anexo', conexao_trocas_arquivo());

    if ($erro !== '' && $erro !== 'vazio') {
        $responde($erro);
    }

    $chave = 'conexao_troca_'.md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $envios = (int) get_transient($chave);

    if ($envios >= CONEXAO_TROCAS_POR_HORA) {
        $responde('limite');
    }

    $protocolo = 'TD'.wp_date('ymd').'-'.strtoupper(wp_generate_password(5, false));
    $dados = array_filter([
        'E-mail' => $email,
        'Pedido' => $campo('pedido'),
        'Livro e formato' => $campo('livro'),
        'Quantidade de itens' => $campo('quantidade'),
        'O que aconteceu' => $campo('motivo'),
        'Como podemos ajudar' => $ajuda,
        'Anexo' => $nome_arquivo,
    ], static fn (string $valor): bool => $valor !== '');
    $linhas = ['Protocolo: '.$protocolo];

    foreach ($dados as $rotulo => $valor) {
        $linhas[] = $rotulo.': '.$valor;
    }

    $contato = conexao_email_formularios();
    $enviado = wp_mail(
        $contato,
        sprintf('[Site] Troca ou devolução %s: %s', $protocolo, $campo('motivo')),
        implode("\n", $linhas),
        ['Content-Type: text/plain; charset=UTF-8', 'Reply-To: '.$email],
        $caminho !== '' ? [$nome_arquivo => $caminho] : []
    );

    if (! $enviado) {
        $responde('erro');
    }

    set_transient($chave, $envios + 1, HOUR_IN_SECONDS);

    // só o protocolo e a orientação: nada do que foi digitado volta no e-mail
    wp_mail(
        $email,
        sprintf('Recebemos sua solicitação: protocolo %s', $protocolo),
        implode("\n\n", [
            'Olá!',
            sprintf('Recebemos sua solicitação de troca ou devolução. O número do protocolo é %s.', $protocolo),
            'Nossa equipe vai analisar o caso e responder por este e-mail com os próximos passos. Guarde o livro e a embalagem até receber as instruções e não envie nada antes disso.',
            'Se você não fez esta solicitação, desconsidere esta mensagem.',
            'Conexão Editora',
        ]),
        ['Content-Type: text/plain; charset=UTF-8', 'Reply-To: '.$contato]
    );

    $responde('ok', $protocolo);
}
