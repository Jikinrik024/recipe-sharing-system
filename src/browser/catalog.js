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
    catalogGrid.innerHTML = data.recipes.map(card).join('');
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
