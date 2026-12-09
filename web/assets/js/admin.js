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
    return url.origin === location.origin && url.pathname === location.pathname;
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
        initPage(main);
        ntRefresh();
        focusHash();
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

  /* ---------- Live updates ----------
   * events.php tells us the moment a booking changes (Server-Sent Events, passed on from GET /api/events).
   * Then the open page, if it shows bookings ([data-live-key]: one booking, Bookings, Overview), is fetched
   * again and swapped in when its key changed. The list keeps its filter and search. The sidebar
   * "need a driver" count updates on every page.
   * Waits while the tab is hidden, a dialog is open or the admin is typing, and tries again 2 s later.
   * When live updates are off (events.php answers 204, e.g. on `php -S`) it checks every 2 s instead. */
  var liveTimer = null;
  var polling = null;
  function liveSoon(ms) { clearTimeout(liveTimer); liveTimer = setTimeout(liveRefresh, ms); }
  function setWaiting(n) {
    var link = document.querySelector('[data-nav="bookings"]');
    if (!link) return;
    var em = link.querySelector('.adm-side__count');
    if (n > 0 && !em) { em = document.createElement('em'); em.className = 'adm-side__count'; link.appendChild(em); }
    if (n > 0) { em.textContent = String(n); em.title = n + ' need a driver'; } else if (em) em.remove();
  }
  if (window.EventSource) {
    var stream = new EventSource('events.php');
    stream.addEventListener('booking', function (e) {
      var d;
      try { d = JSON.parse(e.data); } catch (x) { return; }
      if (typeof d.waiting_for_driver === 'number') setWaiting(d.waiting_for_driver);
      var here = new URL(location.href);
      if (here.searchParams.get('page') === 'booking' && Number(here.searchParams.get('id')) !== d.booking_id) return;
      liveSoon(300);   // several changes at once → one refresh
    });
    stream.addEventListener('error', function () {
      if (stream.readyState === EventSource.CLOSED && !polling) polling = setInterval(liveRefresh, 2000);
    });
  } else {
    polling = setInterval(liveRefresh, 2000);
  }

  function liveRefresh() {
    var mark = main.querySelector('[data-live-key]');
    if (!mark) return;
    var f = document.activeElement;
    if (document.hidden || main.classList.contains('is-loading') || main.querySelector('dialog[open]') ||
        (f && main.contains(f) && f.matches('input, textarea, select'))) {
      if (!polling) liveSoon(2000);  // live mode: don't drop the change, try again shortly
      return;
    }
    var mine = ticket;
    var partial = new URL(location.href);
    partial.searchParams.set('partial', '1');
    partial.hash = '';
    fetch(partial.toString())
      .then(function (res) { if (!res.ok) throw new Error(String(res.status)); return res.text(); })
      .then(function (html) {
        if (mine !== ticket) return;                 // admin navigated meanwhile
        var box = document.createElement('div');
        box.innerHTML = html;
        var fresh = box.querySelector('[data-live-key]');
        var now = main.querySelector('[data-live-key]');
        if (!fresh || !now || fresh.getAttribute('data-live-key') === now.getAttribute('data-live-key')) return;
        if (main.querySelector('dialog[open]')) return;
        var list = main.querySelector('[data-filter-table]');
        var search = main.querySelector('[data-filter-search]');
        var keep = { stage: list ? list.getAttribute('data-cur-stage') || 'all' : 'all', q: search ? search.value : '' };
        main.innerHTML = html;
        initPage(main, keep);
      })
      .catch(function () { /* try again with the next change (or the next 2 s check) */ });
  }

  /* ---------- 3. Per-page behaviour ---------- */
  function initPage(scope, keep) {   // keep: {stage, q} to put back after a live refresh
    enhanceSelects(scope);
    enhanceDates(scope);
    addTips(scope);
    setupMapPickers(scope);
    var tabs = scope.querySelector('[data-filter-tabs]');
    var list = scope.querySelector('[data-filter-table]');
    if (tabs && list) {
      var search = scope.querySelector('[data-filter-search]');
      var empty = scope.querySelector('[data-filter-empty]');
      var stage = 'all';
      var pager = makePager(list);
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
        pager.go(1);   // a new filter or search starts again on page 1
      };
      // Filter + Sort buttons on the right (they replace the tabs, which stay in the page as data).
      buildTools(tabs, list, search, function (st) { stage = st; list.setAttribute('data-cur-stage', st); apply(); });
      if (search) search.addEventListener('input', apply);
      list.addEventListener('ek:sorted', function () { pager.go(1); });
      if (keep && (keep.stage !== 'all' || keep.q)) {
        stage = keep.stage;
        list.setAttribute('data-cur-stage', stage);
        if (search) search.value = keep.q;
        apply();
      } else {
        pager.go(1);
      }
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

    /* Actions: close the dialog (if any) and confirm with a toast. The API calls plug in here. */
    scope.querySelectorAll('[data-demo-form]').forEach(function (box) {
      var done = function (src, e) {
        if (e) e.preventDefault();
        var dlg = src.closest('dialog');
        if (dlg) dlg.close();
        toast(src.getAttribute('data-done') || box.getAttribute('data-done') || 'Saved.');
      };
      if (box.tagName === 'FORM') box.addEventListener('submit', function (e) {
        if (e.submitter && e.submitter.value === 'close') return;
        done(box, e);
      });
      box.querySelectorAll('[data-demo-btn]').forEach(function (b) {
        b.addEventListener('click', function (e) { done(b, e); });
      });
    });

    /* Buttons with data-fill open a dialog and fill it: text of [data-f=key], form fields named key,
       the confirm button's message (done) and its colour (danger). */
    scope.querySelectorAll('[data-fill-dialog]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dlg = document.getElementById(btn.getAttribute('data-fill-dialog'));
        if (!dlg) return;
        var d = JSON.parse(btn.getAttribute('data-fill') || '{}');
        var form = dlg.querySelector('form');
        if (form) form.reset();
        Object.keys(d).forEach(function (k) {
          if (Array.isArray(d[k])) {   // a list ticks the checkboxes named key[] whose value is in it
            if (form) form.querySelectorAll('[name="' + k + '[]"]').forEach(function (c) { c.checked = d[k].indexOf(c.value) !== -1; });
            return;
          }
          dlg.querySelectorAll('[data-f="' + k + '"]').forEach(function (el) { el.textContent = d[k]; });
          dlg.querySelectorAll('[data-f-show="' + k + '"]').forEach(function (el) { el.hidden = !d[k]; });
          dlg.querySelectorAll('[data-f-src="' + k + '"]').forEach(function (el) {   // a picture (hidden when empty)
            if (d[k]) el.src = d[k]; else el.removeAttribute('src');
            el.hidden = !d[k];
          });
          dlg.querySelectorAll('[data-f-class="' + k + '"]').forEach(function (el) { el.className = d[k]; });
          var field = form && form.elements[k];
          if (field && field.type === 'checkbox') field.checked = !!d[k];
          else if (field && 'value' in field) field.value = d[k];
        });
        dlg.querySelectorAll('[data-step]').forEach(function (st) { st.hidden = st.getAttribute('data-step') !== 'form'; });
        dlg.querySelectorAll('[data-f-done]').forEach(function (b) {
          if (d.done) b.setAttribute('data-done', d.done);
          if ('danger' in d) { b.classList.toggle('btn-sm--danger', !!d.danger); b.classList.toggle('btn-sm--accent', !d.danger); }
        });
        dlg.showModal();
        dlg.dispatchEvent(new CustomEvent('ek:open'));   // e.g. the map picker shows the filled-in location
      });
    });

    /* Two-step dialogs (refund): the first button asks "are you sure?", the second one does it. */
    scope.querySelectorAll('[data-step-next], [data-step-back]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dlg = btn.closest('dialog');
        var toConfirm = btn.hasAttribute('data-step-next');
        var form = dlg.querySelector('form');
        dlg.querySelectorAll('[data-live]').forEach(function (el) {
          var f = form.elements[el.getAttribute('data-live')];
          el.textContent = Number(f && f.value || 0).toLocaleString('en-US');
        });
        dlg.querySelectorAll('[data-step]').forEach(function (st) {
          st.hidden = (st.getAttribute('data-step') === 'confirm') !== toConfirm;
        });
        var first = dlg.querySelector('[data-step]:not([hidden]) button[data-step-back], [data-step]:not([hidden]) input');
        if (first) first.focus();
      });
    });

    /* Driver details: "Edit" opens the Edit form of the same driver (its button in the table row). */
    scope.querySelectorAll('[data-view-edit]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dlg = btn.closest('dialog');
        var id = dlg.querySelector('[name="driver_id"]').value;
        var edit = document.querySelector('[data-edit-driver="' + id + '"]');
        dlg.close();
        if (edit) edit.click();
      });
    });

    /* Photo fields: show the chosen picture straight away. */
    scope.querySelectorAll('[data-photo-input]').forEach(function (input) {
      var box = input.closest('.photo-pick');
      var img = box && box.querySelector('img');
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!img || !file) return;
        img.src = URL.createObjectURL(file);
        img.hidden = false;
        var name = box.querySelector('[data-photo-name]');
        if (name) name.textContent = file.name;
      });
      var dlg = input.closest('dialog');
      if (dlg && img && !img.hasAttribute('data-f-src')) {   // Add driver: start empty next time
        dlg.addEventListener('close', function () {
          img.removeAttribute('src');
          img.hidden = true;
          var name = box.querySelector('[data-photo-name]');
          if (name) name.textContent = '';
        });
      }
    });
  }

  /* ---------- Map picker (car wash location) ----------
   * [data-map-picker] inside a dialog: a Leaflet map (assets/vendor/leaflet, loaded the first time a picker
   * opens) with OpenStreetMap tiles. Three ways to set the pin: search a place, street + house number, or
   * click / drag on the map. Search uses OpenStreetMap's Nominatim, limited to Rwanda and to one request a
   * second (its usage rules). The pin fills the hidden lat / lng and the address field, unless the admin
   * typed their own address (then it is kept; clearing the field lets the pin fill it again). */
  var KIGALI = [-1.9441, 30.0619];
  var PIN_SVG = '<svg viewBox="0 0 32 42" width="32" height="42" aria-hidden="true"><path d="M16 1.5C8.3 1.5 2 7.6 2 15.2 2 25.4 16 40.5 16 40.5S30 25.4 30 15.2C30 7.6 23.7 1.5 16 1.5z" fill="#00bfe0" stroke="#fff" stroke-width="2"/><circle cx="16" cy="15" r="5.2" fill="#fff"/></svg>';
  var leafletReady = null;
  function loadLeaflet() {
    if (window.L) return Promise.resolve();
    if (!leafletReady) leafletReady = new Promise(function (ok, fail) {
      var css = document.createElement('link');
      css.rel = 'stylesheet';
      css.href = '../assets/vendor/leaflet/leaflet.css';
      document.head.appendChild(css);
      var js = document.createElement('script');
      js.src = '../assets/vendor/leaflet/leaflet.js';
      js.onload = ok;
      js.onerror = function () { leafletReady = null; fail(); };
      document.head.appendChild(js);
    });
    return leafletReady;
  }
  var geoNext = 0;
  function geo(path, params) {
    var wait = Math.max(0, geoNext - Date.now());
    geoNext = Date.now() + wait + 1100;
    var q = new URLSearchParams({ format: 'jsonv2', 'accept-language': 'en' });
    Object.keys(params).forEach(function (k) { q.set(k, params[k]); });
    return new Promise(function (r) { setTimeout(r, wait); })
      .then(function () { return fetch('https://nominatim.openstreetmap.org/' + path + '?' + q.toString()); })
      .then(function (res) { if (!res.ok) throw new Error(String(res.status)); return res.json(); });
  }

  function setupMapPickers(scope) {
    scope.querySelectorAll('[data-map-picker]').forEach(function (box) {
      if (box.hasAttribute('data-ready')) return;
      box.setAttribute('data-ready', '');
      var dlg = box.closest('dialog');
      var form = box.closest('form');
      var el = function (s) { return box.querySelector(s); };
      var lat = form.elements.lat, lng = form.elements.lng, address = form.elements.address;
      var status = el('[data-loc-status]'), results = el('[data-loc-results]');
      var map = null, pin = null;
      var autoAddress = '';   // what the pin last wrote into the address; anything else was typed by the admin
      var say = function (t) { status.textContent = t; };

      function place(la, ln, zoom, fill, house, note) {
        lat.value = la.toFixed(7);
        lng.value = ln.toFixed(7);
        if (!pin) {
          pin = L.marker([la, ln], { draggable: true, title: 'Car wash location',
            icon: L.divIcon({ className: 'locpick__pin', html: PIN_SVG, iconSize: [32, 42], iconAnchor: [16, 41] }) }).addTo(map);
          pin.on('dragend', function () { var p = pin.getLatLng(); place(p.lat, p.lng, null, true); });
        } else {
          pin.setLatLng([la, ln]);
        }
        map.setView([la, ln], zoom || map.getZoom());
        if (fill) fillAddress(la, ln, house, note);
      }

      function fillAddress(la, ln, house, note) {
        var tail = note ? ' ' + note : ' Drag the pin to adjust.';
        if (address.value.trim() !== '' && address.value !== autoAddress) {
          say('Pin set. Your address below is kept (clear it to fill it from the pin).' + tail);
          return;
        }
        say('Pin set. Looking up the address…');
        // Two lookups: the street (zoom 18), then the neighbourhood (zoom 15). OpenStreetMap doesn't put Kigali's
        // sectors (Kimihurura, Remera…) in a point's address, but the nearest named neighbourhood is.
        var street;
        geo('reverse', { lat: la, lon: ln, zoom: 18, addressdetails: 1 }).then(function (r) {
          street = r;
          return geo('reverse', { lat: la, lon: ln, zoom: 15 }).catch(function () { return {}; });
        }).then(function (hood) {
          var a = street.address || {};
          var named = ['neighbourhood', 'suburb', 'quarter', 'village', 'hamlet'].indexOf(hood.addresstype) !== -1 ? hood.name : '';
          var area = named || a.neighbourhood || a.quarter || a.suburb || a.city_district || a.village || '';
          var no = house || a.house_number || '';
          var road = a.road ? a.road + (no ? ' No. ' + no : '') : '';
          var city = a.city || a.town || a.county || '';
          var parts = [area, road, city].filter(function (x, i, all) { return x && all.indexOf(x) === i; });
          if (!parts.length) { say('Pin set. No address known here: type it below.' + tail); return; }
          address.value = autoAddress = parts.join(', ').slice(0, 255);
          say('Pin set: ' + address.value + '.' + tail);
        }).catch(function () { say('Pin set. The address lookup failed: type it below.' + tail); });
      }

      function search() {
        var q = el('[data-loc-q]').value.trim();
        if (!q || !map) return;
        say('Searching…');
        geo('search', { q: q, countrycodes: 'rw', limit: 5 }).then(function (list) {
          results.innerHTML = '';
          results.hidden = !list.length;
          if (!list.length) { say('Nothing found for "' + q + '". Try another name, or click the map.'); return; }
          list.forEach(function (r) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = r.display_name;
            b.addEventListener('click', function () { results.hidden = true; place(+r.lat, +r.lon, 17, true); });
            var li = document.createElement('li');
            li.appendChild(b);
            results.appendChild(li);
          });
          say(list.length + (list.length > 1 ? ' places' : ' place') + ' found. Pick one.');
        }).catch(function () { say('Search failed. Check the internet connection, or click the map.'); });
      }

      function findStreet() {
        var street = el('[data-loc-street]').value.trim(), house = el('[data-loc-house]').value.trim();
        if (!map) return;
        if (!street) { say('Type the street first, e.g. KG 9 Ave.'); return; }
        say('Looking for ' + street + (house ? ' No. ' + house : '') + '…');
        var lookup = function (s) { return geo('search', { street: s, city: 'Kigali', countrycodes: 'rw', limit: 1 }); };
        lookup((house ? house + ' ' : '') + street).then(function (r) {
          if (r.length || !house) return { list: r, exact: true };
          return lookup(street).then(function (r2) { return { list: r2, exact: false }; });   // house not mapped: try the street
        }).then(function (x) {
          if (!x.list.length) { say(street + ' was not found on the map. Search the area instead, or click the map.'); return; }
          place(+x.list[0].lat, +x.list[0].lon, x.exact && house ? 18 : 17, true, house,
            house && !x.exact ? 'House No. ' + house + ' is not on the map, so the pin is on the street: drag it to the right building.' : '');
        }).catch(function () { say('Search failed. Check the internet connection, or click the map.'); });
      }

      var enter = function (fn) { return function (e) { if (e.key === 'Enter') { e.preventDefault(); fn(); } }; };
      el('[data-loc-q]').addEventListener('keydown', enter(search));
      el('[data-loc-street]').addEventListener('keydown', enter(findStreet));
      el('[data-loc-house]').addEventListener('keydown', enter(findStreet));
      el('[data-loc-search]').addEventListener('click', search);
      el('[data-loc-find]').addEventListener('click', findStreet);

      dlg.addEventListener('ek:open', function () {
        autoAddress = '';
        results.hidden = true;
        say('Loading the map…');
        loadLeaflet().then(function () {
          if (!map) {
            map = L.map(el('[data-loc-map]'), { scrollWheelZoom: false }).setView(KIGALI, 13);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
            map.on('click', function (e) { place(e.latlng.lat, e.latlng.lng, null, true); });
          }
          map.invalidateSize();
          if (lat.value && lng.value) {
            place(+lat.value, +lng.value, 17, false);
            say('Saved location. Drag the pin, search, or click the map to change it.');
          } else {
            if (pin) { pin.remove(); pin = null; }
            map.setView(KIGALI, 13);
            say('Search, type the street, or click the map to place the pin.');
          }
        }).catch(function () { say('The map could not load (no internet?). Type the address below.'); });
      });
    });
  }

  /* ---------- Notifications: the bell opens a list; the header is swapped, so use delegation.
     A notification is read once it is opened or after Mark all as read: it then leaves the list for good
     (read ids kept in localStorage until the API stores them). The bell shows how many are left. ---------- */
  var NT_KEY = 'ek-admin-read';
  function ntRead() { try { return JSON.parse(localStorage.getItem(NT_KEY) || '[]'); } catch (e) { return []; } }
  function ntMark(ids) {
    var all = ntRead();
    ids.forEach(function (id) { if (all.indexOf(id) < 0) all.push(id); });
    try { localStorage.setItem(NT_KEY, JSON.stringify(all)); } catch (e) {}
  }
  function ntRefresh() {
    var box = document.querySelector('[data-nt]');
    if (!box) return;
    var read = ntRead();
    box.querySelectorAll('[data-nt-id]').forEach(function (li) {
      if (read.indexOf(li.getAttribute('data-nt-id')) >= 0) li.remove();
    });
    var n = box.querySelectorAll('[data-nt-id]').length;
    var badge = box.querySelector('[data-nt-badge]');
    badge.textContent = n > 9 ? '9+' : String(n);
    badge.hidden = !n;
    var count = box.querySelector('[data-nt-count]');
    count.textContent = n + ' new';
    count.hidden = !n;
    box.querySelector('[data-nt-read]').hidden = !n;
    box.querySelector('[data-nt-list]').hidden = !n;
    box.querySelector('[data-nt-empty]').hidden = !!n;
    box.querySelector('[data-nt-btn]').setAttribute('aria-label', 'Notifications (' + n + ' new)');
  }
  function ntClose() {
    var open = document.querySelector('[data-nt-panel]:not([hidden])');
    if (!open) return null;
    open.hidden = true;
    var b = open.parentNode.querySelector('[data-nt-btn]');
    b.setAttribute('aria-expanded', 'false');
    return b;
  }
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t.closest) return;
    var btn = t.closest('[data-nt-btn]');
    if (btn) {
      var panel = btn.parentNode.querySelector('[data-nt-panel]');
      panel.hidden = !panel.hidden;
      btn.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
      return;
    }
    if (t.closest('[data-nt-read]')) {
      var ids = [];
      document.querySelectorAll('[data-nt] [data-nt-id]').forEach(function (li) { ids.push(li.getAttribute('data-nt-id')); });
      ntMark(ids);
      ntRefresh();
      return;
    }
    var item = t.closest('[data-nt-id]');
    if (item) { ntMark([item.getAttribute('data-nt-id')]); ntClose(); return; }   // the link itself navigates
    if (!t.closest('[data-nt-panel]')) ntClose();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var b = ntClose();
    if (b) b.focus();
  });

  /* Reply by email: a small menu (Gmail, Outlook, mail app, copy address). */
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t.closest) return;
    var btn = t.closest('[data-mailpick-btn]');
    document.querySelectorAll('[data-mailpick] [role="menu"]:not([hidden])').forEach(function (m) {
      if (!btn || m.parentNode !== btn.parentNode) { m.hidden = true; m.parentNode.querySelector('[data-mailpick-btn]').setAttribute('aria-expanded', 'false'); }
    });
    if (btn) {
      var menu = btn.parentNode.querySelector('[role="menu"]');
      menu.hidden = !menu.hidden;
      btn.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
      return;
    }
    var copy = t.closest('[data-copy]');
    if (copy) {
      var text = copy.getAttribute('data-copy');
      (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(
        function () { toast('Email address copied: ' + text); },
        function () { toast(text); });
    }
  });

  /* Jump to the row a link points at (#driver-14) and flash it. */
  function focusHash() {
    if (!location.hash) return;
    var el = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (!el) return;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    el.classList.remove('is-focus');
    void el.offsetWidth;
    el.classList.add('is-focus');
    setTimeout(function () { el.classList.remove('is-focus'); }, 2600);
  }

  /* ---------- Toast: a short confirmation at the bottom right. ---------- */
  var toastBox;
  var toastTimer;
  function toast(text) {
    if (!toastBox) {
      toastBox = document.createElement('div');
      toastBox.className = 'adm-toast';
      toastBox.setAttribute('role', 'status');
      toastBox.setAttribute('aria-live', 'polite');
      document.body.appendChild(toastBox);
    }
    toastBox.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span></span>';
    toastBox.querySelector('span').textContent = text;
    toastBox.classList.remove('is-on');
    void toastBox.offsetWidth;
    toastBox.classList.add('is-on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastBox.classList.remove('is-on'); }, 3200);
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

  var ICON_EXPORT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19.5h14"/></svg>';

  /* Export: the table's visible rows → a CSV download, or a clean printable page (Save as PDF).
     Columns without a heading (the eye / action column) and checkboxes are left out. */
  function exportTable(table, kind) {
    var title = (document.querySelector('.pg-head__title') || {}).textContent || 'Export';
    if (!table.tBodies) {   // a card list: columns from data-cols, one row per visible card from data-row
      var parse = function (v) { try { return JSON.parse(v); } catch (e) { return []; } };
      var cards = Array.prototype.filter.call(table.querySelectorAll('[data-filter-item]'), function (el) { return !el.hidden; });
      return writeExport(title, parse(table.getAttribute('data-cols')), cards.map(function (el) { return parse(el.getAttribute('data-row')).map(String); }), kind);
    }
    var heads = Array.prototype.map.call(table.tHead.rows[0].cells, function (th) { return th.textContent.trim(); });
    var keep = heads.map(function (h, i) { return h !== '' && h !== 'Open' && h !== 'Actions' && !table.tHead.rows[0].cells[i].querySelector('input'); });
    var cellText = function (td) {
      var c = td.cloneNode(true);
      c.querySelectorAll('.sr-only, svg, .adm-avatar').forEach(function (x) { x.remove(); });
      c.querySelectorAll('small').forEach(function (x) { x.insertAdjacentText('beforebegin', ' · '); });
      return c.textContent.replace(/\s+/g, ' ').replace(/^ · | · $/g, '').trim();
    };
    var rows = Array.prototype.filter.call(table.tBodies[0].rows, function (tr) { return !tr.hidden; }).map(function (tr) {
      return Array.prototype.map.call(tr.cells, cellText).filter(function (v, i) { return keep[i]; });
    });
    var cols = heads.filter(function (h, i) { return keep[i]; });
    writeExport(title, cols, rows, kind);
  }

  function writeExport(title, cols, rows, kind) {
    var file = 'e-kinamba-' + title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '-' + TODAY;

    if (kind === 'csv') {
      var q = function (v) { return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
      var csv = [cols].concat(rows).map(function (r) { return r.map(q).join(','); }).join('\r\n');
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
      a.download = file + '.csv';
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
      return;
    }

    var esc = function (v) { return String(v).replace(/[&<>"]/g, function (ch) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]; }); };
    var html = '<!doctype html><html><head><meta charset="utf-8"><title>' + esc(file) + '</title><style>' +
      '@page{size:A4 landscape;margin:14mm}body{font:12px/1.45 Inter,Segoe UI,Arial,sans-serif;color:#00262e}' +
      'h1{margin:0;font-size:20px}p{margin:4px 0 14px;color:#4b6a72}table{width:100%;border-collapse:collapse}' +
      'th{padding:7px 8px;border-bottom:2px solid #00bfe0;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#4b6a72}' +
      'td{padding:7px 8px;border-bottom:1px solid #d6ecf2;vertical-align:top}</style></head><body>' +
      '<h1>E-KINAMBA · ' + esc(title) + '</h1><p>' + rows.length + ' row' + (rows.length === 1 ? '' : 's') + ' · exported ' + esc(fmt(TODAY, true)) + '</p>' +
      '<table><thead><tr>' + cols.map(function (c) { return '<th>' + esc(c) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      rows.map(function (r) { return '<tr>' + r.map(function (v) { return '<td>' + esc(v) + '</td>'; }).join('') + '</tr>'; }).join('') +
      '</tbody></table></body></html>';
    var frame = document.createElement('iframe');
    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    document.body.appendChild(frame);
    frame.contentDocument.open(); frame.contentDocument.write(html); frame.contentDocument.close();
    setTimeout(function () {
      frame.contentWindow.focus();
      frame.contentWindow.print();   // the browser's print window: choose "Save as PDF"
      setTimeout(function () { frame.remove(); }, 1000);
    }, 200);
  }

  function menu(label, icon, options, onPick, isAction) {   // isAction: a list of commands (no ticked choice)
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
      li.setAttribute('aria-selected', String(!isAction && i === 0));
      li.innerHTML = '<span></span>' + (o.count != null ? '<em class="ft__count"></em>' : '') + CHECK;
      li.querySelector('span').textContent = o.label;
      if (o.count != null) li.querySelector('.ft__count').textContent = o.count;
      li.addEventListener('click', function (e) {
        e.preventDefault(); e.stopPropagation();
        if (!isAction) {
          panel.querySelectorAll('.dd__opt').forEach(function (x) { x.setAttribute('aria-selected', String(x === li)); });
          btn.querySelector('.ft__dot').hidden = i === 0;   // a dot shows a non-default choice is active
          btn.classList.toggle('is-on', i !== 0);
        }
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
      var cur = panel.querySelector('[aria-selected="true"]') || panel.querySelector('.dd__opt');
      if (cur) cur.focus();
    });
    wrap.appendChild(btn);
    wrap.appendChild(panel);
    return wrap;
  }

  /* ---------- Pagination: 10 rows per page, after filter, search and sort ----------
     Rows the filter hides keep `hidden`; rows on other pages get .is-paged-out instead, so
     Export still takes every row that matches, not only the page on screen. */
  var PER_PAGE = 10;
  function makePager(list) {
    var nav = document.createElement('nav');
    nav.className = 'pager';
    nav.setAttribute('aria-label', 'Pages');
    nav.hidden = true;
    (list.closest('.table-wrap') || list).insertAdjacentElement('afterend', nav);
    var page = 1;

    function rows() {
      return Array.prototype.filter.call(list.querySelectorAll('tbody tr, [data-filter-item]'), function (r) { return !r.hidden; });
    }
    function button(label, to, opts) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'pager__btn' + (opts.current ? ' is-current' : '');
      b.innerHTML = label;
      if (opts.aria) b.setAttribute('aria-label', opts.aria);
      if (opts.current) b.setAttribute('aria-current', 'page');
      if (opts.disabled) b.disabled = true;
      else b.addEventListener('click', function () { go(to, true); });
      return b;
    }
    function go(p, fromClick) {
      list.querySelectorAll('.is-paged-out').forEach(function (r) { r.classList.remove('is-paged-out'); });
      var all = rows();
      var pages = Math.max(1, Math.ceil(all.length / PER_PAGE));
      page = Math.min(Math.max(1, p), pages);
      all.forEach(function (r, i) {
        if (i < (page - 1) * PER_PAGE || i >= page * PER_PAGE) r.classList.add('is-paged-out');
      });

      nav.innerHTML = '';
      nav.hidden = all.length <= PER_PAGE;
      if (nav.hidden) return;
      var from = (page - 1) * PER_PAGE + 1, to = Math.min(page * PER_PAGE, all.length);
      var info = document.createElement('p');
      info.className = 'pager__info';
      info.textContent = from + '–' + to + ' of ' + all.length;
      var btns = document.createElement('div');
      btns.className = 'pager__btns';
      btns.appendChild(button('&lsaquo;', page - 1, { aria: 'Previous page', disabled: page === 1 }));
      // First, last, and the pages around the current one; "…" for the gaps.
      var last = 0;
      for (var n = 1; n <= pages; n++) {
        if (n === 1 || n === pages || Math.abs(n - page) <= 1) {
          if (n - last > 1) {
            var gap = document.createElement('span');
            gap.className = 'pager__gap';
            gap.textContent = '…';
            btns.appendChild(gap);
          }
          btns.appendChild(button(String(n), n, { aria: 'Page ' + n, current: n === page }));
          last = n;
        }
      }
      btns.appendChild(button('&rsaquo;', page + 1, { aria: 'Next page', disabled: page === pages }));
      nav.appendChild(info);
      nav.appendChild(btns);

      // After a click, bring the top of the list back into view if it scrolled away.
      if (fromClick) {
        var top = (list.closest('.tcard') || list).getBoundingClientRect().top;
        if (top < 0) (list.closest('.tcard') || list).scrollIntoView({ block: 'start', behavior: reduceMotion() ? 'auto' : 'smooth' });
      }
    }
    return { go: go };
  }
  function reduceMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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
        list.dispatchEvent(new CustomEvent('ek:sorted'));   // the pager goes back to page 1
      }));
    }

    // Tables, and card lists that carry data-cols / data-row: Export the rows on screen as CSV or PDF
    if (list.tBodies || list.hasAttribute('data-cols')) {
      tools.appendChild(menu('Export', ICON_EXPORT, [
        { label: 'Export as CSV', value: 'csv' },
        { label: 'Export as PDF', value: 'pdf' }
      ], function (kind) { exportTable(list, kind); }, true));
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

  /* A filled-in dialog (data-fill-dialog → ek:open) or a reset form changes field values without an event:
     show the new value on the custom date / select button too. */
  function resync(field, sync) {
    var dlg = field.closest('dialog');
    if (dlg) dlg.addEventListener('ek:open', sync);
    if (field.form) field.form.addEventListener('reset', function () { setTimeout(sync, 0); });
  }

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
      resync(inp, sync);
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
      resync(sel, sync);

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

  /* ---------- Reviews: Make public (design only until the backend can publish reviews) ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-public-toggle]');
    if (!btn) return;
    var on = btn.getAttribute('aria-pressed') !== 'true';
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    btn.querySelector('span').textContent = on ? 'Public on home' : 'Make public';
    btn.setAttribute('data-tip', on ? 'Click to hide it from the home page' : 'Show this review on the home page');
    toast(on ? 'This review now shows on the home page.' : 'This review is hidden from the home page.');
  });
  initPage(main);
  ntRefresh();
  focusHash();
})();
