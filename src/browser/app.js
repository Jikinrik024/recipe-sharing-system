// Pages and API share one origin, so no CORS or port detection is needed.
// layout.php injects window.SAVORE = { base, user, csrf }.
const BASE = SAVORE.base;
const API = `${BASE}/api`;
let csrfToken = SAVORE.csrf || '';

async function api(path, options = {}) {
  const headers = new Headers(options.headers || {});
  if (csrfToken && ['POST', 'PUT', 'PATCH', 'DELETE'].includes((options.method || 'GET').toUpperCase())) headers.set('X-CSRF-Token', csrfToken);
  const response = await fetch(API + path, { ...options, headers, credentials: 'same-origin' });
  const payload = await response.json().catch(() => ({ success: false, message: 'Invalid server response' }));
  if (!payload.success) throw new Error(payload.message || 'Request failed');
  return payload.data;
}
async function postJSON(path, body) { return api(path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }); }
function url(path) { return BASE + path; }
function imageUrl(path) { return path ? (/^https?:\/\//i.test(path) ? path : `${BASE}/${path}`) : ''; }
function escapeHtml(value) { const node = document.createElement('span'); node.textContent = value || ''; return node.innerHTML; }
function card(recipe, index = 0) {
  const image = imageUrl(recipe.cover);
  const loading = index < 3 ? 'eager' : 'lazy';
  const cover = image
    ? `<img src="${image}" alt="" loading="${loading}" decoding="async">`
    : '<div class="placeholder"></div>';
  const tags = [recipe.category_name, recipe.cuisine_name].filter(Boolean).map(escapeHtml).join(' · ');
  const rating = Number(recipe.rating_count) ? `★ ${recipe.average_rating} (${recipe.rating_count})` : 'No ratings yet';
  const link = url('/recipe?id=' + recipe.id);
  const label = escapeHtml(recipe.title).replaceAll('"', '&quot;');
  return `<article class="card">
    <a href="${link}" aria-label="${label}">${cover}</a>
    <div class="card-body">
      <p class="meta">by ${escapeHtml(recipe.username)}</p>
      <h2><a href="${link}">${escapeHtml(recipe.title)}</a></h2>
      <p class="tags">${tags || 'Community recipe'}</p>
      <p class="rating">${rating}</p>
      <p>${escapeHtml(recipe.description || 'A delicious recipe from the Savore community.')}</p>
    </div>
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
