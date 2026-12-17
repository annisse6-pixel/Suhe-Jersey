/* SUHE Official Jersey Store — mata uang, search/filter, pesan via WA.
   Web profil + katalog saja, tanpa keranjang. Dipakai semua halaman.
   Data produk + nomor WA datang dari window.SUHE (includes/footer.php,
   sumbernya data/products.json yang diedit lewat admin/). */
(function () {
  'use strict';
  var WA = (window.SUHE && window.SUHE.wa) || '6281234567890';
  var PRODUCTS = (window.SUHE && window.SUHE.products) || [];
  var byId = {};
  PRODUCTS.forEach(function (p) { byId[p.id] = p; });

  /* ---------- Mata uang (IDR berfungsi) ----------
     Harga dasar selalu Rupiah dari data. Kurs datang dari admin
     (Pengaturan Toko & Profil > Mata Uang) lewat window.SUHE.rates;
     angka di bawah hanya cadangan kalau data kosong.
     Pilihan tersimpan di localStorage. */
  var RATES = (window.SUHE && window.SUHE.rates) || {};
  function rateOf(code, fallback) {
    var n = Number(RATES[code]);
    return n > 0 ? n : fallback;
  }
  var CURRENCIES = {
    IDR: { rate: 1, symbol: 'Rp ', decimals: 0 },
    USD: { rate: rateOf('USD', 16000), symbol: '$', decimals: 2 },
    SGD: { rate: rateOf('SGD', 12500), symbol: 'S$', decimals: 2 },
    MYR: { rate: rateOf('MYR', 3800), symbol: 'RM', decimals: 2 }
  };
  var STORE_NAME = (window.SUHE && window.SUHE.storeName) || 'SUHE';
  var PRICE_LOW = Number(window.SUHE && window.SUHE.priceFilter && window.SUHE.priceFilter.low) || 160000;
  var PRICE_HIGH = Number(window.SUHE && window.SUHE.priceFilter && window.SUHE.priceFilter.high) || 170000;
  var CURRENCY_KEY = 'suhe_currency';
  var currency = 'IDR';
  try { currency = localStorage.getItem(CURRENCY_KEY) || 'IDR'; } catch (e) { currency = 'IDR'; }
  if (!CURRENCIES[currency]) currency = 'IDR';

  function rupiah(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  }
  function formatMoney(idrAmount) {
    var c = CURRENCIES[currency];
    var value = Number(idrAmount || 0) / c.rate;
    if (currency === 'IDR') return rupiah(idrAmount);
    return c.symbol + value.toLocaleString('en-US', {
      minimumFractionDigits: c.decimals,
      maximumFractionDigits: c.decimals
    });
  }
  function waLink(text) {
    return 'https://wa.me/' + WA + '?text=' + encodeURIComponent(text);
  }

  var currencySelect = document.getElementById('currencySelect');
  function updatePrices() {
    document.querySelectorAll('[data-price-idr]').forEach(function (el) {
      el.textContent = formatMoney(Number(el.dataset.priceIdr || 0));
    });
    buildOrderLink();
  }
  if (currencySelect) {
    currencySelect.value = currency;
    currencySelect.addEventListener('change', function () {
      currency = CURRENCIES[currencySelect.value] ? currencySelect.value : 'IDR';
      try { localStorage.setItem(CURRENCY_KEY, currency); } catch (e) { /* abaikan */ }
      updatePrices();
      showToast('Harga sekarang tampil dalam ' + currency);
    });
  }

  /* ---------- Toast ---------- */
  var toast = document.getElementById('toast');
  var toastTimer = null;
  function showToast(text) {
    if (!toast) return;
    toast.textContent = text;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.hidden = true; }, 2600);
  }

  /* ---------- Katalog: filter + search + pagination ----------
     12 produk per halaman. Kalau katalognya 100, jadi 9 halaman
     (8 halaman isi 12 + 1 halaman isi 4), digeser pakai nomor
     halaman / tombol Sebelumnya-Berikutnya di bawah grid. */
  /* pagination-helpers:start (fungsi murni, dites terpisah pakai node) */
  function pageCountFor(total, perPage) {
    return Math.max(1, Math.ceil(total / perPage));
  }
  function pageSliceBounds(total, page, perPage) {
    var totalPages = pageCountFor(total, perPage);
    var current = Math.min(Math.max(1, page), totalPages);
    var start = (current - 1) * perPage;
    var end = Math.min(start + perPage, total);
    return { totalPages: totalPages, current: current, start: start, end: end };
  }
  function pageNumberList(totalPages, current) {
    if (totalPages <= 7) {
      var all = [];
      for (var i = 1; i <= totalPages; i++) all.push(i);
      return all;
    }
    var wanted = {};
    [1, 2, current - 1, current, current + 1, totalPages - 1, totalPages].forEach(function (n) {
      if (n >= 1 && n <= totalPages) wanted[n] = true;
    });
    var nums = Object.keys(wanted).map(Number).sort(function (a, b) { return a - b; });
    var list = [];
    nums.forEach(function (n, idx) {
      if (idx > 0 && n - nums[idx - 1] > 1) list.push('…');
      list.push(n);
    });
    return list;
  }
  /* pagination-helpers:end */
  // Panjang katalog menyesuaikan tampilan: mobile lebih ringkas.
  var PAGE_SIZE = window.innerWidth <= 820 ? 10 : 12;
  var currentPage = 1;
  var filteredCards = [];
  var searchInput = document.getElementById('searchInput');
  var cards = Array.prototype.slice.call(document.querySelectorAll('.product'));
  var emptyState = document.getElementById('emptyState');
  var resultCount = document.getElementById('resultCount');
  var paginationNav = document.getElementById('catalogPagination');
  var activeFilter = 'all';
  try {
    var kategori = new URLSearchParams(window.location.search).get('kategori');
    if (kategori) activeFilter = kategori;
  } catch (e) { /* abaikan */ }

  function priceRange() {
    var checked = document.querySelector('input[name="price"]:checked');
    return checked ? checked.value : 'all';
  }
  function renderCatalogPage() {
    var bounds = pageSliceBounds(filteredCards.length, currentPage, PAGE_SIZE);
    currentPage = bounds.current;
    cards.forEach(function (card) { card.style.display = 'none'; });
    filteredCards.slice(bounds.start, bounds.end).forEach(function (card) {
      card.style.display = '';
    });
    if (emptyState) emptyState.hidden = filteredCards.length !== 0;
    if (resultCount) {
      resultCount.textContent = filteredCards.length === 0
        ? '0 dari ' + cards.length + ' jersey'
        : 'Menampilkan ' + (bounds.start + 1) + '-' + bounds.end +
          ' dari ' + filteredCards.length + ' jersey';
    }
    renderPagination(bounds.totalPages);
  }
  function renderPagination(totalPages) {
    if (!paginationNav) return;
    paginationNav.innerHTML = '';
    // Satu halaman saja: kontrol disembunyikan bersih, tidak perlu geser.
    paginationNav.hidden = totalPages <= 1;
    if (totalPages <= 1) return;
    function pageButton(label, page, opts) {
      opts = opts || {};
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'page-btn' + (opts.active ? ' is-active' : '') + (opts.nav ? ' page-nav' : '');
      btn.textContent = label;
      if (opts.active) btn.setAttribute('aria-current', 'page');
      if (opts.disabled) btn.disabled = true;
      btn.setAttribute('aria-label', opts.aria || ('Ke halaman ' + page));
      btn.addEventListener('click', function () { goToPage(page); });
      paginationNav.appendChild(btn);
    }
    pageButton('‹ Sebelumnya', currentPage - 1, {
      nav: true, disabled: currentPage <= 1, aria: 'Ke halaman sebelumnya'
    });
    pageNumberList(totalPages, currentPage).forEach(function (item) {
      if (item === '…') {
        var dots = document.createElement('span');
        dots.className = 'page-dots';
        dots.textContent = '…';
        dots.setAttribute('aria-hidden', 'true');
        paginationNav.appendChild(dots);
      } else {
        pageButton(String(item), item, { active: item === currentPage });
      }
    });
    pageButton('Berikutnya ›', currentPage + 1, {
      nav: true, disabled: currentPage >= totalPages, aria: 'Ke halaman berikutnya'
    });
  }
  function goToPage(page) {
    currentPage = page;
    renderCatalogPage();
    var catalog = document.getElementById('katalog');
    if (catalog && catalog.scrollIntoView) {
      catalog.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }
  function applyFilter() {
    if (!searchInput || !cards.length) return;
    // Pencarian/filter berubah: selalu kembali ke halaman 1.
    currentPage = 1;
    var q = (searchInput.value || '').trim().toLowerCase();
    var range = priceRange();
    filteredCards = cards.filter(function (card) {
      var price = Number(card.dataset.price || 0);
      var okFilter =
        activeFilter === 'all' ||
        (activeFilter === 'new' && card.dataset.badge === 'new') ||
        (activeFilter === 'sale' && card.dataset.badge === 'sale') ||
        card.dataset.category === activeFilter;
      var okPrice =
        range === 'all' ||
        (range === 'under' && price < PRICE_LOW) ||
        (range === 'between' && price >= PRICE_LOW && price <= PRICE_HIGH) ||
        (range === 'over' && price > PRICE_HIGH);
      var okSearch = !q || card.dataset.name.indexOf(q) !== -1;
      return okFilter && okPrice && okSearch;
    });
    renderCatalogPage();
  }
  document.querySelectorAll('[data-filter]').forEach(function (btn) {
    btn.classList.toggle('is-active', btn.dataset.filter === activeFilter);
    btn.addEventListener('click', function () {
      document.querySelectorAll('[data-filter]').forEach(function (b) {
        b.classList.toggle('is-active', b.dataset.filter === btn.dataset.filter);
      });
      activeFilter = btn.dataset.filter;
      applyFilter();
    });
  });
  function resetFilter() {
    activeFilter = 'all';
    if (searchInput) searchInput.value = '';
    document.querySelectorAll('[data-filter]').forEach(function (b) {
      b.classList.toggle('is-active', b.dataset.filter === 'all');
    });
    document.querySelectorAll('input[name="price"]').forEach(function (radio) {
      radio.checked = radio.value === 'all';
    });
    applyFilter();
  }
  var resetBtn = document.getElementById('resetFilter');
  if (resetBtn) resetBtn.addEventListener('click', resetFilter);
  document.querySelectorAll('[data-reset-filter]').forEach(function (btn) {
    btn.addEventListener('click', resetFilter);
  });
  if (searchInput) searchInput.addEventListener('input', applyFilter);
  var searchInputMobile = document.getElementById('searchInputMobile');
  if (searchInputMobile && searchInput) {
    searchInputMobile.addEventListener('input', function () {
      searchInput.value = searchInputMobile.value;
      applyFilter();
    });
  }
  document.querySelectorAll('input[name="price"]').forEach(function (radio) {
    radio.addEventListener('change', applyFilter);
  });

  /* ---------- Sidebar mobile ---------- */
  var sidebar = document.getElementById('sidebar');
  var filterToggle = document.getElementById('filterToggle');
  var sidebarBackdrop = document.getElementById('sidebarBackdrop');
  var sidebarClose = document.getElementById('sidebarClose');
  function closeSidebar() {
    if (!sidebar || !filterToggle) return;
    sidebar.classList.remove('is-open');
    filterToggle.setAttribute('aria-expanded', 'false');
    if (sidebarBackdrop) sidebarBackdrop.hidden = true;
  }
  if (sidebar && filterToggle) {
    filterToggle.addEventListener('click', function () {
      var open = sidebar.classList.toggle('is-open');
      filterToggle.setAttribute('aria-expanded', String(open));
      if (sidebarBackdrop) sidebarBackdrop.hidden = !open;
    });
  }
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);
  if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);

  /* ---------- Modal umum ---------- */
  function openModal(id) {
    var el = document.getElementById(id);
    if (el) el.hidden = false;
  }
  function closeModal(el) { el.hidden = true; }
  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (ev) {
      if (ev.target === backdrop || ev.target.hasAttribute('data-close')) closeModal(backdrop);
    });
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop').forEach(closeModal);
      closeSidebar();
    }
  });

  /* ---------- Halaman produk mandiri (product.php?id=...) ---------- */
  var productPage = document.querySelector('[data-current-product]');
  var currentId = productPage ? Number(productPage.dataset.currentProduct) : null;
  var activeSizeBtn = document.querySelector('#sizeOptions button.is-active');
  var currentSize = activeSizeBtn ? activeSizeBtn.dataset.size : 'M';
  var qtyInput = document.getElementById('qtyInput');
  document.querySelectorAll('#sizeOptions button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentSize = btn.dataset.size;
      document.querySelectorAll('#sizeOptions button').forEach(function (b) {
        b.classList.toggle('is-active', b === btn);
      });
    });
  });
  var qtyMinus = document.getElementById('qtyMinus');
  var qtyPlus = document.getElementById('qtyPlus');
  if (qtyMinus && qtyInput) qtyMinus.addEventListener('click', function () {
    qtyInput.value = Math.max(1, Number(qtyInput.value || 1) - 1);
  });
  if (qtyPlus && qtyInput) qtyPlus.addEventListener('click', function () {
    qtyInput.value = Math.min(99, Number(qtyInput.value || 1) + 1);
  });
  function buildOrderLink() {
    var orderWa = document.getElementById('orderWa');
    if (!orderWa || typeof currentId === 'undefined' || currentId === null || !byId[currentId]) return;
    var p = byId[currentId];
    var qty = Math.max(1, Math.min(99, Number((qtyInput && qtyInput.value) || 1)));
    var size = (typeof currentSize !== 'undefined' && currentSize) || 'M';
    var text = 'Halo ' + STORE_NAME + ', aku mau pesan ' + p.name + ' ukuran ' + size +
      ', jumlah ' + qty + ' (' + formatMoney(p.price * qty);
    if (currency !== 'IDR') text += ' / ' + rupiah(p.price * qty);
    text += '). Masih tersedia?';
    orderWa.href = waLink(text);
  }
  document.querySelectorAll('#sizeOptions button').forEach(function (btn) {
    btn.addEventListener('click', buildOrderLink);
  });
  if (qtyInput) qtyInput.addEventListener('input', buildOrderLink);
  if (qtyMinus) qtyMinus.addEventListener('click', buildOrderLink);
  if (qtyPlus) qtyPlus.addEventListener('click', buildOrderLink);

  /* ---------- Info: Size Guide (isi dari admin) ---------- */
  function escHtml(text) {
    return String(text == null ? '' : text)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
  var SG = (window.SUHE && window.SUHE.sizeGuide) || {};
  var sgHeader = SG.header && SG.header.length ? SG.header : ['Ukuran', 'Lebar Dada', 'Panjang'];
  var sgRows = SG.rows && SG.rows.length ? SG.rows
    : [['S', '48', '68'], ['M', '51', '70'], ['L', '54', '72'], ['XL', '57', '74']];
  var INFO = {
    size: {
      title: SG.title || 'SIZE GUIDE',
      body: '<p>' + escHtml(SG.intro || '') + '</p>' +
        '<table><thead><tr>' +
        sgHeader.map(function (h) { return '<th>' + escHtml(h) + '</th>'; }).join('') +
        '</tr></thead><tbody>' +
        sgRows.map(function (row) {
          return '<tr>' + row.map(function (c) { return '<td>' + escHtml(c) + '</td>'; }).join('') + '</tr>';
        }).join('') +
        '</tbody></table>' +
        '<p>' + escHtml(SG.note || '') + '</p>'
    }
  };
  document.querySelectorAll('[data-info]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var info = INFO[btn.dataset.info];
      if (!info) return;
      document.getElementById('infoTitle').textContent = info.title;
      document.getElementById('infoBody').innerHTML = info.body;
      openModal('infoModal');
      closeSidebar();
    });
  });


  applyFilter();
  updatePrices();
})();

/* Hero barisan jersey Suhe (gaya Fellgate): geser/panah/tick/klik belakang */
(function () {
  var root = document.querySelector('.fl');
  if (!root) return;
  root.classList.add('is-live');
  var stage = root.querySelector('.fl-stage');
  var figs = [].slice.call(root.querySelectorAll('.fl-fig'));
  var shots = [].slice.call(root.querySelectorAll('.fl-shot'));
  var N = figs.length;
  var LOOKS = [
    { name: 'JERSEY 01', price: 'Rp150.000' }, { name: 'JERSEY 02', price: 'Rp165.000' },
    { name: 'JERSEY 03', price: 'Rp150.000' }, { name: 'JERSEY 04', price: 'Rp175.000' },
    { name: 'JERSEY 05', price: 'Rp150.000' }
  ];
  var DX = [-.34, 0, .35, .61, .8, .95, 1.06];
  var SC = [1.42, 1, .75, .57, .44, .34, .27];
  var BL = [17.4, 0, 2.9, 5.2, 7.5, 10.4, 12.7];
  function lerpAt(a, q) { var i = Math.max(0, Math.min(5, Math.floor(q) + 1)); return a[i] + (a[i + 1] - a[i]) * (q - (i - 1)); }
  function mod(a, n) { return ((a % n) + n) % n; }
  var p = 0, target = 0, W = 1, H = 1, raf = 0, current = -1, dragging = false, stacked = false;
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ticks = root.querySelector('#flTicks'), fav = [], ukuran = 'M';
  LOOKS.forEach(function (_, i) {
    var b = document.createElement('button');
    b.className = 'fl-tick'; b.setAttribute('aria-label', 'Tampilkan jersey ' + (i + 1));
    b.addEventListener('click', function () { goTo(i); });
    ticks.appendChild(b);
  });
  function geo() {
    var r = stage.getBoundingClientRect(); W = r.width; H = r.height;
    stacked = getComputedStyle(root.querySelector('.fl-side')).display === 'none';
  }
  function place() {
    var base = H * (stacked ? .75 : .72), feet = H * .935;
    var horizon = feet - base * .58, x0 = W * (stacked ? .34 : .43);
    figs.forEach(function (el, i) {
      var q = mod(i - p, N), dx, s, b, o, z;
      if (q > 4) {
        var u = q - 4;
        if (u < .5) { var a = u * 2; dx = DX[5] + (DX[6] - DX[5]) * a; s = SC[5] + (SC[6] - SC[5]) * a; b = BL[5] + (BL[6] - BL[5]) * a; o = 1 - a; z = 5; }
        else { var c = (u - .5) * 2; dx = DX[0] + (DX[1] - DX[0]) * c; s = SC[0] + (SC[1] - SC[0]) * c; b = BL[0] + (BL[1] - BL[0]) * c; o = c; z = 200; }
      } else { dx = lerpAt(DX, q); s = lerpAt(SC, q); b = lerpAt(BL, q); o = 1; z = 100 - Math.round(q * 10); }
      var fh = base, fw = fh * .75, cx = x0 + dx * base;
      var bottom = horizon + (feet - horizon) * s;
      el.style.width = fw + 'px'; el.style.height = fh + 'px';
      el.style.transform = 'translate3d(' + (cx - fw * s / 2) + 'px,' + (bottom - fh * s) + 'px,0) scale(' + s + ')';
      var blur = b * base / 1000;
      el.style.filter = blur > .15 ? 'blur(' + blur.toFixed(2) + 'px)' : 'none';
      el.style.opacity = o.toFixed(3); el.style.zIndex = z;
      if (Math.round(q) % N === 0) el.removeAttribute('data-back'); else el.setAttribute('data-back', '');
    });
    var idx = mod(Math.round(p), N);
    if (idx !== current) setLook(idx);
  }
  function setLook(i) {
    current = i;
    root.querySelector('#flCount').textContent = ('0' + (i + 1)).slice(-2);
    [].forEach.call(ticks.children, function (t, k) { t.setAttribute('aria-current', k === i ? 'true' : 'false'); });
    shots.forEach(function (s, k) { s.classList.toggle('is-on', k === i); });
    root.querySelector('#flFav').setAttribute('aria-pressed', fav[i] ? 'true' : 'false');
    var info = root.querySelector('#flInfo');
    function fill() {
      root.querySelector('#flName').textContent = LOOKS[i].name;
      root.querySelector('#flPrice').textContent = LOOKS[i].price;
      info.classList.remove('is-out');
    }
    if (reduce) fill(); else { info.classList.add('is-out'); setTimeout(fill, 190); }
    root.querySelector('#flLive').textContent = LOOKS[i].name + ', ' + LOOKS[i].price;
  }
  var last = 0;
  function tick(now) {
    raf = 0;
    if (!dragging) {
      var d = target - p, dt = last ? Math.min(64, now - last) : 16.7;
      if (reduce || Math.abs(d) < .0015) p = target; else p += d * (1 - Math.pow(.89, dt / 16.7));
    }
    last = now; place();
    if (!dragging && p !== target) raf = requestAnimationFrame(tick); else last = 0;
  }
  function kick() { if (!raf) raf = requestAnimationFrame(tick); }
  function touched() { root.querySelector('#flHint').classList.add('is-off'); }
  function go(dir) { target = Math.round(target) + dir; touched(); kick(); }
  function goTo(i) {
    var cur = mod(Math.round(target), N), fwd = mod(i - cur, N);
    target = Math.round(target) + (fwd <= N / 2 ? fwd : fwd - N); touched(); kick();
  }
  var sx = 0, sp = 0, moved = 0, pid = null;
  function unit() { return .35 * H * .72; }
  stage.addEventListener('pointerdown', function (e) { if (!e.button) { pid = e.pointerId; sx = e.clientX; sp = p; moved = 0; } });
  stage.addEventListener('pointermove', function (e) {
    if (e.pointerId !== pid) return;
    var dx = e.clientX - sx; moved = Math.max(moved, Math.abs(dx));
    if (!dragging && Math.abs(dx) > 6) { dragging = true; stage.classList.add('is-dragging'); touched(); sp = p; sx = e.clientX; dx = 0; }
    if (dragging) { p = sp - dx / unit(); kick(); }
  });
  function release(e, tap) {
    pid = null;
    if (dragging) { dragging = false; stage.classList.remove('is-dragging'); target = Math.round(p); kick(); }
    else if (tap && moved < 6) {
      var f = e.target.closest && e.target.closest('.fl-fig[data-back]');
      if (f) goTo(+f.getAttribute('data-i'));
    }
  }
  stage.addEventListener('pointerup', function (e) { if (e.pointerId === pid) release(e, true); });
  stage.addEventListener('pointercancel', function (e) { if (e.pointerId === pid) release(e, false); });
  stage.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') { go(1); e.preventDefault(); }
    if (e.key === 'ArrowLeft') { go(-1); e.preventDefault(); }
  });
  root.querySelectorAll('.fl-arrow').forEach(function (b) {
    b.addEventListener('click', function () { go(+b.getAttribute('data-dir')); });
  });
  root.querySelector('#flFav').addEventListener('click', function (e) {
    e.stopPropagation(); fav[current] = !fav[current];
    this.setAttribute('aria-pressed', fav[current] ? 'true' : 'false');
  });
  var qv = root.querySelector('#flQv');
  function waLink() {
    var wa = (document.querySelector('a[href*="wa.me/"]') || {}).href || '#';
    var nomor = (wa.match(/wa\.me\/(\d+)/) || [])[1] || '';
    return 'https://wa.me/' + nomor + '?text=' + encodeURIComponent(
      'Halo Suhe Jersey, apa ada jersey ' + LOOKS[current].name + ' untuk ukuran ' + ukuran + '?');
  }
  function openQv() {
    root.querySelector('#flQShot').src = shots[current].src;
    root.querySelector('#flQLook').textContent = 'Look 0' + (current + 1) + ' / 05';
    root.querySelector('#flQName').textContent = LOOKS[current].name;
    root.querySelector('#flQPrice').textContent = LOOKS[current].price;
    root.querySelector('#flQBuy').href = waLink();
    if (!qv.open) qv.showModal();
  }
  root.querySelector('#flQuick').addEventListener('click', openQv);
  root.querySelector('#flTile').addEventListener('click', function (e) {
    if (!e.target.closest('.fl-fav')) openQv();
  });
  root.querySelector('#flClose').addEventListener('click', function () { qv.close(); });
  qv.addEventListener('click', function (e) { if (e.target === qv) qv.close(); });
  root.querySelectorAll('.fl-size').forEach(function (b) {
    b.addEventListener('click', function () {
      ukuran = b.getAttribute('data-u');
      root.querySelectorAll('.fl-size').forEach(function (o) {
        o.setAttribute('aria-pressed', o === b ? 'true' : 'false');
      });
      root.querySelector('#flQBuy').href = waLink();
    });
  });
  function layout() { geo(); place(); }
  addEventListener('resize', layout); addEventListener('load', layout); layout();
})();
