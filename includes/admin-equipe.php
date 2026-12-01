<h3>Editar contas da equipe</h3>
<?php foreach ($users as $member):
    if (!in_array($member['perfil'], ['separador','entregador'], true)) continue;
?>
    <details id="admin-equipe-<?=(int)$member['id_usuario']?>" data-admin-label="<?=h($member['nome'])?>" data-admin-keywords="<?=h($member['email'].' '.$member['perfil'])?>" data-admin-kind="Equipe">
        <summary><?=h($member['nome'])?> · <?=h($member['perfil'])?></summary>
        <form method="post" class="form">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="acao" value="editar_equipe">
            <input type="hidden" name="usuario" value="<?=(int)$member['id_usuario']?>">
            <div class="form-row">
                <label>Nome<input name="nome" value="<?=h($member['nome'])?>" maxlength="100" required></label>
                <label>E-mail<input type="email" name="email" value="<?=h($member['email'])?>" maxlength="100" required></label>
            </div>
            <label>Função
                <select name="perfil">
                    <option value="separador"<?=$member['perfil']==='separador'?' selected':''?>>Responsável pela separação</option>
                    <option value="entregador"<?=$member['perfil']==='entregador'?' selected':''?>>Entregador</option>
                </select>
            </label>
            <button>Salvar conta</button>
        </form>
    </details>
<?php endforeach; ?>
