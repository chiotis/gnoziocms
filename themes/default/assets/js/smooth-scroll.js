/*
 * Theme settings › Enhancements › Smooth scrolling: scrolling the page with a mouse wheel glides to a stop instead of jumping in steps.
 * The layout loads this file only when the setting is on; data-glide on its script tag says how long the glide lasts.
 *
 * It stays out of the way:
 * - a visitor whose device asks for less motion (prefers-reduced-motion) keeps the browser's own scrolling, checked on every turn of
 *   the wheel, so changing that setting takes effect at once;
 * - only wheels: touch, keys, the scroll bar and links to a place on the page scroll as they always do, and any of them stops a glide;
 * - zooming (Ctrl or ⌘ with the wheel), sideways scrolling, a box that scrolls on its own (a menu, a table, a map, a text area),
 *   a page that does not scroll (an open phone menu), and a wheel another script has already handled are left to the browser.
 */
(function () {
  'use strict';

  const script = document.currentScript;
  const root = document.scrollingElement || document.documentElement;
  const lessMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  // The share of the remaining distance covered every 1/60 s: higher stops sooner.
  const GLIDES = { short: 0.2, medium: 0.12, long: 0.075 };
  const glide = GLIDES[(script && script.dataset.glide) || 'medium'] || GLIDES.medium;
  const LINE = 16;

  let target = 0;
  let current = 0;
  let written = 0;
  let frame = 0;
  let lastTime = 0;

  const maxScroll = () => Math.max(0, root.scrollHeight - window.innerHeight);

  // Whether the wheel over this element belongs to something other than the page: a box that scrolls itself, or a control that uses it.
  function belongsElsewhere(node) {
    for (let el = node && node.nodeType === 1 ? node : node && node.parentElement; el && el !== document.body && el !== root; el = el.parentElement) {
      if (el.matches('iframe, select, textarea, [data-native-scroll], .leaflet-container')) return true;
      const overflow = window.getComputedStyle(el).overflowY;
      if ((overflow === 'auto' || overflow === 'scroll' || overflow === 'overlay') && el.scrollHeight > el.clientHeight + 1) return true;
    }
    return false;
  }

  function pageLocked() {
    const html = window.getComputedStyle(root).overflowY;
    const body = document.body ? window.getComputedStyle(document.body).overflowY : '';
    return html === 'hidden' || html === 'clip' || body === 'hidden' || body === 'clip' || (document.body && document.body.classList.contains('mobile-menu-open'));
  }

  function stop() {
    if (frame) window.cancelAnimationFrame(frame);
    frame = 0;
    root.style.scrollBehavior = '';
  }

  function step(time) {
    // Something else moved the page (a link to a place on it, a script, the scroll bar): that wins.
    if (Math.abs(window.scrollY - written) > 2) { stop(); return; }
    const elapsed = lastTime ? Math.min(64, time - lastTime) : 16.7;
    lastTime = time;
    current += (target - current) * (1 - Math.pow(1 - glide, elapsed / 16.7));
    if (Math.abs(target - current) < 0.5) current = target;
    window.scrollTo(0, current);
    written = window.scrollY;
    if (current === target) { stop(); return; }
    frame = window.requestAnimationFrame(step);
  }

  function onWheel(event) {
    if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
    if (lessMotion.matches) { stop(); return; }
    if (Math.abs(event.deltaX) > Math.abs(event.deltaY) || event.deltaY === 0) return;
    if (pageLocked() || belongsElsewhere(event.target)) return;
    let delta = event.deltaY;
    if (event.deltaMode === 1) delta *= LINE;
    else if (event.deltaMode === 2) delta *= window.innerHeight;
    const max = maxScroll();
    if (!frame) {
      current = target = written = window.scrollY;
      lastTime = 0;
    }
    const next = Math.min(max, Math.max(0, target + delta));
    // At the top or the bottom already: nothing to glide to, and the browser keeps its own overscroll.
    if (next === target && !frame) return;
    event.preventDefault();
    target = next;
    if (!frame) {
      // The theme's CSS asks for smooth jumps (scroll-behavior: smooth); each step here must land at once.
      root.style.scrollBehavior = 'auto';
      frame = window.requestAnimationFrame(step);
    }
  }

  window.addEventListener('wheel', onWheel, { passive: false });
  ['keydown', 'pointerdown', 'touchstart'].forEach((type) => window.addEventListener(type, () => { if (frame) stop(); }, { passive: true }));
  if (lessMotion.addEventListener) lessMotion.addEventListener('change', () => { if (lessMotion.matches) stop(); });

  // For tests and for a site's own scripts: whether a glide is under way.
  window.gnozioSmoothScroll = { active: () => frame !== 0, stop: stop };
}());
