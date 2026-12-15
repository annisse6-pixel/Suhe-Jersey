<?php
// Halaman About mandiri Suhe Jersey — profil lengkap dari data admin.
$pageTitleLabel = 'About';
$activePage = 'about';
require __DIR__ . '/includes/header.php';
?>

<main class="page-main">
  <p class="breadcrumb"><a href="index.php">Beranda</a> / <span>About</span></p>
  <section class="page-hero">
    <div class="dummy-logo page-dummy-logo" role="img" aria-label="Logo dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
    <div>
      <p class="summary-kicker"><?= e($profile['about_kicker']) ?></p>
      <h1><?= e($profile['about_title']) ?></h1>
      <p><?= e(trim((string) $profile['about_subtitle']) !== '' ? $profile['about_subtitle'] : $profile['short_desc']) ?></p>
    </div>
  </section>

  <section class="profile-panel page-panel" aria-label="Profil lengkap <?= e($storeName) ?>">
    <div class="profile-cols">
      <div class="profile-col">
        <h2><?= e($profile['about_profile_heading']) ?></h2>
        <p class="section-text"><?= nl2br(e($profile['about'])) ?></p>
        <dl class="vision-list">
          <div><dt><?= e($profile['vision_label']) ?></dt><dd><?= nl2br(e($profile['vision'])) ?></dd></div>
          <div><dt><?= e($profile['mission_label']) ?></dt><dd><?= nl2br(e($profile['mission'])) ?></dd></div>
        </dl>
      </div>
      <div class="profile-col">
        <h2><?= e($profile['advantages_heading']) ?></h2>
        <ol class="advantage-list">
          <?php foreach ($advantages as $i => $adv): ?>
          <li><span class="advantage-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span><?= e($adv) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
    <div class="page-actions">
      <a class="btn-primary" href="katalog.php"><?= e($profile['hero_button_catalog']) ?></a>
      <a class="btn-ghost-light" href="<?= e($waGreetingLink) ?>" target="_blank" rel="noopener"><?= e($profile['hero_button_wa']) ?></a>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
