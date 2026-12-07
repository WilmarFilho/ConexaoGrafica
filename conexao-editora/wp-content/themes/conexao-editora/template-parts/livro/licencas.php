<?php
/**
 * Aba "Licença" das páginas de livro e de capítulo. Recebe em $args['licencas']
 * a lista que o Hub manda (name, url, elements, statement): as Creative Commons
 * escolhidas ou "Todos os direitos reservados", que vem sem endereço.
 */

if (! defined('ABSPATH')) {
    exit;
}

$licencas = array_values(array_filter((array) ($args['licencas'] ?? []), 'is_array'));

if (! $licencas) {
    return;
}

$selos = ['zero' => '0', 'c' => '©'];
?>
<ul class="livro-licencas">
    <?php foreach ($licencas as $licenca) : ?>
        <?php
        $nome = (string) ($licenca['name'] ?? '');
        $endereco = (string) ($licenca['url'] ?? '');
        ?>
        <li class="livro-licenca">
            <span class="livro-licenca__selos" aria-hidden="true">
                <?php foreach ((array) ($licenca['elements'] ?? []) as $elemento) : ?>
                    <span class="livro-licenca__selo"><?php echo esc_html($selos[(string) $elemento] ?? strtoupper((string) $elemento)); ?></span>
                <?php endforeach; ?>
            </span>
            <span class="livro-licenca__texto">
                <strong>
                    <?php if ($endereco !== '') : ?>
                        <a href="<?php echo esc_url($endereco); ?>" target="_blank" rel="license noopener"><?php echo esc_html($nome); ?></a>
                    <?php else : ?>
                        <?php echo esc_html($nome); ?>
                    <?php endif; ?>
                </strong>
                <?php echo esc_html((string) ($licenca['statement'] ?? '')); ?>
            </span>
        </li>
    <?php endforeach; ?>
</ul>
