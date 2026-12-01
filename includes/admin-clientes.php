<section class="card" id="clientes" data-admin-panel>
    <h2>Clientes</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Pedidos</th></tr></thead>
        <tbody>
        <?php $customerOrderCounts = array_count_values(array_column($orders, 'id_cliente')); ?>
        <?php foreach ($users as $customer):
            if ($customer['perfil'] !== 'cliente') continue;
        ?>
            <tr id="admin-cliente-<?=(int)$customer['id_usuario']?>" data-admin-label="<?=h($customer['nome'])?>" data-admin-keywords="<?=h($customer['email'])?>" data-admin-kind="Cliente">
                <td><?=h($customer['nome'])?></td>
                <td><?=h($customer['email'])?></td>
                <td><?=$customerOrderCounts[$customer['id_usuario']] ?? 0?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
