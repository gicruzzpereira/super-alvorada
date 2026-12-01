document.querySelectorAll('[data-reviews]').forEach(section => {
  const viewport = section.querySelector('.customer-reviews-grid');
  const track = section.querySelector('.customer-reviews-track');
  const reviews = track.firstElementChild;
  const copy = reviews.cloneNode(true);
  copy.setAttribute('aria-hidden', 'true');
  copy.inert = true;
  track.append(copy);
  viewport.classList.add('is-looping');
});
