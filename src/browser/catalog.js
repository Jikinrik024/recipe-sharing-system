const catalogFilters = document.querySelector('#catalogFilters');
const catalogGrid = document.querySelector('#catalogGrid');
const catalogError = document.querySelector('#catalogError');
const catalogStatus = document.querySelector('#catalogStatus');
const catalogPages = document.querySelector('#catalogPages');
const catalogPageForm = catalogPages.querySelector('.page-jump');
const catalogPageInput = catalogPageForm.elements.namedItem('page');
const catalogPrevious = document.querySelector('#catalogPrevious');
const catalogNext = document.querySelector('#catalogNext');
const catalogFeatured = document.querySelector('#catalogFeatured');
const catalogHeading = document.querySelector('#catalogHeading');
const savedStates = new Map();
const catalogSearch = catalogFilters.elements.namedItem('search');
let catalogTimer;
let catalogRequest;
let catalogPage = Number(catalogPageInput.value);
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
  catalogStatus.classList.add('catalog-page-announcement');
  catalogStatus.textContent = 'Loading recipes…';
  catalogGrid.setAttribute('aria-busy', 'true');
  catalogPrevious.disabled = true;
  catalogNext.disabled = true;
  const endLoading = beginLoading();
  try {
    // Revalidate finished prefetches so moderation changes appear on the next click.
    const pending = entry && !entry.result ? await entry.promise : null;
    if (request.signal.aborted) return;
    const { data } = pending || await fetchCatalogPage(key, request.signal, entry?.result);
    if (request.signal.aborted) return;
    catalogPage = data.page;
    catalogPageInput.value = String(catalogPage);
    const selectedCategory = catalogFilters.elements.namedItem('category').selectedOptions[0];
    catalogHeading.textContent = selectedCategory?.value ? selectedCategory.textContent : 'Recipe Catalog';
    catalogGrid.innerHTML = data.recipes.map((recipe, index) => card(recipe, index, true)).join('');
    for (const button of catalogGrid.querySelectorAll('button[data-save-recipe]')) {
      if (savedStates.has(button.dataset.saveRecipe)) button.setAttribute('aria-pressed', String(savedStates.get(button.dataset.saveRecipe)));
    }
    renderFeatured(data.recipes, catalogPage);
    const hasRecipes = data.recipes.length > 0;
    catalogStatus.classList.toggle('catalog-page-announcement', hasRecipes);
    catalogStatus.textContent = hasRecipes ? 'Page ' + catalogPage : 'No recipes match these filters.';
    catalogPrevious.disabled = catalogPage === 1;
    catalogNext.disabled = !data.has_more;
    catalogPages.hidden = catalogPage === 1 && !data.has_more;
    scheduleNextPage();
  } catch (error) {
    if (request.signal.aborted) return;
    catalogError.textContent = error.message;
    catalogStatus.textContent = '';
    catalogGrid.replaceChildren();
    renderFeatured([], page);
    catalogPages.hidden = true;
  } finally {
    endLoading();
    if (catalogRequest === request) {
      catalogGrid.removeAttribute('aria-busy');
      catalogRequest = null;
    }
  }
}



function createFeaturedSlide(recipe) {
  const slide = document.createElement('div');
  slide.className = 'carousel-slide';
  slide.setAttribute('role', 'group');
  slide.setAttribute('aria-roledescription', 'slide');

  const link = document.createElement('a');
  link.href = url('/recipe?id=' + recipe.id);
  const image = document.createElement('img');
  image.dataset.src = imageUrl(recipe.cover);
  image.loading = 'lazy';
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
  slide.append(link);
  return slide;
}

function startFeaturedCarousel(root) {
  const track = root.querySelector('.carousel-track');
  const viewport = root.querySelector('.carousel-viewport');
  const previous = root.querySelector('.carousel-previous');
  const next = root.querySelector('.carousel-next');
  const playback = root.querySelector('[data-carousel-playback]');
  const status = root.querySelector('.carousel-announcement');
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const listeners = new AbortController();
  const listen = (target, type, listener, options = {}) =>
    target.addEventListener(type, listener, { ...options, signal: listeners.signal });

  let slides = [];
  let active = 0;
  let position = 0;
  let autoplayTimer;
  let animationTimer;
  let moving = false;
  let visible = false;
  let hovered = false;
  let paused = false;
  let pageSuspended = false;
  let gesture;
  let swallowClickUntil = 0;

  function showImage(slide) {
    const image = slide.querySelector('img');
    if (!image.dataset.src) return;
    image.loading = 'eager';
    image.src = image.dataset.src;
    delete image.dataset.src;
  }

  function placeTrack() {
    track.style.transform = `translate3d(${-100 * position}%, 0, 0)`;
  }

  function setActive(slide, selected) {
    slide.inert = !selected;
    if (selected) slide.removeAttribute('aria-hidden');
    else slide.setAttribute('aria-hidden', 'true');
  }

  function schedule() {
    clearTimeout(autoplayTimer);
    if (slides.length < 2 || motion.matches || paused || hovered || gesture ||
        !visible || pageSuspended || document.hidden || root.querySelector(':focus-visible')) return;
    if (!navigator.connection?.saveData && catalogGrid.dataset.saveData !== 'on') {
      showImage(slides[(active + 1) % slides.length]);
    }
    autoplayTimer = setTimeout(() => move(1), 5000);
  }

  function finishMove() {
    clearTimeout(animationTimer);
    moving = false;
    track.classList.remove('is-sliding');
    // The first and last clones look identical to the real destination. Snap back after the animation.
    if (position === 0 || position === slides.length + 1) {
      position = active + 1;
      placeTrack();
    }
  }

  function move(direction, manual = false) {
    if (slides.length < 2) return;
    if (!manual && (document.hidden || pageSuspended || !visible || motion.matches)) return;
    if (moving) {
      if (manual) schedule();
      return;
    }

    const old = slides[active];
    if (old.contains(document.activeElement)) (direction < 0 ? previous : next).focus();
    setActive(old, false);
    active = (active + direction + slides.length) % slides.length;
    position += direction;
    const incoming = slides[active];
    showImage(incoming);
    showImage(track.children[position]);
    setActive(incoming, true);

    if (motion.matches) {
      placeTrack();
      finishMove();
    } else {
      moving = true;
      track.classList.add('is-sliding');
      placeTrack();
      animationTimer = setTimeout(finishMove, 500);
    }
    if (manual) status.textContent = `Featured recipe ${active + 1} of ${slides.length}: ${incoming.querySelector('strong').textContent}`;
    schedule();
  }

  function setSlides(items) {
    clearTimeout(autoplayTimer);
    clearTimeout(animationTimer);
    moving = false;
    gesture = null;
    track.classList.remove('is-sliding');
    slides = items;
    active = 0;
    position = slides.length > 1 ? 1 : 0;
    root.hidden = slides.length === 0;
    root.toggleAttribute('data-carousel-multiple', slides.length > 1);
    previous.disabled = next.disabled = slides.length < 2;
    playback.disabled = slides.length < 2 || motion.matches;
    status.textContent = '';
    slides.forEach((slide, index) => {
      slide.setAttribute('aria-label', `${index + 1} of ${slides.length}`);
      setActive(slide, index === 0);
    });

    if (slides.length > 1) {
      const leading = slides.at(-1).cloneNode(true);
      const trailing = slides[0].cloneNode(true);
      setActive(leading, false);
      setActive(trailing, false);
      track.replaceChildren(leading, ...slides, trailing);
    } else {
      track.replaceChildren(...slides);
    }
    placeTrack();
    if (slides.length) showImage(slides[0]);
    schedule();
  }

  listen(previous, 'click', () => move(-1, true));
  listen(next, 'click', () => move(1, true));
  listen(playback, 'click', () => {
    paused = !paused;
    playback.setAttribute('aria-label', paused ? 'Play featured recipes' : 'Pause featured recipes');
    playback.firstElementChild.textContent = paused ? '▶' : 'Ⅱ';
    schedule();
  });
  listen(root, 'keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    if (slides.length < 2 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    move(event.key === 'ArrowLeft' ? -1 : 1, true);
  });
  listen(root, 'pointerenter', event => {
    if (event.pointerType === 'touch') return;
    hovered = true;
    schedule();
  });
  listen(root, 'pointerleave', event => {
    if (event.pointerType === 'touch') return;
    hovered = false;
    schedule();
  });
  listen(root, 'focusin', schedule);
  listen(root, 'focusout', () => queueMicrotask(schedule));
  listen(root, 'pointerdown', event => {
    if (event.pointerType === 'mouse' || !event.isPrimary || slides.length < 2) return;
    gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, swipe: viewport.contains(event.target) };
    schedule();
  });
  listen(root, 'pointerup', event => {
    if (gesture?.id !== event.pointerId) return;
    const dx = event.clientX - gesture.x;
    const dy = event.clientY - gesture.y;
    const swipe = gesture.swipe;
    gesture = null;
    if (swipe && Math.abs(dx) >= 42 && Math.abs(dx) > Math.abs(dy) * 1.3) {
      swallowClickUntil = performance.now() + 350;
      move(dx < 0 ? 1 : -1, true);
    } else {
      schedule();
    }
  });
  listen(root, 'pointercancel', () => {
    gesture = null;
    schedule();
  });
  listen(viewport, 'click', event => {
    if (event.detail && performance.now() < swallowClickUntil) {
      event.preventDefault();
      swallowClickUntil = 0;
    }
  }, { capture: true });
  listen(track, 'transitionend', event => {
    if (moving && event.target === track && event.propertyName === 'transform') finishMove();
  });
  listen(motion, 'change', () => {
    playback.disabled = slides.length < 2 || motion.matches;
    if (moving) finishMove();
    schedule();
  });
  listen(document, 'visibilitychange', schedule);

  const viewportObserver = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  }, { threshold: .2 });
  viewportObserver.observe(viewport);

  listen(window, 'pagehide', event => {
    pageSuspended = true;
    clearTimeout(autoplayTimer);
    if (moving) finishMove();
    if (!event.persisted) {
      viewportObserver.disconnect();
      listeners.abort();
    }
  });
  listen(window, 'pageshow', event => {
    if (!event.persisted) return;
    pageSuspended = false;
    hovered = root.matches(':hover');
    gesture = null;
    schedule();
  });

  setSlides([...track.children]);
  return (recipes, page) => {
    const featured = page === 1 ? recipes.filter(recipe => recipe.cover).slice(0, 5) : [];
    setSlides(featured.map(createFeaturedSlide));
  };
}

const renderFeatured = startFeaturedCarousel(catalogFeatured);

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
catalogPageForm.addEventListener('submit', event => {
  event.preventDefault();
  loadCatalog(catalogPageInput.value, true);
});
catalogPrevious.addEventListener('click', () => loadCatalog(catalogPage - 1));
catalogNext.addEventListener('click', () => loadCatalog(catalogPage + 1, true));
scheduleNextPage();
