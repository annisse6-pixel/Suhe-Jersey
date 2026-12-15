<?php
// Halaman Katalog Suhe Jersey — contoh tampilan toko dari WA dipakai
// khusus di halaman ini saja: sidebar pencarian/kategori/filter harga
// + grid produk. Beranda (index.php) tidak lagi memuat katalog.
$pageTitleLabel = 'Katalog';
$activePage = 'katalog';
require __DIR__ . '/includes/header.php';
?>

<div class="catalog-page-head">
  <p class="breadcrumb"><a href="index.php">Beranda</a> / <span>Katalog</span></p>
</div>

<div class="shopbar">
  <label class="shop-search">
    <span aria-hidden="true">⌕</span>
    <input type="search" id="searchInputMobile" placeholder="Cari jersey..." autocomplete="off">
  </label>
  <button class="filter-toggle" id="filterToggle" type="button" aria-expanded="false" aria-controls="sidebar">Filter</button>
</div>
<nav class="category-chips" aria-label="Kategori jersey">
  <?php foreach ($categories as [$key, $label]): ?>
  <button type="button" class="category-chip<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= e($key) ?>"><?= e($label) ?></button>
  <?php endforeach; ?>
</nav>

<div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>
<main class="layout" id="katalog">
  <aside class="sidebar" id="sidebar" aria-label="Pencarian, kategori, dan filter produk">
    
    <div class="side-group side-group-first">
      <h2><?= e($profile['catalog_search_heading']) ?></h2>
      <label class="search">
        <span aria-hidden="true">⌕</span>
        <input type="search" id="searchInput" placeholder="<?= e($profile['catalog_search_placeholder']) ?>" autocomplete="off">
      </label>
    </div>
    <div class="side-group">
      <h2><?= e($profile['catalog_category_heading']) ?></h2>
      <nav class="side-menu" aria-label="Kategori">
        <?php foreach ($categories as [$key, $label]): ?>
        <button type="button" class="side-item<?= $key === 'all' ? ' is-active' : '' ?>" data-filter="<?= e($key) ?>"><?= e($label) ?></button>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="side-group">
      <h2><?= e($profile['catalog_price_heading']) ?></h2>
      <div class="price-options" role="radiogroup" aria-label="Filter harga">
        <label><input type="radio" name="price" value="all" checked> Semua harga</label>
        <label><input type="radio" name="price" value="under"> Di bawah <span data-price-idr="<?= (int) $profile['price_filter_low'] ?>"><?= rupiah($profile['price_filter_low']) ?></span></label>
        <label><input type="radio" name="price" value="between"> <span data-price-idr="<?= (int) $profile['price_filter_low'] ?>"><?= rupiah($profile['price_filter_low']) ?></span> – <span data-price-idr="<?= (int) $profile['price_filter_high'] ?>"><?= rupiah($profile['price_filter_high']) ?></span></label>
        <label><input type="radio" name="price" value="over"> Di atas <span data-price-idr="<?= (int) $profile['price_filter_high'] ?>"><?= rupiah($profile['price_filter_high']) ?></span></label>
      </div>
    </div>
    <div class="side-group side-group-last">
      <button type="button" class="side-link" data-info="size">Panduan Ukuran (Size Guide)</button>
      <button type="button" class="side-link side-reset" id="resetFilter">Reset Filter</button>
      <button type="button" class="side-link sidebar-close" id="sidebarClose">Lihat Hasil</button>
    </div>
  </aside>

  <section class="catalog" aria-label="Katalog jersey">
    <div class="catalog-head">
      <div>
        <h2><?= e($profile['catalog_title']) ?></h2>
        <p class="catalog-sub"><?= e($profile['catalog_subtitle']) ?></p>
      </div>
      <p class="result-count" id="resultCount"></p>
    </div>
    <div class="grid" id="productGrid">
      <?php foreach ($products as $p): ?>
      <article class="product" data-id="<?= (int) $p['id'] ?>"
               data-name="<?= e(mb_strtolower($p['name'] ?? '')) ?>"
               data-category="<?= e($p['category'] ?? '') ?>"
               data-badge="<?= e($p['badge'] ?? '') ?>"
               data-price="<?= (int) ($p['price'] ?? 0) ?>">
        <a class="card-link" href="product.php?id=<?= (int) $p['id'] ?>" aria-label="Lihat detail <?= e($p['name'] ?? '') ?>">
          <span class="card">
            <?php if (!empty($p['badge'])): ?>
            <span class="badge badge-<?= e($p['badge']) ?>"><?= e(strtoupper($badgeLabels[$p['badge']] ?? $p['badge'])) ?></span>
            <?php endif; ?>
            <div class="dummy-photo" role="img" aria-label="Foto produk dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
          </span>
          <span class="product-meta">
            <span class="product-name"><?= e($p['name'] ?? '') ?></span>
            <span class="product-price" data-price-idr="<?= (int) ($p['price'] ?? 0) ?>"><?= rupiah($p['price'] ?? 0) ?></span>
          </span>
        </a>
      </article>
      <?php endforeach; ?>
    </div>
    <nav class="pagination" id="catalogPagination" aria-label="Halaman katalog" hidden></nav>
    <div class="empty" id="emptyState" hidden>
      <p><?= e($profile['catalog_empty_text']) ?></p>
      <button type="button" class="btn-primary" data-reset-filter>Reset Filter</button>
    </div>
  </section>
</main>

<!-- Info: Size Guide -->
<div class="modal-backdrop" id="infoModal" hidden>
  <div class="modal modal-info" role="dialog" aria-modal="true" aria-labelledby="infoTitle">
    <button type="button" class="modal-close" data-close aria-label="Tutup">×</button>
    <h3 id="infoTitle"></h3>
    <div id="infoBody"></div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
