<?php
$history = db()->query('SELECT p.id_pedido,p.status,p.modalidade_entrega,p.data_criacao,
    s.nome separador,d.nome entregador FROM pedidos p
    LEFT JOIN usuarios s ON s.id_usuario=p.id_separador
    LEFT JOIN usuarios d ON d.id_usuario=p.id_entregador
    ORDER BY p.data_criacao DESC,p.id_pedido DESC')->fetchAll();
?>
<section class="card">
    <h2>Todos os pedidos</h2>
    <?php if (!$history): ?>
        <p>Nenhum pedido registrado.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Pedido</th><th>Data</th><th>Status</th><th>Modalidade</th><th>Responsável pela separação</th><th>Entregador</th></tr></thead>
            <tbody>
                <?php foreach ($history as $entry): ?>
                    <tr>
                        <td>#<?=(int)$entry['id_pedido']?></td>
                        <td><?=date('d/m/Y H:i', strtotime($entry['data_criacao']))?></td>
                        <td><?=h(ucfirst(str_replace('_',' ',$entry['status'])))?></td>
                        <td><?=h(['retirada'=>'Retirada na loja','agendada'=>'Entrega agendada','expressa'=>'Entrega expressa'][$entry['modalidade_entrega']] ?? '')?></td>
                        <td><?=h($entry['separador'] ?? 'Aguardando responsável')?></td>
                        <td><?=h($entry['modalidade_entrega']==='retirada' ? 'Retirada na loja' : ($entry['entregador'] ?? 'Aguardando entregador'))?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
