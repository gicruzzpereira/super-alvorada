<?php
require_once __DIR__.'/config/conexao.php';

$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$query = mb_substr($query, 0, 100, 'UTF-8');
$suggestions = ($_GET['formato'] ?? '') === 'json';
$results = [];
$unavailable = false;

if ($query !== '') {
    $words = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($words) {
        $escapeLike = static fn(string $value): string => strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $patterns = array_map(static fn(string $word): string => '%'.$escapeLike($word).'%', $words);
        $matches = implode(' AND ', array_fill(0, count($words), "CONCAT_WS(CHAR(32), nome, categoria) COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'"));
        $limit = $suggestions ? 8 : 80;
        $sql = "SELECT id, nome, slug, categoria, (nome COLLATE utf8mb4_unicode_ci = ?) AS exato
                FROM (
                    SELECT p.id_produto AS id, p.nome, c.slug, c.nome AS categoria
                    FROM produtos p JOIN categorias c USING (id_categoria)
                    WHERE p.ativo = 1
                    UNION ALL
                    SELECT -(900 + id_item_encarte), nome, 'ofertas', 'Ofertas do Dia'
                    FROM itens_encarte_site WHERE ativo = 1
                ) AS catalogo
                WHERE $matches
                ORDER BY exato DESC, (nome COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!') DESC, nome, id DESC
                LIMIT $limit";
        try {
            $search = db()->prepare($sql);
            $search->execute([$query, ...$patterns, $escapeLike($query).'%']);
            foreach ($search as $item) {
                $item['url'] = '/categoria.php?slug='.rawurlencode($item['slug']).'#produto-'.(int)$item['id'];
                $results[] = $item;
            }
        } catch (PDOException $e) {
            $unavailable = true;
        }
    }
}

if ($suggestions) {
    header('Content-Type: application/json; charset=utf-8');
    if ($unavailable) http_response_code(503);
    echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (count($results) === 1 || (!empty($results[0]['exato']) && empty($results[1]['exato']))) {
    header('Location: '.$results[0]['url']);
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Busca de produtos · Supermercado Alvorada</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=74">
</head>
<body>
<main class="container store-info">
    <a href="/">← Voltar à loja</a>
    <article>
        <h1>Buscar produtos</h1>
        <?php $productSearchValue = $query; require __DIR__.'/includes/product-search.php'; ?>
        <?php if ($unavailable): ?>
            <p>A busca está indisponível no momento. Tente novamente em instantes.</p>
        <?php elseif ($query !== '' && !$results): ?>
            <p>Nenhum produto encontrado para “<?=h($query)?>”. Tente outro nome ou marca.</p>
        <?php elseif ($results): ?>
            <h2>Resultados para “<?=h($query)?>”</h2>
            <ul class="product-search-results">
                <?php foreach ($results as $item): ?>
                    <li><a href="<?=h($item['url'])?>"><strong><?=h($item['nome'])?></strong><small><?=h($item['categoria'])?></small></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</main>
<?php require __DIR__.'/includes/site-footer.php'; ?>
</body>
</html>
