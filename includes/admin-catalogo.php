<section class="card admin-catalog" id="catalogo" data-admin-panel>
    <div class="admin-catalog-heading">
        <div><h2>Catálogo e preços</h2><p><?=count($products)?> produtos cadastrados</p></div>
        <a class="button" href="#novo-produto">Cadastrar produto</a>
    </div>
    <div class="admin-catalog-filters" data-catalog-filters hidden>
        <label>Buscar produto<input type="search" data-catalog-query placeholder="Digite o nome do produto"></label>
        <label>Categoria
            <select data-catalog-category>
                <option value="">Todas as categorias</option>
                <?php foreach ($cats as $category): ?><option value="<?=(int)$category['id_categoria']?>"><?=h($category['nome'])?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Disponibilidade
            <select data-catalog-status>
                <option value="">Todos os produtos</option>
                <option value="disponivel">Disponível</option>
                <option value="baixo">Estoque baixo</option>
                <option value="esgotado">Sem estoque</option>
                <option value="inativo">Inativo</option>
            </select>
        </label>
    </div>
    <div class="admin-catalog-table">
        <div class="admin-catalog-columns" aria-hidden="true"><span>Produto</span><span>Preço</span><span>Estoque</span><span>Disponibilidade</span><span></span></div>
        <?php foreach ($products as $product):
            $id = (int)$product['id_produto'];
            $stock = (float)$product['estoque_qtd'];
            $status = !$product['ativo'] ? 'inativo' : ($stock <= 0 ? 'esgotado' : ($stock <= 5 ? 'baixo' : 'disponivel'));
            $label = ['inativo'=>'Inativo','esgotado'=>'Sem estoque','baixo'=>'Estoque baixo','disponivel'=>'Disponível'][$status];
            $unit = $product['tipo_medida']==='KG' ? 'kg' : 'un.';
            $stockLabel = rtrim(rtrim(number_format($stock,3,',','.'),'0'),',');
        ?>
        <details class="admin-catalog-item" id="admin-produto-<?=$id?>"
            data-catalog-row data-catalog-category-id="<?=(int)$product['id_categoria']?>" data-catalog-state="<?=$status?>"
            data-admin-label="<?=h($product['nome'])?>" data-admin-keywords="<?=h($product['categoria'])?>" data-admin-kind="Produto">
            <summary>
                <span class="admin-catalog-name"><strong><?=h($product['nome'])?></strong><small><?=h($product['categoria'])?></small></span>
                <span class="admin-catalog-value"><small>Preço</small><?=dinheiro((float)$product['preco_unitario'])?> <span>/ <?=$unit?></span></span>
                <span class="admin-catalog-value"><small>Estoque</small><?=h($stockLabel)?> <?=$unit?></span>
                <span class="admin-catalog-badge" data-state="<?=$status?>"><?=$label?></span>
                <span class="admin-catalog-edit" aria-hidden="true">Editar</span>
            </summary>
            <form method="post" action="#admin-produto-<?=$id?>" class="form admin-catalog-form">
                <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                <input type="hidden" name="acao" value="produto">
                <input type="hidden" name="id" value="<?=$id?>">
                <input type="hidden" name="imagem" value="<?=h($product['imagem_url'] ?? '')?>">
                <?php if ($msg && ($_POST['acao'] ?? '')==='produto' && (int)($_POST['id'] ?? 0)===$id): ?>
                    <p class="notice" role="status"><?=h($msg)?></p>
                <?php endif; ?>
                <label>Nome<input name="nome" value="<?=h($product['nome'])?>" maxlength="100" required></label>
                <div class="form-row">
                    <label>Categoria<select name="categoria">
                        <?php foreach ($cats as $category): ?>
                        <option value="<?=(int)$category['id_categoria']?>"<?=$category['id_categoria']===$product['id_categoria']?' selected':''?>><?=h($category['nome'])?></option>
                        <?php endforeach; ?>
                    </select></label>
                    <label>Unidade<select name="tipo">
                        <option value="UN"<?=$product['tipo_medida']==='UN'?' selected':''?>>Unidade</option>
                        <option value="KG"<?=$product['tipo_medida']==='KG'?' selected':''?>>Quilo</option>
                    </select></label>
                </div>
                <div class="form-row">
                    <label>Preço (R$)<input name="preco" type="number" min="0" step=".01" value="<?=h($product['preco_unitario'])?>" required></label>
                    <label>Estoque<input name="estoque" type="number" min="0" step=".001" value="<?=h($product['estoque_qtd'])?>" required></label>
                </div>
                <div class="admin-catalog-form-actions">
                    <label><input type="checkbox" name="ativo"<?=$product['ativo']?' checked':''?>> Produto ativo</label>
                    <button>Salvar produto</button>
                </div>
            </form>
        </details>
        <?php endforeach; ?>
        <p class="admin-catalog-empty" data-catalog-empty<?=count($products)?' hidden':''?>>Nenhum produto encontrado.</p>
    </div>
    <nav class="admin-catalog-pages" aria-label="Páginas do catálogo" data-catalog-pages hidden>
        <span data-catalog-count aria-live="polite"></span>
        <div><button class="button light" type="button" data-catalog-prev>Anterior</button><button class="button light" type="button" data-catalog-next>Próxima</button></div>
    </nav>
</section>
