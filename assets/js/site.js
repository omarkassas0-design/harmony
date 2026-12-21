/* Harmony Decor — public site behaviour. No dependencies. */
(function () {
  'use strict';

  var doc = document;

  /* ---- Mobile menu ---- */
  var btn = doc.querySelector('.menu-btn');
  var nav = doc.getElementById('nav');
  function setMenu(open) {
    if (!btn || !nav) { return; }
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    nav.classList.toggle('is-open', open);
  }
  if (btn && nav) {
    btn.addEventListener('click', function () {
      setMenu(btn.getAttribute('aria-expanded') !== 'true');
    });
    nav.addEventListener('click', function (e) {
      if (e.target && e.target.closest && e.target.closest('a')) { setMenu(false); }
    });
    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { setMenu(false); }
    });
    var mq = window.matchMedia ? window.matchMedia('(min-width: 900px)') : null;
    if (mq && mq.addEventListener) {
      mq.addEventListener('change', function () { setMenu(false); });
    }
  }

  /* ---- Mobile action dock appears after the first screen ---- */
  var dock = doc.getElementById('dock');
  if (dock) {
    var onScroll = function () {
      dock.classList.toggle('is-on', (window.pageYOffset || doc.documentElement.scrollTop) > 320);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---- Lightbox for project galleries ---- */
  var box = doc.getElementById('lightbox');
  var items = doc.querySelectorAll('.gallery__item');
  if (box && items.length) {
    var img = box.querySelector('.lightbox__img');
    var list = [];
    var index = 0;
    var lastFocus = null;

    Array.prototype.forEach.call(items, function (a, i) {
      var thumb = a.querySelector('img');
      list.push({ src: a.getAttribute('data-full') || a.getAttribute('href'), alt: thumb ? thumb.getAttribute('alt') : '' });
      a.addEventListener('click', function (e) {
        e.preventDefault();
        open(i);
      });
    });
    box.classList.toggle('is-single', list.length < 2);

    var show = function (i) {
      index = (i + list.length) % list.length;
      img.src = list[index].src;
      img.alt = list[index].alt;
    };
    var open = function (i) {
      lastFocus = doc.activeElement;
      show(i);
      box.hidden = false;
      doc.body.style.overflow = 'hidden';
      box.querySelector('.lightbox__close').focus();
    };
    var close = function () {
      box.hidden = true;
      img.removeAttribute('src');
      doc.body.style.overflow = '';
      if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    };
    // In RTL "next" is on the left, so the button that sits on the inline-end side always means "next".
    box.querySelector('.lightbox__close').addEventListener('click', close);
    box.querySelector('.lightbox__prev').addEventListener('click', function () { show(index - 1); });
    box.querySelector('.lightbox__next').addEventListener('click', function () { show(index + 1); });
    box.addEventListener('click', function (e) { if (e.target === box) { close(); } });
    doc.addEventListener('keydown', function (e) {
      if (box.hidden) { return; }
      var rtl = doc.documentElement.getAttribute('dir') === 'rtl';
      if (e.key === 'Escape') { close(); }
      else if (e.key === 'ArrowRight') { show(index + (rtl ? -1 : 1)); }
      else if (e.key === 'ArrowLeft') { show(index + (rtl ? 1 : -1)); }
      else if (e.key === 'Tab') {
        var f = box.querySelectorAll('button:not([hidden])');
        var vis = Array.prototype.filter.call(f, function (b) { return b.offsetParent !== null; });
        if (!vis.length) { return; }
        var first = vis[0], last = vis[vis.length - 1];
        if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    // Basic swipe support
    var sx = null;
    box.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) {
      if (sx === null) { return; }
      var dx = e.changedTouches[0].clientX - sx;
      sx = null;
      if (Math.abs(dx) < 50) { return; }
      var rtl = doc.documentElement.getAttribute('dir') === 'rtl';
      show(index + ((dx < 0) === rtl ? -1 : 1));
    }, { passive: true });
  }
})();
