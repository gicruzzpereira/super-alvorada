<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/operacao-pedidos.php';
require __DIR__.'/../includes/dashboard-icons.php';
verificarAcesso('entregador');
$pdo = db();
$accountId = (int)$_SESSION['usuario']['id_usuario'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    validarCsrf();
    $action = $_POST['acao'] ?? '';
    if ($action==='sair') {
        $_SESSION = [];
        session_destroy();
        header('Location: /auth/login.php',true,303);
        exit;
    }
    if ($action!=='editar_perfil') {
        http_response_code(400);
        exit;
    }
    try {
        $name = trim((string)($_POST['nome'] ?? ''));
        $phone = trim((string)($_POST['telefone'] ?? ''));
        if ($name==='' || mb_strlen($name)>100 || mb_strlen($phone)>20) throw new DomainException('Confira o nome e o telefone.');
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE usuarios SET nome=?,telefone=? WHERE id_usuario=?')->execute([$name,$phone!==''?$phone:null,$accountId]);
        registrarAuditoria($pdo,$accountId,null,'Perfil do entregador atualizado');
        $pdo->commit();
        $_SESSION['delivery_profile_notice'] = 'Perfil atualizado.';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['delivery_profile_error'] = $error instanceof DomainException ? $error->getMessage() : 'Não foi possível salvar o perfil.';
    }
    header('Location: /entrega/perfil.php#dados',true,303);
    exit;
}

$query = $pdo->prepare('SELECT nome,email,telefone,foto_perfil,data_cadastro FROM usuarios WHERE id_usuario=?');
$query->execute([$accountId]);
$account = $query->fetch();
$query = $pdo->prepare("SELECT
    COUNT(CASE WHEN status='pronto' AND id_entregador IS NULL THEN 1 END) AS disponiveis,
    COUNT(CASE WHEN status='em_transito' AND coleta_confirmada_em IS NULL THEN 1 END) AS coleta,
    COUNT(CASE WHEN status='em_transito' AND coleta_confirmada_em IS NOT NULL THEN 1 END) AS rota,
    COUNT(CASE WHEN status='problema' THEN 1 END) AS ocorrencias
    FROM pedidos WHERE modalidade_entrega<>'retirada' AND (id_entregador=? OR (status='pronto' AND id_entregador IS NULL))");
$query->execute([$accountId]);
$counts = $query->fetch();
$query = $pdo->prepare('SELECT acao,detalhes,criado_em,id_pedido FROM auditoria WHERE id_usuario=? ORDER BY criado_em DESC,id_auditoria DESC LIMIT 5');
$query->execute([$accountId]);
$activity = $query->fetchAll();
$query = $pdo->prepare("SELECT COUNT(DISTINCT id_pedido) FROM auditoria WHERE id_usuario=? AND acao='Entrega concluída.' AND criado_em>=CURRENT_DATE");
$query->execute([$accountId]);
$completedToday = (int)$query->fetchColumn();
$radius = (int)($pdo->query("SELECT valor FROM configuracoes WHERE chave='raio_entrega_km'")->fetchColumn() ?: 50);
$notice = $_SESSION['delivery_profile_notice'] ?? '';
$error = $_SESSION['delivery_profile_error'] ?? '';
unset($_SESSION['delivery_profile_notice'],$_SESSION['delivery_profile_error']);
$avatar = $account['foto_perfil'] ?? '';
$hasAvatar = preg_match('~^/assets/uploads/perfil/[a-z0-9.-]+\.(?:jpg|png|webp)$~iD',$avatar);
$nav = [
    ['disponiveis','Disponíveis','clipboard','disponiveis'], ['rota','Em rota','truck','rota'],
    ['pin','Validar PIN','clipboard','rota'], ['ocorrencias','Ocorrências','cancel','ocorrencias'],
];
$modules = [
    ['Rotas e coletas','Assuma pedidos prontos e confirme a coleta no supermercado.','disponiveis'],
    ['Confirmação por PIN','Valide o PIN de seis dígitos fornecido pelo cliente.','pin'],
    ['Registro de ocorrências','Informe problemas que impeçam a entrega.','ocorrencias'],
];
$viewUrl = static fn(string $view): string => '/entrega/painel.php?visao='.$view.'#operacao';
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Meu perfil · Entregador Alvorada</title>
<link rel="stylesheet" href="/assets/css/style.css?v=81">
<link rel="stylesheet" href="/assets/css/admin-profile.css?v=1">
<link rel="stylesheet" href="/assets/css/separacao-perfil.css?v=2">
</head>
<body class="admin-profile separacao-profile">
<div class="admin-profile-layout">
    <aside class="admin-profile-sidebar">
        <a class="admin-profile-brand" href="/entrega/painel.php"><span><img src="/assets/images/alvorada-logo.png?v=1" alt="Alvorada Supermercado"></span><strong>Área do entregador</strong></a>
        <nav aria-label="Operação de entrega">
            <a href="/entrega/perfil.php" aria-current="page"><span class="separacao-sidebar-label"><?=$adminIcon('users')?> Meu perfil</span></a>
            <?php foreach ($nav as [$view,$label,$icon,$count]): ?>
                <a href="<?=h($viewUrl($view))?>"><span class="separacao-sidebar-label"><?=$adminIcon($icon)?> <?=h($label)?></span><span><?=(int)$counts[$count]?></span></a>
            <?php endforeach; ?>
            <a href="/entrega/painel.php#agenda-entrega"><span class="separacao-sidebar-label"><?=$adminIcon('clipboard')?> Agenda</span></a>
            <a href="#atividade"><span class="separacao-sidebar-label"><?=$adminIcon('history')?> Atividade</span></a>
            <a href="/auth/alterar-senha.php"><span class="separacao-sidebar-label"><?=$adminIcon('settings')?> Configurações</span></a>
        </nav>
        <div class="separacao-sidebar-account">
            <form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="acao" value="sair">Sair</button></form>
            <strong><?=h($account['nome'])?></strong><small>Entregador</small>
        </div>
    </aside>
    <main class="admin-profile-main">
        <header class="admin-profile-card admin-profile-heading">
            <h1>Meu perfil</h1>
            <form class="admin-profile-search" action="/entrega/painel.php#operacao"><input type="search" name="q" placeholder="Pesquisar entregas…" aria-label="Pesquisar entregas" required maxlength="100"><button>Buscar</button></form>
        </header>
        <section class="admin-profile-card admin-profile-identity" id="dados" aria-label="Dados da conta">
            <div class="admin-profile-avatar" aria-hidden="true"><?php if ($hasAvatar): ?><img src="<?=h($avatar)?>" alt=""><?php else: ?><?=h(mb_strtoupper(mb_substr($account['nome'],0,1)))?><?php endif; ?></div>
            <div>
                <h2><?=h($account['nome'])?></h2>
                <dl>
                    <div><dt>Cargo</dt><dd>Entregador</dd></div>
                    <div><dt>Cobertura</dt><dd>Até <?=$radius?> km do supermercado</dd></div>
                    <div><dt>Cadastro</dt><dd><?=date('d/m/Y',strtotime($account['data_cadastro']))?></dd></div>
                    <div><dt>E-mail</dt><dd><?=h($account['email'])?></dd></div>
                    <div><dt>Telefone</dt><dd><?=h($account['telefone'] ?: 'Não informado')?></dd></div>
                </dl>
                <?php if ($notice): ?><p class="notice success" role="status"><?=h($notice)?></p><?php endif; ?>
                <?php if ($error): ?><p class="notice danger" role="alert"><?=h($error)?></p><?php endif; ?>
                <details class="admin-profile-edit"<?=$error?' open':''?>>
                    <summary>Editar perfil</summary>
                    <form method="post" class="form">
                        <input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="acao" value="editar_perfil">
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
                        <li><a href="<?=h($viewUrl($view))?>"><strong><?=h($title)?></strong><small><?=h($description)?></small><span>Ativo</span></a></li>
                    <?php endforeach; ?>
                </ul>
                <a class="admin-profile-text-link" href="<?=h($viewUrl('disponiveis'))?>">Ver entregas disponíveis</a>
            </section>
            <div class="admin-profile-status">
                <section class="admin-profile-card">
                    <h2>Acesso logístico</h2>
                    <dl><div><dt>Nível</dt><dd>Entregador autorizado</dd></div><div><dt>Autenticação</dt><dd>E-mail e senha</dd></div></dl>
                    <a class="button light" href="/auth/alterar-senha.php">Alterar senha</a>
                </section>
                <section class="admin-profile-card admin-profile-store">
                    <h2>Resumo de entregas</h2>
                    <p>Concluídas hoje <strong><?=$completedToday?></strong></p>
                    <p>Aguardando coleta <strong><?=(int)$counts['coleta']?></strong></p>
                    <p>Em rota agora <strong><?=(int)$counts['rota']?></strong></p>
                    <p>Raio de entrega <strong><?=$radius?> km</strong></p>
                    <a class="button" href="<?=h($viewUrl('rota'))?>">Ir para minhas rotas</a>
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
            <a class="admin-profile-text-link" href="<?=h($viewUrl('historico'))?>">Ver histórico de entregas</a>
        </section>
    </main>
</div>
</body></html>
