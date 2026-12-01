<?php
$today = new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
$todayKey = $today->format('Y-m-d');
$orderStages = [
    'pendente' => 'Aguardando separação', 'em_separacao' => 'Em separação',
    'pronto' => 'Prontos para entrega ou retirada', 'em_transito' => 'Em rota',
    'entregue' => 'Entregues',
];
$todayCounts = array_fill_keys(array_keys($orderStages), 0);
$activeCount = 0;
$approvalOrders = [];
$deliveryDays = [];
foreach ($orders as $order) {
    $status = $order['status'];
    if (str_starts_with($order['data_criacao'], $todayKey) && isset($todayCounts[$status])) {
        $stage = $status === 'em_transito' && empty($order['coleta_confirmada_em']) ? 'pronto' : $status;
        $todayCounts[$stage]++;
    }
    if ($status === 'aguardando_aprovacao') $approvalOrders[] = $order;
    if (in_array($status, ['pendente','em_separacao','aguardando_aprovacao','pronto','em_transito'], true)) {
        $activeCount++;
        if ($order['data_entrega'] && $order['modalidade_entrega'] !== 'retirada') {
            $deliveryDays[$order['data_entrega']][] = ['id'=>(int)$order['id_pedido'],'horario'=>$order['horario_entrega']];
        }
    }
}
$lowStock = array_values(array_filter($products, static fn($p) => $p['ativo'] && (float)$p['estoque_qtd'] <= 5));
$adminNav = [
    ['catalogo','Produtos','box'], ['pedidos','Pedidos','clipboard'], ['equipe','Equipe','users'],
    ['clientes','Clientes','users'], ['auditoria','Relatórios','chart'], ['cupons','Ofertas','tag'],
    ['agenda','Entregas','truck'], ['area-entrega','Configurações','settings'],
];
$adminActions = [
    ['novo-produto','Cadastrar produto','box'], ['catalogo','Gerenciar estoque','store'],
    ['area-entrega','Área de entrega e frete','pin'], ['equipe','Contas da equipe','users'],
    ['pedidos','Histórico de pedidos','history'], ['cancelamentos','Cancelamentos','cancel'],
];
$adminManagement = [
    ['catalogo','Catálogo e preços','tag'], ['equipe','Equipe e permissões','users'],
    ['area-entrega','Zonas de entrega','truck'], ['auditoria','Auditoria e relatórios','clipboard'],
];
require __DIR__.'/dashboard-icons.php';
?>
<section class="admin-overview" aria-labelledby="titulo-painel">
    <div class="admin-hero">
        <div><h1 id="titulo-painel">Bem-vindo, Administrador!</h1><p>O que deseja gerenciar hoje?</p></div>
        <div class="admin-hero-art" aria-hidden="true"><?=$adminIcon('basket')?></div>
    </div>
    <nav class="admin-shortcuts" aria-label="Áreas do painel">
        <?php foreach ($adminNav as [$target,$label,$icon]): ?>
            <a href="#<?=$target?>"><?=$adminIcon($icon)?><span><?=h($label)?></span></a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-search" hidden data-admin-search>
        <label for="admin-search"><?=$adminIcon('search')?><span class="admin-sr-only">Buscar no painel</span></label>
        <input id="admin-search" type="search" placeholder="Pesquisar produtos, pedidos ou equipe…" autocomplete="off" aria-controls="admin-search-results">
        <div id="admin-search-results" class="admin-search-results" hidden></div>
    </div>
    <nav class="admin-actions" aria-label="Ações rápidas">
        <?php foreach ($adminActions as [$target,$label,$icon]): ?>
            <a href="#<?=$target?>"><?=$adminIcon($icon)?><?=h($label)?></a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-summary-grid">
        <section class="admin-tile admin-operational">
            <h2>Resumo operacional</h2>
            <div class="admin-summary-tabs" aria-label="Indicadores operacionais">
                <button type="button" data-summary-tab="operacao-hoje" aria-pressed="true">Pedidos hoje</button>
                <button type="button" data-summary-tab="estoque-baixo" aria-pressed="false">Estoque baixo</button>
                <button type="button" data-summary-tab="substituicoes" aria-pressed="false">Substituições</button>
            </div>
            <div id="operacao-hoje" data-summary-panel>
                <ul class="admin-metrics">
                    <?php foreach ($orderStages as $status=>$label): ?>
                    <li><span><?=h($label)?></span><strong><?=$todayCounts[$status]?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div id="estoque-baixo" data-summary-panel hidden>
                <p><?=count($lowStock)?> produtos ativos com estoque igual ou inferior a 5.</p>
                <ul class="admin-metrics">
                    <?php foreach (array_slice($lowStock,0,5) as $item): ?>
                    <li><a href="#admin-produto-<?=(int)$item['id_produto']?>"><?=h($item['nome'])?></a><strong><?=h((string)(float)$item['estoque_qtd'])?> <?=h($item['tipo_medida'])?></strong></li>
                    <?php endforeach; ?>
                </ul>
                <a href="#catalogo">Abrir catálogo</a>
            </div>
            <div id="substituicoes" data-summary-panel hidden>
                <p><?=count($approvalOrders)?> pedidos aguardando aprovação de ajustes ou substituições.</p>
                <?php foreach (array_slice($approvalOrders,0,5) as $order): ?>
                    <p><a href="#admin-pedido-<?=(int)$order['id_pedido']?>">Pedido #<?=(int)$order['id_pedido']?></a></p>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="admin-tile admin-agenda" id="agenda" aria-labelledby="titulo-agenda" data-admin-agenda data-today="<?=$todayKey?>">
            <h2 id="titulo-agenda">Agenda de entregas</h2>
            <div class="admin-calendar" hidden>
                <div class="admin-calendar-heading">
                    <button type="button" data-agenda-step="-1" aria-label="Mês anterior">‹</button>
                    <strong data-agenda-month></strong>
                    <button type="button" data-agenda-step="1" aria-label="Próximo mês">›</button>
                </div>
                <div class="admin-calendar-grid" aria-label="Dias do mês">
                    <?php foreach (['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'] as $day): ?><span><?=h($day)?></span><?php endforeach; ?>
                    <div data-agenda-days></div>
                </div>
                <div class="admin-day-orders" data-agenda-orders aria-live="polite"></div>
            </div>
            <p class="admin-active"><strong><?=$activeCount?></strong> pedidos em andamento</p>
            <script type="application/json" data-agenda-data><?=json_encode((object)$deliveryDays, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)?></script>
        </section>
    </div>
    <section class="admin-management" aria-labelledby="titulo-gestao">
        <h2 id="titulo-gestao">Gestão do supermercado</h2>
        <nav aria-label="Gestão do supermercado">
            <?php foreach ($adminManagement as [$target,$label,$icon]): ?>
                <a href="#<?=$target?>"><span class="admin-management-art"><?=$adminIcon($icon)?></span><strong><?=h($label)?></strong></a>
            <?php endforeach; ?>
        </nav>
    </section>
</section>
