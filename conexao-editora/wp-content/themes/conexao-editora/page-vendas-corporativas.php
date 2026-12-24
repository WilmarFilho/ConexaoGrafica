<?php
/**
 * Vendas corporativas: banner, as três soluções e o pedido de proposta.
 */

if (! defined('ABSPATH')) {
    exit;
}

$estado = isset($_GET['proposta']) ? sanitize_key(wp_unslash($_GET['proposta'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$avisos = [
    'ok' => ['ok', 'Pedido recebido. Nossa equipe comercial vai entrar em contato com a proposta.'],
    'dados' => ['erro', 'Confira a instituição, o nome, o e-mail, o formato e a quantidade e tente de novo.'],
    'erro' => ['erro', 'Não foi possível enviar agora. Tente novamente em instantes.'],
];

get_header();
?>
<div class="container pagina pagina--trabalhe pagina--vendas">
    <?php conexao_trilha('Vendas Corporativas'); ?>

    <section class="faixa-hero">
        <div class="faixa-hero__texto">
            <h1>Livros para sua <strong>equipe</strong>,<br> <strong>biblioteca</strong> ou <strong>instituição</strong>.</h1>
            <p>A Conexão Editora oferece condições personalizadas para a aquisição de livros impressos e digitais, de acordo com as necessidades da sua instituição.</p>
            <a class="btn btn--branco" href="#proposta">Solicitar proposta</a>
        </div>

        <img class="faixa-hero__arte" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/vendas/hero.png'); ?>" alt="" width="591" height="295">
    </section>

    <section class="direitos vendas-solucoes">
        <?php conexao_secao_titulo('Uma solução para cada projeto'); ?>
        <p class="direitos__intro">Escolha os títulos de seu interesse ou conte com nossa equipe para encontrar as obras mais adequadas ao seu público.</p>

        <?php get_template_part('template-parts/trio', null, ['itens' => [
            ['titulo' => 'Exemplares físicos', 'texto' => 'Para pedidos acima de cinco exemplares, consulte disponibilidade, condições comerciais e prazos de entrega.'],
            ['titulo' => 'Licenças digitais', 'texto' => 'Disponibilize livros digitais para sua equipe ou turma com opções de licenciamento para múltiplos leitores.'],
            ['titulo' => 'Seleção para acervo', 'texto' => 'Conte com nossa equipe para selecionar obras de acordo com o perfil dos leitores, temas e objetivos da sua instituição.'],
        ]]); ?>
    </section>

    <section class="direitos">
        <?php conexao_secao_titulo('Conte sobre a sua necessidade'); ?>

        <div class="trabalhe">
            <div class="trabalhe__canais">
                <p class="contato__texto">Preencha o formulário com os dados da sua instituição e as informações do seu pedido. Nossa equipe comercial entrará em contato para apresentar uma proposta personalizada.</p>

                <?php get_template_part('template-parts/canais'); ?>
            </div>

            <div class="trabalhe__form" id="proposta">
                <h2>Peça sua proposta</h2>

                <?php if (isset($avisos[$estado])) : ?>
                    <p class="aviso aviso--<?php echo esc_attr($avisos[$estado][0]); ?>" role="<?php echo $avisos[$estado][0] === 'ok' ? 'status' : 'alert'; ?>">
                        <?php echo esc_html($avisos[$estado][1]); ?>
                    </p>
                <?php endif; ?>

                <?php if ($estado !== 'ok') : ?>
                    <p class="contato__texto">Preencha os campos abaixo e entraremos em contato.</p>

                    <form class="candidatura" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="conexao_proposta">
                        <?php wp_nonce_field('conexao_proposta', 'conexao_proposta_nonce'); ?>

                        <label class="tela-leitor" for="proposta-instituicao">Nome da instituição</label>
                        <input class="campo__entrada" type="text" id="proposta-instituicao" name="instituicao" placeholder="Nome da instituição" required autocomplete="organization">

                        <label class="tela-leitor" for="proposta-nome">Seu nome completo</label>
                        <input class="campo__entrada" type="text" id="proposta-nome" name="nome" placeholder="Seu nome completo" required autocomplete="name">

                        <label class="tela-leitor" for="proposta-email">Seu e-mail</label>
                        <input class="campo__entrada" type="email" id="proposta-email" name="email" placeholder="seu@email.com" required autocomplete="email">

                        <label class="tela-leitor" for="proposta-telefone">Telefone (opcional)</label>
                        <input class="campo__entrada" type="tel" id="proposta-telefone" name="telefone" placeholder="(00) 00000-0000" autocomplete="tel">

                        <label class="tela-leitor" for="proposta-formato">Formato</label>
                        <select class="campo__entrada campo__entrada--select" id="proposta-formato" name="formato" required>
                            <option value="">Selecione o formato</option>
                            <?php foreach (conexao_proposta_formatos() as $opcao) : ?>
                                <option><?php echo esc_html($opcao); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="tela-leitor" for="proposta-quantidade">Número de exemplares ou leitores</label>
                        <select class="campo__entrada campo__entrada--select" id="proposta-quantidade" name="quantidade" required>
                            <option value="">Número de exemplares ou leitores</option>
                            <?php foreach (conexao_proposta_quantidades() as $opcao) : ?>
                                <option><?php echo esc_html($opcao); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <?php /* dá para escolher na lista ou escrever */ ?>
                        <label class="tela-leitor" for="proposta-obras">Quais obras ou assuntos procura? (opcional)</label>
                        <input class="campo__entrada campo__entrada--select" type="text" id="proposta-obras" name="obras" list="proposta-sugestoes" placeholder="Quais obras ou assuntos procura?" autocomplete="off">
                        <datalist id="proposta-sugestoes">
                            <?php foreach (conexao_proposta_sugestoes() as $opcao) : ?>
                                <option value="<?php echo esc_attr($opcao); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>

                        <label class="tela-leitor" for="proposta-prazo">Para quando precisa? (opcional)</label>
                        <input class="campo__entrada" type="text" id="proposta-prazo" name="prazo" placeholder="Para quando precisa?" autocomplete="off">

                        <div class="armadilha" aria-hidden="true">
                            <label for="proposta-site">Deixe em branco</label>
                            <input type="text" id="proposta-site" name="site" tabindex="-1" autocomplete="off">
                        </div>

                        <button class="btn btn--azul" type="submit">Enviar</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php
get_footer();
