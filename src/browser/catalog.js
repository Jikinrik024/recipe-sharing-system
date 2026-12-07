const catalogFilters = document.querySelector('#catalogFilters');
const catalogGrid = document.querySelector('#catalogGrid');
const catalogError = document.querySelector('#catalogError');
const catalogStatus = document.querySelector('#catalogStatus');
const catalogPages = document.querySelector('#catalogPages');
const catalogPrevious = document.querySelector('#catalogPrevious');
const catalogNext = document.querySelector('#catalogNext');
const catalogSearch = catalogFilters.elements.namedItem('search');
let catalogTimer;
let catalogRequest;
let catalogPage = 1;

async function fillCatalogOptions(select, path, unavailableLabel) {
  try {
    for (const value of await api(path)) {
      const option = document.createElement('option');
      option.value = value.id;
      option.textContent = value.name;
      select.append(option);
    }
  } catch {
    select.options[0].textContent = unavailableLabel;
    select.disabled = true;
  }
}

async function loadCatalog(page = 1) {
  clearTimeout(catalogTimer);
  catalogRequest?.abort();
  const request = new AbortController();
  catalogRequest = request;
  const query = new URLSearchParams({ with_pagination: '1', page });
  for (const [key, value] of new FormData(catalogFilters)) {
    const filter = value.trim();
    if (filter) query.append(key, filter);
  }

  catalogError.textContent = '';
  catalogStatus.textContent = 'Loading recipes…';
  catalogGrid.setAttribute('aria-busy', 'true');
  catalogPrevious.disabled = true;
  catalogNext.disabled = true;
  try {
    const results = await api('/recipes?' + query, { signal: request.signal });
    if (request.signal.aborted) return;
    catalogPage = page;
    catalogGrid.innerHTML = results.recipes.map(card).join('');
    catalogStatus.textContent = results.recipes.length ? `Page ${page}` : 'No recipes match these filters.';
    catalogPrevious.disabled = page === 1;
    catalogNext.disabled = !results.has_more;
    catalogPages.hidden = page === 1 && !results.has_more;
  } catch (error) {
    if (request.signal.aborted) return;
    catalogError.textContent = error.message;
    catalogStatus.textContent = '';
    catalogGrid.replaceChildren();
    catalogPages.hidden = true;
  } finally {
    if (catalogRequest === request) {
      catalogGrid.removeAttribute('aria-busy');
      catalogRequest = null;
    }
  }
}

catalogFilters.addEventListener('submit', event => {
  event.preventDefault();
  loadCatalog();
});
catalogSearch.addEventListener('input', () => {
  clearTimeout(catalogTimer);
  catalogRequest?.abort();
  catalogPrevious.disabled = true;
  catalogNext.disabled = true;
  catalogTimer = setTimeout(loadCatalog, 250);
});
catalogFilters.addEventListener('change', event => {
  if (event.target !== catalogSearch) loadCatalog();
});
catalogPrevious.addEventListener('click', () => loadCatalog(catalogPage - 1));
catalogNext.addEventListener('click', () => loadCatalog(catalogPage + 1));
loadCatalog();
fillCatalogOptions(catalogFilters.elements.namedItem('category'), '/meta/categories', 'Dish types unavailable');
fillCatalogOptions(catalogFilters.elements.namedItem('cuisine'), '/meta/cuisines', 'Cuisines unavailable');
