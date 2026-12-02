/*
 * Theme settings › Enhancements › Smooth scrolling (themes/default/assets/js/smooth-scroll.js), run as shipped in jsdom. jsdom has no
 * layout, so the page's height, the window's scroll position and the animation frames are stand-ins the test drives by hand.
 *
 *   1. a wheel glides       the browser's own step is stopped, the page eases to the place and the glide ends there
 *   2. turns add up         a second turn during a glide moves the end further on
 *   3. less motion          a visitor who asks for less motion keeps the browser's own scrolling
 *   4. zoom and sideways    Ctrl or ⌘ with the wheel, Shift, and a sideways wheel are left to the browser
 *   5. boxes of their own   a box that scrolls itself, a text area, and a wheel another script handled are left alone
 *   6. a locked page        an open phone menu (body.mobile-menu-open) is left alone
 *   7. the ends             at the top, scrolling up is left to the browser; the glide never passes the bottom
 *   8. other input wins     a key, or the page moved by something else, stops a glide
 *   9. glide lengths        short ends sooner than long; lines (deltaMode 1) count as 16 pixels
 *  10. CSS smooth jumps     each step lands at once (scroll-behavior: auto during the glide), and the theme's value comes back after
 *
 *   node tests/js/smooth-scroll.test.js        (after: npm ci --prefix tests/js)
 */
'use strict';

const fs = require('fs');
const path = require('path');

let JSDOM;
try {
  ({ JSDOM } = require('jsdom'));
} catch (error) {
  console.log('FAIL jsdom is not installed: run  npm ci --prefix tests/js');
  process.exit(1);
}

let failed = 0;
function check(label, ok, detail) {
  if (!ok) { failed++; }
  console.log((ok ? 'ok   ' : 'FAIL ') + label + (ok ? '' : '  ' + String(detail === undefined ? '' : detail)));
}
const source = fs.readFileSync(path.join(__dirname, '..', '..', 'themes', 'default', 'assets', 'js', 'smooth-scroll.js'), 'utf8');

const PAGE = 5000;
const VIEW = 800;

function setup(options = {}) {
  const dom = new JSDOM('<!doctype html><html><head></head><body>'
    + '<div id="box" style="overflow-y: auto"><p id="inbox">In a box</p></div>'
    + '<textarea id="text"></textarea>'
    + '<p id="text-para">Text</p></body></html>', { runScripts: 'outside-only' });
  const win = dom.window;
  const doc = win.document;
  let y = 0;
  const frames = [];
  let now = 0;
  Object.defineProperty(win, 'scrollY', { get: () => y, configurable: true });
  Object.defineProperty(win, 'innerHeight', { get: () => VIEW, configurable: true });
  Object.defineProperty(doc.documentElement, 'scrollHeight', { get: () => PAGE, configurable: true });
  const box = doc.getElementById('box');
  Object.defineProperty(box, 'scrollHeight', { get: () => 600, configurable: true });
  Object.defineProperty(box, 'clientHeight', { get: () => 200, configurable: true });
  win.scrollTo = (x, top) => { y = Math.round(Math.min(PAGE - VIEW, Math.max(0, top))); };
  win.requestAnimationFrame = (fn) => { frames.push(fn); return frames.length; };
  win.cancelAnimationFrame = () => { frames.length = 0; };
  const reduce = { matches: !!options.reduce, addEventListener() {} };
  win.matchMedia = () => reduce;

  // The tag the layout writes, as the current script while the file runs.
  const tag = doc.createElement('script');
  tag.dataset.glide = options.glide || 'medium';
  Object.defineProperty(doc, 'currentScript', { get: () => tag, configurable: true });
  win.eval(source);

  return {
    win, doc, reduce,
    get y() { return y; },
    set y(v) { y = v; },
    wheel(deltaY, init = {}, target) {
      const event = new win.WheelEvent('wheel', Object.assign({ deltaY, bubbles: true, cancelable: true }, init));
      (target || doc.getElementById('text-para')).dispatchEvent(event);
      return event.defaultPrevented;
    },
    frame() {
      const pending = frames.splice(0);
      now += 16.7;
      pending.forEach((fn) => fn(now));
      return pending.length;
    },
    run(limit = 600) {
      let count = 0;
      while (frames.length && count < limit) { this.frame(); count++; }
      return count;
    },
    active: () => win.gnozioSmoothScroll.active(),
  };
}

{
  const s = setup();
  const stopped = s.wheel(100);
  s.frame();
  const first = s.y;
  const frames = s.run();
  check('1. a wheel glides', stopped && first > 0 && first < 100 && s.y === 100 && !s.active() && frames > 3, JSON.stringify({ stopped, first, y: s.y, frames }));
}
{
  const s = setup();
  s.wheel(100);
  s.frame(); s.frame();
  s.wheel(100);
  s.run();
  check('2. turns add up', s.y === 200, s.y);
}
{
  const s = setup({ reduce: true });
  const stopped = s.wheel(100);
  check('3. less motion keeps the browser\'s scrolling', !stopped && !s.active() && s.y === 0, JSON.stringify({ stopped, y: s.y }));
  // Asked for while a glide is under way: the next turn stops it and is left alone.
  const t = setup();
  t.wheel(300); t.frame();
  t.reduce.matches = true;
  const again = t.wheel(100);
  check('3. less motion asked for during a glide stops it', !again && !t.active(), JSON.stringify({ again, active: t.active() }));
}
{
  const s = setup();
  const zoom = s.wheel(100, { ctrlKey: true });
  const cmd = s.wheel(100, { metaKey: true });
  const shift = s.wheel(100, { shiftKey: true });
  const side = s.wheel(10, { deltaX: 80 });
  check('4. zoom, Shift and sideways are left to the browser', !zoom && !cmd && !shift && !side && !s.active(), JSON.stringify({ zoom, cmd, shift, side }));
}
{
  const s = setup();
  const inBox = s.wheel(100, {}, s.doc.getElementById('inbox'));
  const inText = s.wheel(100, {}, s.doc.getElementById('text'));
  const other = s.doc.getElementById('text-para');
  other.addEventListener('wheel', (e) => e.preventDefault());
  const handled = s.wheel(100);
  check('5. a scrolling box, a text area and a handled wheel are left alone', !inBox && !inText && handled && !s.active(), JSON.stringify({ inBox, inText, active: s.active() }));
}
{
  const s = setup();
  s.doc.body.classList.add('mobile-menu-open');
  const stopped = s.wheel(100);
  check('6. an open phone menu is left alone', !stopped && !s.active(), stopped);
}
{
  const s = setup();
  const up = s.wheel(-100);
  check('7. at the top, scrolling up is left to the browser', !up && !s.active(), up);
  s.wheel(PAGE * 2);
  s.run();
  check('7. the glide stops at the bottom', s.y === PAGE - VIEW && !s.active(), s.y);
  const down = s.wheel(100);
  check('7. at the bottom, scrolling down is left to the browser', !down && !s.active(), down);
}
{
  const s = setup();
  s.wheel(400); s.frame();
  s.win.dispatchEvent(new s.win.KeyboardEvent('keydown', { key: 'ArrowDown' }));
  const afterKey = s.y;
  s.run();
  check('8. a key stops a glide', !s.active() && s.y === afterKey && afterKey < 400, JSON.stringify({ afterKey, y: s.y }));
  const t = setup();
  t.wheel(400); t.frame();
  t.y = 2000; // a link to a place on the page
  t.run();
  check('8. the page moved by something else stops a glide', !t.active() && t.y === 2000, t.y);
}
{
  const short = setup({ glide: 'short' });
  short.wheel(300);
  const shortFrames = short.run();
  const long = setup({ glide: 'long' });
  long.wheel(300);
  const longFrames = long.run();
  check('9. short ends sooner than long', shortFrames < longFrames && short.y === 300 && long.y === 300, JSON.stringify({ shortFrames, longFrames }));
  const odd = setup({ glide: 'nonsense' });
  odd.wheel(300);
  check('9. an unknown glide is the medium one', odd.run() > 0 && odd.y === 300, odd.y);
  const lines = setup();
  lines.wheel(3, { deltaMode: 1 });
  lines.run();
  check('9. three lines are 48 pixels', lines.y === 48, lines.y);
}
{
  const s = setup();
  s.doc.documentElement.style.scrollBehavior = '';
  s.wheel(100);
  const during = s.doc.documentElement.style.scrollBehavior;
  s.run();
  const after = s.doc.documentElement.style.scrollBehavior;
  check('10. steps land at once, and the theme\'s smooth jumps come back', during === 'auto' && after === '', JSON.stringify({ during, after }));
}

console.log(failed ? `\n${failed} FAILED` : '\nALL PASSED');
process.exit(failed ? 1 : 0);
