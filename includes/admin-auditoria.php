<?php
$audit = db()->query('SELECT a.*,u.nome usuario FROM auditoria a LEFT JOIN usuarios u USING(id_usuario) ORDER BY a.criado_em DESC,a.id_auditoria DESC LIMIT 100')->fetchAll();
$cancelled = array_values(array_filter($orders, static fn($order) => $order['status'] === 'cancelado'));
?>
<section class="card" id="auditoria" data-admin-panel>
    <h2>Auditoria e relatórios</h2>
    <?php if (!$audit): ?><p class="muted">Nenhum evento de auditoria registrado.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Data</th><th>Responsável</th><th>Ação</th><th>Pedido</th><th>Detalhes</th></tr></thead>
        <tbody><?php foreach ($audit as $entry): ?>
            <tr>
                <td><?=h($entry['criado_em'])?></td><td><?=h($entry['usuario'] ?? 'Sistema')?></td>
                <td><?=h($entry['acao'])?></td>
                <td><?php if ($entry['id_pedido']): ?><a href="#admin-pedido-<?=(int)$entry['id_pedido']?>">#<?=(int)$entry['id_pedido']?></a><?php else: ?>—<?php endif; ?></td>
                <td><?=h($entry['detalhes'])?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<section class="card" id="cancelamentos" data-admin-panel>
    <h2>Cancelamentos</h2>
    <?php if (!$cancelled): ?><p class="muted">Nenhum pedido cancelado.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Pedido</th><th>Cliente</th><th>Total</th></tr></thead>
        <tbody><?php foreach ($cancelled as $order): ?>
            <tr><td><a href="#admin-pedido-<?=(int)$order['id_pedido']?>">#<?=(int)$order['id_pedido']?></a></td><td><?=h($order['cliente'])?></td><td><?=dinheiro((float)$order['valor_total'])?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <p><a href="#pedidos">Consultar pedidos elegíveis para cancelamento</a></p>
</section>
