<?php

function salvarCupomAdmin(PDO $pdo, array $input): void
{
    $id = filter_var($input['id_cupom'] ?? 0, FILTER_VALIDATE_INT);
    $code = strtoupper(trim((string)($input['codigo'] ?? '')));
    $title = trim((string)($input['titulo'] ?? ''));
    $description = trim((string)($input['descricao'] ?? ''));
    $type = $input['tipo'] ?? '';
    $value = $type === 'frete_gratis' ? 0.0 : filter_var($input['valor'] ?? null, FILTER_VALIDATE_FLOAT);
    $minimum = filter_var(($input['pedido_minimo'] ?? '') === '' ? '0' : $input['pedido_minimo'], FILTER_VALIDATE_FLOAT);
    $validity = trim((string)($input['validade'] ?? '')) ?: null;
    $limitField = trim((string)($input['limite_usos'] ?? ''));
    $limit = $limitField === '' ? null : filter_var($limitField, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    $active = isset($input['ativo']) || !isset($input['id_cupom']) ? 1 : 0;

    if ($id === false || $id < 0 || !preg_match('/^[A-Z0-9_-]{3,40}$/', $code)
        || $title === '' || mb_strlen($title) > 100 || mb_strlen($description) > 255
        || !in_array($type, ['percentual','fixo','frete_gratis'], true)
        || $value === false || ($type !== 'frete_gratis' && $value < .01) || $value > ($type === 'percentual' ? 100 : 99999999.99)
        || $minimum === false || $minimum < 0 || $minimum > 99999999.99 || $limit === false) {
        throw new InvalidArgumentException('Confira o código, os campos do desconto e o limite de usos.');
    }
    if ($validity !== null) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $validity);
        if (!$date || $date->format('Y-m-d') !== $validity || substr($validity, 0, 4) < '1000') {
            throw new InvalidArgumentException('Informe uma data de validade válida.');
        }
    }

    $fields = [$code,$title,$description,$type,$value,$minimum,$validity,$limit,$active];
    if ($id === 0) {
        $pdo->prepare('INSERT INTO cupons(codigo,titulo,descricao,tipo,valor,pedido_minimo,validade,limite_usos,ativo) VALUES(?,?,?,?,?,?,?,?,?)')->execute($fields);
        return;
    }

    $exists = $pdo->prepare('SELECT id_cupom FROM cupons WHERE id_cupom=?');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) throw new InvalidArgumentException('Cupom não encontrado.');
    $pdo->prepare('UPDATE cupons SET codigo=?,titulo=?,descricao=?,tipo=?,valor=?,pedido_minimo=?,validade=?,limite_usos=?,ativo=? WHERE id_cupom=?')->execute([...$fields,$id]);
}
