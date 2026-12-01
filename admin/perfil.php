<?php
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/operacao-pedidos.php';
verificarAcesso('admin');

$pdo = db();
$id = (int)$_SESSION['usuario']['id_usuario'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $name = trim((string)($_POST['nome'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['telefone'] ?? ''));
    try {
        if ($name === '' || mb_strlen($name) > 100 || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($phone) > 20) {
            throw new DomainException('Confira o nome, o e-mail e o telefone.');
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE usuarios SET nome=?,email=?,telefone=? WHERE id_usuario=?')
            ->execute([$name,$email,$phone ?: null,$id]);
        registrarAuditoria($pdo,$id,null,'Perfil administrativo atualizado');
        $pdo->commit();
        $_SESSION['admin_profile_notice'] = 'Perfil atualizado.';
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['admin_profile_error'] = match (true) {
            $error instanceof DomainException => $error->getMessage(),
            $error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1062 => 'Este e-mail já está em uso.',
            default => 'Não foi possível atualizar o perfil.',
        };
    }
    header('Location: /admin/perfil.php#dados',true,303);
    exit;
}

$notice = $_SESSION['admin_profile_notice'] ?? '';
$error = $_SESSION['admin_profile_error'] ?? '';
unset($_SESSION['admin_profile_notice'],$_SESSION['admin_profile_error']);
$query = $pdo->prepare('SELECT nome,email,telefone,foto_perfil,data_cadastro FROM usuarios WHERE id_usuario=?');
$query->execute([$id]);
$account = $query->fetch();
$counts = $pdo->query("SELECT
    (SELECT COUNT(*) FROM produtos WHERE ativo=1) AS produtos,
    (SELECT COUNT(*) FROM pedidos WHERE status IN ('pendente','em_separacao','aguardando_aprovacao','pronto','em_transito')) AS pedidos,
    (SELECT COUNT(*) FROM usuarios WHERE perfil IN ('separador','entregador')) AS equipe")->fetch();
$query = $pdo->prepare('SELECT acao,detalhes,criado_em FROM auditoria WHERE id_usuario=? ORDER BY criado_em DESC,id_auditoria DESC LIMIT 5');
$query->execute([$id]);
$activity = $query->fetchAll();
$radius = (int)($pdo->query("SELECT valor FROM configuracoes WHERE chave='raio_entrega_km'")->fetchColumn() ?: 50);
$avatar = $account['foto_perfil'] ?? '';
$hasAvatar = preg_match('~^/assets/uploads/perfil/[a-z0-9.-]+\.(?:jpg|png|webp)$~iD',$avatar);
$links = [
    ['/admin/perfil.php','Meu perfil',null], ['/admin/painel.php#catalogo','Produtos',$counts['produtos']],
    ['/admin/painel.php#pedidos','Pedidos',$counts['pedidos']], ['/admin/painel.php#equipe','Equipe',$counts['equipe']],
    ['/admin/painel.php#area-entrega','Área de entrega',null], ['/admin/painel.php#agenda','Agenda',null],
    ['/admin/painel.php#auditoria','Auditoria',null], ['/admin/painel.php#agendamento','Configurações',null],
];
$modules = [
    ['Catálogo e estoque','Gerencie produtos, preços e disponibilidade.','catalogo'],
    ['Equipe e acessos','Gerencie separadores e entregadores.','equipe'],
    ['Logística e CEP','Configure a área de entrega e as regras de frete.','area-entrega'],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Meu perfil · Administração Alvorada</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=81">
    <link rel="stylesheet" href="/assets/css/admin-profile.css?v=1">
</head>
<body class="admin-profile">
<div class="admin-profile-layout">
    <aside class="admin-profile-sidebar">
        <a class="admin-profile-brand" href="/admin/painel.php">
            <span><img src="/assets/images/alvorada-logo.png?v=1" alt="Alvorada Supermercado"></span>
            <strong>Painel administrativo</strong>
        </a>
        <nav aria-label="Administração">
            <?php foreach ($links as [$href,$label,$count]): ?>
                <a href="<?=h($href)?>"<?=$label==='Meu perfil'?' aria-current="page"':''?>>
                    <?=h($label)?><?php if ($count !== null): ?><span><?=(int)$count?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="admin-profile-main">
        <header class="admin-profile-card admin-profile-heading">
            <h1>Meu perfil</h1>
            <form action="/admin/painel.php" class="admin-profile-search">
                <input type="search" name="q" placeholder="Pesquisar no painel…" aria-label="Pesquisar no painel" required>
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
                    <div><dt>Cargo</dt><dd>Administrador</dd></div>
                    <div><dt>Cadastro</dt><dd><?=date('d/m/Y',strtotime($account['data_cadastro']))?></dd></div>
                    <div><dt>E-mail</dt><dd><?=h($account['email'])?></dd></div>
                    <div><dt>Telefone</dt><dd><?=h($account['telefone'] ?: 'Não informado')?></dd></div>
                </dl>
                <?php if ($notice): ?><p class="notice success" role="status"><?=h($notice)?></p><?php endif; ?>
                <?php if ($error): ?><p class="notice danger" role="alert"><?=h($error)?></p><?php endif; ?>
                <details class="admin-profile-edit"<?=$error?' open':''?>>
                    <summary>Editar perfil</summary>
                    <form method="post" class="form">
                        <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                        <label>Nome<input name="nome" value="<?=h($account['nome'])?>" maxlength="100" autocomplete="name" required></label>
                        <label>E-mail<input name="email" type="email" value="<?=h($account['email'])?>" maxlength="100" autocomplete="email" required></label>
                        <label>Telefone<input name="telefone" type="tel" value="<?=h($account['telefone'] ?? '')?>" maxlength="20" autocomplete="tel"></label>
                        <button>Salvar perfil</button>
                    </form>
                </details>
            </div>
        </section>
        <div class="admin-profile-modules">
            <section class="admin-profile-card">
                <h2>Permissões e módulos</h2>
                <ul class="admin-profile-module-list">
                    <?php foreach ($modules as [$title,$description,$target]): ?>
                        <li><a href="/admin/painel.php#<?=$target?>"><strong><?=h($title)?></strong><small><?=h($description)?></small></a></li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <div class="admin-profile-status">
                <section class="admin-profile-card">
                    <h2>Segurança e acesso</h2>
                    <dl><div><dt>Nível</dt><dd>Administrador</dd></div><div><dt>Autenticação</dt><dd>E-mail e senha</dd></div></dl>
                    <a class="button light" href="/auth/alterar-senha.php">Alterar senha</a>
                </section>
                <section class="admin-profile-card admin-profile-store">
                    <h2>Operação da loja</h2>
                    <p>Raio de entrega <strong><?=$radius?> km</strong></p>
                    <p>Pedidos em andamento <strong><?=(int)$counts['pedidos']?></strong></p>
                    <a class="button" href="/admin/painel.php">Painel operacional</a>
                </section>
            </div>
        </div>
        <section class="admin-profile-card">
            <h2>Atividade recente</h2>
            <?php if (!$activity): ?><p>Nenhuma alteração registrada para esta conta.</p><?php endif; ?>
            <ul class="admin-profile-activity">
                <?php foreach ($activity as $entry): ?>
                    <li><div><strong><?=h($entry['acao'])?></strong><?php if ($entry['detalhes']): ?><small><?=h($entry['detalhes'])?></small><?php endif; ?></div>
                        <time datetime="<?=h(str_replace(' ','T',$entry['criado_em']))?>"><?=date('d/m/Y H:i',strtotime($entry['criado_em']))?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a class="admin-profile-text-link" href="/admin/painel.php#auditoria">Ver histórico completo</a>
        </section>
    </main>
</div>
</body>
</html>
