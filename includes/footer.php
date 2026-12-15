<?php
// Footer bersama semua halaman Suhe Jersey — isinya sama persis di mana pun.
$footerCategories = array_slice($categories, 1);
$footerDesc = trim((string) $profile['footer_desc']) !== '' ? $profile['footer_desc'] : $profile['short_desc'];
$footerCopyright = trim((string) $profile['footer_copyright']) !== ''
    ? str_replace(['{year}', '{store}'], [date('Y'), $storeName], $profile['footer_copyright'])
    : '© ' . date('Y') . ' ' . $storeName . ' — ' . $profile['topbar_text']
        . '. Profil dan katalog contoh, isinya bisa diubah lewat halaman admin.';
?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <div class="dummy-logo footer-dummy-logo" role="img" aria-label="Logo dummy"><span>Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></div>
      <h2><?= e($storeName) ?></h2>
      <p><?= e($footerDesc) ?></p>
    </div>
    <nav class="footer-col" aria-label="Tautan cepat">
      <h3><?= e($profile['footer_quick_heading']) ?></h3>
      <a href="index.php"><?= e(ucfirst(strtolower($profile['nav_home']))) ?></a>
      <a href="katalog.php"><?= e(ucfirst(strtolower($profile['nav_catalog']))) ?></a>
      <a href="about.php"><?= e(ucfirst(strtolower($profile['nav_about']))) ?></a>
      <a href="stores.php"><?= e(ucfirst(strtolower($profile['nav_stores']))) ?></a>
    </nav>
    <nav class="footer-col" aria-label="Kategori katalog">
      <h3><?= e($profile['footer_category_heading']) ?></h3>
      <?php foreach ($footerCategories as [$key, $label]): ?>
      <a href="katalog.php?kategori=<?= e($key) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="footer-col footer-contact">
      <h3><?= e($profile['footer_contact_heading']) ?></h3>
      <p><span>WhatsApp</span><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= e(waDisplay($wa)) ?></a></p>
      <p><span>Instagram</span><strong><?= e($profile['instagram']) ?></strong></p>
      <p><span>Alamat</span><strong><?= e($profile['address']) ?></strong></p>
      <p><span>Jam Buka</span><strong><?= e($profile['hours']) ?></strong></p>
      <?php if ($marketplaces): ?>
      <p><span>Toko Online</span>
        <?php foreach ($marketplaces as [$mpName, $mpUrl]): ?>
        <a href="<?= e($mpUrl) ?>" target="_blank" rel="noopener"><?= e($mpName) ?></a>
        <?php endforeach; ?>
      </p>
      <?php endif; ?>
    </div>
  </div>
  <div class="footer-bottom">
    <p><?= e($footerCopyright) ?></p>
  </div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<script>
window.SUHE = {
  wa: <?= json_encode($wa) ?>,
  storeName: <?= json_encode($storeName, JSON_UNESCAPED_UNICODE) ?>,
  waGreeting: <?= json_encode($profile['wa_greeting'], JSON_UNESCAPED_UNICODE) ?>,
  rates: {
    USD: <?= json_encode((float) $profile['rate_usd']) ?>,
    SGD: <?= json_encode((float) $profile['rate_sgd']) ?>,
    MYR: <?= json_encode((float) $profile['rate_myr']) ?>
  },
  priceFilter: {
    low: <?= json_encode((float) $profile['price_filter_low']) ?>,
    high: <?= json_encode((float) $profile['price_filter_high']) ?>
  },
  sizeGuide: {
    title: <?= json_encode($profile['size_guide_title'], JSON_UNESCAPED_UNICODE) ?>,
    intro: <?= json_encode($profile['size_guide_intro'], JSON_UNESCAPED_UNICODE) ?>,
    header: <?= json_encode($sizeGuideHeader, JSON_UNESCAPED_UNICODE) ?>,
    rows: <?= json_encode($sizeGuideRows, JSON_UNESCAPED_UNICODE) ?>,
    note: <?= json_encode($profile['size_guide_note'], JSON_UNESCAPED_UNICODE) ?>
  },
  products: <?= json_encode(array_values($products), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="script.js?v=11"></script>
</body>
</html>
