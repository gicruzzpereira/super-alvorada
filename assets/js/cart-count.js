(() => {
    const key = 'alvorada-cart';
    const badges = document.querySelectorAll('[data-cart-count]');
    if (!badges.length) return;

    function render() {
        let cart;
        try { cart = JSON.parse(localStorage.getItem(key)); } catch {}
        const count = Array.isArray(cart) ? cart.reduce((sum, item) => sum + (Number(item?.qty) || 0), 0) : 0;
        const formatted = count.toLocaleString('pt-BR');
        for (const badge of badges) {
            badge.textContent = formatted;
            badge.closest('a')?.setAttribute('aria-label', `Abrir carrinho de compras (${formatted})`);
        }
    }

    async function refresh() {
        render();
        // The cart renders and saves its own state. Catalog pages hydrate through main.js.
        if (document.body.classList.contains('cart-page') ||
            (window.AlvoradaCustomerState && document.querySelector('meta[name="customer-state-csrf"]'))) return;
        try {
            const initialCart = localStorage.getItem(key);
            const response = await fetch('/api/cliente_estado.php', {credentials: 'same-origin', cache: 'no-store'});
            if (!response.ok) return;
            const {state} = await response.json();
            if (Array.isArray(state?.cart) && localStorage.getItem(key) === initialCart) {
                localStorage.setItem(key, JSON.stringify(state.cart));
                render();
            }
        } catch {}
    }
    window.addEventListener('alvorada-cart-updated', render);
    window.addEventListener('alvorada-customer-state-loaded', render);
    window.addEventListener('storage', event => { if (event.key === key || event.key === null) render(); });
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    refresh();
})();
