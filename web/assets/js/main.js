/* E-KINAMBA landing page — plain JavaScript, no libraries. */
(function () {
  'use strict';

  var NAV_HEIGHT = 72;

  /* ------------------------------------------------------------------
     1. Nav underline follows the section on screen
     ------------------------------------------------------------------ */
  var navLinks = document.querySelectorAll('[data-section]');
  var sectionIds = [];
  navLinks.forEach(function (a) {
    var id = a.getAttribute('data-section');
    if (sectionIds.indexOf(id) === -1) sectionIds.push(id);
  });

  function updateActiveSection() {
    // The last section whose top has passed a line 40% down the visible area.
    var line = NAV_HEIGHT + (window.innerHeight - NAV_HEIGHT) * 0.4;
    var atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
    var current = sectionIds[0];
    sectionIds.forEach(function (id) {
      var el = document.getElementById(id);
      if (el && el.getBoundingClientRect().top <= line) current = id;
    });
    if (atBottom) current = sectionIds[sectionIds.length - 1];

    navLinks.forEach(function (a) {
      var on = a.getAttribute('data-section') === current;
      a.classList.toggle('is-active', on);
      if (on) a.setAttribute('aria-current', 'location');
      else a.removeAttribute('aria-current');
    });
  }

  if (sectionIds.length) {
    updateActiveSection();
    window.addEventListener('scroll', updateActiveSection, { passive: true });
    window.addEventListener('resize', updateActiveSection);
  }

  /* ------------------------------------------------------------------
     1a. Package selection: the Packages dropdown (and a click on a card)
         highlights that package's card. Dropdown links scroll to the card.
     ------------------------------------------------------------------ */
  var plans = document.querySelectorAll('[data-plan]');
  function selectPackage(slug) {
    plans.forEach(function (card) {
      card.classList.toggle('is-selected', card.getAttribute('data-plan') === slug);
    });
  }
  document.querySelectorAll('[data-package]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var slug = link.getAttribute('data-package');
      var card = document.getElementById('package-' + slug);
      if (!card) return;
      e.preventDefault();
      selectPackage(slug);
      if (document.activeElement) document.activeElement.blur();   // close the dropdown
      var top = card.getBoundingClientRect().top + window.scrollY - NAV_HEIGHT - 32;
      var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.scrollTo({ top: top, behavior: reduce ? 'auto' : 'smooth' });
      if (history.replaceState) history.replaceState(null, '', '#package-' + slug);
    });
  });
  plans.forEach(function (card) {
    card.addEventListener('click', function () { selectPackage(card.getAttribute('data-plan')); });
  });
  // Arriving with #package-<slug> in the address selects that card
  var hashMatch = /^#package-(\w+)$/.exec(location.hash);
  if (hashMatch) selectPackage(hashMatch[1]);

  /* ------------------------------------------------------------------
     1b. Header shadow once the page is scrolled
     ------------------------------------------------------------------ */
  var header = document.querySelector('.site-header');
  function updateHeaderShadow() {
    if (header) header.classList.toggle('is-scrolled', window.scrollY > 4);
  }
  updateHeaderShadow();
  window.addEventListener('scroll', updateHeaderShadow, { passive: true });

  /* ------------------------------------------------------------------
     1b2. Hero slideshow: crossfade the four step photos (Book → Pick →
          Wash → Deliver), highlight the matching headline line and step.
          Pauses while the hero is off screen or the tab is hidden.
          Reduced motion: stays on the first photo.
     ------------------------------------------------------------------ */
  (function () {
    var hero = document.querySelector('[data-hero]');
    if (!hero) return;
    var slides = hero.querySelectorAll('.hero__slide');
    var lines = hero.querySelectorAll('.hero__line');
    var steps = hero.querySelectorAll('.hero__steps li');
    var SLIDE_MS = 6000;
    var current = 0, timer = null, visible = true;
    hero.style.setProperty('--slide-ms', SLIDE_MS + 'ms');

    function show(i) {
      current = i;
      slides.forEach(function (s, j) { s.classList.toggle('is-active', j === i); });
      lines.forEach(function (l, j) { l.classList.toggle('is-current', j === i); });
      steps.forEach(function (s, j) {
        s.classList.toggle('is-done', j < i);
        s.classList.remove('is-current');
        if (j === i) { void s.offsetWidth; s.classList.add('is-current'); }   // restart the fill
      });
      // load the next photo ahead of time
      var next = slides[(i + 1) % slides.length];
      if (next && next.loading === 'lazy') next.loading = 'eager';
    }
    function stop() { clearInterval(timer); timer = null; }
    function start() {
      stop();
      if (reduce.matches || !visible || document.hidden) return;
      timer = setInterval(function () { show((current + 1) % slides.length); }, SLIDE_MS);
    }

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; start(); }).observe(hero);
    }
    document.addEventListener('visibilitychange', start);
    if (reduce.addEventListener) reduce.addEventListener('change', function () { show(0); start(); });
    show(0);
    start();
  })();

  /* ------------------------------------------------------------------
     1b3. How it works: the highlight walks through the steps 1 → 4 and
          starts again, only while the steps are on screen. Reduced motion:
          stays on step 1.
     ------------------------------------------------------------------ */
  (function () {
    var list = document.querySelector('[data-steps]');
    if (!list || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var steps = list.querySelectorAll('.how-step');
    var current = 0, timer = null;
    function next() {
      steps[current].classList.remove('is-active');
      current = (current + 1) % steps.length;
      steps[current].classList.add('is-active');
    }
    function run(on) {
      clearInterval(timer); timer = null;
      if (on && !document.hidden) timer = setInterval(next, 2200);
    }
    var visible = false;
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; run(visible); }).observe(list);
    }
    document.addEventListener('visibilitychange', function () { run(visible); });
  })();

  /* ------------------------------------------------------------------
     1c. Scroll animations: sections and cards fade up as they come into
         view (cards in a row follow each other).
         Off for reduced motion or without IntersectionObserver: everything
         simply shows as normal.
     ------------------------------------------------------------------ */
  (function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) return;

    // What fades in. Items inside the same group get a growing delay.
    var groups = [
      '.about__head', '.about__copy', '.about__media',
      '.plans__head', '.plans > .plan',
      '.how__head', '.how__steps > .how-step',
      '.contact-info', '.contact-card'
    ];
    var targets = [];
    groups.forEach(function (sel) {
      document.querySelectorAll(sel).forEach(function (el) {
        var siblings = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
        el.style.setProperty('--reveal-i', /> \./.test(sel) ? siblings : 0);
        el.setAttribute('data-reveal', '');
        targets.push(el);
      });
    });
    document.documentElement.classList.add('has-reveal');

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        io.unobserve(el);
        el.classList.add('is-revealed');
        // Once in place, hand the element back to its own hover transitions
        setTimeout(function () { el.removeAttribute('data-reveal'); el.classList.remove('is-revealed'); }, 1400);
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    targets.forEach(function (el) { io.observe(el); });
  })();

  /* ------------------------------------------------------------------
     2. Mobile menu
     ------------------------------------------------------------------ */
  var toggle = document.querySelector('.menu-toggle');
  var menu = document.getElementById('mobile-menu');

  function setMenu(open) {
    if (!toggle || !menu) return;
    menu.classList.toggle('is-open', open);
    var hdr = document.querySelector('.site-header');
    if (hdr) hdr.classList.toggle('menu-open', open);   // solid header while the menu is open
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    menu.querySelectorAll('a').forEach(function (a) {
      a.tabIndex = open ? 0 : -1;
    });
  }

  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });
    menu.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { setMenu(false); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') setMenu(false);
    });
    var desktop = window.matchMedia('(min-width: 1024px)');
    var onDesktop = function () { if (desktop.matches) setMenu(false); };
    if (desktop.addEventListener) desktop.addEventListener('change', onDesktop);
    else desktop.addListener(onDesktop);
  }

  /* ------------------------------------------------------------------
     3. Custom dropdown (listbox)
        Keyboard: ↑ ↓ Home End, Enter / Space to choose, Esc / Tab to close.
     ------------------------------------------------------------------ */
  document.querySelectorAll('[data-select]').forEach(function (root) {
    var button = root.querySelector('.select__button');
    var panel = root.querySelector('.select__panel');
    var input = root.querySelector('[data-select-input]');
    var label = root.querySelector('[data-select-label]');
    var iconBox = root.querySelector('[data-select-icon]');
    var options = Array.prototype.slice.call(root.querySelectorAll('[role="option"]'));
    var active = 0;

    function selectedIndex() {
      for (var i = 0; i < options.length; i++) {
        if (options[i].getAttribute('data-value') === input.value) return i;
      }
      return 0;
    }

    function setActive(i) {
      active = Math.max(0, Math.min(options.length - 1, i));
      options.forEach(function (o, j) { o.classList.toggle('is-active', j === active); });
      button.setAttribute('aria-activedescendant', options[active].id);
    }

    function open() {
      panel.hidden = false;
      button.setAttribute('aria-expanded', 'true');
      setActive(selectedIndex());
    }

    function close() {
      panel.hidden = true;
      button.setAttribute('aria-expanded', 'false');
      button.removeAttribute('aria-activedescendant');
    }

    function isOpen() { return button.getAttribute('aria-expanded') === 'true'; }

    function choose(i) {
      var opt = options[i];
      input.value = opt.getAttribute('data-value');
      label.textContent = opt.getAttribute('data-value');
      iconBox.innerHTML = opt.querySelector('svg').outerHTML;
      options.forEach(function (o) { o.setAttribute('aria-selected', String(o === opt)); });
      close();
      button.focus();
    }

    button.addEventListener('click', function () { isOpen() ? close() : open(); });

    button.addEventListener('keydown', function (e) {
      if (!isOpen()) {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].indexOf(e.key) !== -1) {
          e.preventDefault();
          open();
        }
        return;
      }
      switch (e.key) {
        case 'ArrowDown': e.preventDefault(); setActive(active + 1); break;
        case 'ArrowUp':   e.preventDefault(); setActive(active - 1); break;
        case 'Home':      e.preventDefault(); setActive(0); break;
        case 'End':       e.preventDefault(); setActive(options.length - 1); break;
        case 'Enter':
        case ' ':         e.preventDefault(); choose(active); break;
        case 'Escape':
        case 'Tab':       close(); break;
      }
    });

    options.forEach(function (opt, i) {
      // Only real mouse movement moves the highlight (not a list opening under a resting pointer).
      opt.addEventListener('mousemove', function () { if (i !== active) setActive(i); });
      opt.addEventListener('mousedown', function (e) { e.preventDefault(); });
      opt.addEventListener('click', function () { choose(i); });
    });

    document.addEventListener('mousedown', function (e) {
      if (isOpen() && !root.contains(e.target)) close();
    });
  });

  /* ------------------------------------------------------------------
     4. Contact form — instant checks (the server checks the same rules)
     ------------------------------------------------------------------ */
  var form = document.querySelector('.contact-form');
  if (form) {
    var fields = {
      full_name: form.querySelector('#c-name'),
      phone: form.querySelector('#c-phone'),
      email: form.querySelector('#c-email'),
      message: form.querySelector('#c-message')
    };

    var validate = function () {
      var errors = {};
      if (!fields.full_name.value.trim()) errors.full_name = 'Required';
      var phone = fields.phone.value.replace(/[\s-]/g, '');
      if (!phone) errors.phone = 'Required';
      else if (!/^(\+?250|0)7\d{8}$/.test(phone)) errors.phone = 'Use format 07X XXX XXXX';
      var email = fields.email.value.trim();
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.email = 'Invalid email';
      if (fields.message.value.trim().length < 10) errors.message = 'At least 10 characters';
      return errors;
    };

    var showError = function (key, message) {
      var el = fields[key];
      var err = document.getElementById(el.id + '-err');
      el.classList.toggle('has-error', !!message);
      if (message) el.setAttribute('aria-invalid', 'true');
      else el.removeAttribute('aria-invalid');
      err.textContent = message || '';
      err.title = message || '';
    };

    // Clear a field's error as soon as the visitor edits it.
    Object.keys(fields).forEach(function (key) {
      fields[key].addEventListener('input', function () { showError(key, ''); });
    });

    form.addEventListener('submit', function (e) {
      var errors = validate();
      Object.keys(fields).forEach(function (key) { showError(key, errors[key]); });
      if (Object.keys(errors).length) {
        e.preventDefault();
        return;
      }
      var submit = form.querySelector('.btn--submit');
      submit.disabled = true;
      submit.querySelector('[data-submit-label]').textContent = 'Sending…';
    });
  }
})();
