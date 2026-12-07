<?php
/**
 * Caixa de compra e frete da página do livro (coluna da direita do Figma).
 * $args['produto']: o produto da loja (simples ou com formatos).
 * $args['frete']: false na página do capítulo, que no Figma não tem o frete.
 */

if (! defined('ABSPATH')) {
    exit;
}

/** @var WC_Product $produto */
$produto = $args['produto'];
$id = $produto->get_id();
$parcelas = 6;
// livro que a loja vende só em e-book não tem frete a calcular
$com_frete = ($args['frete'] ?? true) && conexao_fisico_a_venda($produto);
// formatos vendidos em outro site (impresso na SBUS, e-book na Amazon...): formato => link
$fora = conexao_formatos_fora($produto);
$fora_inicial = $fora ? conexao_formato_fora_inicial($produto) : '';
$pedido = isset($_GET['attribute_pa_formato']) ? sanitize_title(wp_unslash($_GET['attribute_pa_formato'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

if ($pedido !== '' && in_array($pedido, conexao_formatos_da_loja($produto), true)) {
    $fora_inicial = '';
}

// sem nenhuma variação com preço o WooCommerce não monta o formulário: a escolha de formato sai daqui
$sem_formulario = $fora && ! $produto->get_available_variations();
$rotulos_formato = ['impresso' => 'Impresso', 'e-book' => 'E-book', 'impresso-e-book' => 'Impresso + E-book'];

// topo da caixa: o preço geral do livro ou, se a página abre num formato vendido em outro
// site, o preço cadastrado nesse formato (sem parcelas, que são condição da loja)
$preco_geral = conexao_preco_livro($produto);
$preco_aberto = $fora_inicial !== '' ? conexao_preco_formato_fora($produto, $fora_inicial) : $preco_geral;
$precos_loja = $produto->is_type('variable') ? array_filter(conexao_precos_da_loja($produto)) : [(float) $produto->get_price()];
$base = $precos_loja ? (float) min($precos_loja) : 0.0;
$parcelas_geral = $base > 0 ? sprintf('ou %dx de %s sem juros', $parcelas, wc_price($base / $parcelas)) : '';

// o formulário do WooCommerce (formatos) lê o produto global
$GLOBALS['product'] = $produto;
?>
<div class="livro-caixa">
    <?php // a página abre no primeiro formato do layout; se ele é vendido em outro site, o botão já nasce levando para lá (theme.js cuida da troca) ?>
    <div class="compra livro-compra" data-compra data-parcelas="<?php echo esc_attr($parcelas); ?>"<?php echo $fora_inicial !== '' ? ' data-formato-fora="'.esc_attr($fora_inicial).'"' : ''; ?>>
        <?php conexao_erros_da_compra(); ?>

        <?php // data-geral guarda o preço e as parcelas do livro, para o theme.js voltar a eles ao sair do formato de outro site ?>
        <p class="livro-compra__preco" data-compra-preco<?php echo $fora ? ' data-geral="'.esc_attr($preco_geral).'"' : ''; ?>><?php echo wp_kses_post($preco_aberto); ?></p>

        <p class="livro-compra__parcelas" data-compra-parcelas<?php echo $fora ? ' data-geral="'.esc_attr($parcelas_geral).'"' : ''; ?>><?php echo $fora_inicial !== '' ? '' : wp_kses_post($parcelas_geral); ?></p>

        <?php if ($sem_formulario) : ?>
            <div class="formatos-fora" data-formatos-fora>
                <div class="formatos">
                    <p class="formatos__titulo">Formato</p>
                    <?php foreach ($rotulos_formato as $formato => $rotulo) : ?>
                        <?php if (isset($fora[$formato])) : ?>
                            <label class="formatos__opcao">
                                <input type="radio" name="formato-fora" value="<?php echo esc_attr($formato); ?>"<?php checked($formato, $fora_inicial); ?>>
                                <span><?php echo esc_html($rotulo); ?></span>
                            </label>
                        <?php else : ?>
                            <label class="formatos__opcao formatos__opcao--indisponivel" title="Formato indisponível para este livro">
                                <input type="radio" name="formato-fora" disabled>
                                <span><?php echo esc_html($rotulo); ?></span>
                            </label>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="variations_button">
                    <?php conexao_botoes_formatos_fora($produto); ?>
                </div>
            </div>
        <?php elseif ($produto->is_type('variable')) : ?>
            <?php woocommerce_template_single_add_to_cart(); ?>
        <?php else : ?>
            <?php
            // livro vendido num formato só: a caixa mostra os três formatos do layout,
            // com o do livro marcado e os que ele não tem apagados, como nos demais
            $formato_unico = $produto->is_virtual() ? 'e-book' : 'impresso';
            ?>
            <div class="formatos">
                <p class="formatos__titulo">Formato</p>
                <?php foreach ($rotulos_formato as $formato => $rotulo) : ?>
                    <?php if ($formato === $formato_unico) : ?>
                        <label class="formatos__opcao">
                            <input type="radio" name="formato-unico" checked>
                            <span><?php echo esc_html($rotulo); ?></span>
                        </label>
                    <?php else : ?>
                        <label class="formatos__opcao formatos__opcao--indisponivel" title="Formato indisponível para este livro">
                            <input type="radio" name="formato-unico" disabled>
                            <span><?php echo esc_html($rotulo); ?></span>
                        </label>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <form class="compra__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url($produto->get_permalink()); ?>">
                <?php if ($produto->is_purchasable() && $produto->is_in_stock()) : ?>
                    <div class="quantity">
                        <label class="tela-leitor" for="compra-qtd">Quantidade</label>
                        <input class="input-text qty" type="number" id="compra-qtd" name="quantity" value="1" min="1" step="1" inputmode="numeric">
                    </div>

                    <?php conexao_botao_compra_principal($produto); ?>

                    <button class="btn btn--contorno btn--bloco livro-compra__carrinho" type="submit" name="add-to-cart" value="<?php echo esc_attr($id); ?>">Adicionar ao carrinho</button>
                <?php elseif (conexao_venda_externa($produto)) : ?>
                    <?php conexao_botao_compra_principal($produto); ?>
                <?php else : ?>
                    <p class="compra__indisponivel">Este título está indisponível no momento.</p>
                <?php endif; ?>
            </form>
        <?php endif; ?>

        <p class="livro-compra__seguro"><?php echo conexao_livro_svg('cadeado'); // phpcs:ignore WordPress.Security.EscapeOutput ?> Compra segura</p>

        <?php if ($fora) : ?>
            <p class="livro-compra__fora-nota">Este formato é vendido em outro site. O botão “Comprar agora” abre a página de compra.</p>
        <?php endif; ?>
    </div>

    <?php if ($com_frete) : ?>
    <div class="frete livro-frete" data-frete data-produto="<?php echo esc_attr($id); ?>"
         data-nonce="<?php echo esc_attr(wp_create_nonce('conexao_frete')); ?>">
        <p class="livro-frete__titulo"><?php echo conexao_livro_svg('pin'); // phpcs:ignore WordPress.Security.EscapeOutput ?> Frete e prazo</p>

        <div class="livro-frete__linha">
            <label class="tela-leitor" for="frete-cep">CEP</label>
            <input type="text" id="frete-cep" inputmode="numeric" placeholder="Digite seu CEP" maxlength="9" data-frete-cep>
            <button class="livro-frete__calcular" type="button" data-frete-calcular>Calcular</button>
        </div>

        <div class="frete__resposta" data-frete-resposta role="status"></div>
    </div>
    <?php endif; ?>
</div>
