<?php
// Beranda Suhe Jersey: halaman profil saja — band profil, keunggulan,
// ringkasan About + kontak ringkas. Katalog punya halaman sendiri: katalog.php.
// Halaman mandiri lain: about.php, stores.php, product.php. Info kontak
// lengkap ada di footer, jadi tidak ada halaman Contact terpisah.
$pageTitleLabel = '';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="fl" aria-label="Jersey pilihan <?= e($storeName) ?>">
  <div class="fl-stage" id="flStage" tabindex="0" role="group" aria-roledescription="carousel"
       aria-label="Lima jersey berderet. Geser ke samping atau pakai tombol panah untuk memajukan jersey berikutnya.">
    <?php for ($i = 1; $i <= 5; $i++): ?>
    <div class="fl-fig" data-i="<?= $i - 1 ?>"><img src="images/produk/jersey-0<?= $i ?>.jpg" alt="Jersey 0<?= $i ?>" decoding="async"></div>
    <?php endfor; ?>
  </div>
  <div class="fl-col">
    <p class="fl-eyebrow fl-label"><?= e($profile['tagline']) ?></p>
    <h1 class="fl-h1"><?= e($profile['hero_title']) ?></h1>
    <aside class="fl-card" aria-label="Jersey terpilih">
      <div class="fl-tile" id="flTile">
        <?php for ($i = 1; $i <= 5; $i++): ?>
        <img class="fl-shot<?= $i === 1 ? ' is-on' : '' ?>" src="images/produk/jersey-0<?= $i ?>.jpg" alt="" decoding="async">
        <?php endfor; ?>
        <button class="fl-fav" id="flFav" aria-pressed="false" aria-label="Simpan jersey ini">♥</button>
      </div>
      <div class="fl-info" id="flInfo">
        <span class="fl-name" id="flName">JERSEY 01</span>
        <span class="fl-price" id="flPrice">Rp150.000</span>
      </div>
      <div class="fl-actions">
        <button class="fl-quick fl-line" id="flQuick" aria-haspopup="dialog">Lihat Cepat</button>
        <a class="fl-buy fl-dark" id="flBuy" href="katalog.php">Lihat Katalog</a>
      </div>
    </aside>
  </div>
  <div class="fl-side">
    <p class="fl-label">Lima Jersey / Satu Baris</p>
    <p class="fl-sub"><?= e($profile['short_desc']) ?></p>
  </div>
  <div class="fl-ctrl">
    <span class="fl-hint fl-label" id="flHint">Geser untuk Memajukan</span>
    <span class="fl-count fl-label"><b id="flCount">01</b> / 05</span>
    <span class="fl-ticks" id="flTicks"></span>
    <span class="fl-arrows">
      <button class="fl-arrow fl-line" data-dir="-1" aria-label="Jersey sebelumnya">←</button>
      <button class="fl-arrow fl-line" data-dir="1" aria-label="Jersey berikutnya">→</button>
    </span>
  </div>
  <dialog class="fl-qv" id="flQv" aria-labelledby="flQName">
    <div class="fl-panel">
      <div class="fl-qpic"><img id="flQShot" src="images/produk/jersey-01.jpg" alt=""></div>
      <div class="fl-qbody">
        <div class="fl-qtop"><span class="fl-label" id="flQLook">Look 01 / 05</span>
          <button class="fl-close fl-line" id="flClose" aria-label="Tutup">×</button></div>
        <h2 class="fl-qname" id="flQName">JERSEY 01</h2>
        <p class="fl-qprice" id="flQPrice">Rp150.000</p>
        <p class="fl-qdesc">Bahan dry-fit adem, jahitan rapi, cocok untuk latihan dan pertandingan.</p>
        <p class="fl-label" style="margin-top:18px">Ukuran</p>
        <div class="fl-sizes" id="flSizes">
          <?php foreach (['S','M','L','XL'] as $u): ?>
          <button class="fl-size" data-u="<?= $u ?>" aria-pressed="<?= $u === 'M' ? 'true' : 'false' ?>"><?= $u ?></button>
          <?php endforeach; ?>
        </div>
        <a class="fl-qbuy fl-dark" id="flQBuy" href="#" target="_blank" rel="noopener">Pesan via WhatsApp</a>
      </div>
    </div>
  </dialog>
  <p class="fl-sr" id="flLive" aria-live="polite"></p>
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
