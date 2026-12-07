const slider = document.querySelector('[data-section-slider]');
const navigation = slider.querySelector('.section-slider-nav');
const viewport = slider.querySelector('.section-slider-viewport');
const track = slider.querySelector('.section-slider-track');
const panels = [...track.children];
const links = [...navigation.querySelectorAll('[data-section-target]')];
const previous = slider.querySelector('.section-slider-prev');
const next = slider.querySelector('.section-slider-next');
const status = slider.querySelector('[role="status"]');
let activeIndex = -1;
let touchStart;
let ignoreClickUntil = 0;

function fitPanel() {
  viewport.style.setProperty('--section-panel-height', panels[activeIndex].offsetHeight + 'px');
}

const sizeObserver = new ResizeObserver(fitPanel);

function panelFor(hash) {
  return panels.findIndex(panel => '#' + panel.id === hash);
}

function goToPanel(index, announce = true) {
  if (index < 0 || index >= panels.length || index === activeIndex) return;
  const panel = panels[index];
  const heading = panel.querySelector('h1, h2');
  const focus = document.activeElement;
  const focusWasInPanel = panels[activeIndex]?.contains(focus);

  sizeObserver.disconnect();
  activeIndex = index;
  track.style.transform = `translate3d(${-100 * index}%, 0, 0)`;
  panels.forEach((item, position) => {
    item.inert = position !== index;
    if (position === index) links[position].setAttribute('aria-current', 'true');
    else links[position].removeAttribute('aria-current');
  });
  previous.disabled = index === 0;
  next.disabled = index === panels.length - 1;
  fitPanel();
  sizeObserver.observe(panel);

  if (focusWasInPanel) heading.focus({ preventScroll: true });
  else if ((focus === previous && previous.disabled) || (focus === next && next.disabled)) {
    links[index].focus({ preventScroll: true });
  }

  if (announce) {
    history.replaceState(history.state, '', '#' + panel.id);
    // Focus already announces the new heading when navigating from within a panel.
    status.textContent = focusWasInPanel ? '' : heading.textContent;
  }
}

slider.classList.add('section-slider-ready');
previous.hidden = next.hidden = false;
goToPanel(Math.max(0, panelFor(location.hash)), false);
requestAnimationFrame(() => track.classList.add('is-sliding'));

previous.addEventListener('click', () => goToPanel(activeIndex - 1));
next.addEventListener('click', () => goToPanel(activeIndex + 1));
slider.addEventListener('click', event => {
  if (event.detail && performance.now() < ignoreClickUntil && viewport.contains(event.target)) {
    event.preventDefault();
    ignoreClickUntil = 0;
    return;
  }
  const link = event.target.closest('a[data-section-target]');
  if (!link || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  goToPanel(panelFor(link.hash));
});
slider.addEventListener('keydown', event => {
  if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
  if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  goToPanel(activeIndex + (event.key === 'ArrowLeft' ? -1 : 1));
});

viewport.addEventListener('pointerdown', event => {
  if (event.pointerType === 'mouse' || !event.isPrimary) return;
  touchStart = { id: event.pointerId, x: event.clientX, y: event.clientY };
});
viewport.addEventListener('pointerup', event => {
  if (touchStart?.id !== event.pointerId) return;
  const dx = event.clientX - touchStart.x;
  const dy = event.clientY - touchStart.y;
  touchStart = null;
  if (Math.abs(dx) < 42 || Math.abs(dx) <= 1.3 * Math.abs(dy)) return;
  ignoreClickUntil = performance.now() + 350;
  goToPanel(activeIndex + (dx < 0 ? 1 : -1));
});
viewport.addEventListener('pointercancel', () => { touchStart = null; });
window.addEventListener('hashchange', () => goToPanel(Math.max(0, panelFor(location.hash)), false));
