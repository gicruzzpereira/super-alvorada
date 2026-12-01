<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/operacao-pedidos.php';
require __DIR__.'/../includes/dashboard-icons.php';
verificarAcesso('entregador');
$pdo = db();
$staff = (int)$_SESSION['usuario']['id_usuario'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    validarCsrf();
    try {
        $action = (string)($_POST['acao'] ?? '');
        $data = $action==='problema' ? ($_POST['obs'] ?? '') : ($_POST['pin'] ?? '');
        $message = atualizarEntregaOperacional($pdo,(int)($_POST['pedido'] ?? 0),$staff,$action,trim((string)$data));
    } catch (Throwable $error) {
        $message = $error instanceof DomainException ? $error->getMessage() : 'Não foi possível atualizar a entrega.';
    }
    $_SESSION['staff_notice'] = $message;
    $nextView = match ($action ?? '') {'problema'=>'ocorrencias','entregar'=>'entregues','coletar'=>'rota',default=>'coleta'};
    header('Location: /entrega/painel.php?visao='.$nextView.'#operacao',true,303);
    exit;
}
$message = $_SESSION['staff_notice'] ?? '';
unset($_SESSION['staff_notice']);
$query = $pdo->prepare("SELECT p.*,e.logradouro,e.numero,e.bairro,e.cidade,e.cep,u.nome cliente,u.telefone
    FROM pedidos p LEFT JOIN enderecos e USING(id_endereco) JOIN usuarios u ON u.id_usuario=p.id_cliente
    WHERE p.modalidade_entrega<>'retirada' AND ((p.status='pronto' AND p.id_entregador IS NULL)
    OR (p.status IN ('em_transito','problema','entregue') AND p.id_entregador=?))
    ORDER BY p.status<>'em_transito',p.status<>'pronto',p.data_criacao DESC");
$query->execute([$staff]);
$orders = $query->fetchAll();
$views = [
    'todos'=>'Entregas ativas','disponiveis'=>'Disponíveis','coleta'=>'Aguardando coleta','rota'=>'Em rota',
    'mapa'=>'Rotas e endereços','pin'=>'Validar PIN','ocorrencias'=>'Ocorrências','entregues'=>'Entregues','historico'=>'Histórico',
];
$view = is_string($_GET['visao'] ?? null) && isset($views[$_GET['visao']]) ? $_GET['visao'] : 'todos';
$searchTerm = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
$viewUrl = static fn(string $key): string => '/entrega/painel.php?visao='.rawurlencode($key).'#operacao';
$visibleOrders = array_filter($orders,static function (array $order) use ($view,$searchTerm): bool {
    $status = $order['status'];
    $collected = !empty($order['coleta_confirmada_em']);
    $matches = match ($view) {
        'disponiveis'=>$status==='pronto',
        'coleta'=>$status==='em_transito' && !$collected,
        'rota','mapa','pin'=>$status==='em_transito' && $collected,
        'ocorrencias'=>in_array($status,['em_transito','problema'],true),
        'entregues'=>$status==='entregue',
        'historico'=>in_array($status,['entregue','problema'],true),
        default=>$searchTerm!=='' || in_array($status,['pronto','em_transito'],true),
    };
    if (!$matches || $searchTerm==='') return $matches;
    if (preg_match('/^#?[0-9]+$/D',$searchTerm)) return (int)ltrim($searchTerm,'#')===(int)$order['id_pedido'];
    return mb_stripos(implode(' ',[$order['logradouro'],$order['bairro'],$order['cidade'],$order['cep']]),$searchTerm)!==false;
});
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Painel de entregas · Alvorada</title><link rel="stylesheet" href="/assets/css/style.css?v=81">
<link rel="stylesheet" href="/assets/css/admin-dashboard.css?v=5"></head>
<body class="admin-page entrega-page"><main class="container admin-shell">
    <?php require __DIR__.'/../includes/entrega-dashboard.php'; ?>
    <section class="admin-workspace" id="operacao" aria-labelledby="entrega-operacao">
    <div class="section-head"><h2 id="entrega-operacao"><?=h($views[$view])?></h2>
        <?php if ($view!=='todos' || $searchTerm!==''): ?><a class="button light" href="/entrega/painel.php#operacao">Ver entregas ativas</a><?php endif; ?>
    </div>
    <?php if ($message): ?><p class="notice" role="status"><?=h($message)?></p><?php endif; ?>
    <?php if (!$visibleOrders): ?><p class="card">Nenhum pedido nesta seleção.</p><?php endif; ?>
    <?php foreach ($visibleOrders as $order):
        $pedido = (int)$order['id_pedido'];
        $available = $order['status']==='pronto';
        $collected = (bool)$order['coleta_confirmada_em'];
        $active = $order['status']==='em_transito';
    ?>
    <section class="card entrega-order" id="entrega-pedido-<?=$pedido?>">
        <h2>Pedido #<?=$pedido?></h2>
        <p class="status"><?=match ($order['status']) {
            'pronto'=>'Disponível para assumir','entregue'=>'Entregue','problema'=>'Ocorrência registrada',
            default=>$collected?'Em rota':'Aguardando coleta',
        }?></p>
        <?php if ($order['data_entrega']): ?><p><?=h(date('d/m/Y',strtotime($order['data_entrega'])).' · '.($order['horario_entrega'] ?? ''))?></p><?php endif; ?>
        <?php if ($active): ?>
            <p><?=h($order['cliente'].($order['telefone'] ? ' · '.$order['telefone'] : ''))?></p>
            <?php if ($order['logradouro']):
                $address = implode(', ',array_filter([$order['logradouro'],$order['numero'],$order['bairro'],$order['cidade'],$order['cep']]));
            ?>
                <p><?=h($address)?></p>
                <?php if ($collected): ?><p><a class="button light" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?=rawurlencode($address)?>">Abrir rota no mapa</a></p><?php endif; ?>
            <?php else: ?><p>Endereço indisponível. Entre em contato com a operação.</p><?php endif; ?>
        <?php endif; ?>
        <?php if ($available || $active): ?><form method="post" class="form">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="pedido" value="<?=$pedido?>">
            <?php if ($available): ?>
                <button name="acao" value="assumir">Assumir entrega</button>
            <?php elseif (!$collected): ?>
                <button name="acao" value="coletar">Confirmar coleta e iniciar rota</button>
            <?php else: ?>
                <label>PIN de entrega do cliente (6 dígitos)<input name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                <button name="acao" value="entregar">Concluir entrega</button>
            <?php endif; ?>
        </form><?php endif; ?>
        <?php if ($active): ?>
            <details<?=$view==='ocorrencias'?' open':''?>><summary>Informar problema</summary>
                <form method="post" class="form">
                    <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                    <input type="hidden" name="pedido" value="<?=$pedido?>">
                    <label>O que impediu a entrega?<textarea name="obs" required maxlength="500"></textarea></label>
                    <button class="secondary" name="acao" value="problema">Registrar problema</button>
                </form>
            </details>
        <?php elseif ($order['status']==='problema'): ?><p><?=h($order['observacao_problema'])?></p><?php endif; ?>
    </section>
    <?php endforeach; ?>
    </section>
    <script src="/assets/js/dashboard-summary-tabs.js?v=1" defer></script>
    <script src="/assets/js/dashboard-calendar.js?v=1" defer></script>
</main><?php require __DIR__.'/../includes/site-footer.php'; ?></body></html>
