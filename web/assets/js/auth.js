/* E-KINAMBA — sign-in / sign-up / forgot-password pages. Plain JavaScript, no libraries.
 *
 * 1. Show / hide password.
 * 2. Login ↔ Create account links: the form fades out, the next page fades in.
 * 3. Sign in / sign up: checks the fields with the same rules as the API, sends them as JSON,
 *    shows the API's field errors under each field, and on success stores the token.
 *      sign in  → POST {API}/auth/login     { identifier, password }
 *      sign up  → POST {API}/auth/register  { full_name, phone, email?, password }
 * 4. Forgot password: request → code → new password → done (see initReset).
 */
(function () {
  'use strict';

  var root = document.querySelector('[data-auth]');
  if (!root) return;

  var mode = root.getAttribute('data-auth');          // 'signin' | 'signup' | 'forgot'
  var api = (root.getAttribute('data-api') || '').replace(/\/+$/, '');
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ------------------------------------------------------------------
     1. Show / hide password
     ------------------------------------------------------------------ */
  root.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(show));
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  /* ------------------------------------------------------------------
     2. Login ↔ Create account links: the form fades out, then the page
        changes, and the new page's form fades in.
     ------------------------------------------------------------------ */
  var KEY = 'ekinamba-auth-from';
  try {
    if (sessionStorage.getItem(KEY) && !reduceMotion) root.classList.add('is-entering');
    sessionStorage.removeItem(KEY);
  } catch (e) { /* storage blocked */ }
  root.querySelectorAll('[data-switch-to]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      if (reduceMotion || link.getAttribute('data-switch-to') === mode) return;
      e.preventDefault();
      try { sessionStorage.setItem(KEY, mode); } catch (err) { /* storage blocked */ }
      root.classList.add('is-leaving');
      setTimeout(function () { window.location.href = link.href; }, 300);
    });
  });

  if (mode === 'forgot') { initReset(); return; }

  /* ------------------------------------------------------------------
     3. Sign in / sign up
     ------------------------------------------------------------------ */
  var form = root.querySelector('[data-auth-form]');
  var message = root.querySelector('[data-auth-message]');
  var submitLabel = root.querySelector('[data-submit-label]');
  var submitButton = form.querySelector('[type="submit"]');
  var defaultLabel = submitLabel.textContent;

  function field(name) { return form.elements[name]; }

  function setError(name, text) {
    var el = form.querySelector('[data-error-for="' + name + '"]');
    var input = field(name);
    if (el) el.textContent = text || '';
    if (input) {
      input.classList.toggle('has-error', !!text);
      if (text) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }
  }

  function setMessage(text) {
    message.textContent = text || '';
    message.hidden = !text;
  }

  // Clear a field's error as soon as it is edited
  Array.prototype.forEach.call(form.elements, function (input) {
    if (!input.name) return;
    input.addEventListener('input', function () { setError(input.name, ''); setMessage(''); });
  });

  /* Same rules as backend/src/Controllers/AuthController.php */
  function validate(data) {
    var errors = {};
    if (mode === 'signup') {
      if (!data.full_name) errors.full_name = 'Full name is required.';
      if (!data.phone) errors.phone = 'Phone is required.';
      if (data.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) errors.email = 'Email is invalid.';
      if (data.password.length < 6) errors.password = 'Password must be at least 6 characters.';
    } else {
      if (!data.identifier) errors.identifier = 'Enter your phone number or email.';
      if (!data.password) errors.password = 'Enter your password.';
    }
    return errors;
  }

  function collect() {
    var data = { password: field('password').value };
    if (mode === 'signup') {
      data.full_name = field('full_name').value.trim();
      data.phone = field('phone').value.trim();
      data.email = field('email').value.trim();
    } else {
      data.identifier = field('identifier').value.trim();
    }
    return data;
  }

  function showDone(user) {
    var first = user && user.full_name ? user.full_name.split(' ')[0] : '';
    root.querySelector('[data-done-title]').textContent =
      (mode === 'signup' ? 'Welcome' : 'Welcome back') + (first ? ', ' + first : '') + '!';
    (root.querySelector('[data-auth-form-wrap]') || form).hidden = true;
    root.querySelector('[data-auth-done]').hidden = false;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    setMessage('');
    var data = collect();
    var errors = validate(data);
    ['full_name', 'phone', 'email', 'identifier', 'password'].forEach(function (k) { setError(k, errors[k]); });
    var keys = Object.keys(errors);
    if (keys.length) { field(keys[0]).focus(); return; }

    // DESIGN MODE (no API yet): the admin account (admin@ekinamba.rw in the seed) opens the admin
    // dashboard; anyone else is a customer and is sent to get the E-KINAMBA app (the customer app is
    // the Flutter app in mobile/customer_app). Remove this block when sign in is connected to
    // POST /auth/login and the user's role decides where to go.
    if (mode === 'signin') {
      submitButton.disabled = true;
      submitLabel.textContent = 'Logging in…';
      var who = data.identifier.toLowerCase().replace(/\s/g, '');
      window.location.href = who.indexOf('admin') === 0 ? 'admin/' : 'get-the-app.php';
      return;
    }

    if (mode === 'signup' && !data.email) delete data.email;
    data.device_name = 'web';

    submitButton.disabled = true;
    submitLabel.textContent = mode === 'signup' ? 'Creating account…' : 'Logging in…';

    fetch(api + (mode === 'signup' ? '/auth/register' : '/auth/login'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data)
    })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (body) { return { status: res.status, body: body }; });
      })
      .then(function (r) {
        var body = r.body || {};
        if (r.status >= 200 && r.status < 300) {
          var payload = body.data || body;
          try {
            if (payload.token) localStorage.setItem('ekinamba_token', payload.token);
          } catch (err) { /* storage blocked: the account still works, just not remembered */ }
          showDone(payload.user);
          return;
        }
        // Field errors from the API (422), otherwise one message
        var apiErrors = body.errors || (body.data && body.data.errors) || {};
        Object.keys(apiErrors).forEach(function (k) {
          setError(k, Array.isArray(apiErrors[k]) ? apiErrors[k][0] : apiErrors[k]);
        });
        if (!Object.keys(apiErrors).length) {
          if (r.status === 401) setMessage('That phone/email and password don’t match. Please try again.');
          else setMessage(body.message || 'Something went wrong. Please try again.');
        }
      })
      .catch(function () {
        setMessage('We couldn’t reach E-KINAMBA right now. Check your connection and try again.');
      })
      .then(function () {
        submitButton.disabled = false;
        submitLabel.textContent = defaultLabel;
      });
  });

  /* ------------------------------------------------------------------
     4. Forgot password: request → code → new password → done.
        The API has no reset endpoints yet (data-reset-enabled="0"): the
        first step then says "call us" instead of pretending to send a code.
        With ?preview=1 (or once enabled) the steps can be walked through.
        TODO when the backend adds them: send the requests where the steps
        change below (request a code, check the code, save the password).
     ------------------------------------------------------------------ */
  /* Phones: labels are hidden (icons + placeholders instead), so swap in the short placeholders. */
  (function () {
    var mq = window.matchMedia('(max-width: 599px)');
    var fields = root.querySelectorAll('[data-ph-phone]');
    fields.forEach(function (f) { f.setAttribute('data-ph-wide', f.getAttribute('placeholder') || ''); });
    // Back: phones return to the welcome screen, wide screens to the home page
    var links = document.querySelectorAll('[data-href-phone]');
    links.forEach(function (a) { a.setAttribute('data-href-wide', a.getAttribute('href')); });
    function apply() {
      fields.forEach(function (f) { f.setAttribute('placeholder', f.getAttribute(mq.matches ? 'data-ph-phone' : 'data-ph-wide')); });
      links.forEach(function (a) { a.setAttribute('href', a.getAttribute(mq.matches ? 'data-href-phone' : 'data-href-wide')); });
    }
    apply();
    if (mq.addEventListener) mq.addEventListener('change', apply); else mq.addListener(apply);
  })();

  function initReset() {
    var enabled = root.getAttribute('data-reset-enabled') === '1';
    var current = 'request';
    var notice = root.querySelector('[data-reset-notice]');

    function err(form, name, text) {
      var el = form.querySelector('[data-error-for="' + name + '"]');
      if (el) el.textContent = text || '';
      var input = form.elements[name];
      if (input && input.classList) input.classList.toggle('has-error', !!text);
    }

    function goTo(name, back) {
      var from = root.querySelector('[data-step="' + current + '"]');
      var to = root.querySelector('[data-step="' + name + '"]');
      from.hidden = true;
      from.classList.remove('is-current', 'from-left', 'from-right');
      to.hidden = false;
      to.classList.remove('from-left', 'from-right');
      if (!reduceMotion) { void to.offsetWidth; to.classList.add(back ? 'from-left' : 'from-right'); }
      to.classList.add('is-current');
      current = name;
      var first = to.querySelector('input');
      if (first) first.focus({ preventScroll: true });
      if (name === 'code') startTimer();
    }

    root.querySelectorAll('[data-go]').forEach(function (b) {
      b.addEventListener('click', function () { goTo(b.getAttribute('data-go'), true); });
    });

    // 1 · phone or email
    var reqForm = root.querySelector('[data-reset-form="request"]');
    reqForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var identifier = reqForm.elements.identifier.value.trim();
      err(reqForm, 'identifier', identifier ? '' : 'Enter your phone number or email.');
      if (!identifier) return;
      if (!enabled) { notice.hidden = false; return; }
      root.querySelector('[data-reset-to]').textContent = identifier;
      goTo('code');
    });
    reqForm.elements.identifier.addEventListener('input', function () {
      err(reqForm, 'identifier', '');
      notice.hidden = true;
    });

    // 2 · code boxes: digits only, auto-advance, backspace goes back, paste fills all
    var boxes = Array.prototype.slice.call(root.querySelectorAll('.otp__box'));
    var codeForm = root.querySelector('[data-reset-form="code"]');
    function setBox(b, v) { b.value = v; b.classList.toggle('is-filled', !!v); }
    boxes.forEach(function (box, i) {
      box.addEventListener('input', function () {
        setBox(box, box.value.replace(/\D/g, '').slice(-1));
        err(codeForm, 'code', '');
        if (box.value && boxes[i + 1]) boxes[i + 1].focus();
      });
      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !box.value && boxes[i - 1]) { e.preventDefault(); setBox(boxes[i - 1], ''); boxes[i - 1].focus(); }
        if (e.key === 'ArrowLeft' && boxes[i - 1]) boxes[i - 1].focus();
        if (e.key === 'ArrowRight' && boxes[i + 1]) boxes[i + 1].focus();
      });
      box.addEventListener('paste', function (e) {
        var text = (e.clipboardData || window.clipboardData).getData('text') || '';
        var digits = text.replace(/\D/g, '').slice(0, 6);
        if (!digits) return;
        e.preventDefault();
        boxes.forEach(function (b, j) { setBox(b, digits[j] || ''); });
        (boxes[digits.length] || boxes[5]).focus();
      });
    });
    codeForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var code = boxes.map(function (b) { return b.value; }).join('');
      if (code.length < 6) { err(codeForm, 'code', 'Enter all 6 digits.'); return; }
      goTo('password');
    });

    // Resend countdown (30 s)
    var timer = null;
    var resend = root.querySelector('[data-resend]');
    function startTimer() {
      var left = 30;
      clearInterval(timer);
      resend.disabled = true;
      resend.innerHTML = 'Resend in <span>0:30</span>';
      timer = setInterval(function () {
        left -= 1;
        if (left <= 0) { clearInterval(timer); resend.disabled = false; resend.textContent = 'Resend code'; return; }
        resend.querySelector('span').textContent = '0:' + (left < 10 ? '0' : '') + left;
      }, 1000);
    }
    resend.addEventListener('click', function () {
      boxes.forEach(function (b) { setBox(b, ''); });
      boxes[0].focus();
      startTimer();
    });

    // 3 · new password
    var passForm = root.querySelector('[data-reset-form="password"]');
    passForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var p1 = passForm.elements.password.value;
      var p2 = passForm.elements.confirm.value;
      err(passForm, 'password', p1.length < 6 ? 'Password must be at least 6 characters.' : '');
      err(passForm, 'confirm', p1.length >= 6 && p1 !== p2 ? 'The passwords don’t match.' : '');
      if (p1.length < 6 || p1 !== p2) return;
      goTo('done');
    });
    // Live checklist: ticks turn cyan as each rule is met
    var ruleLen = root.querySelector('[data-rule="len"]');
    var ruleMatch = root.querySelector('[data-rule="match"]');
    function checkRules() {
      var p1 = passForm.elements.password.value;
      var p2 = passForm.elements.confirm.value;
      ruleLen.classList.toggle('is-ok', p1.length >= 6);
      ruleMatch.classList.toggle('is-ok', p1.length > 0 && p1 === p2);
    }
    ['password', 'confirm'].forEach(function (n) {
      passForm.elements[n].addEventListener('input', function () { err(passForm, n, ''); checkRules(); });
    });
  }
})();
