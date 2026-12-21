/* Harmony Decor admin helpers. No dependencies. */
(function () {
  'use strict';

  /* Confirm dialogs for forms with data-confirm */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.getAttribute && f.getAttribute('data-confirm')) {
      if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
    }
  }, true);

  /* Shrink photos in the browser before upload (faster on phones). The server re-checks and re-encodes everything. */
  var MAX_SIDE = 2000;
  var SKIP_BELOW = 1200 * 1024; // already small enough

  function shrink(file) {
    return new Promise(function (resolve) {
      if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap || !window.File) { resolve(file); return; }
      createImageBitmap(file).then(function (bmp) {
        var w = bmp.width, h = bmp.height;
        if (file.size < SKIP_BELOW && Math.max(w, h) <= MAX_SIDE) { resolve(file); return; }
        var r = Math.min(1, MAX_SIDE / Math.max(w, h));
        var cw = Math.round(w * r), ch = Math.round(h * r);
        var c = document.createElement('canvas');
        c.width = cw; c.height = ch;
        c.getContext('2d').drawImage(bmp, 0, 0, cw, ch);
        if (bmp.close) { bmp.close(); }
        var type = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
        c.toBlob(function (blob) {
          if (!blob || blob.size >= file.size) { resolve(file); return; }
          var name = file.name.replace(/\.[^.]+$/, '') + (type === 'image/png' ? '.png' : '.jpg');
          resolve(new File([blob], name, { type: type, lastModified: Date.now() }));
        }, type, 0.86);
      }).catch(function () { resolve(file); });
    });
  }

  var inputs = document.querySelectorAll('input[type=file][data-resize]');
  Array.prototype.forEach.call(inputs, function (input) {
    var previews = input.closest('form') ? input.closest('form').querySelector('[data-previews]') : null;
    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(input.files || []);
      if (!files.length) { if (previews) { previews.innerHTML = ''; } return; }
      if (!window.DataTransfer) { return; }
      Promise.all(files.map(shrink)).then(function (out) {
        try {
          var dt = new DataTransfer();
          out.forEach(function (f) { dt.items.add(f); });
          input.files = dt.files;
        } catch (err) { /* keep originals */ }
        if (previews && input.multiple) {
          previews.innerHTML = '';
          out.slice(0, 24).forEach(function (f) {
            var im = document.createElement('img');
            im.alt = '';
            im.src = URL.createObjectURL(f);
            previews.appendChild(im);
          });
        }
      });
    });
  });
})();
