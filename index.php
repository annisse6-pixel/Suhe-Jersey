<?php
// Beranda Suhe Jersey: halaman profil saja — band profil, keunggulan,
// ringkasan About + kontak ringkas. Katalog punya halaman sendiri: katalog.php.
// Halaman mandiri lain: about.php, stores.php, product.php. Info kontak
// lengkap ada di footer, jadi tidak ada halaman Contact terpisah.
$pageTitleLabel = '';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="profile-band" aria-label="Profil singkat <?= e($storeName) ?>">
  <div class="profile-band-inner">
    <div class="profile-logo-wrap dummy-logo" role="img" aria-label="Logo dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
    <div class="profile-band-text">
      <p class="summary-kicker"><?= e($profile['tagline']) ?></p>
      <h1><?= e($profile['hero_title']) ?></h1>
      <p class="profile-short"><?= e($profile['short_desc']) ?></p>
    </div>
    <div class="profile-actions">
      <a class="btn-primary" href="katalog.php"><?= e($profile['hero_button_catalog']) ?></a>
      <a class="btn-ghost-light" href="<?= e($waGreetingLink) ?>" target="_blank" rel="noopener"><?= e($profile['hero_button_wa']) ?></a>
    </div>
  </div>
</section>

<section class="home-advantages" aria-label="Keunggulan <?= e($storeName) ?>">
  <article class="summary-card advantages-card">
    <p class="summary-kicker"><?= e($profile['advantages_kicker']) ?></p>
    <h2><?= e($profile['advantages_title']) ?></h2>
    <ul class="advantage-list">
      <?php foreach ($advantages as $i => $adv): ?>
      <li><span class="advantage-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span><?= e($adv) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <div class="summary-actions">
      <a class="btn-primary" href="katalog.php"><?= e($profile['advantages_button_catalog']) ?></a>
      <a class="btn-ghost-light" href="about.php"><?= e($profile['advantages_button_about']) ?></a>
    </div>
  </article>
</section>

<section class="home-summary" aria-label="Ringkasan tentang dan kontak <?= e($storeName) ?>">
  <article class="summary-card home-about-card">
    <p class="summary-kicker"><?= e($profile['home_about_kicker']) ?></p>
    <h2><?= e($profile['home_about_title']) ?></h2>
    <p><?= e($profile['home_about_text']) ?></p>
    <a class="btn-ghost-light" href="about.php"><?= e($profile['home_about_button']) ?></a>
  </article>
  <article class="summary-card home-contact-card">
    <p class="summary-kicker"><?= e($profile['home_contact_kicker']) ?></p>
    <h2><?= e($profile['home_contact_title']) ?></h2>
    <div class="summary-contact">
      <p><span>WhatsApp</span><strong><?= e(waDisplay($wa)) ?></strong></p>
      <p><span>Instagram</span><strong><?= e($profile['instagram']) ?></strong></p>
      <p><span>Jam Buka</span><strong><?= e($profile['hours']) ?></strong></p>
    </div>
    <div class="summary-actions">
      <a class="btn-wa" href="<?= e($waGreetingLink) ?>" target="_blank" rel="noopener"><?= e($profile['hero_button_wa']) ?></a>
    </div>
  </article>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
