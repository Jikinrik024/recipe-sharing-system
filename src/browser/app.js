// Pages and API share one origin, so no CORS or port detection is needed.
// layout.php injects window.SAVORE = { base, user, csrf }.
const BASE = SAVORE.base;
const API = `${BASE}/api`;
let csrfToken = SAVORE.csrf || '';

const loadingOverlay = document.querySelector('#loader-overlay');
const activeLoads = new Set();
let loadingTimer;

function resetLoading() {
  clearTimeout(loadingTimer);
  loadingOverlay.hidden = true;
}

function beginLoading() {
  const load = Symbol();
  activeLoads.add(load);
  if (activeLoads.size === 1) {
    loadingTimer = setTimeout(() => { loadingOverlay.hidden = false; }, 180);
  }
  return () => {
    if (activeLoads.delete(load) && !activeLoads.size) resetLoading();
  };
}

window.addEventListener('pagehide', () => {
  activeLoads.clear();
  resetLoading();
});

// The old page can show feedback while the next server-rendered page is still in transit.
window.navigation?.addEventListener('navigate', event => {
  if (!event.canIntercept || event.hashChange || event.destination.sameDocument || event.downloadRequest != null) return;
  const endLoading = beginLoading();
  event.signal.addEventListener('abort', endLoading, { once: true });
});

async function api(path, options = {}) {
  const headers = new Headers(options.headers || {});
  if (csrfToken && ['POST', 'PUT', 'PATCH', 'DELETE'].includes((options.method || 'GET').toUpperCase())) headers.set('X-CSRF-Token', csrfToken);
  const endLoading = beginLoading();
  try {
    const response = await fetch(API + path, { ...options, headers, credentials: 'same-origin' });
    const payload = await response.json().catch(() => ({ success: false, message: 'Invalid server response' }));
    if (!payload.success) throw new Error(payload.message || 'Request failed');
    return payload.data;
  } finally {
    endLoading();
  }
}
async function postJSON(path, body) { return api(path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }); }
function url(path) { return BASE + path; }
function authorUrl(username) { return url('/profile?username=' + encodeURIComponent(username)); }
function imageUrl(path) { return path ? (/^https?:\/\//i.test(path) ? path : `${BASE}/${path}`) : ''; }
function escapeHtml(value) { const node = document.createElement('span'); node.textContent = value || ''; return node.innerHTML; }

function card(recipe, index = 0, allowSave = false) {
  const image = escapeHtml(imageUrl(recipe.cover)).replaceAll('"', '&quot;');
  const loading = index < 3 ? 'eager' : 'lazy';
  const cover = image
    ? `<img src="${image}" alt="" loading="${loading}" decoding="async">`
    : '<div class="placeholder"></div>';
  const tags = [recipe.category_name, recipe.cuisine_name].filter(Boolean).map(escapeHtml).join(' · ');
  const rating = Number(recipe.rating_count) ? `★ ${recipe.average_rating} (${recipe.rating_count})` : 'No ratings yet';
  const link = url('/recipe?id=' + Number(recipe.id));
  const title = escapeHtml(recipe.title);
  let save = '';
  if (allowSave === true) {
    save = SAVORE.user
      ? `<button class="card-save" type="button" data-save-recipe="${Number(recipe.id)}" aria-label="Toggle saved recipe"><span aria-hidden="true">♥</span></button>`
      : `<a class="card-save" href="${url('/login')}" aria-label="Sign in to save this recipe"><span aria-hidden="true">♥</span></a>`;
  }
  return `<article class="card">
    <div class="card-visual"><a href="${link}">${cover}<span class="card-caption"><strong>${title}</strong><small>${tags || 'Community recipe'}</small></span></a>${save}</div>
    <div class="card-body"><p class="meta"><a class="author-link" href="${escapeHtml(authorUrl(recipe.username))}">@${escapeHtml(recipe.username)}</a></p><p class="rating">${rating}</p></div>
  </article>`;
}

document.addEventListener('DOMContentLoaded', () => {
  const logout = document.querySelector('#logout');
  if (logout) logout.addEventListener('click', async () => { await postJSON('/auth/logout', {}); location.href = url('/'); });

  const accountMenu = document.querySelector('#accountMenu');
  if (!accountMenu) return;
  const accountToggle = accountMenu.querySelector('summary');
  const closeOutside = event => {
    if (accountMenu.open && !accountMenu.contains(event.target)) accountMenu.open = false;
  };
  document.addEventListener('click', closeOutside);
  document.addEventListener('focusin', closeOutside);
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || !accountMenu.open) return;
    event.preventDefault();
    accountMenu.open = false;
    accountToggle.focus();
  });
});
