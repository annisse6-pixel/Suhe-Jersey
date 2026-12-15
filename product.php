<?php
// Halaman detail produk mandiri Suhe Jersey: product.php?id=1
// Klik kartu katalog menuju ke sini, bukan modal melayang.
$pageTitleLabel = 'Produk';
$activePage = 'katalog';
require __DIR__ . '/includes/header.php';

$productId = (int) ($_GET['id'] ?? 0);
$product = null;
foreach ($products as $p) {
    if ((int) ($p['id'] ?? 0) === $productId) $product = $p;
}
$categoryLabels = [
    'indonesian-clubs' => $profile['cat_indonesian'],
    'goalkeeper' => $profile['cat_goalkeeper'],
    'custom-jerseys' => $profile['cat_custom'],
    'accessories' => $profile['cat_accessories'],
];
$related = [];
if ($product) {
    foreach ($products as $p) {
        if ((int) $p['id'] !== $productId && ($p['category'] ?? '') === ($product['category'] ?? '')) {
            $related[] = $p;
        }
        if (count($related) >= 4) break;
    }
}
?>

<main class="page-main product-page"<?php if ($product): ?> data-current-product="<?= (int) $product['id'] ?>"<?php endif; ?>>
  <?php if (!$product): ?>
  <section class="page-hero">
    <div class="dummy-logo page-dummy-logo" role="img" aria-label="Logo dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
    <div>
      <p class="summary-kicker">Produk</p>
      <h1><?= e($profile['product_notfound_title']) ?></h1>
      <p><?= e($profile['product_notfound_text']) ?></p>
    </div>
  </section>
  <section class="profile-panel page-panel">
    <div class="page-actions page-actions-top">
      <a class="btn-primary" href="katalog.php">Balik ke Katalog</a>
      <a class="btn-wa" href="<?= e($waGreetingLink) ?>" target="_blank" rel="noopener"><?= e($profile['hero_button_wa']) ?></a>
    </div>
  </section>
  <?php else: ?>
  <p class="breadcrumb"><a href="index.php">Beranda</a> / <a href="katalog.php">Katalog</a> / <span><?= e($product['name'] ?? '') ?></span></p>

  <section class="product-detail" aria-label="Detail <?= e($product['name'] ?? 'jersey') ?>">
    <div class="product-detail-media">
      <?php if (!empty($product['badge'])): ?>
      <span class="badge badge-<?= e($product['badge']) ?>"><?= $product['badge'] === 'new' ? 'NEW' : 'SALE' ?></span>
      <?php endif; ?>
      <div class="dummy-photo dummy-photo-large" role="img" aria-label="Foto produk dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
    </div>
    <div class="product-detail-body">
      <p class="summary-kicker"><?= e($categoryLabels[$product['category'] ?? ''] ?? ($product['category'] ?? 'Jersey')) ?><?php if (!empty($product['badge'])): ?> · <?= $product['badge'] === 'new' ? 'New Arrivals' : 'Sale / Outlet' ?><?php endif; ?></p>
      <h1><?= e($product['name'] ?? '') ?></h1>
      <p class="product-detail-price" data-price-idr="<?= (int) ($product['price'] ?? 0) ?>"><?= rupiah($product['price'] ?? 0) ?></p>
      <p class="modal-desc"><?= e($product['desc'] ?? '') ?></p>

      <p class="field-label">Ukuran <button type="button" class="size-guide-link" data-info="size">Panduan ukuran</button></p>
      <div class="size-options" id="sizeOptions">
        <?php $defaultSize = in_array('M', $sizeOptions, true) ? 'M' : ($sizeOptions[0] ?? 'M'); ?>
        <?php foreach ($sizeOptions as $s): ?>
        <button type="button" data-size="<?= e($s) ?>"<?= $s === $defaultSize ? ' class="is-active"' : '' ?>><?= e($s) ?></button>
        <?php endforeach; ?>
      </div>
      <p class="field-label">Jumlah</p>
      <div class="qty">
        <button type="button" id="qtyMinus" aria-label="Kurangi">−</button>
        <input type="number" id="qtyInput" value="1" min="1" max="99">
        <button type="button" id="qtyPlus" aria-label="Tambah">+</button>
      </div>
      <div class="modal-actions product-actions">
        <a class="btn-wa btn-order" id="orderWa" href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode('Halo ' . $storeName . ', aku mau pesan ' . ($product['name'] ?? 'jersey') . ' ukuran ' . $defaultSize . ', jumlah 1 (' . rupiah($product['price'] ?? 0) . '). Masih tersedia?') ?>" target="_blank" rel="noopener"><?= e($profile['product_order_button']) ?></a>
        <?php foreach ($marketplaces as [$mpName, $mpUrl]): ?>
        <a class="btn-ghost-light" href="<?= e($mpUrl) ?>" target="_blank" rel="noopener">Pesan di <?= e($mpName) ?></a>
        <?php endforeach; ?>
      </div>
      <p class="product-note"><?= e(trim((string) $profile['product_note']) !== '' ? $profile['product_note'] : 'Harga mengikuti mata uang di navbar. Pemesanan lewat WhatsApp' . ($marketplaces ? ' atau toko online resmi di atas' : '') . ' — pilih ukuran dan jumlah dulu, pesannya terisi otomatis.') ?></p>
    </div>
  </section>

  <?php if ($related): ?>
  <section class="related" aria-label="Produk terkait">
    <h2><?= e($profile['product_related_title']) ?></h2>
    <div class="grid related-grid">
      <?php foreach ($related as $p): ?>
      <article class="product">
        <a class="card-link" href="product.php?id=<?= (int) $p['id'] ?>" aria-label="Lihat detail <?= e($p['name'] ?? '') ?>">
          <span class="card">
            <?php if (!empty($p['badge'])): ?>
            <span class="badge badge-<?= e($p['badge']) ?>"><?= $p['badge'] === 'new' ? 'NEW' : 'SALE' ?></span>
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
  </section>
  <?php endif; ?>
  <?php endif; ?>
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
