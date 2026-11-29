document.querySelectorAll('[data-reviews]').forEach(section => {
  const track = section.querySelector('.customer-reviews-grid');
  const cards = [...track.children];
  const controls = section.querySelector('.customer-reviews-controls');
  const indicators = section.querySelector('.customer-reviews-pages');
  const previous = section.querySelector('[data-reviews-prev]');
  const next = section.querySelector('[data-reviews-next]');
  let positions = [];
  let dots = [];
  let current = 0;

  function goTo(page) {
    track.scrollTo({ left: positions[page] });
  }

  function update() {
    current = positions.reduce((nearest, left, index) =>
      Math.abs(track.scrollLeft - left) < Math.abs(track.scrollLeft - positions[nearest]) ? index : nearest, 0);
    dots.forEach((dot, index) => {
      if (index === current) dot.setAttribute('aria-current', 'page');
      else dot.removeAttribute('aria-current');
    });
  }

  function layout() {
    const columns = Number(getComputedStyle(track).getPropertyValue('--reviews-columns')) || 1;
    const end = track.scrollWidth - track.clientWidth;
    positions = cards.filter((_, index) => index % columns === 0)
      .map(card => Math.min(card.offsetLeft - cards[0].offsetLeft, end));
    dots = positions.map((_, index) => {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.setAttribute('aria-label', `Ir para a página ${index + 1} de avaliações`);
      dot.setAttribute('aria-controls', track.id);
      dot.addEventListener('click', () => goTo(index));
      return dot;
    });
    indicators.replaceChildren(...dots);
    controls.hidden = positions.length <= 1;
    update();
  }

  previous.addEventListener('click', () => goTo((current - 1 + positions.length) % positions.length));
  next.addEventListener('click', () => goTo((current + 1) % positions.length));
  track.addEventListener('scroll', update, { passive: true });
  new ResizeObserver(layout).observe(track);
  layout();
});
