<?php
declare(strict_types=1);

function avisosEstoque(PDO $pdo, int $usuario): array
{
    $query = $pdo->prepare('SELECT p.id_produto, p.nome, p.descricao, p.preco_unitario, c.slug, a.reposicao_em,
        (p.ativo = 1 AND p.estoque_qtd > 0) AS disponivel
        FROM avisos_estoque a
        JOIN produtos p ON p.id_produto = a.id_produto
        JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE a.id_usuario = ?
        ORDER BY a.reposicao_em DESC, a.criado_em DESC');
    $query->execute([$usuario]);
    return array_column(array_filter($query->fetchAll(), 'permiteAvisoEstoque'), null, 'id_produto');
}

function avisosEstoqueDaSessao(): array
{
    $usuario = $_SESSION['usuario'] ?? [];
    if (($usuario['perfil'] ?? '') !== 'cliente') return [];
    try {
        return avisosEstoque(db(), (int)$usuario['id_usuario']);
    } catch (PDOException $error) {
        error_log('Avisos de estoque: '.$error->getMessage());
        return [];
    }
}

function produtoDisponivel(array $produto): bool
{
    return (int)($produto['ativo'] ?? 0) === 1 && (float)($produto['estoque_qtd'] ?? 0) > 0;
}

function permiteAvisoEstoque(array $produto): bool
{
    $categoria = $produto['categoria_slug'] ?? $produto['slug'] ?? '';
    $nome = $produto['produto_nome'] ?? $produto['nome'] ?? '';
    $descricao = $produto['descricao'] ?? '';

    if (preg_match('/(?:maiores de 18|18\s*\+|venda sob prescri[çc][ãa]o|sujeit[oa]s? a prescri[çc][ãa]o|receita (?:m[ée]dica|obrigat[óo]ria))/iu', $nome.' '.$descricao)) {
        return false;
    }
    if ($categoria === 'farmacia' && (float)($produto['preco_unitario'] ?? 0) <= 0) {
        return false;
    }
    return $categoria !== 'bebidas'
        || preg_match('/\b(?:sem|zero) [áa]lcool\b/iu', $nome.' '.$descricao)
        || !preg_match('/^(?:whisky|whiskey|gin|cerveja|chopp|vinho|vodka|rum|tequila|cachaça|espumante|licor)\b/iu', $nome);
}

function linkProdutoEstoque(string $slug, int $produto): string
{
    return '/categoria.php?slug='.rawurlencode($slug).'#produto-'.$produto;
}
