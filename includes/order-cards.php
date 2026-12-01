<?php
require_once __DIR__.'/flyer-photos.php';
$orderItems = [];
if ($orderCards) {
    $query = db()->prepare(
        'SELECT i.*, p.nome, p.imagem_url, p.tipo_medida, r.id_resposta, r.cliente_aprovou, s.nome substituto,
         (SELECT MIN(e.slug) FROM itens_encarte_site e WHERE e.id_produto=p.id_produto) AS encarte_slug
         FROM itens_pedido i JOIN pedidos o USING(id_pedido) JOIN produtos p USING(id_produto)
         LEFT JOIN respostas_item r USING(id_item) LEFT JOIN produtos s ON s.id_produto=i.substituido_id_produto
         WHERE o.id_cliente=? AND i.id_pedido IN ('.implode(',', array_fill(0, count($orderCards), '?')).')
         ORDER BY i.id_item'
    );
    $query->execute([$id, ...array_column($orderCards, 'id_pedido')]);
    foreach ($query as $item) $orderItems[$item['id_pedido']][] = $item;
}
$orderStatuses = [
    'pendente'=>'Pendente', 'em_separacao'=>'Em separação', 'aguardando_aprovacao'=>'Aguardando aprovação',
    'pronto'=>'Pronto', 'em_transito'=>'Em trânsito', 'entregue'=>'Entregue', 'cancelado'=>'Cancelado', 'problema'=>'Problema na entrega',
];
$orderPayments = ['dinheiro_entrega'=>'Dinheiro no recebimento', 'pix'=>'Pix', 'cartao_credito'=>'Cartão de crédito'];
$orderDelivery = ['retirada'=>'Retirada na loja', 'agendada'=>'Entrega agendada', 'expressa'=>'Entrega expressa'];
$focusedOrder = filter_input(INPUT_GET, 'pedido', FILTER_VALIDATE_INT);
?>
<div class="order-cards">
<?php foreach ($orderCards as $order):
    $number = (int)$order['id_pedido'];
    $items = $orderItems[$number] ?? [];
    $pickup = $order['modalidade_entrega'] === 'retirada';
    $waitingForCollection = !$pickup && $order['status'] === 'em_transito' && empty($order['coleta_confirmada_em']);
    $destination = trim(($order['logradouro'] ?? '').' '.($order['numero'] ?? ''));
    $cep = $order['cep_entrega'] ?: ($order['cep'] ?? '');
?>
    <article class="order-card" id="pedido-<?=$number?>">
        <header class="order-card-header">
            <div><h3>Pedido #<?=$number?></h3><time datetime="<?=h(str_replace(' ', 'T', $order['data_criacao']))?>"><?=date('d/m/Y · H:i', strtotime($order['data_criacao']))?></time></div>
            <span class="order-card-status" data-status="<?=h($waitingForCollection ? 'pronto' : $order['status'])?>"><?=h($waitingForCollection ? 'Aguardando coleta' : ($orderStatuses[$order['status']] ?? $order['status']))?></span>
        </header>
        <p class="order-card-destination"><?=h($orderDelivery[$order['modalidade_entrega']] ?? 'Entrega')?><?php if(!$pickup && $destination):?> · <?=h($destination)?><?php endif;?></p>
        <?php
        $progress = [
            'pendente'=>['Pedido recebido','M8 5H5v16h14V5h-3 M8 3h8v4H8z M8 12h8m-8 4h5'],
            'em_separacao'=>['Em separação','M8 5H5v16h14V5h-3 M8 3h8v4H8z M8 14l3 3 5-6'],
            'pronto'=>[$pickup?'Pronto para retirada':'Pronto para envio','M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 5 9-5m-9 5v9'],
            'em_transito'=>['Saiu para entrega','M3 5h12v12H3z M15 9h4l3 4v4h-7 M9 17a2 2 0 1 1-4 0m15 0a2 2 0 1 1-4 0'],
            'entregue'=>[$pickup?'Retirado':'Entregue','M20 12v8H4V4h11 M8 11l4 4 9-10'],
        ];
        if($pickup)unset($progress['em_transito']);
        $currentStep=$order['status']==='aguardando_aprovacao'?'em_separacao':$order['status'];
        if ($waitingForCollection) $currentStep='pronto';
        $stepKeys=array_keys($progress);
        $currentIndex=array_search($currentStep,$stepKeys,true);
        ?>
        <section class="order-status-track" aria-label="Status do pedido #<?=$number?>">
            <h4>Status do pedido</h4>
            <?php if($currentIndex===false):?>
                <p><?=h($orderStatuses[$order['status']] ?? $order['status'])?></p>
            <?php else:?>
                <ol class="order-status-steps">
                    <?php foreach($stepKeys as $index=>$step):
                        [$label,$icon]=$progress[$step];
                    ?>
                        <li class="<?=$index<=$currentIndex?'is-reached':''?> <?=$index<$currentIndex?'is-complete':''?>" <?=$index===$currentIndex?'aria-current="step"':''?>>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?=h($icon)?>"/></svg>
                            <span class="order-step-label"><?=h($label)?></span>
                            <span class="order-step-marker" aria-hidden="true"><?=$index<=$currentIndex?'✓':'·'?></span>
                            <?php if($step==='pendente'):?>
                                <small><?=date('d/m/Y · H:i', strtotime($order['data_criacao']))?></small>
                            <?php elseif($index===$currentIndex && $order['status']==='aguardando_aprovacao'):?>
                                <small>Aguardando aprovação</small>
                            <?php elseif($step==='entregue' && $index>$currentIndex && $order['data_entrega']):?>
                                <small>Agendado para <?=date('d/m/Y', strtotime($order['data_entrega']))?></small>
                            <?php endif;?>
                        </li>
                    <?php endforeach;?>
                </ol>
            <?php endif;?>
        </section>
        <ul class="order-card-items">
            <?php foreach ($items as $item):
                $photoStyle = flyerPhotoSpriteStyle($item['encarte_slug'] ?? '');
                $quantity = rtrim(rtrim(number_format((float)$item['qtd_solicitada'], 3, ',', '.'), '0'), ',');
            ?>
                <li>
                    <?php if($item['imagem_url']):?>
                        <img class="order-card-photo" src="<?=h($item['imagem_url'])?>" alt="" loading="lazy">
                    <?php elseif($photoStyle):?>
                        <span class="order-card-photo" style="<?=h($photoStyle)?>" aria-hidden="true"></span>
                    <?php else:?>
                        <span class="order-card-photo order-card-no-photo" aria-hidden="true">▧</span>
                    <?php endif;?>
                    <div><strong><?=h($item['nome'])?></strong><small><?=h($quantity)?> <?=h($item['tipo_medida'])?> · <?=dinheiro((float)$item['preco_aplicado'])?> por <?=($item['tipo_medida']==='KG'?'kg':'unidade')?></small>
                        <?php if($item['substituto']):?><small>Substituto <?=h($item['substituto'])?> · <?=dinheiro((float)$item['preco_substituicao'])?> por <?=($item['tipo_medida']==='KG'?'kg':'unidade')?></small><?php endif;?><?php if($item['qtd_separada']!==null):?><small>Quantidade separada <?=h(rtrim(rtrim((string)$item['qtd_separada'], '0'), '.'))?> <?=h($item['tipo_medida'])?></small><?php endif;?>
                    </div>
                    <?php if(!empty($showOrderResponses) && $order['status']==='aguardando_aprovacao' && $item['id_resposta'] && $item['cliente_aprovou']===null):?>
                        <form class="order-card-actions" method="post">
                            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                            <input type="hidden" name="acao" value="responder">
                            <input type="hidden" name="item" value="<?=(int)$item['id_item']?>">
                            <button name="resposta" value="aprovar">Aprovar</button>
                            <button name="resposta" value="recusar">Recusar</button>
                        </form>
                    <?php endif;?>
                </li>
            <?php endforeach;?>
        </ul>
        <details class="order-card-details" <?=$focusedOrder===$number?'open':''?>>
            <summary><span><strong>Total <?=dinheiro((float)$order['valor_total'])?></strong><small><?=count($items)?> <?=count($items)===1?'item':'itens'?></small></span><span class="order-card-details-button"><span>Ver detalhes</span><span>Ocultar detalhes</span></span></summary>
            <dl class="order-card-breakdown">
                <div><dt>Forma de pagamento</dt><dd><?=h($orderPayments[$order['metodo_pagamento']] ?? 'Não informada')?></dd></div>
                <div><dt>Subtotal</dt><dd><?=dinheiro((float)$order['valor_subtotal'])?></dd></div>
                <div><dt>Frete</dt><dd><?=dinheiro((float)$order['valor_frete'])?></dd></div>
                <?php if((float)$order['valor_desconto']>0):?><div><dt>Desconto</dt><dd>− <?=dinheiro((float)$order['valor_desconto'])?></dd></div><?php endif;?>
                <div><dt>Modalidade</dt><dd><?=h($orderDelivery[$order['modalidade_entrega']] ?? 'Não informada')?></dd></div>
                <?php if(!$pickup && ($destination || $cep)):?><div><dt>Endereço de entrega</dt><dd><?=h(implode(' · ', array_filter([$destination, $order['bairro'] ?? '', $order['cidade'] ?? '', $cep])))?></dd></div><?php endif;?>
                <?php if($order['data_entrega']):?><div><dt>Agendamento</dt><dd><?=date('d/m/Y', strtotime($order['data_entrega']))?> <?=h($order['horario_entrega'])?></dd></div><?php endif;?>
            </dl>
        </details>
        <?php if(($pickup && $order['status']==='pronto') || (!$pickup && $order['status']==='em_transito' && !$waitingForCollection)):?>
            <p class="order-card-pin"><?=$pickup?'Código de retirada':'PIN de entrega'?> <strong><?=h($order['pin_entrega'])?></strong></p>
        <?php endif;?>
        <?php if($order['status']==='pendente'):?>
            <form class="order-card-cancel" method="post" onsubmit="return confirm('Cancelar este pedido?')">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="acao" value="cancelar">
                <input type="hidden" name="pedido" value="<?=$number?>">
                <button class="button light">Solicitar cancelamento</button>
            </form>
        <?php endif;?>
    </article>
<?php endforeach;?>
</div>
