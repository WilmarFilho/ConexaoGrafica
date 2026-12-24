<?php
/**
 * Cartões numerados, três por linha. $args['itens'] = [['titulo' => ..., 'texto' => ...], ...];
 * $args['classe'] acrescenta variações, como 'trio--quatro'.
 */

if (! defined('ABSPATH')) {
    exit;
}
?>
<ol class="trio <?php echo esc_attr($args['classe'] ?? ''); ?>">
    <?php foreach (array_values($args['itens'] ?? []) as $i => $item) : ?>
        <li class="trio__cartao">
            <span class="trio__rotulo" aria-hidden="true"><?php printf('%02d', $i + 1); ?></span>
            <strong><?php echo esc_html($item['titulo']); ?></strong>
            <span class="trio__texto"><?php echo esc_html($item['texto']); ?></span>
        </li>
    <?php endforeach; ?>
</ol>
