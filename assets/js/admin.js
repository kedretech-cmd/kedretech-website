/* KEDRE TECH — admin helpers: charts, status presets, slug preview. */
(function () {
  'use strict';
  var BLUE = '#258CAB', INK = '#0F2733', LINEN = '#C9B79E', GRID = '#E4ECF0';
  var STATUS_COLORS = { pending: '#94A3AE', under_review: '#3A86C2', accepted: '#16789A', in_progress: '#D69A1E', waiting_customer: '#D9661F', completed: '#2F9E68', cancelled: '#C4434E' };

  var dataEl = document.getElementById('kt-chart-data');
  if (dataEl && window.Chart) {
    var d = JSON.parse(dataEl.textContent);
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#5B7080';
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.maintainAspectRatio = false;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) Chart.defaults.animation = false;
    var gridOpts = { grid: { color: GRID }, border: { display: false }, ticks: { precision: 0 } };

    var make = function (id, cfg) { var c = document.getElementById(id); if (c) new Chart(c, cfg); };

    make('chartOrders', {
      type: 'bar',
      data: { labels: d.months || d.labels, datasets: [{ label: 'Orders', data: d.orders, backgroundColor: BLUE, borderRadius: 6, maxBarThickness: 38 }] },
      options: { plugins: { legend: { display: false } }, scales: { y: gridOpts, x: { grid: { display: false } } } }
    });
    var statusChart = function (id) {
      if (!d.status || !d.status.length) return;
      make(id, {
        type: 'doughnut',
        data: { labels: d.status.map(function (s) { return s.label; }), datasets: [{ data: d.status.map(function (s) { return s.n; }), backgroundColor: d.status.map(function (s) { return STATUS_COLORS[s.key] || INK; }), borderWidth: 2, borderColor: '#fff' }] },
        options: { cutout: '64%', plugins: { legend: { position: 'bottom' } } }
      });
    };
    statusChart('chartStatus');
    make('chartTrend', {
      type: 'line',
      data: { labels: d.labels, datasets: [
        { label: 'Orders', data: d.orders, borderColor: BLUE, backgroundColor: 'rgba(37,140,171,.12)', fill: true, tension: .3 },
        { label: 'Completed', data: d.completed, borderColor: '#2F9E68', tension: .3 },
      ] },
      options: { interaction: { mode: 'index', intersect: false }, scales: { y: gridOpts, x: { grid: { display: false } } } }
    });
    make('chartCustomers', {
      type: 'bar',
      data: { labels: d.labels, datasets: [{ label: 'New customers', data: d.customers, backgroundColor: LINEN, borderRadius: 6, maxBarThickness: 32 }] },
      options: { plugins: { legend: { display: false } }, scales: { y: gridOpts, x: { grid: { display: false } } } }
    });
    if (d.services && d.services.labels && d.services.labels.length) make('chartServices', {
      type: 'bar',
      data: { labels: d.services.labels, datasets: [{ label: 'Orders', data: d.services.n, backgroundColor: INK, borderRadius: 6, maxBarThickness: 26 }] },
      options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: gridOpts, y: { grid: { display: false } } } }
    });
  }

  /* Status select fills a sensible progress value */
  var status = document.getElementById('statusSelect');
  var progress = document.getElementById('progressInput');
  var progressOut = document.getElementById('progressOut');
  if (status && progress) {
    var presets = { pending: 5, under_review: 15, accepted: 25, in_progress: 50, completed: 100 };
    status.addEventListener('change', function () {
      if (presets[status.value] !== undefined && (status.value === 'completed' || +progress.value < presets[status.value])) progress.value = presets[status.value];
      if (progressOut) progressOut.textContent = progress.value + '%';
      var note = document.getElementById('statusNote');
      if (note) note.required = status.value === 'cancelled';
    });
    progress.addEventListener('input', function () { if (progressOut) progressOut.textContent = progress.value + '%'; });
  }

  /* Slug preview from the title (the server still makes it unique) */
  var title = document.querySelector('[data-slug-source]');
  var slug = document.querySelector('[data-slug-target]');
  if (title && slug) {
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    title.addEventListener('input', function () {
      if (touched) return;
      slug.placeholder = title.value.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
  }

  /* Character counters for SEO fields */
  Array.prototype.forEach.call(document.querySelectorAll('[data-count]'), function (f) {
    var out = document.getElementById(f.getAttribute('data-count'));
    var max = +f.getAttribute('data-count-max');
    var upd = function () { out.textContent = f.value.length + ' / ' + max; out.classList.toggle('text-danger', f.value.length > max); };
    f.addEventListener('input', upd); upd();
  });
})();
