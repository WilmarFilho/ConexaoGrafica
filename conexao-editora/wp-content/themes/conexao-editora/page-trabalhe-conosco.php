<?php
/**
 * Trabalhe conosco: banner, canais de atendimento e o formulário de
 * candidatura com o currículo.
 */

if (! defined('ABSPATH')) {
    exit;
}

get_header();

$img = get_template_directory_uri().'/assets/img/';
$regras = conexao_arquivo_curriculo();
$extensoes = array_keys($regras['tipos']);
$editora = get_page_by_path('a-editora');
$estado = isset($_GET['candidatura']) ? sanitize_key(wp_unslash($_GET['candidatura'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

$avisos = [
    'ok' => ['ok', 'Currículo recebido. Obrigado pelo interesse em trabalhar com a Conexão Editora.'],
    'dados' => ['erro', 'Confira o nome, o e-mail e a área e tente de novo.'],
    'curriculo' => ['erro', 'Selecione o arquivo do currículo.'],
    'tamanho' => ['erro', sprintf('O arquivo passa do limite de %s.', size_format($regras['limite']))],
    'formato' => ['erro', sprintf('Envie o currículo em %s.', strtoupper(implode(', ', $extensoes)))],
    'arquivo' => ['erro', 'Não foi possível receber o arquivo. Tente de novo.'],
    'erro' => ['erro', 'Não foi possível enviar agora. Tente novamente em instantes.'],
];
?>
<div class="container pagina pagina--trabalhe">
    <?php conexao_trilha('Trabalhe Conosco', [['url' => $editora ? get_permalink($editora) : home_url('/a-editora/'), 'texto' => 'A Editora']]); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Envie seu currículo à<br> <strong>Conexão Editora</strong></h1>
            <p>Conte em qual área gostaria de trabalhar. Se tiver portfólio, inclua o link para conhecermos seus projetos.</p>
            <a class="btn btn--branco" href="#candidatura">Enviar currículo</a>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url($img.'trabalhe/hero.png'); ?>" alt="" width="490" height="327">
    </section>

    <?php conexao_secao_titulo('Onde você pode contribuir'); ?>

    <div class="trabalhe">
        <div class="trabalhe__canais">
            <p class="contato__texto">Editorial, revisão, design e produção gráfica, comercial ou atendimento.</p>

            <?php get_template_part('template-parts/canais', null, ['email' => conexao_email_rh()]); ?>
        </div>

        <div class="trabalhe__form" id="candidatura">
            <h2>Formulário de candidatura</h2>

            <?php if (isset($avisos[$estado])) : ?>
                <p class="aviso aviso--<?php echo esc_attr($avisos[$estado][0]); ?>" role="<?php echo $avisos[$estado][0] === 'ok' ? 'status' : 'alert'; ?>">
                    <?php echo esc_html($avisos[$estado][1]); ?>
                </p>
            <?php endif; ?>

            <?php if ($estado !== 'ok') : ?>
                <p class="contato__texto">Campos marcados com * são obrigatórios. <span id="candidatura-regras">Currículo em PDF, DOC ou DOCX, até <?php echo esc_html(size_format($regras['limite'])); ?>.</span></p>

                <form class="candidatura" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="conexao_candidatura">
                    <?php wp_nonce_field('conexao_candidatura', 'conexao_candidatura_nonce'); ?>

                    <label class="tela-leitor" for="candidatura-nome">Seu nome</label>
                    <input class="campo__entrada" type="text" id="candidatura-nome" name="nome" placeholder="Seu nome *" required autocomplete="name">

                    <label class="tela-leitor" for="candidatura-email">Seu e-mail</label>
                    <input class="campo__entrada" type="email" id="candidatura-email" name="email" placeholder="seu@email.com *" required autocomplete="email">

                    <label class="tela-leitor" for="candidatura-area">Área</label>
                    <select class="campo__entrada campo__entrada--select" id="candidatura-area" name="area" required>
                        <option value="">Selecione uma área *</option>
                        <?php foreach (conexao_areas_trabalho() as $area) : ?>
                            <option value="<?php echo esc_attr($area); ?>"><?php echo esc_html($area); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label class="tela-leitor" for="candidatura-portfolio">Link do portfólio (opcional)</label>
                    <input class="campo__entrada" type="text" inputmode="url" id="candidatura-portfolio" name="portfolio" placeholder="Insira o link do seu portfólio (opcional)" autocomplete="url">

                    <label class="campo__entrada candidatura__linha candidatura__arquivo" for="candidatura-curriculo" data-arquivo data-limite="<?php echo esc_attr((string) $regras['limite']); ?>">
                        <span class="arquivo__chamada">Currículo * <em>Selecionar arquivo</em></span>
                        <?php conexao_a_icone_arte('clipe', 20); ?>
                        <input type="file" id="candidatura-curriculo" name="curriculo" required
                               accept=".<?php echo esc_attr(implode(',.', $extensoes)); ?>" aria-describedby="candidatura-regras">
                    </label>

                    <label class="tela-leitor" for="candidatura-interesse">Conte brevemente sobre seu interesse (opcional)</label>
                    <textarea class="campo__entrada candidatura__linha" id="candidatura-interesse" name="interesse" rows="1" placeholder="Conte brevemente sobre seu interesse (opcional)"></textarea>

                    <div class="armadilha" aria-hidden="true">
                        <label for="candidatura-site">Deixe em branco</label>
                        <input type="text" id="candidatura-site" name="site" tabindex="-1" autocomplete="off">
                    </div>

                    <button class="btn btn--azul" type="submit">Enviar currículo</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
get_footer();
