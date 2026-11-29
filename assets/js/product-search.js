document.querySelectorAll('[data-product-search]').forEach(form => {
  const input = form.elements.q;
  const suggestions = form.querySelector('.autocomplete');
  let timer;
  let request;

  function close() {
    clearTimeout(timer);
    request?.abort();
    suggestions.hidden = true;
  }

  input.addEventListener('input', () => {
    close();
    const query = input.value.trim();
    if (query.length < 2) return;

    timer = setTimeout(async () => {
      const controller = new AbortController();
      request = controller;
      const url = new URL(form.action);
      url.search = new URLSearchParams({ q: query, formato: 'json' });
      try {
        const response = await fetch(url, { signal: controller.signal });
        if (!response.ok) return;
        const results = await response.json();
        if (controller.signal.aborted) return;
        suggestions.replaceChildren(...results.map(item => {
          const link = document.createElement('a');
          link.href = item.url;
          link.textContent = item.nome;
          return link;
        }));
        suggestions.hidden = results.length === 0;
      } catch {
        // The form still works if suggestions are unavailable.
      }
    }, 200);
  });

  form.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      close();
      input.focus();
    }
    if (event.key === 'ArrowDown' && event.target === input && !suggestions.hidden) {
      event.preventDefault();
      suggestions.querySelector('a')?.focus();
    }
  });
  document.addEventListener('pointerdown', event => {
    if (!form.contains(event.target)) close();
  });
  document.addEventListener('focusin', event => {
    if (!form.contains(event.target)) close();
  });
  suggestions.addEventListener('click', event => {
    if (event.target.closest('a')) close();
  });
});
