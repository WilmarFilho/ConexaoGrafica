<?php
/**
 * Formulário do "Trabalhe conosco": recebe os dados e o currículo e manda por
 * e-mail para a editora. O arquivo vai anexado direto do envio, sem passar
 * pela pasta pública do site: currículo tem dado pessoal.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** Áreas oferecidas no formulário. */
function conexao_areas_trabalho(): array
{
    return apply_filters('conexao_areas_trabalho', [
        'Editorial',
        'Revisão',
        'Design e produção gráfica',
        'Comercial',
        'Atendimento',
    ]);
}

/** Tipos e limite aceitos no currículo. */
function conexao_arquivo_curriculo(): array
{
    return [
        'tipos' => [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
        'limite' => 10 * MB_IN_BYTES,
    ];
}

/**
 * Confere o arquivo enviado num campo: recebimento, tamanho, extensão e conteúdo.
 * Devolve [erro, nome, caminho temporário]; erro é '' quando está tudo certo,
 * ou 'vazio', 'tamanho', 'formato' ou 'arquivo'.
 *
 * @param array{tipos: array<string, string>, limite: int} $regras
 * @return array{0: string, 1: string, 2: string}
 */
function conexao_confere_arquivo(string $campo, array $regras): array
{
    $arquivo = $_FILES[$campo] ?? null; // phpcs:ignore
    $erro = is_array($arquivo) && ! is_array($arquivo['error'] ?? null) ? (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;

    if ($erro === UPLOAD_ERR_NO_FILE) {
        return ['vazio', '', ''];
    }

    if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE || ($erro === UPLOAD_ERR_OK && (int) $arquivo['size'] > $regras['limite'])) {
        return ['tamanho', '', ''];
    }

    if ($erro !== UPLOAD_ERR_OK || ! is_uploaded_file($arquivo['tmp_name'])) {
        return ['arquivo', '', ''];
    }

    $nome = sanitize_file_name(wp_unslash($arquivo['name']));
    $tipo = wp_check_filetype_and_ext($arquivo['tmp_name'], $nome, $regras['tipos']);

    return $tipo['ext'] && $tipo['type'] ? ['', $nome, $arquivo['tmp_name']] : ['formato', '', ''];
}

/** E-mail do RH (Aparência › Personalizar) ou, sem ele, o de contato. */
function conexao_email_rh(): string
{
    return get_theme_mod('conexao_email_rh', '') ?: get_theme_mod('conexao_email', 'contato@conexaoeditora.com.br');
}

add_action('admin_post_nopriv_conexao_candidatura', 'conexao_recebe_candidatura');
add_action('admin_post_conexao_candidatura', 'conexao_recebe_candidatura');

function conexao_recebe_candidatura(): void
{
    $volta = strtok(wp_get_referer() ?: home_url('/trabalhe-conosco/'), '#');

    $responde = static function (string $estado) use ($volta): void {
        wp_safe_redirect(add_query_arg('candidatura', $estado, $volta).'#candidatura');
        exit;
    };

    if (! isset($_POST['conexao_candidatura_nonce']) || ! wp_verify_nonce(sanitize_key(wp_unslash($_POST['conexao_candidatura_nonce'])), 'conexao_candidatura')) {
        $responde('erro');
    }

    // campo escondido: se veio preenchido, é robô
    if (! empty($_POST['site'])) {
        $responde('ok');
    }

    $nome = sanitize_text_field(wp_unslash($_POST['nome'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $area = sanitize_text_field(wp_unslash($_POST['area'] ?? ''));
    $portfolio = sanitize_text_field(wp_unslash($_POST['portfolio'] ?? ''));
    $interesse = sanitize_textarea_field(wp_unslash($_POST['interesse'] ?? ''));

    if ($nome === '' || ! is_email($email) || ! in_array($area, conexao_areas_trabalho(), true)) {
        $responde('dados');
    }

    [$erro, $nome_arquivo, $caminho] = conexao_confere_arquivo('curriculo', conexao_arquivo_curriculo());

    if ($erro !== '') {
        $responde($erro === 'vazio' ? 'curriculo' : $erro);
    }

    $corpo = implode("\n", array_filter([
        'Nome: '.$nome,
        'E-mail: '.$email,
        'Área: '.$area,
        $portfolio ? 'Portfólio: '.$portfolio : '',
        'Currículo: '.$nome_arquivo,
        $interesse ? "\n".$interesse : '',
    ], static fn ($linha) => $linha !== ''));

    $enviado = wp_mail(
        conexao_email_rh(),
        sprintf('[Site] Currículo: %s (%s)', $nome, $area),
        $corpo,
        [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: '.trim(preg_replace('/[<>",;:]+/', ' ', $nome)).' <'.$email.'>',
        ],
        [$nome_arquivo => $caminho]
    );

    $responde($enviado ? 'ok' : 'erro');
}
