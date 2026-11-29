<section class="profile-card profile-section" id="configuracoes">
    <div class="profile-section-heading">
        <div><span class="profile-eyebrow">SEGURANÇA</span><h2>Alterar senha</h2></div>
    </div>
    <form method="post" class="profile-form">
        <input type="hidden" name="csrf" value="<?=h(csrf())?>">
        <input type="hidden" name="acao" value="senha">
        <label>Senha atual<input type="password" name="senha_atual" autocomplete="current-password" required></label>
        <label>Nova senha<input type="password" name="senha_nova" minlength="8" autocomplete="new-password" required></label>
        <label>Confirme a nova senha<input type="password" name="senha_confirmacao" minlength="8" autocomplete="new-password" required></label>
        <button class="profile-primary-button" type="submit">Atualizar senha</button>
    </form>
</section>
