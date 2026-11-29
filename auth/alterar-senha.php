<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/senha.php';

$routes = [
    'cliente' => '/cliente/perfil.php',
    'admin' => '/admin/painel.php',
    'separador' => '/separacao/painel.php',
    'entregador' => '/entrega/painel.php',
    'visitante' => '/',
];
verificarAcesso(array_keys($routes));
$back = $routes[$_SESSION['usuario']['perfil']];
$success = $_SESSION['senha_alterada'] ?? false;
unset($_SESSION['senha_alterada']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    try {
        alterarSenhaDaConta(db(), (int)$_SESSION['usuario']['id_usuario'], $_POST);
        $_SESSION['senha_alterada'] = true;
        header('Location: /auth/alterar-senha.php', true, 303);
        exit;
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = 'Não foi possível alterar a senha. Tente novamente.';
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alterar senha · Alvorada</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=80">
</head>
<body class="profile-page">
<main class="container" style="max-width: 520px; padding-block: 24px">
    <a class="button light" href="<?=h($back)?>">Voltar à minha conta</a>
    <?php if($success):?><p class="notice" role="status">Senha alterada com sucesso.</p><?php endif;?>
    <?php if($error):?><p class="notice" role="alert"><?=h($error)?></p><?php endif;?>
    <?php require __DIR__.'/../includes/form-alterar-senha.php'; ?>
</main>
<?php require __DIR__.'/../includes/site-footer.php'; ?>
</body>
</html>
