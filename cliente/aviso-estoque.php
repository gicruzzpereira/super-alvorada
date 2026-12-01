<?php
declare(strict_types=1);
require_once __DIR__.'/../config/conexao.php';
require_once __DIR__.'/../config/avisos-estoque.php';
verificarAcesso('cliente');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
validarCsrf();

$produto = filter_var($_POST['produto'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($produto === false) {
    http_response_code(400);
    exit('Produto inválido.');
}

try {
    $pdo = db();
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT p.id_produto, p.ativo, p.estoque_qtd, p.nome, p.descricao, p.preco_unitario, c.slug
        FROM produtos p JOIN categorias c USING (id_categoria) WHERE p.id_produto = ? FOR UPDATE');
    $query->execute([$produto]);
    $item = $query->fetch();
    if (!$item) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Produto não encontrado.');
    }
    $usuario = (int)$_SESSION['usuario']['id_usuario'];
    if (isset($_POST['cancelar'])) {
        $pdo->prepare('DELETE FROM avisos_estoque WHERE id_usuario = ? AND id_produto = ?')->execute([$usuario, $produto]);
        $_SESSION['aviso_estoque_status'] = 'Aviso removido.';
    } elseif (!permiteAvisoEstoque($item)) {
        $_SESSION['aviso_estoque_status'] = 'Aviso de reposição indisponível para este produto.';
    } else {
        $pdo->prepare('INSERT INTO avisos_estoque (id_usuario, id_produto, reposicao_em) VALUES (?, ?, IF(?, CURRENT_TIMESTAMP, NULL))
            ON DUPLICATE KEY UPDATE id_produto = VALUES(id_produto)')->execute([$usuario, $produto, (int)produtoDisponivel($item)]);
        $_SESSION['aviso_estoque_status'] = 'Aviso ativado. Acompanhe a disponibilidade nas notificações da sua conta.';
    }
    $pdo->commit();
} catch (PDOException $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Avisos de estoque: '.$error->getMessage());
    $_SESSION['aviso_estoque_status'] = 'Não foi possível atualizar o aviso. Tente novamente.';
}
header('Location: /cliente/perfil.php#notificacoes', true, 303);
