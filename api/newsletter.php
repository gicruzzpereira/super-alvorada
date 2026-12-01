<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/email.php';

if ($_SERVER['REQUEST_METHOD']!=='POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
validarCsrf();
$return = ($_POST['newsletter_return'] ?? '')==='home' ? '/#newsletter' : '/cliente/carrinho.php#newsletter';
$email = is_string($_POST['newsletter_email'] ?? null) ? trim($_POST['newsletter_email']) : '';

if (strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
    $message = 'Digite um e-mail válido para se inscrever.';
} else {
    try {
        $pdo = db();
        $pdo->prepare('INSERT INTO newsletter_inscritos(email) VALUES(?) ON DUPLICATE KEY UPDATE ativo=1')->execute([$email]);
        $claim = $pdo->prepare('UPDATE newsletter_inscritos SET ultima_tentativa_em=UTC_TIMESTAMP()
            WHERE email=? AND boas_vindas_enviadas_em IS NULL
            AND (ultima_tentativa_em IS NULL OR ultima_tentativa_em<=UTC_TIMESTAMP()-INTERVAL 5 MINUTE)');
        $claim->execute([$email]);
        if (!$claim->rowCount()) {
            $message = 'Sua inscrição na newsletter já está ativa.';
        } else {
            try {
                enviarEmailNewsletter($email);
                $pdo->prepare('UPDATE newsletter_inscritos SET boas_vindas_enviadas_em=UTC_TIMESTAMP() WHERE email=?')->execute([$email]);
                $message = 'Inscrição confirmada. Enviamos um e-mail de boas-vindas com o link das ofertas.';
            } catch (Throwable $error) {
                error_log('Newsletter: '.get_class($error).' · '.$error->getMessage());
                $message = 'Sua inscrição foi salva. O e-mail de boas-vindas está indisponível no momento.';
            }
        }
    } catch (Throwable $error) {
        error_log('Inscrição na newsletter: '.get_class($error));
        $message = 'Não foi possível concluir a inscrição agora. Tente novamente.';
    }
}
$_SESSION['newsletter_message'] = $message;
header('Location: '.$return,true,303);
