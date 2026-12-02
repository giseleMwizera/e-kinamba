/* E-KINAMBA admin — plain JavaScript, no libraries.
 *
 * 1. Moving between sections never reloads the page: clicks on admin links fetch only the
 *    content (?page=…&partial=1) and swap it into <main>. The sidebar stays where it is.
 *    Back / forward work (history API). Without JavaScript the links still work normally.
 * 2. Sidebar: drawer on phones, collapse to icons on desktop (remembered).
 * 3. Per-page behaviour, run again after every swap: filter tabs + search, select-all,
 *    dialogs, design-mode buttons.
 */
(function () {
  'use strict';

  var main = document.querySelector('[data-admin-main]');
  var side = document.querySelector('[data-side]');
  if (!main) return;

  /* ---------- 2. Sidebar ---------- */
  var openBtn = document.querySelector('[data-side-open]');
  var scrim = document.querySelector('[data-side-close]');
  function setDrawer(open) {
    if (!side) return;
    side.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
    if (openBtn) openBtn.setAttribute('aria-expanded', String(open));
  }
  if (openBtn) openBtn.addEventListener('click', function () { setDrawer(!side.classList.contains('is-open')); });
  if (scrim) scrim.addEventListener('click', function () { setDrawer(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setDrawer(false); });

  var collapse = document.querySelector('[data-side-collapse]');
  var root = document.documentElement;
  try { if (localStorage.getItem('ek-admin-collapsed') === '1') root.classList.add('adm-collapsed'); } catch (e) {}
  if (collapse) collapse.addEventListener('click', function () {
    var on = !root.classList.contains('adm-collapsed');
    root.classList.toggle('adm-collapsed', on);
    collapse.setAttribute('aria-label', on ? 'Expand sidebar' : 'Collapse sidebar');
    collapse.setAttribute('data-tip', on ? 'Show the full menu' : 'Hide the menu labels');
    try { localStorage.setItem('ek-admin-collapsed', on ? '1' : '0'); } catch (e) {}
  });

  /* ---------- 1. Content-only navigation ---------- */
  function isAdminLink(a) {
    if (!a || a.hasAttribute('data-no-spa') || a.target === '_blank' || a.hasAttribute('download')) return false;
    var url = new URL(a.href, location.href);
    return url.origin === location.origin && url.pathname === location.pathname &&
           url.searchParams.get('page') !== 'login';
  }

  function setActive(url) {
    var page = url.searchParams.get('page') || 'overview';
    if (page === 'booking') page = 'bookings';
    document.querySelectorAll('[data-nav]').forEach(function (a) {
      var on = a.getAttribute('data-nav') === page;
      a.classList.toggle('is-active', on);
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    main.setAttribute('data-page', page);
  }

  var ticket = 0;
  function go(href, push) {
    var url = new URL(href, location.href);
    var mine = ++ticket;
    var partial = new URL(url.toString());
    partial.searchParams.set('partial', '1');
    partial.hash = '';
    main.classList.add('is-loading');
    setActive(url);
    setDrawer(false);
    fetch(partial.toString())
      .then(function (res) {
        if (!res.ok) throw new Error(String(res.status));
        var title = decodeURIComponent(res.headers.get('X-Page-Title') || '');
        return res.text().then(function (html) { return { html: html, title: title }; });
      })
      .then(function (r) {
        if (mine !== ticket) return;                 // a newer click won
        main.innerHTML = r.html;
        if (r.title) document.title = r.title + ' — E-KINAMBA Admin';
        if (push) history.pushState({}, '', url.toString());
        main.classList.remove('is-loading');
        window.scrollTo(0, 0);
        if (url.hash) { var t = document.getElementById(url.hash.slice(1)); if (t) t.scrollIntoView(); }
        initPage(main);
        var h = main.querySelector('h1, h2');
        if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
      })
      .catch(function () { window.location.href = url.toString(); });   // fall back to a normal load
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest('a[href]');
    if (!isAdminLink(a)) return;
    e.preventDefault();
    go(a.href, true);
  });
  window.addEventListener('popstate', function () { go(location.href, false); });

  /* ---------- 3. Per-page behaviour ---------- */
  function initPage(scope) {
    enhanceSelects(scope);
    enhanceDates(scope);
    addTips(scope);
    var tabs = scope.querySelector('[data-filter-tabs]');
    var list = scope.querySelector('[data-filter-table]');
    if (tabs && list) {
      var search = scope.querySelector('[data-filter-search]');
      var empty = scope.querySelector('[data-filter-empty]');
      var stage = 'all';
      var apply = function () {
        var q = (search && search.value || '').trim().toLowerCase();
        var shown = 0;
        list.querySelectorAll('tbody tr, [data-filter-item]').forEach(function (row) {
          var ok = (stage === 'all' || row.getAttribute('data-stage') === stage) &&
                   (!q || (row.getAttribute('data-text') || '').indexOf(q) !== -1);
          row.hidden = !ok;
          if (ok) shown += 1;
        });
        if (empty) empty.hidden = shown > 0;
      };
      // Filter + Sort buttons on the right (they replace the tabs, which stay in the page as data).
      buildTools(tabs, list, search, function (st) { stage = st; apply(); });
      if (search) search.addEventListener('input', apply);
    }

    scope.querySelectorAll('[data-check-all]').forEach(function (all) {
      var table = all.closest('table');
      all.addEventListener('change', function () {
        table.querySelectorAll('tbody input[type="checkbox"]').forEach(function (c) {
          if (!c.closest('tr').hidden) c.checked = all.checked;
        });
      });
    });

    scope.querySelectorAll('[data-dialog-open]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var d = document.getElementById(btn.getAttribute('data-dialog-open'));
        if (d && d.showModal) d.showModal();
      });
    });

    scope.querySelectorAll('[data-demo-form]').forEach(function (box) {
      var note = box.querySelector('[data-demo-note]');
      var show = function (e) { if (e) e.preventDefault(); if (note) note.hidden = false; };
      if (box.tagName === 'FORM') box.addEventListener('submit', function (e) {
        if (e.submitter && e.submitter.value === 'close') return;
        show(e);
      });
      box.querySelectorAll('[data-demo-btn]').forEach(function (b) { b.addEventListener('click', show); });
    });
  }

  /* ---------- 4. Global search (UI only): type in the header field, results drop down under it.
     The header is swapped with the content, so everything uses event delegation. ---------- */
  var gsData = document.getElementById('gsearch-data');
  if (gsData) {
    var data = JSON.parse(gsData.textContent);
    var esc = function (t) {
      return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
    };
    var closeGs = function () {
      document.querySelectorAll('[data-gs-results]').forEach(function (p) { p.hidden = true; });
    };
    var render = function (input) {
      var out = input.closest('[data-gs]').querySelector('[data-gs-results]');
      var q = input.value.trim().toLowerCase();
      if (!q) { out.hidden = true; out.innerHTML = ''; return; }
      var words = q.split(/\s+/);
      var hits = data.items.filter(function (it) {
        var k = (it.t + ' ' + it.k).toLowerCase();
        return words.every(function (w) { return k.indexOf(w) !== -1; });
      });
      if (!hits.length) {
        out.innerHTML = '<p class="gs__empty">No results for “' + esc(input.value) + '”.</p>';
      } else {
        var groups = {};
        hits.forEach(function (it) { (groups[it.g] = groups[it.g] || []).push(it); });
        out.innerHTML = Object.keys(groups).map(function (g) {
          return '<p class="gs__group">' + esc(g) + '</p>' + groups[g].slice(0, 4).map(function (it) {
            return '<a class="gs__item" href="' + esc(it.u) + '"><span class="gs__icon">' + (data.icons[it.i] || '') + '</span>' +
                   '<span class="gs__text"><b>' + esc(it.t) + '</b><small>' + esc(it.s) + '</small></span></a>';
          }).join('');
        }).join('');
      }
      out.hidden = false;
    };
    document.addEventListener('input', function (e) { if (e.target.matches('[data-gs-input]')) render(e.target); });
    document.addEventListener('focusin', function (e) {
      if (e.target.matches('[data-gs-input]') && e.target.value.trim()) render(e.target);
    });
    document.addEventListener('click', function (e) {
      if (e.target.closest('.gs__item')) {          // navigation itself is done by the content-only links
        var inp = document.querySelector('[data-gs-input]');
        if (inp) inp.value = '';
        closeGs();
        return;
      }
      if (!e.target.closest('[data-gs]')) closeGs();
    });
    document.addEventListener('keydown', function (e) {
      var box = e.target.closest && e.target.closest('[data-gs]');
      if (!box) return;
      var input = box.querySelector('[data-gs-input]');
      var items = Array.prototype.slice.call(box.querySelectorAll('.gs__item'));
      var i = items.indexOf(document.activeElement);
      if (e.key === 'ArrowDown' && items.length) { e.preventDefault(); (items[i + 1] || items[items.length - 1]).focus(); }
      if (e.key === 'ArrowUp' && items.length) { e.preventDefault(); (i <= 0 ? input : items[i - 1]).focus(); }
      if (e.key === 'Enter' && document.activeElement === input && items[0]) { e.preventDefault(); items[0].click(); }
      if (e.key === 'Escape') { closeGs(); input.blur(); }
    });
  }


  /* ---------- 6. Filter and Sort menus (same look as the admin dropdowns) ---------- */
  var ICON_FILTER = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>';
  var ICON_SORT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4v16M4.5 7.5 8 4l3.5 3.5M16 20V4M12.5 16.5 16 20l3.5-3.5"/></svg>';

  function menu(label, icon, options, onPick) {
    // options: [{ label, count?, value }]; first one selected
    var wrap = document.createElement('div');
    wrap.className = 'dd dd--right ft';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'ft__btn';
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = icon + '<span class="ft__label"></span><em class="ft__dot" hidden></em>';
    btn.querySelector('.ft__label').textContent = label;
    btn.classList.add('dd__btn');   // so closeDd() can reset aria-expanded
    var panel = document.createElement('ul');
    panel.className = 'dd__panel';
    panel.setAttribute('role', 'listbox');
    panel.setAttribute('aria-label', label);
    options.forEach(function (o, i) {
      var li = document.createElement('li');
      li.className = 'dd__opt';
      li.tabIndex = -1;
      li.setAttribute('role', 'option');
      li.setAttribute('aria-selected', String(i === 0));
      li.innerHTML = '<span></span>' + (o.count != null ? '<em class="ft__count"></em>' : '') + CHECK;
      li.querySelector('span').textContent = o.label;
      if (o.count != null) li.querySelector('.ft__count').textContent = o.count;
      li.addEventListener('click', function (e) {
        e.preventDefault(); e.stopPropagation();
        panel.querySelectorAll('.dd__opt').forEach(function (x) { x.setAttribute('aria-selected', String(x === li)); });
        btn.querySelector('.ft__dot').hidden = i === 0;   // a dot shows a non-default choice is active
        btn.classList.toggle('is-on', i !== 0);
        closeDd();
        btn.focus();
        onPick(o.value);
      });
      panel.appendChild(li);
    });
    panel.addEventListener('keydown', function (e) {
      var items = Array.prototype.slice.call(panel.querySelectorAll('.dd__opt'));
      var i = items.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); (items[i + 1] || items[i]).focus(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); (items[i - 1] || items[0]).focus(); }
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); document.activeElement.click(); }
      if (e.key === 'Escape') { closeDd(); btn.focus(); }
    });
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (wrap.classList.contains('is-open')) { closeDd(); return; }
      closeDd();
      wrap.classList.add('is-open');
      btn.setAttribute('aria-expanded', 'true');
      openDd = wrap;
      var cur = panel.querySelector('[aria-selected="true"]');
      if (cur) cur.focus();
    });
    wrap.appendChild(btn);
    wrap.appendChild(panel);
    return wrap;
  }

  function buildTools(tabs, list, search, setStage) {
    var tools = document.createElement('div');
    tools.className = 'ftools';
    var filters = Array.prototype.map.call(tabs.querySelectorAll('[data-filter]'), function (t) {
      var em = t.querySelector('em');
      return { label: t.childNodes[0].textContent.trim() || t.textContent.trim(), count: em ? em.textContent : null, value: t.getAttribute('data-filter') };
    });
    filters[0].label = 'All';
    tools.appendChild(menu('Filter', ICON_FILTER, filters, setStage));

    var sorts = [];
    try { sorts = JSON.parse(list.getAttribute('data-sorts') || '[]'); } catch (e) {}
    if (sorts.length) {
      var holder = list.tBodies ? list.tBodies[0] : list;
      tools.appendChild(menu('Sort', ICON_SORT, sorts.map(function (o) { return { label: o.l, value: o }; }), function (o) {
        var items = Array.prototype.slice.call(holder.querySelectorAll(list.tBodies ? ':scope > tr' : ':scope > [data-filter-item]'));
        items.sort(function (a, b) {
          var x = a.getAttribute('data-s-' + o.k) || '', y = b.getAttribute('data-s-' + o.k) || '';
          var nx = parseFloat(x), ny = parseFloat(y);
          var c = (!isNaN(nx) && !isNaN(ny) && /^[\d.\-]+$/.test(x) && /^[\d.\-]+$/.test(y)) ? nx - ny : x.localeCompare(y);
          return o.d === 'desc' ? -c : c;
        });
        var empty = holder.querySelector(':scope > .tbl__empty');
        items.forEach(function (el) { holder.insertBefore(el, empty || null); });
      }));
    }

    tabs.hidden = true;
    var anchor = search ? search.closest('label') : null;
    if (anchor) anchor.insertAdjacentElement('afterend', tools);
    else tabs.insertAdjacentElement('afterend', tools);
  }


  /* ---------- 7. Calendars: every <input type="date" class="input"> becomes a button that opens a
     month calendar in the same dropdown style. The real input keeps the value (YYYY-MM-DD). ---------- */
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var TODAY = '2026-12-02';   // sample "today" used across the admin design
  var ICON_CAL = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.2"/><path d="M3.5 9.6h17M8 3v4M16 3v4"/></svg>';
  var ICON_PREV = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5.5-6.5 6.5 6.5 6.5"/></svg>';
  var ICON_NEXT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5.5 6.5 6.5L9 18.5"/></svg>';
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var fmt = function (iso, long) {
    if (!iso) return '';
    var p = iso.split('-').map(Number), d = new Date(p[0], p[1] - 1, p[2]);
    var day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][d.getDay()];
    return (long ? day + ', ' : '') + p[2] + ' ' + MONTHS[p[1] - 1].slice(0, 3) + ' ' + p[0];
  };

  function enhanceDates(scope) {
    scope.querySelectorAll('input[type="date"].input:not([data-cal])').forEach(function (inp) {
      inp.setAttribute('data-cal', '');
      var chip = inp.hasAttribute('data-date-chip');
      var wrap = document.createElement('div');
      wrap.className = 'dd cal' + (chip ? ' dd--right' : '');
      inp.parentNode.insertBefore(wrap, inp);
      wrap.appendChild(inp);
      inp.classList.add('dd__native');
      inp.tabIndex = -1;
      inp.setAttribute('aria-hidden', 'true');
      inp.addEventListener('mousedown', function (e) { e.preventDefault(); });

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'dd__btn ' + (chip ? 'pg-chip' : 'input cal__btn');
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('data-tip', chip ? 'Pick a day to look at' : 'Choose a date');
      if (chip) btn.setAttribute('data-tip-pos', 'below');
      btn.innerHTML = ICON_CAL + '<span class="dd__value"></span>';
      wrap.appendChild(btn);

      var panel = document.createElement('div');
      panel.className = 'dd__panel cal__panel';
      panel.setAttribute('role', 'dialog');
      panel.setAttribute('aria-label', 'Choose a date');
      wrap.appendChild(panel);

      var view = (inp.value || TODAY).slice(0, 7).split('-').map(Number);   // [year, month]
      var sync = function () {
        btn.querySelector('.dd__value').textContent = inp.value ? fmt(inp.value, chip) : 'Choose a date';
        btn.classList.toggle('is-placeholder', !inp.value);
      };
      var draw = function () {
        var y = view[0], m = view[1];
        var first = new Date(y, m - 1, 1).getDay(), days = new Date(y, m, 0).getDate(), prevDays = new Date(y, m - 1, 0).getDate();
        var html = '<div class="cal__head"><button type="button" class="cal__nav" data-step="-1" data-tip="Previous month" aria-label="Previous month">' + ICON_PREV + '</button>' +
                   '<b>' + MONTHS[m - 1] + ' ' + y + '</b>' +
                   '<button type="button" class="cal__nav" data-step="1" data-tip="Next month" aria-label="Next month">' + ICON_NEXT + '</button></div><div class="cal__grid">';
        ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].forEach(function (w) { html += '<span class="cal__wd">' + w + '</span>'; });
        for (var i = first - 1; i >= 0; i--) html += '<span class="cal__d is-out">' + (prevDays - i) + '</span>';
        for (var d = 1; d <= days; d++) {
          var iso = y + '-' + pad(m) + '-' + pad(d);
          html += '<button type="button" class="cal__d' + (iso === TODAY ? ' is-today' : '') + (iso === inp.value ? ' is-picked' : '') +
                  '" data-date="' + iso + '" aria-label="' + fmt(iso, true) + '">' + d + '</button>';
        }
        var cells = first + days;
        for (var n = 1; cells % 7 !== 0; n++, cells++) html += '<span class="cal__d is-out">' + n + '</span>';
        html += '</div><div class="cal__foot"><button type="button" class="cal__today" data-date="' + TODAY + '">Today</button>' +
                (chip ? '' : '<button type="button" class="cal__clear" data-clear>Clear</button>') + '</div>';
        panel.innerHTML = html;
      };
      sync();

      btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        if (wrap.classList.contains('is-open')) { closeDd(); return; }
        closeDd();
        view = (inp.value || TODAY).slice(0, 7).split('-').map(Number);
        draw();
        wrap.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
        openDd = wrap;
      });
      panel.addEventListener('click', function (e) {
        e.preventDefault(); e.stopPropagation();
        var step = e.target.closest('[data-step]');
        if (step) {
          view[1] += +step.getAttribute('data-step');
          if (view[1] < 1) { view[1] = 12; view[0]--; }
          if (view[1] > 12) { view[1] = 1; view[0]++; }
          draw();
          return;
        }
        var pick = e.target.closest('[data-date]');
        if (pick || e.target.closest('[data-clear]')) {
          inp.value = pick ? pick.getAttribute('data-date') : '';
          inp.dispatchEvent(new Event('change', { bubbles: true }));
          sync();
          closeDd();
          btn.focus();
        }
      });
    });
  }

  /* ---------- 8. Hover hints: icon-only controls say what they do ---------- */
  function addTips(scope) {
    var set = function (sel, text, pos) {
      scope.querySelectorAll(sel).forEach(function (el) {
        if (el.hasAttribute('data-tip')) return;
        var t = typeof text === 'function' ? text(el) : (text || el.getAttribute('aria-label'));
        if (!t) return;
        el.setAttribute('data-tip', t);
        if (pos) el.setAttribute('data-tip-pos', pos);
      });
    };
    set('.pg-icon[aria-label^="Notifications"]', 'Notifications: 2 new');
    set('.tbl__icon', null, 'left');
    set('.adm-dialog__x', 'Close without saving', 'below');
    set('.feed__go', function (el) { return 'Open ' + (el.getAttribute('aria-label') || '').toLowerCase(); }, 'left');
    set('.ft__btn', function (el) { return /Sort/.test(el.textContent) ? 'Change the order of the list' : 'Show only some of the list'; }, 'below');
    set('.adm-side__collapse', function () { return document.documentElement.classList.contains('adm-collapsed') ? 'Show the full menu' : 'Hide the menu labels'; }, 'right');
    set('.adm-side__out', 'Sign out of the admin', 'right');
    set('.wcard__lines a[href^="https://www.google.com/maps"]', 'Open in Google Maps', 'below');
    set('.wcard__lines a[href^="tel:"]', 'Call this partner', 'below');
    set('.dcard__job[href]', 'Open this booking', 'below');
    set('.tbl__ref', 'Open booking details', 'right');
    set('.btn-sm[data-dialog-open]', function (el) { return el.textContent.trim() + ': opens a form'; }, 'below');
  }

  /* ---------- 5. Dropdowns: every <select class="input"> becomes a dropdown shaped like the
     website's Packages menu (pointer at the top-left, full-width rows). The real <select>
     stays (hidden) and keeps the value, so forms still work. ---------- */
  var CHEVRON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
  var CHECK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
  var openDd = null;
  function closeDd() {
    if (!openDd) return;
    openDd.classList.remove('is-open');
    openDd.querySelector('.dd__btn').setAttribute('aria-expanded', 'false');
    openDd = null;
  }
  function enhanceSelects(scope) {
    scope.querySelectorAll('select.input:not([data-dd])').forEach(function (sel, n) {
      sel.setAttribute('data-dd', '');
      var wrap = document.createElement('div');
      wrap.className = 'dd';
      sel.parentNode.insertBefore(wrap, sel);
      wrap.appendChild(sel);
      sel.classList.add('dd__native');
      sel.tabIndex = -1;
      sel.setAttribute('aria-hidden', 'true');

      var id = 'dd-' + Date.now().toString(36) + n;
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'dd__btn input';
      btn.setAttribute('aria-haspopup', 'listbox');
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-controls', id);
      var label = sel.closest('label');
      if (label && label.querySelector('span')) btn.setAttribute('aria-label', label.querySelector('span').textContent.trim());
      btn.innerHTML = '<span class="dd__value"></span>' + CHEVRON;
      wrap.appendChild(btn);

      var panel = document.createElement('ul');
      panel.className = 'dd__panel';
      panel.id = id;
      panel.setAttribute('role', 'listbox');
      Array.prototype.forEach.call(sel.options, function (opt, i) {
        var li = document.createElement('li');
        li.className = 'dd__opt' + (opt.disabled ? ' is-disabled' : '');
        li.setAttribute('role', 'option');
        li.setAttribute('data-i', i);
        li.tabIndex = -1;
        li.innerHTML = '<span></span>' + CHECK;
        li.querySelector('span').textContent = opt.textContent;
        panel.appendChild(li);
      });
      wrap.appendChild(panel);

      var sync = function () {
        var opt = sel.options[sel.selectedIndex];
        btn.querySelector('.dd__value').textContent = opt ? opt.textContent : '';
        btn.classList.toggle('is-placeholder', !!opt && opt.value === '' && sel.options.length > 1);
        panel.querySelectorAll('.dd__opt').forEach(function (li, i) { li.setAttribute('aria-selected', String(i === sel.selectedIndex)); });
      };
      sync();

      var openIt = function () {
        closeDd();
        wrap.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
        openDd = wrap;
        var cur = panel.querySelector('[aria-selected="true"]:not(.is-disabled)') || panel.querySelector('.dd__opt:not(.is-disabled)');
        if (cur) cur.focus();
      };
      var choose = function (li) {
        if (!li || li.classList.contains('is-disabled')) return;
        sel.selectedIndex = +li.getAttribute('data-i');
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
        closeDd();
        btn.focus();
      };
      btn.addEventListener('click', function (e) { e.stopPropagation(); wrap.classList.contains('is-open') ? closeDd() : openIt(); });
      // preventDefault: the dropdown sits inside a <label>, and a click there would also
      // "click" the hidden native <select> and open the browser's own list a second time.
      panel.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); choose(e.target.closest('.dd__opt')); });
      btn.addEventListener('mousedown', function (e) { e.preventDefault(); });   // keep focus handling ours
      sel.addEventListener('mousedown', function (e) { e.preventDefault(); });
      sel.addEventListener('focus', function () { btn.focus(); });               // never let the native list open
      panel.addEventListener('keydown', function (e) {
        var items = Array.prototype.slice.call(panel.querySelectorAll('.dd__opt:not(.is-disabled)'));
        var i = items.indexOf(document.activeElement);
        if (e.key === 'ArrowDown') { e.preventDefault(); (items[i + 1] || items[i]).focus(); }
        if (e.key === 'ArrowUp') { e.preventDefault(); (items[i - 1] || items[0]).focus(); }
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(document.activeElement); }
        if (e.key === 'Escape' || e.key === 'Tab') { e.stopPropagation(); closeDd(); btn.focus(); }
      });
      btn.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); openIt(); }
      });
    });
  }
  document.addEventListener('click', closeDd);

  addTips(document.querySelector('[data-side]') || document);
  initPage(main);
})();
