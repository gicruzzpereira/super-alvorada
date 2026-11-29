<?php
$couponId = filter_input(INPUT_GET, 'editar_cupom', FILTER_VALIDATE_INT);
$editingCoupon = null;
foreach ($coupons as $couponRow) {
    if ((int)$couponRow['id_cupom'] === $couponId) {
        $editingCoupon = $couponRow;
        break;
    }
}
$fields = $editingCoupon ?? [];
?>
<form method="post" action="/admin/painel.php#cupons" class="form" id="novo-cupom">
    <input type="hidden" name="csrf" value="<?=h(csrf())?>">
    <input type="hidden" name="acao" value="cupom">
    <input type="hidden" name="id_cupom" value="<?=(int)($fields['id_cupom'] ?? 0)?>">
    <h3><?=$editingCoupon ? 'Editar cupom' : 'Novo cupom'?></h3>
    <div class="form-row">
        <label>Código<input name="codigo" maxlength="40" pattern="[A-Za-z0-9_\-]{3,40}" value="<?=h($fields['codigo'] ?? '')?>" required></label>
        <label>Nome da oferta<input name="titulo" maxlength="100" value="<?=h($fields['titulo'] ?? '')?>" required></label>
    </div>
    <label>Descrição<textarea name="descricao" maxlength="255"><?=h($fields['descricao'] ?? '')?></textarea></label>
    <div class="form-row">
        <label>Tipo de desconto<select name="tipo">
            <option value="percentual">Porcentagem (%)</option>
            <option value="fixo" <?=($fields['tipo'] ?? '') === 'fixo' ? 'selected' : ''?>>Valor fixo (R$)</option>
            <option value="frete_gratis" <?=($fields['tipo'] ?? '') === 'frete_gratis' ? 'selected' : ''?>>Frete grátis</option>
        </select></label>
        <label>Valor do desconto<input name="valor" type="number" min="0.01" step="0.01" value="<?=h(($fields['tipo'] ?? '') === 'frete_gratis' ? '' : ($fields['valor'] ?? ''))?>"></label>
    </div>
    <div class="form-row">
        <label>Pedido mínimo (R$)<input name="pedido_minimo" type="number" min="0" step="0.01" value="<?=h($fields['pedido_minimo'] ?? '0')?>"></label>
        <label>Validade<input name="validade" type="date" value="<?=h($fields['validade'] ?? '')?>"></label>
    </div>
    <label>Limite total de usos<input name="limite_usos" type="number" min="1" max="2147483647" value="<?=h((string)($fields['limite_usos'] ?? ''))?>" placeholder="Sem limite"></label>
    <label><input type="checkbox" name="ativo" value="1" <?=($fields['ativo'] ?? 1) ? 'checked' : ''?>> Cupom ativo</label>
    <p class="muted">Um cupom por pedido e um uso de cada cupom por cliente. Para frete grátis, o valor do desconto é calculado pela tarifa de entrega.</p>
    <div><button type="submit"><?=$editingCoupon ? 'Salvar alterações' : 'Criar cupom'?></button>
    <?php if ($editingCoupon): ?><a class="button light" href="/admin/painel.php#cupons">Cancelar edição</a><?php endif; ?></div>
</form>
<script>
const couponForm = document.querySelector('#novo-cupom');
const couponType = couponForm.elements.tipo;
const couponValue = couponForm.elements.valor;
function updateCouponValueField() {
    const freeShipping = couponType.value === 'frete_gratis';
    couponValue.closest('label').hidden = freeShipping;
    couponValue.disabled = freeShipping;
    couponValue.required = !freeShipping;
}
couponType.addEventListener('change', updateCouponValueField);
updateCouponValueField();
</script>
