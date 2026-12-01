<?php
$radius = (int)($pdo->query("SELECT valor FROM configuracoes WHERE chave='raio_entrega_km'")->fetchColumn() ?: 50);
$current = null;
$routeCount = $collectionCount = $availableCount = 0;
$calendarOrders = [];
foreach ($orders as $order) {
    if ($order['status']==='pronto') $availableCount++;
    if ($order['status']==='em_transito') {
        if (!$current || (empty($current['coleta_confirmada_em']) && !empty($order['coleta_confirmada_em']))) $current = $order;
        if ($order['coleta_confirmada_em']) $routeCount++; else $collectionCount++;
    }
    if ($order['data_entrega'] && in_array($order['status'],['pronto','em_transito'],true)) {
        $calendarOrders[$order['data_entrega']][] = ['id'=>(int)$order['id_pedido'],'horario'=>$order['horario_entrega']];
    }
}
$currentLink = $current ? '/entrega/painel.php#entrega-pedido-'.(int)$current['id_pedido'] : $viewUrl('disponiveis');
$today = new DateTimeImmutable('today',new DateTimeZone('America/Sao_Paulo'));
$shortcuts = [
    ['disponiveis','Disponíveis','clipboard'], ['rota','Em rota','truck'], ['mapa','Mapa','pin'],
    ['pin','Validar PIN','clipboard'], ['ocorrencias','Ocorrências','cancel'], ['entregues','Entregues','box'],
    ['#cobertura','Raio '.$radius.' km','pin'], ['historico','Histórico','history'],
];
$actions = [
    ['disponiveis','Assumir entrega','box'], ['coleta','Iniciar rota','truck'], ['mapa','Abrir mapa GPS','pin'],
    ['pin','Confirmar PIN','clipboard'], ['ocorrencias','Registrar ocorrência','cancel'], ['pin','Concluir entrega','box'],
];
$management = [
    ['mapa','Roteiro e endereços','pin'], ['pin','Confirmação por PIN','clipboard'],
    ['ocorrencias','Registro de incidentes','cancel'], ['historico','Histórico de entregas','history'],
];
$tabs = ['entrega-etapas'=>$current?'Pedido #'.(int)$current['id_pedido']:'Etapas','entrega-endereco'=>'Endereço e cliente','entrega-pin'=>'Validar PIN'];
?>
<header class="admin-header">
    <a class="admin-brand" href="/entrega/painel.php"><img src="/assets/images/alvorada-logo.png?v=1" alt="Alvorada Supermercado"></a>
    <details class="admin-account">
        <summary><span aria-hidden="true"><?=h(mb_strtoupper(mb_substr($_SESSION['usuario']['nome'],0,1)))?></span>
            <strong><?=h($_SESSION['usuario']['nome'])?> <small>· Entregador</small></strong>
        </summary>
        <div><a href="/entrega/perfil.php">Ver perfil</a><a href="/auth/alterar-senha.php">Alterar senha</a><a href="/">Ver loja</a></div>
    </details>
</header>
<div class="admin-hero">
    <div><h1>Bem-vindo, Entregador!</h1><p>O que deseja entregar hoje?</p></div>
    <div class="admin-hero-art" aria-hidden="true"><?=$adminIcon('basket')?></div>
</div>
<nav class="admin-shortcuts" aria-label="Áreas de entrega">
    <?php foreach ($shortcuts as [$target,$label,$icon]): ?>
        <a href="<?=h(str_starts_with($target,'#')?$target:$viewUrl($target))?>"<?=$view===$target?' aria-current="true"':''?>><?=$adminIcon($icon)?><span><?=h($label)?></span></a>
    <?php endforeach; ?>
</nav>
<form class="admin-search separacao-search" action="/entrega/painel.php#operacao">
    <label for="entrega-busca"><?=$adminIcon('search')?><span class="admin-sr-only">Pesquisar entregas</span></label>
    <input id="entrega-busca" type="search" name="q" value="<?=h($searchTerm)?>" placeholder="Pesquisar pedido #ID, endereço ou bairro…" maxlength="100">
    <button>Buscar</button>
</form>
<nav class="admin-actions" aria-label="Ações rápidas">
    <?php foreach ($actions as [$target,$label,$icon]): ?><a href="<?=h($viewUrl($target))?>"><?=$adminIcon($icon)?><?=h($label)?></a><?php endforeach; ?>
</nav>
<div class="admin-summary-grid">
    <section class="admin-tile">
        <h2>Entrega atual</h2>
        <div class="admin-summary-tabs" aria-label="Informações da entrega">
            <?php foreach ($tabs as $id=>$label): ?>
                <button type="button" data-summary-tab="<?=$id?>" aria-pressed="<?=$id==='entrega-etapas'?'true':'false'?>"><?=h($label)?></button>
            <?php endforeach; ?>
        </div>
        <div id="entrega-etapas" data-summary-panel>
            <ul class="admin-metrics">
                <li><a href="<?=h($viewUrl('disponiveis'))?>">Pedidos disponíveis</a><strong><?=$availableCount?></strong></li>
                <li><a href="<?=h($viewUrl('coleta'))?>">Aguardando coleta</a><strong><?=$collectionCount?></strong></li>
                <li><a href="<?=h($viewUrl('rota'))?>">Em rota</a><strong><?=$routeCount?></strong></li>
            </ul>
            <?php if ($current): ?><a href="<?=h($currentLink)?>">Abrir pedido #<?=(int)$current['id_pedido']?></a><?php else: ?><p>Nenhuma entrega assumida.</p><?php endif; ?>
        </div>
        <div id="entrega-endereco" data-summary-panel hidden>
            <?php if ($current): ?>
                <p><strong><?=h($current['cliente'])?></strong></p>
                <p><?=h(implode(', ',array_filter([$current['logradouro'],$current['numero'],$current['bairro'],$current['cidade'],$current['cep']]))) ?: 'Endereço indisponível.'?></p>
                <a href="<?=h($currentLink)?>">Abrir detalhes da entrega</a>
            <?php else: ?><p>Assuma um pedido para consultar o endereço.</p><?php endif; ?>
        </div>
        <div id="entrega-pin" data-summary-panel hidden>
            <p>Após a coleta, peça ao cliente o PIN de seis dígitos para concluir a entrega.</p>
            <a href="<?=h($viewUrl('pin'))?>">Ver entregas em rota</a>
        </div>
    </section>
    <section class="admin-tile admin-agenda" aria-labelledby="agenda-entrega" data-admin-agenda data-today="<?=$today->format('Y-m-d')?>"
        data-order-prefix="/entrega/painel.php#entrega-pedido-">
        <h2 id="agenda-entrega">Agenda de rotas</h2>
        <div class="admin-calendar" hidden>
            <div class="admin-calendar-heading"><button type="button" data-agenda-step="-1" aria-label="Mês anterior">‹</button><strong data-agenda-month></strong><button type="button" data-agenda-step="1" aria-label="Próximo mês">›</button></div>
            <div class="admin-calendar-grid">
                <?php foreach (['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'] as $day): ?><span><?=h($day)?></span><?php endforeach; ?>
                <div data-agenda-days></div>
            </div>
            <div class="admin-day-orders" data-agenda-orders aria-live="polite"></div>
        </div>
        <p class="admin-active"><strong><?=$routeCount?></strong> pedidos em rota</p>
        <script type="application/json" data-agenda-data><?=json_encode((object)$calendarOrders,JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE)?></script>
    </section>
</div>
<section class="admin-management">
    <h2>Operação de entrega</h2>
    <nav aria-label="Operação de entrega">
        <?php foreach ($management as [$target,$label,$icon]): ?>
        <a href="<?=h($viewUrl($target))?>"><span class="admin-management-art"><?=$adminIcon($icon)?></span><strong><?=h($label)?></strong></a>
        <?php endforeach; ?>
    </nav>
</section>
<section class="admin-tile entrega-coverage" id="cobertura">
    <h2>Área de entrega</h2><p>Raio configurado de <strong><?=$radius?> km</strong> a partir do supermercado.</p>
</section>
