<?php
declare(strict_types=1);
require_once __DIR__.'/senha.php';

function emitirRecuperacaoSenha(PDO $pdo, string $email): ?string
{
    $pdo->beginTransaction();
    try {
        $account = $pdo->prepare("SELECT id_usuario,senha FROM usuarios WHERE email=? AND perfil<>'visitante' FOR UPDATE");
        $account->execute([$email]);
        $user = $account->fetch();
        if (!$user) {
            $pdo->commit();
            return null;
        }
        $recent = $pdo->prepare('SELECT 1 FROM recuperacoes_senha WHERE id_usuario=? AND criado_em>UTC_TIMESTAMP()-INTERVAL 2 MINUTE');
        $recent->execute([$user['id_usuario']]);
        if ($recent->fetchColumn()) {
            $pdo->commit();
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO recuperacoes_senha (id_usuario,token_hash,senha_fingerprint,criado_em,expira_em)
            VALUES(?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 30 MINUTE)
            ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),senha_fingerprint=VALUES(senha_fingerprint),criado_em=VALUES(criado_em),expira_em=VALUES(expira_em)')
            ->execute([$user['id_usuario'],hash('sha256',$token),hash('sha256',$user['senha'])]);
        $pdo->commit();
        return $token;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function consultarRecuperacaoSenha(PDO $pdo, string $token, bool $lock = false): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    $query = $pdo->prepare('SELECT u.id_usuario,u.senha,r.senha_fingerprint FROM recuperacoes_senha r
        JOIN usuarios u USING(id_usuario) WHERE r.token_hash=? AND r.expira_em>UTC_TIMESTAMP() AND u.perfil<>\'visitante\''.($lock ? ' FOR UPDATE' : ''));
    $query->execute([hash('sha256',$token)]);
    $account = $query->fetch();
    return $account && hash_equals($account['senha_fingerprint'],hash('sha256',$account['senha'])) ? $account : null;
}

function redefinirSenha(PDO $pdo, string $token, array $input): void
{
    $new = validarNovaSenha($input);
    $hash = password_hash($new,PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        $account = consultarRecuperacaoSenha($pdo,$token,true);
        if (!$account) throw new DomainException('Este link é inválido ou expirou. Solicite um novo.');
        $pdo->prepare('UPDATE usuarios SET senha=? WHERE id_usuario=?')->execute([$hash,$account['id_usuario']]);
        $pdo->prepare('DELETE FROM recuperacoes_senha WHERE id_usuario=?')->execute([$account['id_usuario']]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
