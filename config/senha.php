<?php

function validarNovaSenha(array $input): string
{
    $new = $input['senha_nova'] ?? '';
    $confirm = $input['senha_confirmacao'] ?? '';
    if (!is_string($new) || !is_string($confirm)) {
        throw new DomainException('Preencha os campos de senha.');
    }
    if (mb_strlen($new) < 8 || strlen($new) > 72 || str_contains($new, "\0")) {
        throw new DomainException('A nova senha precisa ter pelo menos 8 caracteres e no máximo 72 bytes.');
    }
    if ($new !== $confirm) {
        throw new DomainException('A confirmação precisa ser igual à nova senha.');
    }
    return $new;
}

function alterarSenhaDaConta(PDO $pdo, int $id, array $input): void
{
    $current = $input['senha_atual'] ?? '';
    if (!is_string($current)) throw new DomainException('Preencha os campos de senha.');
    $new = validarNovaSenha($input);
    $query = $pdo->prepare('SELECT senha FROM usuarios WHERE id_usuario=?');
    $query->execute([$id]);
    $hash = $query->fetchColumn();
    if (!$hash || !password_verify($current, $hash)) {
        throw new DomainException('A senha atual não confere.');
    }
    $update = $pdo->prepare('UPDATE usuarios SET senha=? WHERE id_usuario=? AND senha=?');
    $update->execute([password_hash($new, PASSWORD_DEFAULT), $id, $hash]);
    if ($update->rowCount() !== 1) {
        throw new DomainException('A senha foi alterada em outra sessão. Confira a senha atual e tente novamente.');
    }
}
