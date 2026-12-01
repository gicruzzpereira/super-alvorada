<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/email.php';
require_once __DIR__.'/../config/recuperacao-senha.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$tokenInput = $_POST['token'] ?? $_GET['token'] ?? null;
$token = is_string($tokenInput) ? $tokenInput : '';
$reset = $tokenInput !== null;
$message = $error = '';
$validLink = false;

if ($_SERVER['REQUEST_METHOD']==='POST') {
    validarCsrf();
    try {
        if ($reset) {
            redefinirSenha(db(),$token,$_POST);
            unset($_SESSION['usuario']);
            session_regenerate_id(true);
            $_SESSION['senha_redefinida'] = true;
            header('Location: /auth/login.php',true,303);
            exit;
        }
        $email = $_POST['email'] ?? '';
        if (!is_string($email) || strlen(trim($email))>100 || !filter_var(trim($email),FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Digite um e-mail válido.');
        }
        $siteUrl = alvoradaEmailSetting('ALVORADA_SITE_URL');
        if (!filter_var($siteUrl,FILTER_VALIDATE_URL) || !in_array(parse_url($siteUrl,PHP_URL_SCHEME),['http','https'],true)
            || !alvoradaEmailSetting('ALVORADA_SMTP_HOST') || !alvoradaEmailSetting('ALVORADA_SMTP_USERNAME') || !alvoradaEmailSetting('ALVORADA_SMTP_PASSWORD')) {
            throw new DomainException('A recuperação por e-mail está indisponível no momento.');
        }
        if (time()-($_SESSION['recovery_last_request'] ?? 0)>=30) {
            $_SESSION['recovery_last_request'] = time();
            try {
                $newToken = emitirRecuperacaoSenha(db(),trim($email));
                if ($newToken !== null) enviarEmailRecuperacaoSenha(trim($email),$newToken);
            } catch (Throwable $failure) {
                error_log('Recuperação de senha: '.get_class($failure));
            }
        }
        $message = 'Se houver uma conta vinculada a esse e-mail, você receberá um link para redefinir a senha.';
    } catch (DomainException $failure) {
        $error = $failure->getMessage();
    } catch (Throwable $failure) {
        error_log('Redefinição de senha: '.get_class($failure));
        $error = 'Não foi possível redefinir a senha. Tente novamente.';
    }
}
if ($reset) {
    try {
        $validLink = consultarRecuperacaoSenha(db(),$token)!==null;
        if (!$validLink) $error = 'Este link é inválido ou expirou. Solicite um novo.';
    } catch (Throwable $failure) {
        $error = 'Não foi possível verificar o link. Tente novamente.';
    }
}
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$reset?'Redefinir senha':'Recuperar senha'?> · Alvorada</title>
<link rel="stylesheet" href="/assets/css/style.css?v=81"></head>
<body class="auth-body">
<main class="auth-shell auth-shell-login">
    <a class="auth-brand" href="/" aria-label="Voltar à loja"><img src="/assets/images/alvorada-logo.png?v=1" alt="Supermercado Alvorada"></a>
    <section class="auth-card" aria-labelledby="recovery-title">
        <h1 id="recovery-title"><?=$reset?'Crie uma nova senha':'Recuperar senha'?></h1>
        <?php if ($error): ?><p class="notice danger" role="alert"><?=h($error)?></p><?php endif; ?>
        <?php if ($message): ?><p class="notice success" role="status"><?=h($message)?></p><?php endif; ?>
        <?php if (!$reset || $validLink): ?>
            <form method="post" action="/auth/recuperar-senha.php" class="auth-form">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <?php if ($reset): ?>
                    <input type="hidden" name="token" value="<?=h($token)?>">
                    <label class="auth-field">Nova senha<input class="auth-input" type="password" name="senha_nova" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                    <label class="auth-field">Confirme a nova senha<input class="auth-input" type="password" name="senha_confirmacao" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                    <button class="auth-submit">Salvar nova senha</button>
                <?php else: ?>
                    <label class="auth-field">E-mail da conta<input class="auth-input" type="email" name="email" maxlength="100" autocomplete="email" required></label>
                    <button class="auth-submit">Enviar link de recuperação</button>
                <?php endif; ?>
            </form>
        <?php else: ?><p class="auth-switch"><a href="/auth/recuperar-senha.php">Solicitar novo link</a></p><?php endif; ?>
        <p class="auth-switch"><a href="/auth/login.php">Voltar para entrar</a></p>
    </section>
</main>
</body></html>
