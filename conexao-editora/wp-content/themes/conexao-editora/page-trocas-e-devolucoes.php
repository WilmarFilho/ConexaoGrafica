<?php
/**
 * Trocas e devoluções: os casos atendidos e o formulário da solicitação, que
 * devolve um número de protocolo.
 */

if (! defined('ABSPATH')) {
    exit;
}

$estado = isset($_GET['solicitacao']) ? sanitize_key(wp_unslash($_GET['solicitacao'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$protocolo = isset($_GET['protocolo']) && is_string($_GET['protocolo']) && preg_match('/^TD\d{6}-[A-Z0-9]{5}$/', $_GET['protocolo']) ? $_GET['protocolo'] : ''; // phpcs:ignore
$regras = conexao_trocas_arquivo();
$avisos = [
    'ok' => ['ok', 'Solicitação recebida. '.($protocolo ? 'Seu protocolo é '.$protocolo.'. ' : '').'Enviamos a confirmação para o seu e-mail e vamos responder por lá com os próximos passos.'],
    'dados' => ['erro', 'Confira o e-mail, o livro e o que aconteceu e tente de novo.'],
    'tamanho' => ['erro', sprintf('O arquivo passa do limite de %s.', size_format($regras['limite']))],
    'formato' => ['erro', 'Envie o anexo em JPG, PNG, WEBP ou PDF.'],
    'arquivo' => ['erro', 'Não foi possível receber o arquivo. Tente de novo.'],
    'limite' => ['erro', 'Você já enviou várias solicitações na última hora. Aguarde um pouco ou fale com o atendimento.'],
    'erro' => ['erro', 'Não foi possível enviar agora. Tente novamente em instantes.'],
];

get_header();
?>
<div class="container pagina pagina--trabalhe pagina--guia pagina--trocas">
    <?php conexao_trilha_ajuda('Trocas e devoluções'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Precisa devolver ou recebeu um<br> livro com <strong>problema</strong>?</h1>
            <p>Registre sua solicitação nesta página. Você receberá um número de protocolo e todas as orientações para os próximos passos.</p>
            <div class="faixa-hero__botoes">
                <a class="btn btn--branco" href="#solicitacao">Solicitar troca</a>
                <a class="btn btn--vazado" href="https://wa.me/<?php echo esc_attr(get_theme_mod('conexao_whatsapp', '5562994128344')); ?>" target="_blank" rel="noopener">Falar com atendimento</a>
            </div>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/guias/trocas.png'); ?>" alt="" width="462" height="308">
    </section>

    <section class="direitos trocas-casos">
        <?php conexao_secao_titulo('Encontre seu caso'); ?>
        <p class="direitos__intro">Confira as orientações para cada situação e saiba como solicitar a troca ou devolução do seu livro.</p>

        <?php get_template_part('template-parts/trio', null, ['itens' => [
            ['titulo' => 'Desistência da compra', 'texto' => 'Para compras online, solicite a devolução dentro do prazo aplicável, sem necessidade de justificar o motivo.'],
            ['titulo' => 'Defeito ou avaria', 'texto' => 'Informe qual livro apresentou o problema e descreva o ocorrido. Se preferir, anexe uma foto.'],
            ['titulo' => 'Título diferente', 'texto' => 'Informe qual livro você comprou e qual recebeu para que possamos orientar a troca.'],
        ]]); ?>
    </section>

    <section class="direitos">
        <?php conexao_secao_titulo('Solicitar troca ou devolução'); ?>

        <div class="trabalhe">
            <div class="trabalhe__canais">
                <p class="contato__texto">Informe os dados da compra e selecione o tipo de solicitação. Em caso de desistência, não é necessário explicar o motivo.</p>

                <?php get_template_part('template-parts/canais'); ?>
            </div>

            <div class="trabalhe__form" id="solicitacao">
                <h2>Dados da solicitação</h2>

                <?php if (isset($avisos[$estado])) : ?>
                    <p class="aviso aviso--<?php echo esc_attr($avisos[$estado][0]); ?>" role="<?php echo $avisos[$estado][0] === 'ok' ? 'status' : 'alert'; ?>">
                        <?php echo esc_html($avisos[$estado][1]); ?>
                    </p>
                <?php endif; ?>

                <?php if ($estado !== 'ok') : ?>
                    <p class="contato__texto">Campos marcados com * são obrigatórios.</p>

                    <form class="candidatura" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="conexao_troca">
                        <?php wp_nonce_field('conexao_troca', 'conexao_troca_nonce'); ?>

                        <label class="tela-leitor" for="troca-email">Seu e-mail</label>
                        <input class="campo__entrada" type="email" id="troca-email" name="email" placeholder="seu@email.com *" required autocomplete="email">

                        <label class="tela-leitor" for="troca-pedido">Número do pedido</label>
                        <input class="campo__entrada" type="text" id="troca-pedido" name="pedido" placeholder="Número do pedido" inputmode="numeric" autocomplete="off">

                        <label class="tela-leitor" for="troca-livro">Livro e formato</label>
                        <input class="campo__entrada" type="text" id="troca-livro" name="livro" placeholder="Livro e formato *" required autocomplete="off">

                        <label class="tela-leitor" for="troca-quantidade">Quantidade de itens</label>
                        <input class="campo__entrada" type="text" id="troca-quantidade" name="quantidade" placeholder="Quantidade de itens" inputmode="numeric" autocomplete="off">

                        <label class="tela-leitor" for="troca-motivo">O que aconteceu?</label>
                        <select class="campo__entrada campo__entrada--select" id="troca-motivo" name="motivo" required>
                            <option value="">O que aconteceu? *</option>
                            <?php foreach (conexao_trocas_motivos() as $opcao) : ?>
                                <option><?php echo esc_html($opcao); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="tela-leitor" for="troca-ajuda">Como podemos ajudar?</label>
                        <select class="campo__entrada campo__entrada--select" id="troca-ajuda" name="ajuda">
                            <option value="">Como podemos ajudar?</option>
                            <?php foreach (conexao_trocas_solucoes() as $opcao) : ?>
                                <option><?php echo esc_html($opcao); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="campo__entrada candidatura__linha candidatura__arquivo" for="troca-anexo" data-arquivo data-limite="<?php echo esc_attr((string) $regras['limite']); ?>">
                            <span class="arquivo__chamada">Anexe uma foto ou documento (opcional)</span>
                            <?php conexao_a_icone_arte('clipe', 20); ?>
                            <input type="file" id="troca-anexo" name="anexo" accept=".jpg,.jpeg,.png,.webp,.pdf">
                        </label>

                        <div class="armadilha" aria-hidden="true">
                            <label for="troca-site">Deixe em branco</label>
                            <input type="text" id="troca-site" name="site" tabindex="-1" autocomplete="off">
                        </div>

                        <button class="btn btn--azul" type="submit">Enviar solicitação</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php
get_footer();
