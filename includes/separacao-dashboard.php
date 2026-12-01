<?php
$waitingCount = count(array_filter($orders,fn($order) => $order['status']==='pendente'));
$workingCount = count(array_filter($orders,fn($order) => $order['status']==='em_separacao'));
$approvalCount = count($orders)-$waitingCount-$workingCount;
$calendarOrders = [];
foreach ($allOrders as $order) {
    if ($order['data_entrega']) {
        $calendarOrders[$order['data_entrega']][] = ['id'=>(int)$order['id_pedido'],'horario'=>$order['horario_entrega']];
    }
}
$today = new DateTimeImmutable('today',new DateTimeZone('America/Sao_Paulo'));
$actions = [
    ['fila','Iniciar separação','clipboard'], ['pesagem','Lançar peso (kg)','store'],
    ['faltas','Sinalizar falta','cancel'], ['substituir','Propor substituto','history'],
    ['conferidos','Conferir checklist','box'], ['conferidos','Liberar pedido','truck'],
];
$management = [
    ['separando','Checklist por setor','clipboard'], ['pesagem','Pesagem na balança','store'],
    ['substituir','Trocas e substitutos','history'], ['conferidos','Conferência final','box'],
];
?>
<header class="admin-header">
    <a class="admin-brand" href="/separacao/painel.php"><img src="/assets/images/alvorada-logo.png?v=1" alt="Alvorada Supermercado"></a>
    <details class="admin-account">
        <summary><span aria-hidden="true"><?=h(mb_strtoupper(mb_substr($_SESSION['usuario']['nome'],0,1)))?></span>
            <strong><?=h($_SESSION['usuario']['nome'])?> <small>· Separador</small></strong>
        </summary>
        <div><a href="/separacao/perfil.php">Ver perfil</a><a href="/auth/alterar-senha.php">Alterar senha</a><a href="/">Ver loja</a></div>
    </details>
</header>
<div class="admin-hero">
    <div><h1>Bem-vindo, Separador!</h1><p>O que deseja separar hoje?</p></div>
    <div class="admin-hero-art" aria-hidden="true"><?=$adminIcon('basket')?></div>
</div>
<nav class="admin-shortcuts" aria-label="Etapas da separação">
    <?php foreach ($views as $key=>[$label,$icon]): if (in_array($key,['todos','aguardando'],true)) continue; ?>
        <a href="<?=h($viewUrl($key))?>"<?=$view===$key?' aria-current="true"':''?>><?=$adminIcon($icon)?><span><?=h($label)?></span></a>
    <?php endforeach; ?>
    <a href="#historico"><?=$adminIcon('history')?><span>Histórico</span></a>
</nav>
<form class="admin-search separacao-search" action="/separacao/painel.php#operacao">
    <label for="separacao-busca"><?=$adminIcon('search')?><span class="admin-sr-only">Pesquisar pedidos</span></label>
    <input id="separacao-busca" type="search" name="q" value="<?=h($searchTerm)?>" placeholder="Pesquisar pedido #ID, produto ou setor…" maxlength="100">
    <button>Buscar</button>
</form>
<nav class="admin-actions" aria-label="Ações rápidas">
    <?php foreach ($actions as [$target,$label,$icon]): ?><a href="<?=h($viewUrl($target))?>"><?=$adminIcon($icon)?><?=h($label)?></a><?php endforeach; ?>
</nav>
<div class="admin-summary-grid">
    <section class="admin-tile">
        <h2>Separação atual</h2>
        <div class="admin-summary-tabs" aria-label="Resumo da separação">
            <?php foreach (['separacao-resumo'=>'Resumo','separacao-pesagem'=>'Pesagem (+15%)','separacao-substituicoes'=>'Substituições'] as $id=>$label): ?>
                <button type="button" data-summary-tab="<?=$id?>" aria-pressed="<?=$id==='separacao-resumo'?'true':'false'?>"><?=h($label)?></button>
            <?php endforeach; ?>
        </div>
        <div id="separacao-resumo" data-summary-panel>
            <ul class="admin-metrics">
                <li><a href="<?=h($viewUrl('fila'))?>">Aguardando separação</a><strong><?=$waitingCount?></strong></li>
                <li><a href="<?=h($viewUrl('separando'))?>">Em separação</a><strong><?=$workingCount?></strong></li>
                <li><a href="<?=h($viewUrl('aguardando'))?>">Aguardando aprovação</a><strong><?=$approvalCount?></strong></li>
                <li><a href="<?=h($viewUrl('prontos'))?>">Prontos para coleta ou retirada</a><strong><?=count($readyOrders)?></strong></li>
            </ul>
        </div>
        <div id="separacao-pesagem" data-summary-panel hidden>
            <p>O cliente aprova ajustes de peso acima de 15% antes da liberação.</p>
            <a href="<?=h($viewUrl('pesagem'))?>">Ver pedidos com itens por peso</a>
        </div>
        <div id="separacao-substituicoes" data-summary-panel hidden>
            <p><?=$approvalCount?> pedido(s) aguardando resposta sobre ajustes ou substituições.</p>
            <a href="<?=h($viewUrl('substituir'))?>">Consultar pedidos e substitutos</a>
        </div>
    </section>
    <section class="admin-tile admin-agenda" aria-labelledby="agenda-separacao" data-admin-agenda data-today="<?=$today->format('Y-m-d')?>"
        data-order-prefix="/separacao/painel.php#separacao-pedido-">
        <h2 id="agenda-separacao">Agenda de entregas</h2>
        <div class="admin-calendar" hidden>
            <div class="admin-calendar-heading"><button type="button" data-agenda-step="-1" aria-label="Mês anterior">‹</button><strong data-agenda-month></strong><button type="button" data-agenda-step="1" aria-label="Próximo mês">›</button></div>
            <div class="admin-calendar-grid">
                <?php foreach (['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'] as $day): ?><span><?=h($day)?></span><?php endforeach; ?>
                <div data-agenda-days></div>
            </div>
            <div class="admin-day-orders" data-agenda-orders aria-live="polite"></div>
        </div>
        <p class="admin-active"><strong><?=$waitingCount?></strong> pedidos aguardando separação</p>
        <script type="application/json" data-agenda-data><?=json_encode((object)$calendarOrders,JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)?></script>
    </section>
</div>
<section class="admin-management">
    <h2>Operação de loja</h2>
    <nav aria-label="Operação de loja">
        <?php foreach ($management as [$target,$label,$icon]): ?>
        <a href="<?=h($viewUrl($target))?>"><span class="admin-management-art"><?=$adminIcon($icon)?></span><strong><?=h($label)?></strong></a>
        <?php endforeach; ?>
    </nav>
</section>
