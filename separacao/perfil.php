<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/operacao-pedidos.php';
require __DIR__.'/../includes/dashboard-icons.php';
verificarAcesso('separador');
$pdo = db();
$staff = (int)$_SESSION['usuario']['id_usuario'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    validarCsrf();
    if (($_POST['acao'] ?? '')==='editar_perfil') {
        $name = trim((string)($_POST['nome'] ?? ''));
        $phone = trim((string)($_POST['telefone'] ?? ''));
        try {
            if ($name==='' || mb_strlen($name)>100 || mb_strlen($phone)>20) throw new DomainException('Confira o nome e o telefone.');
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE usuarios SET nome=?,telefone=? WHERE id_usuario=?')->execute([$name,$phone !== '' ? $phone : null,$staff]);
            registrarAuditoria($pdo,$staff,null,'Perfil do separador atualizado');
            $pdo->commit();
            $_SESSION['separator_profile_notice'] = 'Perfil atualizado.';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['separator_profile_error'] = $error instanceof DomainException ? $error->getMessage() : 'Não foi possível salvar o perfil.';
        }
        header('Location: /separacao/perfil.php#dados',true,303);
        exit;
    }
    if (($_POST['acao'] ?? '')!=='sair') {
        http_response_code(400);
        exit;
    }
    $_SESSION = [];
    session_destroy();
    header('Location: /auth/login.php',true,303);
    exit;
}
$notice = $_SESSION['staff_notice'] ?? '';
unset($_SESSION['staff_notice']);
$query = $pdo->prepare("SELECT p.*,u.nome cliente FROM pedidos p JOIN usuarios u ON u.id_usuario=p.id_cliente
    WHERE (p.id_separador=? AND p.status IN ('em_separacao','aguardando_aprovacao','pronto','em_transito','entregue'))
    OR (p.status='pendente' AND (p.id_separador IS NULL OR p.id_separador=?))
    OR (p.modalidade_entrega='retirada' AND p.status='pronto')
    ORDER BY FIELD(p.status,'em_separacao','aguardando_aprovacao','pendente','pronto','em_transito','entregue'),p.id_pedido DESC");
$query->execute([$staff,$staff]);
$orders = array_column($query->fetchAll(),null,'id_pedido');
$requested = filter_input(INPUT_GET,'pedido',FILTER_VALIDATE_INT);
$order = $requested ? ($orders[$requested] ?? null) : null;
if (isset($_GET['pedido']) && !$order) http_response_code(404);
$counts = array_count_values(array_column($orders,'status'));
$links = [
    ['fila','Fila de pedidos','clipboard','pendente'],
    ['separando','Em separação','box','em_separacao'],
    ['pesagem','Pesagem (kg)','store',null],
    ['substituir','Substituições','history',null],
    ['aguardando','Aguardando cliente','history','aguardando_aprovacao'],
    ['prontos','Prontos para envio','truck','pronto'],
];
$statusLabels = ['pendente'=>'Aguardando separação','em_separacao'=>'Em separação','aguardando_aprovacao'=>'Aguardando cliente',
    'pronto'=>'Pronto','em_transito'=>'Em rota','entregue'=>'Concluído'];
$items = $candidates = [];
if ($order) {
    $query = $pdo->prepare('SELECT i.*,p.nome,p.imagem_url,p.tipo_medida,p.id_categoria,c.nome setor,s.nome substituto_nome,r.cliente_aprovou
        FROM itens_pedido i JOIN produtos p USING(id_produto) JOIN categorias c USING(id_categoria)
        LEFT JOIN produtos s ON s.id_produto=i.substituido_id_produto LEFT JOIN respostas_item r USING(id_item)
        WHERE i.id_pedido=? ORDER BY c.nome,p.nome,i.id_item');
    $query->execute([$order['id_pedido']]);
    $items = $query->fetchAll();
    if ($order['status']==='em_separacao') {
        foreach ($pdo->query('SELECT id_produto,id_categoria,nome,tipo_medida,preco_unitario FROM produtos WHERE ativo=1 AND estoque_qtd>0 ORDER BY nome') as $candidate) {
            $candidates[$candidate['id_categoria']][$candidate['tipo_medida']][] = $candidate;
        }
    }
}
$checked = count(array_filter($items,fn($item) => $item['conferido']));
$pending = count(array_filter($items,fn($item) => $item['substituido_id_produto'] && $item['cliente_aprovou']===null));
$editable = $order && $order['status']==='em_separacao';
$pickup = $order && $order['modalidade_entrega']==='retirada';
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Área do separador · Alvorada</title>
<link rel="stylesheet" href="/assets/css/style.css?v=81">
<link rel="stylesheet" href="/assets/css/admin-profile.css?v=1">
<link rel="stylesheet" href="/assets/css/separacao-perfil.css?v=2">
</head>
<body class="admin-profile separacao-profile">
<div class="admin-profile-layout">
    <aside class="admin-profile-sidebar">
        <a class="admin-profile-brand" href="/separacao/painel.php">
            <span><img src="/assets/images/alvorada-logo.png?v=1" alt="Alvorada Supermercado"></span><strong>Área do separador</strong>
        </a>
        <nav aria-label="Operação de separação">
            <a href="/separacao/perfil.php"<?=!$order?' aria-current="page"':''?>><span class="separacao-sidebar-label"><?=$adminIcon('users')?> Meu perfil</span></a>
            <?php foreach ($links as [$view,$label,$icon,$status]): ?>
                <a href="/separacao/painel.php?visao=<?=$view?>#operacao"<?=$status !== null && ($order['status'] ?? '')===$status?' aria-current="location"':''?>>
                    <span class="separacao-sidebar-label"><?=$adminIcon($icon)?> <?=h($label)?></span><?php if ($status !== null): ?><span><?=$counts[$status] ?? 0?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a href="/separacao/painel.php#agenda-separacao"><span class="separacao-sidebar-label"><?=$adminIcon('clipboard')?> Agenda</span></a>
            <a href="/separacao/perfil.php#atividade"><span class="separacao-sidebar-label"><?=$adminIcon('history')?> Atividade</span></a>
            <a href="/auth/alterar-senha.php"><span class="separacao-sidebar-label"><?=$adminIcon('settings')?> Configurações</span></a>
        </nav>
        <div class="separacao-sidebar-account">
            <a href="/auth/alterar-senha.php">Alterar senha</a>
            <form method="post" action="/separacao/perfil.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="acao" value="sair">Sair</button></form>
            <strong><?=h($_SESSION['usuario']['nome'])?></strong>
            <small>Separador</small>
        </div>
    </aside>
    <main class="admin-profile-main">
        <?php if ($notice): ?><p class="notice" role="status"><?=h($notice)?></p><?php endif; ?>
        <?php if (!$order): ?>
            <?php require __DIR__.'/../includes/separacao-perfil-conta.php'; ?>
        <?php else: ?>
            <header class="separacao-detail-heading">
                <div><h1>Separação do pedido #<?=(int)$order['id_pedido']?></h1><span class="status"><?=h($statusLabels[$order['status']])?></span></div>
                <p><strong>Cliente:</strong> <?=h($order['cliente'])?> · <strong><?=$pickup?'Retirada':'Entrega'?>:</strong>
                    <?=h($order['data_entrega'] ? date('d/m/Y',strtotime($order['data_entrega'])).' '.($order['horario_entrega'] ?? '') : 'Sem horário agendado')?></p>
                <label for="checklist-progresso" data-checklist-caption><?=$checked?> de <?=count($items)?> itens conferidos</label>
                <progress id="checklist-progresso" max="<?=max(1,count($items))?>" value="<?=$checked?>"></progress>
            </header>
            <form class="separacao-detail-form" method="post" action="/separacao/painel.php" data-checklist-form>
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="pedido" value="<?=(int)$order['id_pedido']?>">
                <input type="hidden" name="voltar_perfil" value="1">
                <input type="hidden" name="checklist" value="1">
                <section class="admin-profile-card separacao-checklist">
                    <h2>Checklist de produtos</h2>
                    <?php if (!$items): ?><p>Nenhum item neste pedido.</p><?php endif; ?>
                    <?php foreach ($items as $item):
                        $itemId = (int)$item['id_item'];
                        $missing = $item['status_item']==='em_falta';
                        $qty = $item['qtd_separada'] ?? $item['qtd_solicitada'];
                        $unit = $item['tipo_medida']==='KG' ? 'kg' : 'un.';
                    ?>
                        <article class="separacao-check-row" data-check-row data-unit="<?=$item['tipo_medida']?>" data-original-qty="<?=h($item['qtd_solicitada'])?>" data-original-price="<?=h($item['preco_aplicado'])?>"
                            data-approved-substitute="<?=(int)$item['cliente_aprovou']===1?(int)$item['substituido_id_produto']:0?>" data-saved-qty="<?=h($qty)?>">
                            <div class="separacao-check-product">
                                <?php if ($item['imagem_url']): ?><img src="<?=h($item['imagem_url'])?>" alt="" loading="lazy"><?php else: ?><span class="separacao-check-placeholder"><?=$adminIcon('box')?></span><?php endif; ?>
                                <div><strong><?=h($item['nome'])?></strong><small><?=h($item['qtd_solicitada'])?> <?=$unit?> · <?=h($item['setor'])?></small>
                                    <?php if ($item['substituto_nome']): ?><small>Substituto: <?=h($item['substituto_nome'])?></small><?php endif; ?>
                                    <?php if ($missing): ?><small class="separacao-check-missing">Em falta</small><?php endif; ?>
                                </div>
                                <?php if ($editable): ?>
                                    <label class="separacao-check-box"><input type="checkbox" name="conferido[<?=$itemId?>]" data-checked<?=$item['conferido']?' checked':''?>> Conferido</label>
                                <?php elseif ($item['conferido']): ?><span class="status">Conferido</span><?php endif; ?>
                            </div>
                            <?php if ($editable): ?>
                                <div class="separacao-check-fields">
                                    <label><?=$unit==='kg'?'Peso real (kg)':'Quantidade separada'?>
                                        <input type="number" name="peso[<?=$itemId?>]" min="0" step="<?=$unit==='kg'?'0.001':'1'?>" value="<?=h($qty)?>" data-quantity required>
                                    </label>
                                    <label>Propor substituto<select name="substituto[<?=$itemId?>]" data-substitute>
                                        <option value="0">Sem substituição</option>
                                        <?php foreach ($candidates[$item['id_categoria']][$item['tipo_medida']] ?? [] as $candidate):
                                            if ($candidate['id_produto']===$item['id_produto']) continue;
                                        ?>
                                        <option value="<?=(int)$candidate['id_produto']?>"<?=$candidate['id_produto']===$item['substituido_id_produto']?' selected':''?>><?=h($candidate['nome'])?> · <?=dinheiro((float)$candidate['preco_unitario'])?></option>
                                        <?php endforeach; ?>
                                    </select></label>
                                    <label><input type="checkbox" name="falta[<?=$itemId?>]" value="1" data-missing<?=$missing?' checked':''?>> Em falta</label>
                                </div>
                            <?php elseif ($item['qtd_separada']!==null): ?><p class="muted">Separado: <?=h($qty)?> <?=$unit?></p><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </section>
                <section class="admin-profile-card separacao-detail-summary">
                    <h2>Resumo da conferência</h2>
                    <dl>
                        <div><dt>Itens conferidos</dt><dd data-summary-checked><?=$checked?>/<?=count($items)?></dd></div>
                        <?php if ($editable): ?><div><dt>Ajuste de peso estimado</dt><dd data-summary-weight>—</dd></div><?php endif; ?>
                        <div><dt>Substituições pendentes</dt><dd data-summary-substitutes><?=$pending?></dd></div>
                    </dl>
                    <?php if ($editable): ?>
                        <button class="secondary" name="acao" value="salvar">Salvar checklist e enviar propostas</button>
                        <button name="acao" value="concluir" data-complete><?=$pickup?'Concluir e liberar retirada':'Concluir e liberar para coleta'?></button>
                    <?php elseif ($order['status']==='pendente'): ?>
                        <button name="acao" value="iniciar">Iniciar separação</button>
                    <?php elseif ($pickup && $order['status']==='pronto'): ?>
                        <label>Código de retirada do cliente<input name="codigo_retirada" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                        <button name="acao" value="confirmar_retirada">Confirmar retirada no balcão</button>
                    <?php elseif ($order['status']==='aguardando_aprovacao'): ?>
                        <p>Aguardando a decisão do cliente sobre os ajustes.</p>
                    <?php endif; ?>
                </section>
            </form>
        <?php endif; ?>
    </main>
</div>
<script src="/assets/js/separacao-perfil.js?v=1" defer></script>
</body></html>
