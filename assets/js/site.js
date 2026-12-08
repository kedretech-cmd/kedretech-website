/* KEDRE TECH — site behaviour. No dependencies except Bootstrap's bundle. */
(function () {
  'use strict';

  var base = (document.querySelector('meta[name="base-path"]') || {}).content || '';
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  /* ---------- Images that fail to load directly are retried through PHP (/media) ---------- */
  function retryImage(img) {
    if (img.dataset.ktRetried) return;
    var src = img.getAttribute('src') || '';
    var m = src.match(/^(?:https?:\/\/[^\/]+)?(?:[^?#]*?)\/((?:uploads|assets\/img)\/[^?#]+)/);
    if (!m) return;
    img.dataset.ktRetried = '1';
    img.src = base + '/media?f=' + encodeURIComponent(m[1]);
  }
  document.addEventListener('error', function (ev) {
    if (ev.target && ev.target.tagName === 'IMG') retryImage(ev.target);
  }, true);
  // Images that already failed before this script ran
  $$('img').forEach(function (img) { if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) retryImage(img); });

  /* ---------- Motion (opt-in: nothing moves for visitors who prefer reduced motion) ---------- */
  var motionOK = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;
  var nativeReveal = window.CSS && CSS.supports && CSS.supports('(animation-timeline: view()) and (animation-range: entry)');

  // Scroll reveal fallback for browsers without scroll-driven animations
  var reveals = $$('.kt-reveal');
  if (motionOK && !nativeReveal && reveals.length && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('kt-io');
    var revealIO = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); revealIO.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (r) { revealIO.observe(r); });
  }

  // Animated counters: the real number is already in the HTML; we only count up to it when it scrolls into view
  var counters = $$('.kt-count[data-count]');
  if (motionOK && counters.length && 'IntersectionObserver' in window) {
    // Start from 0 (the real value stays in the HTML and in aria-label for screen readers and search engines)
    counters.forEach(function (c) { c.dataset.final = c.textContent; c.setAttribute('aria-label', c.textContent); c.textContent = '0' + (c.dataset.suffix || ''); });
    var countIO = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        countIO.unobserve(en.target);
        var el = en.target, final = el.dataset.final, target = parseInt(el.dataset.count, 10), suffix = el.dataset.suffix || '';
        var start = null, dur = 1100;
        var step = function (ts) {
          if (start === null) start = ts;
          var t = Math.min(1, (ts - start) / dur), eased = 1 - Math.pow(1 - t, 3);
          el.textContent = Math.round(target * eased) + suffix;
          if (t < 1) requestAnimationFrame(step); else { el.textContent = final; el.removeAttribute('aria-label'); }
        };
        requestAnimationFrame(step);
      });
    }, { threshold: 0.4 });
    counters.forEach(function (c) { countIO.observe(c); });
  }

  // Pause / play the looping hero animation (WCAG 2.2.2)
  var motionBtn = $('[data-motion-toggle]');
  if (motionBtn) {
    motionBtn.addEventListener('click', function () {
      var paused = document.documentElement.classList.toggle('kt-motion-paused');
      motionBtn.querySelector('span').textContent = paused ? 'Play animation' : 'Pause animation';
      motionBtn.setAttribute('aria-label', paused ? 'Play the animation' : 'Pause the animation');
      motionBtn.querySelector('i').className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
    });
  }

  /* ---------- Header shadow on scroll ---------- */
  var header = $('[data-kt-header]');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Flash messages: success toasts fade out by themselves ---------- */
  $$('[data-autohide]').forEach(function (a) {
    var ms = parseInt(a.getAttribute('data-autohide'), 10);
    if (ms > 0) setTimeout(function () { a.classList.add('fade'); a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 300); }, ms);
  });

  /* ---------- Forms: show every error after a submit attempt, prevent double submit ---------- */
  $$('form[data-validate]').forEach(function (form) {
    form.setAttribute('novalidate', '');
    form.addEventListener('submit', function (ev) {
      $$('[data-error]', form).forEach(syncAria);
      if (!form.checkValidity()) {
        ev.preventDefault();
        form.classList.add('was-submitted');
        $$('[data-error]', form).forEach(syncAria);
        var first = $(':invalid', form);
        if (first) { first.focus({ preventScroll: false }); first.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
        return;
      }
      var btn = $('[type=submit]', form);
      if (btn && !btn.disabled) {
        btn.disabled = true;
        btn.dataset.label = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + (btn.getAttribute('data-busy') || 'Sending…');
        setTimeout(function () { btn.disabled = false; btn.innerHTML = btn.dataset.label; }, 15000);
      }
    });
    $$('input, select, textarea', form).forEach(function (f) {
      f.addEventListener('blur', function () { syncAria(f); });
      f.addEventListener('input', function () { if (f.getAttribute('aria-invalid') === 'true') syncAria(f); });
    });
  });
  // List the error text in aria-describedby only while the field is invalid
  function syncAria(f) {
    if (!f || !f.dataset || !f.dataset.error) return;
    var touched = f.closest('form.was-submitted') || f.matches(':user-invalid, :user-valid');
    var invalid = touched && !f.validity.valid;
    f.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    var ids = (f.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (id) { return id && id !== f.dataset.error; });
    if (invalid) ids.push(f.dataset.error);
    if (ids.length) f.setAttribute('aria-describedby', ids.join(' ')); else f.removeAttribute('aria-describedby');
  }

  /* ---------- Confirm dangerous actions ---------- */
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) ev.preventDefault();
  }, true);

  /* ---------- File pickers: show chosen files, drag-and-drop highlight ---------- */
  $$('[data-file-drop]').forEach(function (drop) {
    var input = $('input[type=file]', drop);
    var list = $('.kt-file-list', drop.parentNode) || drop.appendChild(el('ul', 'kt-file-list'));
    var max = parseInt(input.getAttribute('data-max-mb') || '10', 10) * 1048576;
    var render = function () {
      list.innerHTML = '';
      Array.prototype.forEach.call(input.files, function (f) {
        var li = el('li');
        li.appendChild(el('span', 'text-truncate', f.name));
        var size = el('span', f.size > max ? 'text-danger fw-semibold' : 'text-secondary', f.size > max ? 'Too large' : (f.size / 1048576).toFixed(1) + ' MB');
        li.appendChild(size);
        list.appendChild(li);
      });
    };
    input.addEventListener('change', render);
    ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.remove('is-over'); }); });
  });

  /* ---------- Copy to clipboard ---------- */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var target = document.getElementById(b.getAttribute('data-copy'));
      var text = target ? (target.value || target.textContent) : '';
      var done = function () { var o = b.innerHTML; b.innerHTML = '<i class="bi bi-check2" aria-hidden="true"></i> Copied'; setTimeout(function () { b.innerHTML = o; }, 1800); };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () { target.select && target.select(); });
      else if (target && target.select) { target.select(); document.execCommand('copy'); done(); }
    });
  });

  /* ---------- Portfolio gallery thumbnails ---------- */
  $$('[data-gallery]').forEach(function (g) {
    var main = $('[data-gallery-main]', g);
    $$('[data-gallery-thumb]', g).forEach(function (t) {
      t.addEventListener('click', function () {
        main.src = t.getAttribute('data-src');
        main.alt = t.getAttribute('data-alt') || '';
        $$('[data-gallery-thumb]', g).forEach(function (x) { x.setAttribute('aria-current', x === t ? 'true' : 'false'); });
      });
    });
  });

  /* ---------- Unread badges (signed-in users) ---------- */
  var badges = $$('[data-badge]');
  if (badges.length) {
    var baseTitle = document.title.replace(/^\(\d+\)\s*/, '');
    var pollBadges = function () {
      if (document.hidden) return;
      fetch(base + '/api/badges', { credentials: 'same-origin', priority: 'low', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d || !d.ok) return;
          badges.forEach(function (b) {
            var n = d[b.getAttribute('data-badge')] || 0;
            b.textContent = n > 99 ? '99+' : n;
            b.hidden = !n;
          });
          var total = (d.messages || 0);
          document.title = (total ? '(' + total + ') ' : '') + baseTitle;
        }).catch(function () {});
    };
    pollBadges();
    setInterval(pollBadges, 30000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) pollBadges(); });
  }

  /* ---------- Live order conversation (AJAX polling, no extra server needed) ---------- */
  $$('[data-chat]').forEach(initChat);

  /* Staff chats fill exactly the space left on screen, so the reply box is never below the fold */
  var adminChat = $('.kt-chat-admin');
  if (adminChat) {
    var fit = function () {
      if (window.innerWidth < 992) { adminChat.style.height = ''; return; }
      var top = adminChat.getBoundingClientRect().top + window.scrollY;
      var h = Math.max(300, Math.min(920, window.innerHeight - top - 16));
      adminChat.style.height = h + 'px';
    };
    fit();
    window.addEventListener('resize', fit);
    // If the screen is very short, bring the whole conversation (and its reply box) into view
    var r = adminChat.getBoundingClientRect();
    if (r.bottom > window.innerHeight && window.innerWidth >= 992) window.scrollTo({ top: window.scrollY + r.bottom - window.innerHeight + 12 });
  }

  function initChat(root) {
    var endpoint = root.getAttribute('data-endpoint');
    var log = $('.kt-chat-log', root);
    var form = $('.kt-chat-form', root);
    var textarea = $('textarea', form);
    var fileInput = $('input[type=file]', form);
    var fileLabel = $('.kt-chat-files', form);
    var errorBox = $('.kt-chat-error', form);
    var live = $('.kt-live', root);
    var statusEl = document.querySelector('[data-order-status]');
    var lastId = 0;
    var readUpTo = 0;
    var timer = null;
    var busy = false;
    var failures = 0;
    var empty = $('.kt-chat-empty', log);

    function linkify(parent, text) {
      var re = /(https?:\/\/[^\s<]+[^\s<.,;:!?)\]'"])/g;
      var last = 0, m;
      while ((m = re.exec(text)) !== null) {
        if (m.index > last) parent.appendChild(document.createTextNode(text.slice(last, m.index)));
        var a = el('a', null, m[0]);
        a.href = m[0]; a.target = '_blank'; a.rel = 'noopener noreferrer';
        parent.appendChild(a);
        last = re.lastIndex;
      }
      if (last < text.length) parent.appendChild(document.createTextNode(text.slice(last)));
    }

    function render(m) {
      if (empty) { empty.remove(); empty = null; }
      var wrap = el('div', 'kt-msg' + (m.mine ? ' mine' : '') + (m.type === 'system' ? ' system' : ''));
      wrap.dataset.id = m.id;
      var bubble = el('div', 'kt-msg-bubble');
      if (m.body) linkify(bubble, m.body);
      if (m.files && m.files.length) {
        var files = el('div', 'kt-msg-files');
        m.files.forEach(function (f) {
          var a = el('a');
          a.href = f.url; a.target = '_blank'; a.rel = 'noopener';
          if (f.image) {
            var img = el('img'); img.src = f.url; img.alt = f.name; img.loading = 'lazy';
            a.appendChild(img);
          } else {
            a.innerHTML = '<i class="bi bi-paperclip" aria-hidden="true"></i>';
            a.appendChild(document.createTextNode(f.name + ' (' + f.size + ')'));
          }
          files.appendChild(a);
        });
        bubble.appendChild(files);
      }
      wrap.appendChild(bubble);
      var meta = el('div', 'kt-msg-meta', (m.type === 'system' ? '' : m.name + ' · ') + m.time);
      if (m.mine && m.id > 0) { var seen = el('span', 'kt-seen'); meta.appendChild(seen); }
      wrap.appendChild(meta);
      log.appendChild(wrap);
    }

    function updateSeen() {
      $$('.kt-msg.mine', log).forEach(function (w) {
        var s = $('.kt-seen', w);
        if (s) s.textContent = parseInt(w.dataset.id, 10) <= readUpTo ? ' · Seen' : '';
      });
    }

    function nearBottom() { return log.scrollHeight - log.scrollTop - log.clientHeight < 120; }

    function poll(force) {
      if (busy && !force) return schedule();
      busy = true;
      fetch(endpoint + '?after=' + lastId, { credentials: 'same-origin', priority: 'low', headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (d) {
          failures = 0;
          if (live) { live.classList.remove('is-offline'); live.textContent = 'Live'; }
          var stick = nearBottom() || lastId === 0;
          (d.messages || []).forEach(function (m) {
            if (log.querySelector('[data-id="' + m.id + '"]')) return;
            render(m);
            lastId = Math.max(lastId, m.id);
          });
          readUpTo = d.read_up_to || readUpTo;
          updateSeen();
          if (statusEl && d.status_label) statusEl.textContent = d.status_label;
          if (stick) log.scrollTop = log.scrollHeight;
        })
        .catch(function () {
          failures++;
          if (live) { live.classList.add('is-offline'); live.textContent = 'Reconnecting…'; }
        })
        .then(function () { busy = false; schedule(); });
    }

    function schedule() {
      clearTimeout(timer);
      var delay = document.hidden ? 20000 : 4000;
      delay = Math.min(60000, delay * Math.pow(2, Math.min(failures, 4)));
      timer = setTimeout(poll, delay);
    }

    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(true); });

    if (fileInput) fileInput.addEventListener('change', function () {
      var names = Array.prototype.map.call(fileInput.files, function (f) { return f.name; });
      fileLabel.textContent = names.length ? names.join(', ') : '';
    });

    textarea.addEventListener('input', function () {
      textarea.style.height = 'auto';
      textarea.style.height = Math.min(textarea.scrollHeight, 144) + 'px';
    });
    textarea.addEventListener('keydown', function (ev) {
      var touch = window.matchMedia('(pointer: coarse)').matches;
      if (ev.key === 'Enter' && !ev.shiftKey && !touch) { ev.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
    });

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      errorBox.textContent = '';
      var hasFiles = fileInput && fileInput.files.length;
      if (!textarea.value.trim() && !hasFiles) { errorBox.textContent = 'Write a message or attach a file.'; textarea.focus(); return; }
      var btn = $('[type=submit]', form);
      btn.disabled = true;
      var fd = new FormData(form);
      fetch(endpoint, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
          if (!res.ok || !res.d.ok) throw new Error((res.d && res.d.error) || 'The message could not be sent.');
          textarea.value = '';
          textarea.style.height = '';
          if (fileInput) { fileInput.value = ''; fileLabel.textContent = ''; }
          poll(true);
          log.scrollTop = log.scrollHeight;
        })
        .catch(function (e) { errorBox.textContent = e.message || 'The message could not be sent. Check your connection and try again.'; })
        .then(function () { btn.disabled = false; textarea.focus(); });
    });

    poll(true);
  }
})();
