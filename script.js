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
