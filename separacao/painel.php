<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/operacao-pedidos.php';
verificarAcesso('separador');
$pdo = db();
$staff = (int)$_SESSION['usuario']['id_usuario'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    validarCsrf();
    try {
        $pedido = (int)($_POST['pedido'] ?? 0);
        $action = $_POST['acao'] ?? '';
        if ($action==='confirmar_retirada') {
            $code = (string)($_POST['codigo_retirada'] ?? '');
            $pdo->beginTransaction();
            $q = $pdo->prepare("UPDATE pedidos SET status='entregue' WHERE id_pedido=? AND modalidade_entrega='retirada' AND status='pronto' AND pin_entrega=?");
            $q->execute([$pedido,$code]);
            if (!$q->rowCount()) throw new DomainException('Código incorreto ou pedido indisponível para retirada.');
            registrarAuditoria($pdo,$staff,$pedido,'Retirada confirmada no balcão');
            $pdo->commit();
            $message = 'Retirada confirmada e pedido concluído.';
        } elseif ($action==='iniciar') {
            iniciarSeparacao($pdo,$pedido,$staff);
            $message = 'Separação iniciada.';
        } elseif (in_array($action,['salvar','concluir'],true)) {
            $message = separarPedido($pdo,$pedido,$staff,$_POST,$action==='concluir');
        } else {
            throw new DomainException('Ação inválida.');
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $message = $error instanceof DomainException ? $error->getMessage() : 'Não foi possível atualizar a separação.';
    }
    $_SESSION['staff_notice'] = $message;
    if (isset($_POST['voltar_perfil']) && !empty($pedido)) {
        header('Location: /separacao/perfil.php?pedido='.$pedido,true,303);
        exit;
    }
    $destination = match ($action ?? '') {
        'iniciar','salvar' => '/separacao/painel.php#separacao-pedido-'.$pedido,
        'concluir' => '/separacao/painel.php#separacao-pedido-'.$pedido,
        'confirmar_retirada' => '/separacao/painel.php#operacao',
        default => '/separacao/painel.php#operacao',
    };
    header('Location: '.$destination,true,303);
    exit;
}
$message = $_SESSION['staff_notice'] ?? '';
unset($_SESSION['staff_notice']);
$queue = $pdo->prepare("SELECT * FROM pedidos WHERE status IN ('pendente','em_separacao','aguardando_aprovacao')
    AND (id_separador IS NULL OR id_separador=?) ORDER BY data_criacao,id_pedido");
$queue->execute([$staff]);
$orders = $queue->fetchAll();
$ready = $pdo->prepare("SELECT * FROM pedidos WHERE status='pronto' AND (modalidade_entrega='retirada' OR id_separador=?)
    ORDER BY data_criacao,id_pedido");
$ready->execute([$staff]);
$readyOrders = $ready->fetchAll();
$products = $pdo->query('SELECT id_produto,id_categoria,nome,tipo_medida FROM produtos WHERE ativo=1 AND estoque_qtd>0 ORDER BY nome')->fetchAll();
$orderItems = [];
$ids = array_column([...$orders,...$readyOrders],'id_pedido');
if ($ids) {
    $marks = implode(',',array_fill(0,count($ids),'?'));
    $items = $pdo->prepare("SELECT i.*,p.nome,p.tipo_medida,p.id_categoria,c.nome setor,s.nome substituto_nome,r.cliente_aprovou
        FROM itens_pedido i JOIN produtos p USING(id_produto) JOIN categorias c USING(id_categoria)
        LEFT JOIN produtos s ON s.id_produto=i.substituido_id_produto LEFT JOIN respostas_item r USING(id_item)
        WHERE i.id_pedido IN ($marks) ORDER BY c.nome,p.nome,i.id_item");
    $items->execute($ids);
    foreach ($items->fetchAll() as $item) $orderItems[$item['id_pedido']][] = $item;
}
require __DIR__.'/../includes/dashboard-icons.php';
$views = [
    'todos'=>['Todos os pedidos','clipboard'], 'fila'=>['Fila','clipboard'], 'separando'=>['Separando','box'],
    'pesagem'=>['Pesagem','store'], 'faltas'=>['Faltas','cancel'], 'substituir'=>['Substituir','history'],
    'conferidos'=>['Conferidos','clipboard'], 'prontos'=>['Prontos','truck'],
    'aguardando'=>['Aguardando cliente','history'],
];
$view = is_string($_GET['visao'] ?? null) && isset($views[$_GET['visao']]) ? $_GET['visao'] : 'todos';
$searchTerm = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
$allOrders = [...$orders,...$readyOrders];
$viewUrl = static function (string $key): string {
    return '/separacao/painel.php?visao='.rawurlencode($key).'#operacao';
};
$matchesView = static function (array $order, array $lines, string $key): bool {
    $status = $order['status'];
    $working = $status==='em_separacao';
    return match ($key) {
        'fila' => $status==='pendente',
        'separando' => $working || $status==='aguardando_aprovacao',
        'pesagem' => $working && array_filter($lines,fn($line) => $line['tipo_medida']==='KG'),
        'faltas' => $working,
        'substituir' => $working || $status==='aguardando_aprovacao',
        'aguardando' => $status==='aguardando_aprovacao',
        'conferidos' => $working && $lines && !array_filter($lines,fn($line) => !$line['conferido']),
        'prontos' => $status==='pronto',
        default => true,
    };
};
$visibleOrders = array_filter($allOrders,static function ($order) use ($orderItems,$matchesView,$view,$searchTerm): bool {
    $lines = $orderItems[$order['id_pedido']] ?? [];
    if (!$matchesView($order,$lines,$view)) return false;
    if ($searchTerm==='') return true;
    if (preg_match('/^#?[0-9]+$/D',$searchTerm)) return (int)ltrim($searchTerm,'#') === (int)$order['id_pedido'];
    foreach ($lines as $line) {
        if (mb_stripos($line['nome'].' '.$line['setor'].' '.($line['substituto_nome'] ?? ''),$searchTerm)!==false) return true;
    }
    return false;
});
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Painel de separação · Alvorada</title>
<link rel="stylesheet" href="/assets/css/style.css?v=81">
<link rel="stylesheet" href="/assets/css/admin-dashboard.css?v=4"></head>
<body class="admin-page separacao-page"><main class="container admin-shell">
    <?php require __DIR__.'/../includes/separacao-dashboard.php'; ?>
    <section class="separacao-workspace admin-workspace" id="operacao" aria-labelledby="separacao-operacao">
        <div class="section-head">
            <h2 id="separacao-operacao"><?=h($views[$view][0])?></h2>
            <?php if ($view!=='todos' || $searchTerm!==''): ?><a class="button light" href="/separacao/painel.php#operacao">Ver todos</a><?php endif; ?>
        </div>
        <?php if ($message): ?><p class="notice separacao-message" role="status"><?=h($message)?></p><?php endif; ?>
        <?php if ($searchTerm!==''): ?><p>Busca por <strong><?=h($searchTerm)?></strong></p><?php endif; ?>
        <?php if (!$visibleOrders): ?><p class="card">Nenhum pedido nesta seleção.</p><?php endif; ?>
    <?php foreach ($visibleOrders as $order):
        $orderId = (int)$order['id_pedido'];
        $waiting = $order['status']==='aguardando_aprovacao';
        $pickup = $order['modalidade_entrega']==='retirada';
        $isReady = $order['status']==='pronto';
        $isQueued = $order['status']==='pendente';
    ?>
    <section class="card separacao-order" id="separacao-pedido-<?=$orderId?>">
        <div class="section-head">
            <h3>Pedido #<?=$orderId?></h3>
            <span class="status"><?=match ($order['status']) {
                'pendente'=>'Aguardando separação', 'aguardando_aprovacao'=>'Aguardando aprovação',
                'pronto'=>$pickup?'Pronto para retirada':'Pronto para coleta', default=>'Em separação',
            }?></span>
        </div>
        <p class="separacao-order-meta"><?=$pickup ? 'Retirada na loja' : 'Entrega'?><?php if ($order['data_entrega']): ?> · <?=h(date('d/m/Y',strtotime($order['data_entrega'])).' '.($order['horario_entrega'] ?? ''))?><?php endif; ?></p>
        <p><a class="button light" href="/separacao/perfil.php?pedido=<?=$orderId?>">Abrir checklist do pedido</a></p>
        <?php if ($isQueued): ?>
            <ul><?php foreach ($orderItems[$orderId] ?? [] as $item): ?><li><?=h($item['nome'].' · '.$item['qtd_solicitada'].' '.$item['tipo_medida'].' · '.$item['setor'])?></li><?php endforeach; ?></ul>
            <form method="post">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="pedido" value="<?=$orderId?>">
                <button name="acao" value="iniciar">Iniciar separação</button>
            </form>
        <?php elseif ($isReady): ?>
            <?php if ($pickup): ?>
            <form method="post" class="form">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="pedido" value="<?=$orderId?>">
                <label>Código de retirada do cliente<input name="codigo_retirada" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                <button name="acao" value="confirmar_retirada">Confirmar retirada no balcão</button>
            </form>
            <?php else: ?><p>Aguardando coleta pelo entregador.</p><?php endif; ?>
        <?php else: ?>
        <?php if ($waiting): ?><p>Aguardando a decisão do cliente sobre os ajustes.</p><?php endif; ?>
        <form method="post" class="form">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="pedido" value="<?=(int)$order['id_pedido']?>">
            <?php foreach ($orderItems[$orderId] ?? [] as $item):
                $id = (int)$item['id_item'];
                $selected = (int)$item['substituido_id_produto'];
                $missing = $item['status_item']==='em_falta';
            ?>
            <fieldset class="form separacao-item">
                <legend><strong><?=h($item['nome'])?></strong> · <?=h($item['qtd_solicitada'].' '.$item['tipo_medida'])?></legend><small class="muted"><?=h($item['setor'])?></small>
                <?php if ($waiting): ?>
                    <p><?=h($item['substituto_nome'] ? 'Substituição por '.$item['substituto_nome'] : 'Quantidade separada: '.($item['qtd_separada'] ?? '—'))?></p>
                <?php else: ?>
                    <div class="form-row">
                        <label class="<?=$view==='pesagem' && $item['tipo_medida']==='KG'?'separacao-highlight':''?>"><?=$item['tipo_medida']==='KG' ? 'Peso real (kg)' : 'Unidades separadas'?>
                            <input type="number" name="peso[<?=$id?>]" min="0" step="<?=$item['tipo_medida']==='KG'?'0.001':'1'?>" value="<?=h($item['qtd_separada'] ?? $item['qtd_solicitada'])?>" required>
                        </label>
                        <label class="<?=$view==='substituir'?'separacao-highlight':''?>">Propor substituição
                            <select name="substituto[<?=$id?>]">
                                <option value="0">Sem substituição</option>
                                <?php foreach ($products as $product):
                                    $candidate = (int)$product['id_produto'];
                                    if ($candidate===(int)$item['id_produto'] || $product['id_categoria']!==$item['id_categoria'] || $product['tipo_medida']!==$item['tipo_medida']) continue;
                                ?>
                                    <option value="<?=$candidate?>"<?=$candidate===$selected?' selected':''?>><?=h($product['nome'])?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <label class="inline <?=$view==='faltas'?'separacao-highlight':''?>"><input type="checkbox" name="falta[<?=$id?>]" value="1" style="width:auto"<?=$missing?' checked':''?>> Em falta se não houver substituto</label>
                <?php endif; ?>
            </fieldset>
            <?php endforeach; ?>
            <?php if (!$waiting): ?><div class="inline"><button class="secondary" name="acao" value="salvar">Salvar separação</button><button name="acao" value="concluir"><?=$pickup ? 'Marcar pronto para retirada' : 'Marcar pronto para coleta'?></button></div><?php endif; ?>
        </form>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
    </section>
    <div id="historico"><?php require __DIR__.'/../includes/staff-order-history.php'; ?></div>
    <script src="/assets/js/dashboard-calendar.js?v=1" defer></script>
    <script src="/assets/js/dashboard-summary-tabs.js?v=1" defer></script>
</main><?php require __DIR__.'/../includes/site-footer.php'; ?></body></html>
