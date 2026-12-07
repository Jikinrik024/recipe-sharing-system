const catalogFilters = document.querySelector('#catalogFilters');
const catalogGrid = document.querySelector('#catalogGrid');
const catalogError = document.querySelector('#catalogError');
const catalogStatus = document.querySelector('#catalogStatus');
const catalogPages = document.querySelector('#catalogPages');
const catalogPrevious = document.querySelector('#catalogPrevious');
const catalogNext = document.querySelector('#catalogNext');
const catalogFeatured = document.querySelector('#catalogFeatured');
const catalogHeading = document.querySelector('#catalogHeading');
const savedStates = new Map();
const catalogSearch = catalogFilters.elements.namedItem('search');
let catalogTimer;
let catalogRequest;
let catalogPage = 1;
let prefetchTimer;
let prefetchedPage;

function catalogKey(page) {
  const query = new URLSearchParams({ with_pagination: '1', page });
  for (const [key, value] of new FormData(catalogFilters)) {
    const filter = value.trim();
    if (filter) query.append(key, filter);
  }
  return query.toString();
}

async function fetchCatalogPage(key, signal, saved) {
  const headers = saved?.etag ? { 'If-None-Match': saved.etag } : {};
  const response = await fetch(API + '/recipes?' + key, { signal, headers, credentials: 'omit', cache: 'no-store' });
  if (response.status === 304 && saved) return saved;
  const payload = await response.json().catch(() => null);
  if (!response.ok || !payload?.success) throw new Error(payload?.message || 'Could not load recipes.');
  return { data: payload.data, etag: response.headers.get('ETag') };
}

function cancelPrefetch() {
  clearTimeout(prefetchTimer);
  prefetchedPage?.controller.abort();
  prefetchedPage = null;
}

function scheduleNextPage() {
  if (catalogNext.disabled || navigator.connection?.saveData || catalogGrid.dataset.saveData === 'on') return;
  const key = catalogKey(catalogPage + 1);
  prefetchTimer = setTimeout(() => {
    if (navigator.connection?.saveData) return;
    const controller = new AbortController();
    const entry = { key, controller, result: null, promise: null };
    prefetchedPage = entry;
    entry.promise = fetchCatalogPage(key, controller.signal)
      .then(result => (entry.result = result))
      .catch(() => null);
  }, 150);
}

async function loadCatalog(page = 1, usePrefetch = false) {
  clearTimeout(catalogTimer);
  catalogRequest?.abort();
  const key = catalogKey(page);
  const entry = usePrefetch && prefetchedPage?.key === key ? prefetchedPage : null;
  if (entry) prefetchedPage = null;
  cancelPrefetch();
  const request = new AbortController();
  catalogRequest = request;
  if (entry) request.signal.addEventListener('abort', () => entry.controller.abort(), { once: true });

  catalogError.textContent = '';
  catalogStatus.textContent = 'Loading recipes…';
  catalogGrid.setAttribute('aria-busy', 'true');
  catalogPrevious.disabled = true;
  catalogNext.disabled = true;
  try {
    // Revalidate finished prefetches so moderation changes appear on the next click.
    const pending = entry && !entry.result ? await entry.promise : null;
    if (request.signal.aborted) return;
    const { data } = pending || await fetchCatalogPage(key, request.signal, entry?.result);
    if (request.signal.aborted) return;
    if (!data.recipes.length && page > 1) {
      return loadCatalog(page - 1);
    }
    catalogPage = page;
    const selectedCategory = catalogFilters.elements.namedItem('category').selectedOptions[0];
    catalogHeading.textContent = selectedCategory?.value ? selectedCategory.textContent : 'Recipe Catalog';
    catalogGrid.innerHTML = data.recipes.map((recipe, index) => card(recipe, index, true)).join('');
    for (const button of catalogGrid.querySelectorAll('button[data-save-recipe]')) {
      if (savedStates.has(button.dataset.saveRecipe)) button.setAttribute('aria-pressed', String(savedStates.get(button.dataset.saveRecipe)));
    }
    renderFeatured(data.recipes, page);
    catalogStatus.textContent = data.recipes.length ? 'Page ' + page : 'No recipes match these filters.';
    catalogPrevious.disabled = page === 1;
    catalogNext.disabled = !data.has_more;
    catalogPages.hidden = page === 1 && !data.has_more;
    scheduleNextPage();
  } catch (error) {
    if (request.signal.aborted) return;
    catalogError.textContent = error.message;
    catalogStatus.textContent = '';
    catalogGrid.replaceChildren();
    renderFeatured([], page);
    catalogPages.hidden = true;
  } finally {
    if (catalogRequest === request) {
      catalogGrid.removeAttribute('aria-busy');
      catalogRequest = null;
    }
  }
}


function renderFeatured(recipes, page) {
  const recipe = page === 1 ? recipes.find(item => item.cover) : null;
  catalogFeatured.replaceChildren();
  catalogFeatured.hidden = !recipe;
  if (!recipe) return;
  const link = document.createElement('a');
  link.href = url('/recipe?id=' + recipe.id);
  const image = document.createElement('img');
  image.src = imageUrl(recipe.cover);
  image.alt = '';
  image.decoding = 'async';
  const overlay = document.createElement('span');
  const label = document.createElement('small');
  label.textContent = '★ Featured Recipe';
  const title = document.createElement('strong');
  title.textContent = recipe.title;
  const action = document.createElement('small');
  action.textContent = 'View Recipe →';
  overlay.append(label, title, action);
  link.append(image, overlay);
  catalogFeatured.append(link);
}

catalogGrid.addEventListener('click', async event => {
  const button = event.target.closest('button[data-save-recipe]');
  if (!button) return;
  button.disabled = true;
  catalogError.textContent = '';
  try {
    const result = await postJSON('/recipes/' + button.dataset.saveRecipe + '/save', {});
    savedStates.set(button.dataset.saveRecipe, result.saved);
    button.setAttribute('aria-pressed', String(result.saved));
  } catch (error) {
    catalogError.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

catalogFilters.addEventListener('submit', event => {
  event.preventDefault();
  loadCatalog();
});
catalogSearch.addEventListener('input', () => {
  clearTimeout(catalogTimer);
  cancelPrefetch();
  catalogRequest?.abort();
  catalogPrevious.disabled = true;
  catalogNext.disabled = true;
  catalogTimer = setTimeout(loadCatalog, 250);
});
catalogFilters.addEventListener('change', event => {
  if (event.target !== catalogSearch) loadCatalog();
});
catalogPrevious.addEventListener('click', () => loadCatalog(catalogPage - 1));
catalogNext.addEventListener('click', () => loadCatalog(catalogPage + 1, true));
scheduleNextPage();
