<?php
$query = $pdo->prepare('SELECT nome,email,telefone,foto_perfil,data_cadastro FROM usuarios WHERE id_usuario=?');
$query->execute([$staff]);
$account = $query->fetch();
$query = $pdo->prepare('SELECT acao,detalhes,criado_em,id_pedido FROM auditoria WHERE id_usuario=? ORDER BY criado_em DESC,id_auditoria DESC LIMIT 5');
$query->execute([$staff]);
$activity = $query->fetchAll();
$query = $pdo->prepare("SELECT COUNT(DISTINCT id_pedido) FROM auditoria WHERE id_usuario=? AND acao='Separação atualizada'
    AND detalhes IN ('Pedido pronto para retirada.','Pedido pronto para coleta pelo entregador.') AND criado_em>=CURRENT_DATE");
$query->execute([$staff]);
$completedToday = (int)$query->fetchColumn();
$profileNotice = $_SESSION['separator_profile_notice'] ?? '';
$profileError = $_SESSION['separator_profile_error'] ?? '';
unset($_SESSION['separator_profile_notice'],$_SESSION['separator_profile_error']);
$avatar = $account['foto_perfil'] ?? '';
$hasAvatar = preg_match('~^/assets/uploads/perfil/[a-z0-9.-]+\.(?:jpg|png|webp)$~iD',$avatar);
$modules = [
    ['Checklist por setor','Coleta e conferência dos itens do pedido.','separando'],
    ['Balança e peso','Registro do peso real e aprovação de ajustes acima de 15%.','pesagem'],
    ['Trocas e substitutos','Registro de faltas e envio de propostas ao cliente.','substituir'],
];
?>
<header class="admin-profile-card admin-profile-heading">
    <h1>Meu perfil</h1>
    <form class="admin-profile-search" action="/separacao/painel.php#operacao">
        <input type="search" name="q" placeholder="Pesquisar pedidos…" aria-label="Pesquisar pedidos" required maxlength="100">
        <button>Buscar</button>
    </form>
</header>
<section class="admin-profile-card admin-profile-identity" id="dados" aria-label="Dados da conta">
    <div class="admin-profile-avatar" aria-hidden="true">
        <?php if ($hasAvatar): ?><img src="<?=h($avatar)?>" alt=""><?php else: ?><?=h(mb_strtoupper(mb_substr($account['nome'],0,1)))?><?php endif; ?>
    </div>
    <div>
        <h2><?=h($account['nome'])?></h2>
        <dl>
            <div><dt>Cargo</dt><dd>Separador de pedidos</dd></div>
            <div><dt>Cadastro</dt><dd><?=date('d/m/Y',strtotime($account['data_cadastro']))?></dd></div>
            <div><dt>E-mail</dt><dd><?=h($account['email'])?></dd></div>
            <div><dt>Telefone</dt><dd><?=h($account['telefone'] ?: 'Não informado')?></dd></div>
        </dl>
        <?php if ($profileNotice): ?><p class="notice success" role="status"><?=h($profileNotice)?></p><?php endif; ?>
        <?php if ($profileError): ?><p class="notice danger" role="alert"><?=h($profileError)?></p><?php endif; ?>
        <details class="admin-profile-edit"<?=$profileError?' open':''?>>
            <summary>Editar perfil</summary>
            <form method="post" action="/separacao/perfil.php" class="form">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="acao" value="editar_perfil">
                <label>Nome<input name="nome" value="<?=h($account['nome'])?>" maxlength="100" autocomplete="name" required></label>
                <label>Telefone<input name="telefone" type="tel" value="<?=h($account['telefone'] ?? '')?>" maxlength="20" autocomplete="tel"></label>
                <button>Salvar perfil</button>
            </form>
        </details>
    </div>
</section>
<div class="admin-profile-modules">
    <section class="admin-profile-card">
        <h2>Permissões e funções</h2>
        <ul class="admin-profile-module-list separacao-account-modules">
            <?php foreach ($modules as [$title,$description,$view]): ?>
                <li><a href="/separacao/painel.php?visao=<?=$view?>#operacao"><strong><?=h($title)?></strong><small><?=h($description)?></small><span>Ativo</span></a></li>
            <?php endforeach; ?>
        </ul>
        <a class="admin-profile-text-link" href="/separacao/painel.php?visao=fila#operacao">Ver fila de separação</a>
    </section>
    <div class="admin-profile-status">
        <section class="admin-profile-card">
            <h2>Acesso operacional</h2>
            <dl><div><dt>Nível</dt><dd>Separador autorizado</dd></div><div><dt>Autenticação</dt><dd>E-mail e senha</dd></div></dl>
            <a class="button light" href="/auth/alterar-senha.php">Alterar senha</a>
        </section>
        <section class="admin-profile-card admin-profile-store">
            <h2>Operação de hoje</h2>
            <p>Pedidos liberados <strong><?=$completedToday?></strong></p>
            <p>Em separação <strong><?=$counts['em_separacao'] ?? 0?></strong></p>
            <p>Aguardando cliente <strong><?=$counts['aguardando_aprovacao'] ?? 0?></strong></p>
            <p>Na fila <strong><?=$counts['pendente'] ?? 0?></strong></p>
            <a class="button" href="/separacao/painel.php?visao=fila#operacao">Ir para fila de pedidos</a>
        </section>
    </div>
</div>
<section class="admin-profile-card" id="atividade">
    <h2>Atividade recente</h2>
    <?php if (!$activity): ?><p>Nenhuma atividade registrada para esta conta.</p><?php endif; ?>
    <ul class="admin-profile-activity">
        <?php foreach ($activity as $entry): ?>
            <li><div><strong><?=h($entry['acao'])?><?=$entry['id_pedido']?' · Pedido #'.(int)$entry['id_pedido']:''?></strong>
                <?php if ($entry['detalhes']): ?><small><?=h($entry['detalhes'])?></small><?php endif; ?></div>
                <time datetime="<?=h(str_replace(' ','T',$entry['criado_em']))?>"><?=date('d/m/Y H:i',strtotime($entry['criado_em']))?></time></li>
        <?php endforeach; ?>
    </ul>
    <a class="admin-profile-text-link" href="/separacao/painel.php#historico">Ver histórico de pedidos</a>
</section>
