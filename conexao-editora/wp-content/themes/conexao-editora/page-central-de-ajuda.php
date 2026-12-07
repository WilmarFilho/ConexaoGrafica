<?php
/**
 * Central de ajuda: banner com busca, atalhos por tema e a sanfona dos temas,
 * cada um com suas perguntas e respostas. A busca procura nas perguntas e nas
 * respostas da própria página: sem JavaScript, pelo endereço (?duvida=);
 * com ele, enquanto se digita (theme.js).
 */

if (! defined('ABSPATH')) {
    exit;
}

get_header();

the_post();

$topicos = conexao_ajuda_topicos();
$img = get_template_directory_uri().'/assets/img/';
$contato = get_page_by_path('contato');
$url_contato = $contato ? get_permalink($contato) : home_url('/contato/');

$busca = isset($_GET['duvida']) ? trim(sanitize_text_field(wp_unslash($_GET['duvida']))) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$termo = conexao_ajuda_normaliza($busca);

// numeração corrida (01 a 24) e, na busca, o que casa com o termo
$numero = 0;
$achadas = 0;

foreach ($topicos as $t => $topico) {
    $no_tema = 0;

    foreach ($topico['perguntas'] as $p => $item) {
        // o filtro do tema pode devolver só a pergunta, sem resposta
        $item = is_array($item) ? $item : ['pergunta' => (string) $item, 'resposta' => ''];
        $item['numero'] = ++$numero;
        $item['casa'] = $termo === '' || str_contains(conexao_ajuda_normaliza($item['pergunta'].' '.$item['resposta']), $termo);

        if ($termo !== '' && $item['casa']) {
            $no_tema++;
        }

        $topicos[$t]['perguntas'][$p] = $item;
    }

    $topicos[$t]['achadas'] = $no_tema;
    $achadas += $no_tema;
}

// poucas respostas encontradas já abrem; muitas ficam em lista, para escolher
$abrir_achadas = $termo !== '' && $achadas <= 4;
$rastreio = $termo !== '' && (str_contains($termo, 'rastre') || str_contains($termo, 'acompanh'));

if ($termo === '') {
    $contagem = '';
} elseif ($achadas === 0) {
    $contagem = sprintf('Não encontramos respostas para “%s”. Fale com a nossa equipe.', $busca);
} else {
    $contagem = sprintf('%d %s para “%s”.', $achadas, $achadas === 1 ? 'resposta' : 'respostas', $busca);
}
?>
<div class="container pagina pagina--ajuda">
    <?php conexao_trilha('Central de Ajuda'); ?>

    <section class="ajuda-hero">
        <div class="ajuda-hero__texto">
            <h1>Central de Ajuda</h1>
            <p>Encontre respostas rápidas para suas dúvidas sobre compras, pagamentos, entregas e pedidos.</p>

            <form class="busca ajuda-hero__busca" role="search" method="get" action="<?php echo esc_url(get_permalink()); ?>" data-ajuda-busca>
                <label class="tela-leitor" for="ajuda-busca">Qual é a sua dúvida?</label>
                <input type="search" id="ajuda-busca" name="duvida" value="<?php echo esc_attr($busca); ?>"
                       placeholder="Qual é a sua dúvida?" autocomplete="off">
                <button type="submit" aria-label="Buscar na Central de Ajuda"><?php conexao_the_icon('lupa', 20); ?></button>
            </form>
        </div>

        <img class="ajuda-hero__arte" src="<?php echo esc_url($img.'ajuda-arte.png'); ?>" alt=""
             aria-hidden="true" width="504" height="378" decoding="async">
    </section>

    <nav class="ajuda-atalhos" aria-label="Temas da ajuda">
        <?php foreach ($topicos as $i => $topico) : ?>
            <a class="ajuda-atalho<?php echo $i === 0 && $termo === '' ? ' ajuda-atalho--ativo' : ''; ?>"
               href="#ajuda-<?php echo esc_attr($topico['slug']); ?>">
                <?php conexao_a_svg_ajuda($topico['slug'] === 'central' ? 'central' : $topico['slug'], 18); ?>
                <?php echo esc_html($topico['atalho']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php /* resultado da busca: quantas respostas, o atalho do rastreio e, sem resposta, o contato */ ?>
    <div class="ajuda-resultado" data-ajuda-resultado aria-live="polite"<?php echo $termo === '' ? ' hidden' : ''; ?>>
        <p data-ajuda-contagem><?php echo esc_html($contagem); ?></p>

        <a class="btn btn--contorno btn--pequeno" data-ajuda-rastreio
           href="<?php echo esc_url(home_url('/acompanhe-seu-pedido/')); ?>"<?php echo $rastreio ? '' : ' hidden'; ?>>Acompanhar meu pedido</a>
        <a class="btn btn--escuro btn--pequeno" data-ajuda-contato
           href="<?php echo esc_url($url_contato); ?>"<?php echo $termo !== '' && $achadas === 0 ? '' : ' hidden'; ?>>Fale conosco</a>
        <a class="ajuda-resultado__limpar" data-ajuda-limpar href="<?php echo esc_url(get_permalink()); ?>">Limpar busca</a>
    </div>

    <div class="ajuda-lista">
        <?php foreach ($topicos as $i => $topico) : ?>
            <?php
            // na busca abrem os temas com resposta encontrada; fora dela, o primeiro
            $aberto = $termo === '' ? $i === 0 : $topico['achadas'] > 0;
            $escondido = $termo !== '' && $topico['achadas'] === 0;
            ?>
            <details class="ajuda-card" id="ajuda-<?php echo esc_attr($topico['slug']); ?>"<?php echo $aberto ? ' open' : ''; ?><?php echo $escondido ? ' hidden' : ''; ?>>
                <summary class="ajuda-card__resumo">
                    <span class="ajuda-card__icone"><?php conexao_a_svg_ajuda($topico['slug'], 30); ?></span>

                    <span class="ajuda-card__texto">
                        <strong><?php echo esc_html(($i + 1).'. '.$topico['titulo']); ?></strong>
                        <span><?php echo esc_html($topico['resumo']); ?></span>
                    </span>

                    <span class="ajuda-card__botao" aria-hidden="true"></span>
                </summary>

                <div class="ajuda-card__painel">
                    <?php foreach ($topico['perguntas'] as $item) : ?>
                        <?php $codigo = sprintf('%02d', $item['numero']); ?>
                        <?php if ($item['resposta'] === '') : ?>
                            <p class="ajuda-pergunta ajuda-pergunta--simples" data-ajuda-pergunta<?php echo $item['casa'] ? '' : ' hidden'; ?>>
                                <span class="ajuda-pergunta__numero"><?php echo esc_html($codigo); ?>.</span>
                                <span><?php echo esc_html($item['pergunta']); ?></span>
                            </p>
                        <?php else : ?>
                            <details class="ajuda-pergunta" id="duvida-<?php echo esc_attr($codigo); ?>" data-ajuda-pergunta<?php echo $abrir_achadas && $item['casa'] ? ' open' : ''; ?><?php echo $item['casa'] ? '' : ' hidden'; ?>>
                                <summary class="ajuda-pergunta__titulo">
                                    <span class="ajuda-pergunta__numero"><?php echo esc_html($codigo); ?>.</span>
                                    <span><?php echo esc_html($item['pergunta']); ?></span>
                                </summary>

                                <div class="ajuda-pergunta__resposta">
                                    <p><?php echo conexao_ajuda_resposta($item['resposta']); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
                                </div>
                            </details>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>

        <div class="ajuda-fale">
            <span class="ajuda-card__icone"><?php conexao_a_svg_ajuda('atendente', 32); ?></span>

            <span class="ajuda-card__texto">
                <strong>Não encontrou o que procura?</strong>
                <span>Nossa equipe está pronta para ajudar você.</span>
            </span>

            <a class="btn btn--escuro" href="<?php echo esc_url($url_contato); ?>">Fale conosco</a>
        </div>
    </div>
</div>
<?php
get_footer();
