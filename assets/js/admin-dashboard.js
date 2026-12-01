const workspace = document.querySelector('[data-admin-workspace]');
const panels = [...workspace.querySelectorAll('[data-admin-panel]')];

function showPanel() {
  const target = document.getElementById(location.hash.slice(1));
  const selected = target?.closest('[data-admin-panel]');
  panels.forEach(panel => { panel.hidden = panel !== selected; });
  if (target instanceof HTMLDetailsElement) target.open = true;
  if (target) requestAnimationFrame(() => target.scrollIntoView({ block: 'start' }));
}

window.addEventListener('hashchange', showPanel);
workspace.addEventListener('submit', event => {
  const panel = event.target.closest('[data-admin-panel]');
  if (panel && !event.target.hasAttribute('action')) event.target.action = '#' + panel.id;
});
showPanel();

const search = document.querySelector('[data-admin-search]');
const searchInput = search.querySelector('input');
const searchResults = document.getElementById('admin-search-results');
const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
const catalog = document.querySelector('#catalogo');
const catalogRows = [...catalog.querySelectorAll('[data-catalog-row]')];
const catalogFilters = catalog.querySelector('[data-catalog-filters]');
const catalogQuery = catalog.querySelector('[data-catalog-query]');
const catalogCategory = catalog.querySelector('[data-catalog-category]');
const catalogStatus = catalog.querySelector('[data-catalog-status]');
const catalogPages = catalog.querySelector('[data-catalog-pages]');
const catalogPrevious = catalog.querySelector('[data-catalog-prev]');
const catalogNext = catalog.querySelector('[data-catalog-next]');
const catalogCount = catalog.querySelector('[data-catalog-count]');
const catalogEmpty = catalog.querySelector('[data-catalog-empty]');
const pageSize = 15;
let catalogPage = 0;

function matchingProducts() {
  const query = normalize(catalogQuery.value);
  return catalogRows.filter(row =>
    normalize(row.dataset.adminLabel).includes(query)
    && (!catalogCategory.value || row.dataset.catalogCategoryId === catalogCategory.value)
    && (!catalogStatus.value || row.dataset.catalogState === catalogStatus.value
      || (catalogStatus.value === 'disponivel' && row.dataset.catalogState === 'baixo')));
}

function renderCatalog() {
  const matches = matchingProducts();
  const start = catalogPage * pageSize;
  const end = Math.min(start + pageSize, matches.length);
  const visible = new Set(matches.slice(start, end));
  catalogRows.forEach(row => { row.hidden = !visible.has(row); });
  catalogCount.textContent = matches.length ? `${start+1}–${end} de ${matches.length} produtos` : '';
  catalogPrevious.disabled = catalogPage === 0;
  catalogNext.disabled = end >= matches.length;
  catalogPages.hidden = matches.length === 0;
  catalogEmpty.hidden = matches.length > 0;
}

function showCatalogTarget() {
  const target = document.getElementById(location.hash.slice(1));
  if (!target?.matches('[data-catalog-row]')) return;
  let position = matchingProducts().indexOf(target);
  if (position < 0) {
    catalogQuery.value = catalogCategory.value = catalogStatus.value = '';
    position = catalogRows.indexOf(target);
  }
  catalogPage = Math.floor(position / pageSize);
  renderCatalog();
}

function resetCatalogPage() {
  catalogPage = 0;
  renderCatalog();
}

catalogQuery.addEventListener('input', resetCatalogPage);
catalogCategory.addEventListener('change', resetCatalogPage);
catalogStatus.addEventListener('change', resetCatalogPage);
for (const [button, step] of [[catalogPrevious,-1],[catalogNext,1]]) {
  button.addEventListener('click', () => {
    catalogPage += step;
    renderCatalog();
    catalogFilters.scrollIntoView({ block: 'start' });
  });
}
window.addEventListener('hashchange', showCatalogTarget);
catalogFilters.hidden = false;
renderCatalog();
showCatalogTarget();

const entries = [...workspace.querySelectorAll('[data-admin-label]')].map(entry => ({
  id: entry.id,
  label: entry.dataset.adminLabel,
  kind: entry.dataset.adminKind,
  keywords: normalize(entry.dataset.adminLabel + ' ' + entry.dataset.adminKeywords),
}));

function renderSearch() {
  const value = normalize(searchInput.value);
  searchResults.replaceChildren();
  searchResults.hidden = !value;
  if (!value) return;
  const words = value.split(/\s+/);
  const matches = entries.filter(entry => words.every(word => entry.keywords.includes(word))).slice(0, 8);
  if (!matches.length) {
    const empty = document.createElement('p');
    empty.textContent = 'Nenhum resultado encontrado.';
    searchResults.append(empty);
  }
  for (const entry of matches) {
    const link = document.createElement('a');
    const kind = document.createElement('small');
    link.href = '#' + entry.id;
    kind.textContent = entry.kind;
    link.append(kind, document.createTextNode(entry.label));
    searchResults.append(link);
  }
}
searchInput.addEventListener('input', renderSearch);
searchInput.addEventListener('focus', renderSearch);
searchInput.addEventListener('keydown', event => {
  if (event.key === 'Enter' && !searchResults.hidden) searchResults.querySelector('a')?.click();
});
search.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    searchInput.focus();
    searchResults.hidden = true;
  }
});
searchResults.addEventListener('click', () => { searchResults.hidden = true; });
document.addEventListener('click', event => {
  if (!search.contains(event.target)) searchResults.hidden = true;
});
search.hidden = false;
const initialSearch = new URLSearchParams(location.search).get('q')?.trim();
if (initialSearch) {
  searchInput.value = initialSearch;
  searchInput.focus();
}
