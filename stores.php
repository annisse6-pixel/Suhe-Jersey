<?php
// Halaman Stores mandiri Suhe Jersey — info toko dari data admin.
$pageTitleLabel = 'Stores';
$activePage = 'stores';
require __DIR__ . '/includes/header.php';
?>

<main class="page-main">
  <p class="breadcrumb"><a href="index.php">Beranda</a> / <span>Stores</span></p>
  <section class="page-hero">
    <div class="dummy-logo page-dummy-logo" role="img" aria-label="Logo dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
    <div>
      <p class="summary-kicker"><?= e($profile['stores_kicker']) ?></p>
      <h1><?= e($profile['stores_title']) ?></h1>
      <p><?= e($profile['stores_subtitle']) ?></p>
    </div>
  </section>

  <section class="profile-panel page-panel" aria-label="Info toko <?= e($storeName) ?>">
    <div class="contact-list contact-list-wide">
      <p><span>Alamat Toko</span><strong><?= e($profile['address']) ?></strong></p>
      <p><span>Jam Operasional</span><strong><?= e($profile['hours']) ?></strong></p>
      <p><span>WhatsApp</span><strong><?= e(waDisplay($wa)) ?></strong></p>
      <p><span>Instagram</span><strong><?= e($profile['instagram']) ?></strong></p>
      <?php if ($marketplaces): ?>
      <p><span>Toko Online</span><strong>
        <?php foreach ($marketplaces as $i => [$mpName, $mpUrl]): ?><?= $i ? ' · ' : '' ?><a class="mp-link" href="<?= e($mpUrl) ?>" target="_blank" rel="noopener"><?= e($mpName) ?></a><?php endforeach; ?>
      </strong></p>
      <?php endif; ?>
    </div>
    <p class="section-text store-note"><?= e($profile['stores_note']) ?></p>
    <div class="page-actions">
      <a class="btn-wa" href="<?= e($waGreetingLink) ?>" target="_blank" rel="noopener"><?= e($profile['hero_button_wa']) ?></a>
      <a class="btn-ghost-light" href="katalog.php"><?= e($profile['hero_button_catalog']) ?></a>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
