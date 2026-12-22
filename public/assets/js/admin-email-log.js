/*
 * One email of the email log (admin/templates/email-log.twig): the frame grows to the email's own height, shows it at a desktop's
 * or a phone's width, and Copy takes the plain text or the HTML. The frame runs no scripts; without this file it just scrolls.
 */
(function () {
  'use strict';
  var root = document.querySelector('[data-email-log]');
  if (!root) return;
  var frame = root.querySelector('[data-email-frame]');
  var widths = root.querySelector('[data-email-widths]');

  function fit() {
    var page = frame.contentDocument;
    if (!page || !page.body || !frame.offsetParent) return;
    // Back to nothing first: a page is never shorter than its frame, so it could only ever grow.
    frame.style.height = '0px';
    frame.style.height = Math.max(160, page.documentElement.scrollHeight, page.body.scrollHeight) + 2 + 'px';
  }

  if (frame) {
    frame.addEventListener('load', function () {
      fit();
      // Pictures that arrive later make it taller.
      frame.contentDocument.querySelectorAll('img').forEach(function (img) {
        if (!img.complete) { img.addEventListener('load', fit); img.addEventListener('error', fit); }
      });
    });
    if (frame.contentDocument && frame.contentDocument.readyState === 'complete') fit();
    window.addEventListener('resize', fit);
  }

  root.addEventListener('click', function (event) {
    var width = event.target.closest('[data-email-width]');
    if (width) {
      widths.querySelectorAll('[data-email-width]').forEach(function (b) { b.setAttribute('aria-pressed', b === width ? 'true' : 'false'); });
      var px = width.getAttribute('data-email-width');
      frame.style.width = px ? px + 'px' : '';
      fit();
      return;
    }
    var tab = event.target.closest('[data-tab]');
    if (tab && widths) {
      var preview = tab.getAttribute('data-tab') === 'preview';
      widths.style.visibility = preview ? '' : 'hidden';
      if (preview) requestAnimationFrame(fit);
      return;
    }
    var copy = event.target.closest('[data-email-copy]');
    if (copy && navigator.clipboard) {
      var text = root.querySelector('[data-email-text="' + copy.getAttribute('data-email-copy') + '"]').textContent;
      navigator.clipboard.writeText(text).then(function () { window.adminToast('Copied', 'success'); }, function () { window.adminToast('The browser did not allow copying.', 'error'); });
    }
  });
})();
