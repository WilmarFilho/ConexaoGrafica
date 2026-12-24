<?php
/**
 * Mapa da editora: o do Google estilizado, com o iframe comum de reserva.
 * $args['estilo'] = 'cinza' usa o mapa cinza com o pino azul (Imprensa).
 */

if (! defined('ABSPATH')) {
    exit;
}

$cinza = ($args['estilo'] ?? '') === 'cinza';
$endereco = get_theme_mod('conexao_endereco', 'Rua 227 A, 20 — Setor Leste Universitário, Goiânia - GO');
// com as coordenadas salvas, o mapa comum aponta para o mesmo ponto do mapa estilizado
// (o endereço sozinho cai em outro trecho da Rua 227-A)
$coordenadas = (string) get_theme_mod('conexao_mapa_coordenadas', '');
$mapa = get_theme_mod('conexao_mapa', 'https://www.google.com/maps?q='.rawurlencode($coordenadas !== '' ? $coordenadas : $endereco).'&z=16&output=embed');

// com a chave do Google Maps, o mapa azul entra no lugar do iframe (que fica de reserva)
$chave_mapa = (string) get_theme_mod('conexao_maps_chave', '');
$dados_mapa = $chave_mapa !== '' ? sprintf(
    ' data-chave="%s" data-endereco="%s" data-coordenadas="%s" data-titulo="Conexão Editora"%s',
    esc_attr($chave_mapa),
    esc_attr($endereco),
    esc_attr($coordenadas),
    $cinza ? ' data-estilo="cinza"' : ''
) : '';
?>
<div class="mapa-caixa<?php echo $cinza ? ' mapa-caixa--cinza' : ''; ?>"<?php echo $dados_mapa; // phpcs:ignore WordPress.Security.EscapeOutput -- montado com esc_attr acima ?>>
    <iframe class="mapa" src="<?php echo esc_url($mapa); ?>" title="Localização da Conexão Editora"
            loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
</div>
