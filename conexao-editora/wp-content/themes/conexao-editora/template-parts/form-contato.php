<?php
/**
 * Formulário "Envie sua mensagem" (Contato e, no celular, Imprensa).
 * $args['assunto']: tipo de serviço já escolhido. $args['ancora']: depois do
 * envio, volta direto para o formulário, onde fica o aviso.
 */

if (! defined('ABSPATH')) {
    exit;
}

$estado = isset($_GET['contato']) ? sanitize_key(wp_unslash($_GET['contato'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>
<h2 class="contato__subtitulo" id="envie-sua-mensagem">Envie sua mensagem</h2>

<?php if ($estado === 'ok') : ?>
    <p class="aviso aviso--ok" role="status">Mensagem recebida. Entraremos em contato em breve.</p>
<?php else : ?>
    <?php if ($estado === 'dados') : ?>
        <p class="aviso aviso--erro" role="alert">Confira o nome e o e-mail e tente de novo.</p>
    <?php elseif ($estado === 'erro') : ?>
        <p class="aviso aviso--erro" role="alert">Não foi possível enviar agora. Tente novamente em instantes.</p>
    <?php endif; ?>

    <p class="contato__texto">Preencha os campos abaixo e entraremos em contato.</p>

    <form class="form-contato" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="conexao_contato">
        <?php wp_nonce_field('conexao_contato', 'conexao_contato_nonce'); ?>
        <?php if (! empty($args['ancora'])) : ?>
            <input type="hidden" name="ancora" value="1">
        <?php endif; ?>

        <label class="tela-leitor" for="contato-nome">Nome</label>
        <input class="campo__entrada" type="text" id="contato-nome" name="nome" placeholder="Nome" required autocomplete="name">

        <label class="tela-leitor" for="contato-email">E-mail</label>
        <input class="campo__entrada" type="email" id="contato-email" name="email" placeholder="E-mail" required autocomplete="email">

        <label class="tela-leitor" for="contato-telefone">Telefone</label>
        <input class="campo__entrada" type="tel" id="contato-telefone" name="telefone" placeholder="Telefone" autocomplete="tel">

        <label class="tela-leitor" for="contato-assunto">Tipo de serviço</label>
        <select class="campo__entrada campo__entrada--select" id="contato-assunto" name="assunto">
            <option value="">Tipo de serviço</option>
            <?php $escolhido = conexao_assunto_escolhido() ?: ($args['assunto'] ?? ''); ?>
            <?php foreach (conexao_assuntos_contato() as $assunto) : ?>
                <option value="<?php echo esc_attr($assunto); ?>"<?php selected($assunto, $escolhido); ?>><?php echo esc_html($assunto); ?></option>
            <?php endforeach; ?>
        </select>

        <label class="tela-leitor" for="contato-mensagem">Mensagem</label>
        <textarea class="campo__entrada" id="contato-mensagem" name="mensagem" rows="5" placeholder="Mensagem"></textarea>

        <div class="armadilha" aria-hidden="true">
            <label for="contato-site">Deixe em branco</label>
            <input type="text" id="contato-site" name="site" tabindex="-1" autocomplete="off">
        </div>

        <button class="btn btn--azul btn--bloco" type="submit">Enviar</button>
    </form>
<?php endif; ?>
