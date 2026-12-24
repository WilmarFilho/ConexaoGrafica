<?php
/**
 * Aparência › Personalizar:
 * - Contato e redes sociais: telefones, e-mail, endereço, links das redes e a
 *   chave do Google Maps do mapa da página de contato;
 * - Página inicial: topo: os textos da faixa azul e os livros do carrossel.
 * Os valores padrão são os mesmos que os modelos usam quando nada foi salvo.
 */

if (! defined('ABSPATH')) {
    exit;
}

add_action('customize_register', function (WP_Customize_Manager $personalizar): void {
    $personalizar->add_section('conexao_contato', [
        'title' => 'Contato e redes sociais',
        'priority' => 30,
    ]);

    $texto = 'sanitize_text_field';
    $campos = [
        'conexao_whatsapp' => ['WhatsApp (só números, com DDI e DDD)', '5562994128344', static fn ($v) => preg_replace('/\D+/', '', (string) $v), 'text', ''],
        'conexao_telefones' => ['Telefones (separados por /)', '62 99412-8344', $texto, 'text', ''],
        'conexao_email' => ['E-mail de contato', 'contato@conexaoeditora.com.br', 'sanitize_email', 'email', ''],
        'conexao_email_rh' => ['E-mail que recebe os currículos', '', 'sanitize_email', 'email', 'Aparece na página Trabalhe conosco. Em branco, usa o e-mail de contato.'],
        'conexao_horario' => ['Horário de atendimento', 'Seg. a sex: 8h às 18h', $texto, 'text', ''],
        'conexao_endereco' => ['Endereço', 'Rua 227 A, 20 — Setor Leste Universitário, Goiânia - GO', $texto, 'text', 'É por ele que o mapa encontra a editora.'],
        'conexao_instagram' => ['Instagram (link do perfil)', '', 'esc_url_raw', 'url', ''],
        'conexao_facebook' => ['Facebook (link da página)', '', 'esc_url_raw', 'url', ''],
        'conexao_youtube' => ['YouTube (link do canal)', '', 'esc_url_raw', 'url', ''],
        'conexao_maps_chave' => ['Chave do Google Maps', '', $texto, 'text', 'Chave da Maps JavaScript API (com a Geocoding API ativa), restrita ao domínio do site. Com ela, o contato mostra o mapa azul; sem ela, o mapa comum do Google.'],
        'conexao_mapa_coordenadas' => ['Coordenadas do pino (opcional)', '', static fn ($v) => preg_match('/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/', (string) $v) ? preg_replace('/\s+/', '', (string) $v) : '', 'text', 'Latitude,longitude, por exemplo -16.6721,-49.2419. Em branco, o mapa localiza pelo endereço.'],
    ];

    foreach ($campos as $chave => [$rotulo, $padrao, $limpa, $tipo, $ajuda]) {
        $personalizar->add_setting($chave, ['default' => $padrao, 'sanitize_callback' => $limpa]);
        $personalizar->add_control($chave, [
            'label' => $rotulo,
            'section' => 'conexao_contato',
            'type' => $tipo,
            'description' => $ajuda,
        ]);
    }
});

/**
 * Página inicial: topo. Textos ao lado das capas e os livros do carrossel
 * (template-parts/home/hero.php). Cada posição é uma lista com os livros
 * publicados; com todas em "Automático", o carrossel mostra os destaques.
 */
add_action('customize_register', function (WP_Customize_Manager $personalizar): void {
    $personalizar->add_section('conexao_inicio_topo', [
        'title' => 'Página inicial: topo',
        'description' => 'Textos da faixa azul da página inicial e os livros do carrossel ao lado.',
        'priority' => 29,
    ]);

    $textos = [
        'conexao_hero_titulo' => ['Título (primeira linha)', 'Grandes histórias', 'sanitize_text_field', 'text'],
        'conexao_hero_titulo_forte' => ['Título (segunda linha, em negrito)', 'conectam pessoas.', 'sanitize_text_field', 'text'],
        'conexao_hero_texto' => ['Texto', 'Descubra livros que inspiram conhecimento, despertam novas ideias e aproximam leitores de histórias que fazem a diferença.', 'sanitize_textarea_field', 'textarea'],
    ];

    foreach ($textos as $chave => [$rotulo, $padrao, $limpa, $tipo]) {
        $personalizar->add_setting($chave, ['default' => $padrao, 'sanitize_callback' => $limpa]);
        $personalizar->add_control($chave, [
            'label' => $rotulo,
            'section' => 'conexao_inicio_topo',
            'type' => $tipo,
        ]);
    }

    $livros = [0 => 'Automático'];

    foreach (get_posts([
        'post_type' => 'product',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ]) as $livro) {
        $livros[$livro->ID] = wp_strip_all_tags($livro->post_title);
    }

    for ($i = 1; $i <= 8; $i++) {
        $chave = 'conexao_hero_livro_'.$i;

        $personalizar->add_setting($chave, [
            'default' => 0,
            // só vale livro da lista: publicado na hora em que a escolha foi salva
            'sanitize_callback' => static fn ($valor) => isset($livros[(int) $valor]) ? (int) $valor : 0,
        ]);
        $personalizar->add_control($chave, [
            'label' => 'Carrossel: livro '.$i,
            'section' => 'conexao_inicio_topo',
            'type' => 'select',
            'choices' => $livros,
            'description' => $i === 1
                ? 'Escolha os livros na ordem em que devem aparecer. As posições em "Automático" ficam de fora; com todas em "Automático", o carrossel mostra os livros em destaque.'
                : '',
        ]);
    }
});
