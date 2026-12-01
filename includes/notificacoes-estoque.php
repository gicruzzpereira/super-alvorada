<?php if (isset($_SESSION['aviso_estoque_status'])): ?>
    <p role="status"><?=h($_SESSION['aviso_estoque_status'])?></p>
    <?php unset($_SESSION['aviso_estoque_status']); ?>
<?php endif; ?>
<?php foreach ($avisosDaConta as $aviso): ?>
    <div class="profile-notification">
        <span class="profile-notification-dot" aria-hidden="true"></span>
        <div>
            <strong><?=h($aviso['nome'])?></strong>
            <?php if ($aviso['disponivel']): ?>
                <a href="<?=h(linkProdutoEstoque($aviso['slug'], (int)$aviso['id_produto']))?>">Voltou ao estoque · Ver produto</a>
            <?php else: ?>
                <small><?=$aviso['reposicao_em'] ? 'O produto voltou e esgotou novamente.' : 'Aguardando reposição'?></small>
            <?php endif; ?>
            <form method="post" action="/cliente/aviso-estoque.php">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="produto" value="<?=(int)$aviso['id_produto']?>">
                <button class="button light" type="submit" name="cancelar" value="1">Remover aviso</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>
