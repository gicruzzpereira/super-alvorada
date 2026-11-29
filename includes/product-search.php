<form class="search <?=h($productSearchClass ?? '')?>" action="/busca.php" method="get" role="search" data-product-search>
    <input name="q" type="search" value="<?=h($productSearchValue ?? '')?>" maxlength="100" required autocomplete="off"
           placeholder="Buscar produtos, marcas e mais..." aria-label="Buscar produtos">
    <button class="search-button" type="submit" aria-label="Buscar">⌕</button>
    <div class="autocomplete" aria-label="Sugestões de produtos" hidden></div>
</form>
<script src="/assets/js/product-search.js?v=1" defer></script>
