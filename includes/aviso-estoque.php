<?php
$idAvisoProduto = (int)$avisoProduto;
$linkAvisoProduto = linkProdutoEstoque($avisoCategoria, $idAvisoProduto);
?>
<p class="muted"><strong>Indisponível no momento</strong></p>
<?php if ($idAvisoProduto > 0 && permiteAvisoEstoque($produtoAviso)): ?>
    <?php if (isset($avisosDaConta[$idAvisoProduto])): ?>
        <a class="button light" href="/cliente/perfil.php#notificacoes">Aviso ativado</a>
    <?php elseif (($_SESSION['usuario']['perfil'] ?? '') === 'cliente'): ?>
        <form class="product-actions" method="post" action="/cliente/aviso-estoque.php">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="produto" value="<?=$idAvisoProduto?>">
            <button type="submit">Avise-me quando chegar</button>
        </form>
    <?php else: ?>
        <a class="button light" href="/auth/login.php?voltar=<?=rawurlencode($linkAvisoProduto)?>">Avise-me quando chegar</a>
    <?php endif; ?>
<?php endif; ?>
