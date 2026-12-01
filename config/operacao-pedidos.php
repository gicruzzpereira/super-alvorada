<?php
declare(strict_types=1);

function registrarAuditoria(PDO $pdo, int $usuario, ?int $pedido, string $acao, string $detalhes = ''): void
{
    $pdo->prepare('INSERT INTO auditoria(id_usuario,id_pedido,acao,detalhes) VALUES(?,?,?,?)')
        ->execute([$usuario,$pedido,$acao,$detalhes]);
}

function iniciarSeparacao(PDO $pdo, int $pedido, int $separador): void
{
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare("UPDATE pedidos SET status='em_separacao',id_separador=?
            WHERE id_pedido=? AND status='pendente' AND (id_separador IS NULL OR id_separador=?)");
        $update->execute([$separador,$pedido,$separador]);
        if (!$update->rowCount()) throw new DomainException('Pedido já assumido ou indisponível para separação.');
        registrarAuditoria($pdo,$separador,$pedido,'Separação iniciada');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function cancelarPedidoOperacional(PDO $pdo, int $pedido, int $usuario, bool $admin = false): bool
{
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT * FROM pedidos WHERE id_pedido=? FOR UPDATE');
        $query->execute([$pedido]);
        $order = $query->fetch();
        $allowed = $order && ($admin
            ? in_array($order['status'], ['pendente','em_separacao','aguardando_aprovacao'], true)
            : (int)$order['id_cliente'] === $usuario && $order['status'] === 'pendente');
        if (!$allowed) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare("UPDATE pedidos SET status='cancelado' WHERE id_pedido=?")->execute([$pedido]);
        $pdo->prepare('UPDATE produtos p JOIN (
            SELECT id_produto, SUM(qtd_solicitada) AS quantidade FROM itens_pedido WHERE id_pedido=? GROUP BY id_produto
        ) i USING(id_produto) SET p.estoque_qtd=p.estoque_qtd+i.quantidade')->execute([$pedido]);
        if ($order['id_cupom']) {
            $release = $pdo->prepare('UPDATE cupons_clientes SET id_pedido=NULL,usado_em=NULL WHERE id_pedido=? AND id_cupom=?');
            $release->execute([$pedido,$order['id_cupom']]);
            if ($release->rowCount()) $pdo->prepare('UPDATE cupons SET usos=GREATEST(usos-1,0) WHERE id_cupom=?')->execute([$order['id_cupom']]);
        }
        registrarAuditoria($pdo,$usuario,$pedido,'Pedido cancelado',$admin ? 'Pela administração' : 'Pelo cliente');
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function responderAjustePedido(PDO $pdo, int $item, int $cliente, bool $aceito): void
{
    $pdo->beginTransaction();
    try {
        $order = $pdo->prepare("SELECT p.id_pedido FROM pedidos p JOIN itens_pedido i USING(id_pedido)
            WHERE i.id_item=? AND p.id_cliente=? AND p.status='aguardando_aprovacao' FOR UPDATE");
        $order->execute([$item,$cliente]);
        $pedido = $order->fetchColumn();
        if (!$pedido) throw new DomainException('Esta aprovação não está disponível.');
        $response = $pdo->prepare('UPDATE respostas_item SET cliente_aprovou=?,respondido_em=NOW() WHERE id_item=? AND cliente_aprovou IS NULL');
        $response->execute([(int)$aceito,$item]);
        if (!$response->rowCount()) throw new DomainException('Esta aprovação já foi respondida.');
        if (!$aceito) $pdo->prepare("UPDATE itens_pedido SET status_item='em_falta',qtd_separada=0,substituido_id_produto=NULL,preco_substituicao=NULL WHERE id_item=?")->execute([$item]);
        $pdo->prepare("UPDATE pedidos SET status='em_separacao' WHERE id_pedido=? AND NOT EXISTS (
            SELECT 1 FROM respostas_item r JOIN itens_pedido i USING(id_item) WHERE i.id_pedido=? AND r.cliente_aprovou IS NULL
        )")->execute([$pedido,$pedido]);
        registrarAuditoria($pdo,$cliente,(int)$pedido,'Ajuste de pedido respondido',$aceito ? 'Aprovado' : 'Recusado');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function separarPedido(PDO $pdo, int $pedido, int $separador, array $dados, bool $concluir): string
{
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare("SELECT * FROM pedidos WHERE id_pedido=? AND status IN ('pendente','em_separacao')
            AND (id_separador IS NULL OR id_separador=?) FOR UPDATE");
        $query->execute([$pedido,$separador]);
        $order = $query->fetch();
        if (!$order) throw new DomainException('Pedido indisponível para esta conta.');
        $query = $pdo->prepare('SELECT i.*,p.tipo_medida,p.id_categoria,r.cliente_aprovou
            FROM itens_pedido i JOIN produtos p USING(id_produto) LEFT JOIN respostas_item r USING(id_item)
            WHERE i.id_pedido=? ORDER BY i.id_item');
        $query->execute([$pedido]);
        $items = $query->fetchAll();
        if (!$items) throw new DomainException('O pedido não tem itens para separar.');
        $stock = [];
        $subtotal = 0.0;
        $hasItems = false;
        $pending = false;
        $explicitChecklist = isset($dados['checklist']);
        foreach ($items as $item) {
            $id = (int)$item['id_item'];
            $checked = !$explicitChecklist || isset($dados['conferido'][$id]);
            if ($concluir && !$checked) throw new DomainException('Confira todos os itens antes de liberar o pedido.');
            $original = (int)$item['id_produto'];
            $replacement = (int)($dados['substituto'][$id] ?? 0);
            $raw = $dados['peso'][$id] ?? null;
            $missing = isset($dados['falta'][$id]) && !$replacement;
            $qty = $missing ? 0.0 : filter_var($raw, FILTER_VALIDATE_FLOAT);
            if ($qty === false || (!$missing && $qty <= 0) || $qty > 9999999
                || ($item['tipo_medida'] === 'UN' && floor($qty) !== $qty)) {
                throw new DomainException('Informe uma quantidade válida ou marque o item em falta.');
            }
            $qty = round($qty, 3);
            $hasItems = $hasItems || $qty > 0;
            if (!$missing && $qty <= 0) throw new DomainException('Informe uma quantidade maior que zero.');
            $same = $replacement === (int)$item['substituido_id_produto'] && $qty === (float)$item['qtd_separada'];
            $price = null;
            if ($replacement) {
                $candidate = $pdo->prepare('SELECT preco_unitario FROM produtos WHERE id_produto=? AND id_categoria=? AND tipo_medida=? AND ativo=1 AND estoque_qtd>0');
                $candidate->execute([$replacement,$item['id_categoria'],$item['tipo_medida']]);
                $currentPrice = $candidate->fetchColumn();
                if ($replacement === $original || $currentPrice === false) throw new DomainException('Selecione um substituto disponível da mesma categoria e unidade.');
                $price = $same && $item['preco_substituicao'] !== null ? $item['preco_substituicao'] : $currentPrice;
            }
            $status = $missing ? 'em_falta' : ($replacement ? 'substituido' : 'separado');
            $pdo->prepare('UPDATE itens_pedido SET qtd_separada=?,status_item=?,substituido_id_produto=?,preco_substituicao=?,conferido=? WHERE id_item=?')
                ->execute([$qty,$status,$replacement ?: null,$price,(int)$checked,$id]);
            $needsApproval = !$missing && ($replacement || ($item['tipo_medida']==='KG' && $qty > (float)$item['qtd_solicitada']*1.15));
            if ($needsApproval && (!$same || (int)$item['cliente_aprovou'] !== 1)) {
                $pending = true;
                $pdo->prepare('INSERT INTO respostas_item(id_item,motivo) VALUES(?,?) ON DUPLICATE KEY UPDATE
                    motivo=VALUES(motivo),cliente_aprovou=NULL,respondido_em=NULL')
                    ->execute([$id,$replacement ? 'Substituição proposta' : 'Ajuste de peso acima de 15%']);
            } elseif (!$needsApproval) {
                $pdo->prepare('DELETE FROM respostas_item WHERE id_item=?')->execute([$id]);
            }
            $stock[$original] = ($stock[$original] ?? 0) + (float)$item['qtd_solicitada'];
            $selected = $replacement ?: $original;
            $stock[$selected] = ($stock[$selected] ?? 0) - $qty;
            $subtotal += round($qty * (float)($price ?? $item['preco_aplicado']), 2);
        }
        $status = $pending ? 'aguardando_aprovacao' : 'em_separacao';
        if (!$pending && $concluir) {
            if (!$hasItems) {
                throw new DomainException('Todos os itens estão em falta. Solicite o cancelamento à administração.');
            }
            ksort($stock);
            $adjust = $pdo->prepare('UPDATE produtos SET estoque_qtd=estoque_qtd+? WHERE id_produto=? AND estoque_qtd+?>=0');
            foreach ($stock as $product => $delta) {
                $delta = round($delta,3);
                if ($delta === 0.0) continue;
                $adjust->execute([$delta,$product,$delta]);
                if (!$adjust->rowCount()) throw new DomainException('Estoque insuficiente para as quantidades separadas.');
            }
            $discount = min((float)$order['valor_desconto'],$subtotal);
            if ($order['id_cupom']) {
                $coupon = $pdo->prepare('SELECT tipo,valor FROM cupons WHERE id_cupom=?');
                $coupon->execute([$order['id_cupom']]);
                $rule = $coupon->fetch();
                if (($rule['tipo'] ?? '') === 'frete_gratis') $discount = (float)$order['valor_frete'];
                if (($rule['tipo'] ?? '') === 'percentual') $discount = min($subtotal,round($subtotal*(float)$rule['valor']/100,2));
            }
            $pdo->prepare('UPDATE pedidos SET valor_subtotal=?,valor_desconto=?,valor_total=? WHERE id_pedido=?')
                ->execute([$subtotal,$discount,max(0,$subtotal+(float)$order['valor_frete']-$discount),$pedido]);
            $status = 'pronto';
        }
        $pdo->prepare('UPDATE pedidos SET status=?,id_separador=? WHERE id_pedido=?')->execute([$status,$separador,$pedido]);
        $message = match ($status) {
            'pronto' => $order['modalidade_entrega']==='retirada' ? 'Pedido pronto para retirada.' : 'Pedido pronto para coleta pelo entregador.',
            'aguardando_aprovacao' => 'Ajustes enviados ao cliente para aprovação.',
            default => 'Separação salva.',
        };
        registrarAuditoria($pdo,$separador,$pedido,'Separação atualizada',$message);
        $pdo->commit();
        return $message;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function atualizarEntregaOperacional(PDO $pdo, int $pedido, int $entregador, string $acao, string $dado = ''): string
{
    $condition = "id_pedido=? AND modalidade_entrega<>'retirada'";
    [$sql,$params,$message] = match ($acao) {
        'assumir' => ["UPDATE pedidos SET id_entregador=?,status='em_transito',coleta_confirmada_em=NULL
            WHERE $condition AND status='pronto' AND id_entregador IS NULL", [$entregador,$pedido], 'Entrega assumida. Confirme a coleta no supermercado.'],
        'coletar' => ["UPDATE pedidos SET coleta_confirmada_em=NOW()
            WHERE $condition AND status='em_transito' AND id_entregador=? AND coleta_confirmada_em IS NULL", [$pedido,$entregador], 'Coleta confirmada.'],
        'entregar' => ["UPDATE pedidos SET status='entregue'
            WHERE $condition AND status='em_transito' AND id_entregador=? AND coleta_confirmada_em IS NOT NULL AND pin_entrega=?", [$pedido,$entregador,$dado], 'Entrega concluída.'],
        'problema' => ["UPDATE pedidos SET status='problema',observacao_problema=?
            WHERE $condition AND status='em_transito' AND id_entregador=?", [$dado,$pedido,$entregador], 'Problema registrado.'],
        default => throw new DomainException('Ação inválida.'),
    };
    if ($acao==='entregar' && !preg_match('/^[0-9]{6}$/D',$dado)) throw new DomainException('Informe o código de entrega de seis dígitos.');
    if ($acao==='problema' && ($dado==='' || mb_strlen($dado)>500)) throw new DomainException('Descreva o problema em até 500 caracteres.');
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare($sql);
        $update->execute($params);
        if (!$update->rowCount()) throw new DomainException('Pedido indisponível para esta ação ou código incorreto.');
        registrarAuditoria($pdo,$entregador,$pedido,$message,$acao==='problema' ? $dado : '');
        $pdo->commit();
        return $message;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
