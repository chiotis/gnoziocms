/* PDF: the browser's own PDF viewer goes into the page. A browser that says it cannot show a PDF on a page
   (navigator.pdfViewerEnabled is false, as on most Android phones) would download the file or show nothing, so it gets
   the picture for phones and the Open and Download buttons instead. Without this script the viewer is in the page as it is. */
(function () {
  var viewers = document.querySelectorAll('[data-pdf]');
  if (!viewers.length) return;
  var inline = navigator.pdfViewerEnabled !== false;

  viewers.forEach(function (root) {
    var frame = root.querySelector('.pdf-frame');
    var fallback = root.querySelector('[data-pdf-fallback]');
    if (!frame) return;
    if (!inline) {
      root.classList.add('is-fallback');
      if (fallback) fallback.hidden = false;
      return;
    }
    var embed = document.createElement('iframe');
    embed.className = 'pdf-embed';
    embed.src = root.getAttribute('data-src');
    embed.title = root.getAttribute('data-title') || 'PDF';
    embed.setAttribute('loading', 'lazy');
    frame.insertBefore(embed, frame.firstChild);
  });
})();
