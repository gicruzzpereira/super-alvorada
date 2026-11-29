<div class="topbar">
    <div class="container">
        <header class="header cart-site-header">
            <a class="brand" href="/" aria-label="Alvorada Supermercado — início"><img class="brand-logo" src="/assets/images/alvorada-logo.png?v=1" alt="Supermercado Alvorada"></a>
            <?php $productSearchClass = 'cart-search'; require __DIR__.'/product-search.php'; ?>
            <a class="head-action address" href="/" aria-label="Entrega para São Paulo"><span class="pin">♥</span><span><small>Entregar para</small><strong>São Paulo</strong></span></a>
            <?php $favoritesButtonClass='cart-header-favorites'; require __DIR__.'/favorites-button.php'; unset($favoritesButtonClass); ?>
            <a class="icon-link coupon-header-link" href="/cupons.php" aria-label="Cupons disponíveis" title="Cupons disponíveis"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 0 6.5 5h11A2.5 2.5 0 0 0 20 7.5v2a2.5 2.5 0 0 0 0 5v2a2.5 2.5 0 0 0-2.5 2.5h-11A2.5 2.5 0 0 0 4 16.5v-2a2.5 2.5 0 0 0 0-5z"/><path d="m9 14 6-6M9 8h.01M15 14h.01"/></svg></a>
            <a class="icon-link cart-header-account" href="<?=$loggedIn?'/cliente/perfil.php':'/auth/login.php'?>" aria-label="<?=$loggedIn?h($user['nome']??'Minha conta'):'Entrar ou cadastrar'?>"><svg class="person-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg><span class="account-trigger-label"><?=$loggedIn?h($user['nome']??'Minha conta'):'Entrar / Cadastrar'?></span></a>
            <?php $hasHeaderCart=true; $cartButtonClass='cart-header-cart'; require __DIR__.'/cart-button.php'; unset($cartButtonClass); ?>
        </header>
    </div>
    <div class="category-bar cart-category-bar"><nav class="container nav" aria-label="Categorias"><button class="category-menu-toggle cart-all-categories" type="button" data-cart-category-toggle aria-expanded="false" aria-controls="cart-category-menu"><b>☰</b> Todas as Categorias <span aria-hidden="true">⌄</span></button><div class="category-marquee"><div class="category-marquee-track"><div class="category-marquee-set"><?php foreach($categories as $category):?><a href="/categoria.php?slug=<?=rawurlencode($category['slug'])?>" data-cart-category="<?=h($category['slug'])?>"><?=h($category['nome'])?></a><?php endforeach;?></div><div class="category-marquee-set" aria-hidden="true"><?php foreach($categories as $category):?><a href="/categoria.php?slug=<?=rawurlencode($category['slug'])?>" tabindex="-1" data-cart-category="<?=h($category['slug'])?>"><?=h($category['nome'])?></a><?php endforeach;?></div></div></div></nav>
        <div class="category-mega-menu container" id="cart-category-menu" hidden>
            <a class="category-mega-link" href="/categoria.php?slug=ofertas"><strong>Ofertas do Dia</strong><span>Destaques promocionais da semana e combos especiais.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=hortifruti"><strong>Hortifrúti &amp; Orgânicos</strong><span>Frutas, legumes, verduras, temperos verdes e ovos caipiras.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=padaria"><strong>Padaria &amp; Confeitaria</strong><span>Pães artesanais, bolos, salgados assados, biscoitos e torradas.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=acougue-peixaria"><strong>Açougue &amp; Peixaria</strong><span>Carnes, aves, linguiças, itens para churrasco e filés de peixe.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=frios-laticinios"><strong>Frios &amp; Laticínios</strong><span>Queijos, presuntos, requeijão, leites, iogurtes e manteigas.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=mercearia-graos"><strong>Mercearia &amp; Grãos</strong><span>Arroz, feijão, massas, farinhas, cafés, óleos, molhos e enlatados.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=bebidas"><strong>Bebidas</strong><span>Sucos, águas, refrigerantes, chás gelados e cervejas.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=limpeza"><strong>Limpeza &amp; Utilidades</strong><span>Produtos de limpeza, esponjas, sacos de lixo e utilidades.</span></a>
            <a class="category-mega-link" href="/categoria.php?slug=higiene-perfumaria"><strong>Higiene &amp; Perfumaria</strong><span>Sabonetes, shampoos, creme dental, desodorantes e papel higiênico.</span></a>
<a class="category-mega-link" href="/categoria.php?slug=farmacia"><strong>Farmácia / Drogaria</strong><span>Medicamentos e itens essenciais de cuidado e bem-estar.</span></a>
<a class="category-mega-link" href="/categoria.php?slug=pets"><strong>Pets</strong><span>Alimentos e cuidados para os companheiros da sua casa.</span></a>
<a class="category-mega-link" href="/categoria.php?slug=peixaria"><strong>Peixaria</strong><span>Peixes e frutos do mar frescos para suas receitas.</span></a>
<a class="category-mega-link" href="/categoria.php?slug=jornal"><strong>Jornal da Semana</strong><span>Veja o encarte e as ofertas da semana.</span></a>
        </div>
    </div>
</div>

<script>
(()=>{
const categoryToggle=document.querySelector('[data-cart-category-toggle]');
const categoryMenu=document.querySelector('#cart-category-menu');
const closeCategoryMenu=()=>{categoryToggle.setAttribute('aria-expanded','false');categoryMenu.hidden=true;};
categoryToggle.addEventListener('click',()=>{const open=categoryToggle.getAttribute('aria-expanded')!=='true';categoryToggle.setAttribute('aria-expanded',String(open));categoryMenu.hidden=!open;});
document.addEventListener('click',event=>{if(!event.target.closest('.cart-category-bar'))closeCategoryMenu();});
document.addEventListener('keydown',event=>{if(event.key==='Escape')closeCategoryMenu();});
})();
</script>
