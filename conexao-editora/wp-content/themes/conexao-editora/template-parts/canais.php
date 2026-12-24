<?php
/**
 * Canais de atendimento: WhatsApp de um lado; e-mail e horários do outro.
 * $args['email'] troca o e-mail mostrado (Trabalhe conosco usa o do RH).
 */

if (! defined('ABSPATH')) {
    exit;
}

$whatsapp = get_theme_mod('conexao_whatsapp', '5562994128344');
$telefones = get_theme_mod('conexao_telefones', '62 99412-8344');
$email_canal = ($args['email'] ?? '') ?: get_theme_mod('conexao_email', 'contato@conexaoeditora.com.br');
$horario = get_theme_mod('conexao_horario', 'Seg. a sex: 8h às 18h');
?>
<div class="canais">
    <a class="canais__zap" href="https://wa.me/<?php echo esc_attr($whatsapp); ?>" target="_blank" rel="noopener">
        <span class="canal__icone"><?php conexao_a_icone_arte('zap', 28); ?></span>
        <strong>WhatsApp</strong>
        <span class="canais__fones">
            <?php foreach (array_map('trim', explode('/', $telefones)) as $telefone) : ?>
                <span><?php echo esc_html($telefone); ?></span>
            <?php endforeach; ?>
        </span>
    </a>

    <div class="canais__coluna">
        <div class="canal">
            <span class="canal__icone"><?php conexao_a_icone_arte('email', 20); ?></span>
            <strong>E-mail</strong>
            <a class="canal__valor" href="mailto:<?php echo esc_attr($email_canal); ?>"><?php echo esc_html($email_canal); ?></a>
        </div>

        <div class="canal">
            <span class="canal__icone"><?php conexao_a_icone_arte('horario', 22); ?></span>
            <strong>Horários</strong>
            <span class="canal__valor"><?php echo esc_html($horario); ?></span>
        </div>
    </div>
</div>
