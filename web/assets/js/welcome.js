/*
 * Welcome screen (welcome.php): the headline changes every few seconds,
 * by swiping left / right, or with the dots.
 */
(function () {
  'use strict';

  var root = document.querySelector('[data-welcome]');
  if (!root) return;

  var slides = root.querySelectorAll('[data-slide]');
  var dots = root.querySelectorAll('[data-dot]');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var current = 0;
  var timer = null;
  var DELAY = 4500;

  function show(n) {
    n = (n + slides.length) % slides.length;
    if (n === current) return;
    slides[current].classList.remove('is-active');
    slides[current].hidden = true;
    dots[current].classList.remove('is-active');
    dots[current].setAttribute('aria-selected', 'false');
    current = n;
    slides[n].hidden = false;
    void slides[n].offsetWidth;
    slides[n].classList.add('is-active');
    dots[n].classList.add('is-active');
    dots[n].setAttribute('aria-selected', 'true');
    restart();
  }

  function restart() {
    clearTimeout(timer);
    if (!reduce) timer = setTimeout(function () { show(current + 1); }, DELAY);
  }

  dots.forEach(function (d) {
    d.addEventListener('click', function () { show(Number(d.getAttribute('data-dot'))); });
  });

  // Swipe
  var startX = null, startY = null;
  root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; startY = e.touches[0].clientY; }, { passive: true });
  root.addEventListener('touchend', function (e) {
    if (startX === null) return;
    var dx = e.changedTouches[0].clientX - startX;
    var dy = e.changedTouches[0].clientY - startY;
    if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) show(current + (dx < 0 ? 1 : -1));
    startX = null;
  });

  // Pause while the tab is hidden
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) clearTimeout(timer); else restart();
  });

  restart();
})();
