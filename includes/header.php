<?php
// Header bersama semua halaman Suhe Jersey: data, navbar, mata uang.
// Halaman pemakai mengatur $pageTitle dan $activePage sebelum include file ini.
$dataFile = __DIR__ . '/../data/products.json';
$data = ['wa' => '6281234567890', 'products' => []];
if (is_file($dataFile)) {
    $decoded = json_decode((string) file_get_contents($dataFile), true);
    if (is_array($decoded)) $data = array_merge($data, $decoded);
}
// Katalog web hanya menampilkan produk terbit; draft hanya terlihat di admin.
$products = array_values(array_filter($data['products'] ?? [], function ($p) {
    return ($p['status'] ?? 'terbit') !== 'draft';
}));
$wa = preg_replace('/\D+/', '', (string) ($data['wa'] ?? '6281234567890'));
// Profil usaha: data asli belum ada, default-nya placeholder berlabel jelas.
// Isi aslinya diedit lewat admin/ menu Pengaturan Toko & Profil.
$profileDefaults = [
    'logo' => '',
    'store_name' => 'Suhe Jersey',
    'topbar_text' => 'SUHE OFFICIAL JERSEY STORE',
    'tagline' => 'Official Jersey Store',
    'meta_description' => 'Suhe Jersey — profil usaha dan katalog jersey. Lihat katalognya, pesan lewat WhatsApp atau toko online resmi yang tersedia.',
    'wa_greeting' => 'Halo SUHE, aku mau tanya-tanya soal jersey.',
    'nav_home' => 'BERANDA',
    'nav_catalog' => 'KATALOG',
    'nav_about' => 'ABOUT',
    'nav_stores' => 'STORES',
    'hero_title' => 'Suhe Jersey',
    'hero_button_catalog' => 'Lihat Katalog',
    'hero_button_wa' => 'Chat WhatsApp',
    'advantages_kicker' => 'Kenapa Suhe',
    'advantages_title' => 'Keunggulan Kami',
    'advantages_button_catalog' => 'Jelajahi Katalog Jersey',
    'advantages_button_about' => 'Profil Lengkap',
    'home_about_kicker' => 'About',
    'home_about_title' => 'Tentang Suhe Jersey',
    'home_about_text' => 'Kenali Suhe Jersey lebih dekat: profil usaha, visi, misi, dan keunggulan kami.',
    'home_about_button' => 'Baca Profil Lengkap',
    'home_contact_kicker' => 'Contact',
    'home_contact_title' => 'Hubungi Kami',
    'catalog_title' => 'Katalog Jersey',
    'catalog_subtitle' => 'Klik jersey untuk lihat detailnya, lalu pesan via WhatsApp atau toko online resmi.',
    'catalog_search_heading' => 'Pencarian',
    'catalog_search_placeholder' => 'Cari jersey...',
    'catalog_category_heading' => 'Kategori',
    'catalog_price_heading' => 'Harga',
    'catalog_empty_text' => 'Jersey yang kamu cari nggak ketemu. Coba kata kunci lain, atau reset filternya.',
    'cat_all' => 'Semua Jersey',
    'cat_new' => 'New Arrivals',
    'cat_indonesian' => 'Indonesian Clubs',
    'cat_goalkeeper' => 'Goalkeeper',
    'cat_custom' => 'Custom Jerseys',
    'cat_accessories' => 'Accessories',
    'cat_sale' => 'Sale / Outlet',
    'about_kicker' => 'About',
    'about_title' => 'Tentang Suhe Jersey',
    'about_subtitle' => '',
    'about_profile_heading' => 'Profil Usaha',
    'vision_label' => 'Visi',
    'mission_label' => 'Misi',
    'advantages_heading' => 'Keunggulan',
    'stores_kicker' => 'Stores',
    'stores_title' => 'Toko Suhe Jersey',
    'stores_subtitle' => 'Alamat, jam buka, dan kontak toko Suhe Jersey. Pemesanan bisa via WhatsApp atau toko online resmi kami.',
    'stores_note' => 'Buat order atau tanya stok, chat WhatsApp aja dulu ya — dibalas di jam operasional.',
    'product_related_title' => 'Jersey Sejenis',
    'product_order_button' => 'Pesan via WhatsApp',
    'product_note' => '',
    'product_notfound_title' => 'Jerseynya nggak ketemu',
    'product_notfound_text' => 'Produk yang kamu cari mungkin sudah dihapus atau tautannya salah. Balik ke katalog aja ya, masih banyak jersey lain.',
    'size_guide_title' => 'SIZE GUIDE',
    'size_guide_intro' => 'Panduan ukuran umum jersey (cm). Ukur lebar dada dan panjang badan, lalu cocokkan ke tabel ini.',
    'size_guide_header' => 'Ukuran | Lebar Dada | Panjang',
    'size_guide_rows' => "S | 48 | 68\nM | 51 | 70\nL | 54 | 72\nXL | 57 | 74",
    'size_guide_note' => 'Di antara dua ukuran? Ambil yang lebih besar biar tetap nyaman gerak.',
    'footer_desc' => '',
    'footer_quick_heading' => 'Tautan Cepat',
    'footer_category_heading' => 'Kategori',
    'footer_contact_heading' => 'Kontak',
    'footer_copyright' => '',
    'rate_usd' => '16000',
    'rate_sgd' => '12500',
    'rate_myr' => '3800',
    'price_filter_low' => '160000',
    'price_filter_high' => '170000',
    'short_desc' => 'PLACEHOLDER — deskripsi singkat usaha belum diisi data asli. Suhe Jersey menjual jersey dan sportswear; katalognya bisa dilihat di halaman Katalog dan order lanjut lewat WhatsApp.',
    'about' => "PLACEHOLDER — profil lengkap Suhe Jersey belum tersedia, jadi sengaja tidak dikarang.\nNanti bagian ini diisi cerita usaha, sejak kapan berdiri, dan jersey apa saja yang dijual, begitu data aslinya ada. Isinya bisa diganti lewat halaman admin.",
    'vision' => 'PLACEHOLDER — visi usaha belum diisi.',
    'mission' => 'PLACEHOLDER — misi usaha belum diisi.',
    'advantages' => "PLACEHOLDER — keunggulan 1, contoh: pilihan jersey lengkap\nPLACEHOLDER — keunggulan 2, contoh: bisa custom nama dan nomor\nPLACEHOLDER — keunggulan 3, contoh: harga bersaing\nPLACEHOLDER — keunggulan 4, contoh: order mudah lewat WhatsApp",
    'instagram' => '@username (placeholder)',
    'address' => 'PLACEHOLDER — alamat toko belum tersedia.',
    'hours' => 'PLACEHOLDER — jam operasional belum tersedia.',
    'link_tokopedia' => '',
    'link_shopee' => '',
    'link_tiktokshop' => '',
];
$profile = array_merge($profileDefaults, is_array($data['profile'] ?? null) ? $data['profile'] : []);
// Field kosong kembali ke tampilan bawaan, kecuali yang memang boleh kosong
// (logo = logo bawaan, link marketplace, deskripsi/copyright footer,
// subjudul About, catatan produk).
$allowEmpty = ['logo', 'link_tokopedia', 'link_shopee', 'link_tiktokshop',
    'footer_desc', 'footer_copyright', 'about_subtitle', 'product_note'];
foreach ($profileDefaults as $k => $v) {
    if (!in_array($k, $allowEmpty, true) && trim((string) ($profile[$k] ?? '')) === '') {
        $profile[$k] = $v;
    }
}
foreach (['rate_usd', 'rate_sgd', 'rate_myr', 'price_filter_low', 'price_filter_high'] as $k) {
    $num = (float) preg_replace('/[^0-9.]/', '', (string) $profile[$k]);
    $profile[$k] = $num > 0 ? $num : (float) $profileDefaults[$k];
}
if ($profile['price_filter_high'] <= $profile['price_filter_low']) {
    $profile['price_filter_low'] = (float) $profileDefaults['price_filter_low'];
    $profile['price_filter_high'] = (float) $profileDefaults['price_filter_high'];
}
// Logo: hasil upload admin di uploads/, kosong = logo bawaan.
$logo = trim((string) $profile['logo']);
if (!preg_match('#^(uploads|images)/[A-Za-z0-9._/-]+$#', $logo)
    || !is_file(__DIR__ . '/../' . $logo)) {
    $logo = 'images/logo-suhe.png';
}
$logoUrl = $logo;
$storeName = $profile['store_name'];
$waGreetingLink = 'https://wa.me/' . $wa . '?text=' . rawurlencode($profile['wa_greeting']);
// Panduan ukuran dari admin: satu baris per ukuran, kolom pisah tanda |.
$sizeGuideHeader = array_map('trim', explode('|', (string) $profile['size_guide_header']));
$sizeGuideRows = [];
foreach (preg_split('/\r?\n/', str_replace('\\n', "\n", (string) $profile['size_guide_rows'])) as $line) {
    $cols = array_map('trim', explode('|', trim($line)));
    if (count($cols) >= 2 && $cols[0] !== '') $sizeGuideRows[] = $cols;
}
if (!$sizeGuideRows) {
    $sizeGuideRows = [['S','48','68'], ['M','51','70'], ['L','54','72'], ['XL','57','74']];
}
$sizeOptions = array_column($sizeGuideRows, 0);
// Toko online resmi: tombolnya hanya tampil kalau tautannya diisi di admin.
$marketplaces = [];
foreach ([['Tokopedia', 'link_tokopedia'], ['Shopee', 'link_shopee'], ['TikTok Shop', 'link_tiktokshop']] as [$mpName, $mpKey]) {
    $mpUrl = trim((string) ($profile[$mpKey] ?? ''));
    if (preg_match('#^https?://#i', $mpUrl)) $marketplaces[] = [$mpName, $mpUrl];
}
$advantages = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $profile['advantages']))));
// Tampilan toko dibersihkan dari label PLACEHOLDER yang berulang; penanda
// "contoh" cukup satu kali di baris bawah footer. Data aslinya di admin
// tidak diubah, ini hanya lapisan tampilan.
$profileIsPlaceholder = strpos((string) $profile['short_desc'], 'PLACEHOLDER') !== false;
function cleanProfileText($s) {
    $s = preg_replace('/^PLACEHOLDER\s*—\s*(keunggulan \d+, contoh:\s*)?/mi', '', (string) $s);
    $s = preg_replace('/\s*\(placeholder\)/i', '', $s);
    return trim($s);
}
foreach (['short_desc', 'about', 'vision', 'mission', 'instagram', 'address', 'hours'] as $k) {
    $profile[$k] = cleanProfileText($profile[$k]);
}
$advantages = array_map(function ($a) {
    $a = cleanProfileText($a);
    return mb_strtoupper(mb_substr($a, 0, 1)) . mb_substr($a, 1);
}, $advantages);
function rupiah($n) { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }
function waDisplay($wa) {
    if (strpos($wa, '62') === 0) {
        $rest = substr($wa, 2);
        return '+62 ' . trim(chunk_split($rest, 4, '-'), '-');
    }
    return '+' . $wa;
}
function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
$customCategories = is_array($data['custom_categories'] ?? null) ? $data['custom_categories'] : [];
$badgeLabels = array_merge(['new' => 'NEW', 'sale' => 'SALE'],
    is_array($data['custom_badges'] ?? null) ? $data['custom_badges'] : []);
$categories = [
    ['all', $profile['cat_all']],
    ['new', $profile['cat_new']],
    ['indonesian-clubs', $profile['cat_indonesian']],
    ['goalkeeper', $profile['cat_goalkeeper']],
    ['custom-jerseys', $profile['cat_custom']],
    ['accessories', $profile['cat_accessories']],
    ['sale', $profile['cat_sale']],
];
foreach ($customCategories as $slug => $label) $categories[] = [$slug, $label];
// Kategori kosong (mis. Accessories sebelum ada produknya) disembunyikan
// dari menu supaya pengunjung tidak masuk ke daftar kosong.
$categories = array_values(array_filter($categories, function ($c) use ($products) {
    if (in_array($c[0], ['all', 'new', 'sale'], true)) return true;
    foreach ($products as $p) {
        if (($p['category'] ?? '') === $c[0]) return true;
    }
    return false;
}));
$activePage = $activePage ?? '';
if (empty($pageTitle)) {
    $pageTitle = !empty($pageTitleLabel)
        ? $pageTitleLabel . ' — ' . $storeName
        : $storeName . ' — ' . $profile['tagline'];
}
$navItems = [
    ['home', 'index.php', $profile['nav_home']],
    ['katalog', 'katalog.php', $profile['nav_catalog']],
    ['about', 'about.php', $profile['nav_about']],
    ['stores', 'stores.php', $profile['nav_stores']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($profile['meta_description']) ?>">
<meta name="theme-color" content="#0b2e1a">

<link rel="stylesheet" href="style.css?v=12">
</head>
<body>
<div class="pitch" aria-hidden="true">
  <svg viewBox="0 0 1600 1000" preserveAspectRatio="xMidYMid slice">
    <g fill="none" stroke="rgba(255,255,255,.28)" stroke-width="3">
      <line x1="800" y1="0" x2="800" y2="1000"/>
      <circle cx="800" cy="500" r="190"/>
      <circle cx="800" cy="500" r="5" fill="rgba(255,255,255,.35)"/>
      <rect x="-40" y="240" width="330" height="520"/>
      <rect x="-40" y="375" width="130" height="250"/>
      <rect x="1310" y="240" width="330" height="520"/>
      <rect x="1510" y="375" width="130" height="250"/>
      <path d="M290 425 A120 120 0 0 1 290 575"/>
      <path d="M1310 425 A120 120 0 0 0 1310 575"/>
    </g>
    <g fill="none" stroke="rgba(90,160,255,.30)" stroke-width="3">
      <path d="M0 880 Q800 640 1600 880"/>
      <path d="M0 120 Q800 360 1600 120"/>
    </g>
  </svg>
</div>

<header class="topbar">
  <a class="topbar-left" href="index.php" aria-label="<?= e($storeName) ?> — beranda"><?= e($profile['topbar_text']) ?></a>
  <nav class="topbar-nav" aria-label="Navigasi toko">
    <?php foreach ($navItems as [$key, $href, $label]): ?>
    <a href="<?= e($href) ?>"<?= $activePage === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <label class="currency-picker">
      <span class="sr-only">Pilih mata uang</span>
      <select id="currencySelect" aria-label="Pilih mata uang">
        <option value="IDR" selected>IDR</option>
        <option value="USD">USD</option>
        <option value="SGD">SGD</option>
        <option value="MYR">MYR</option>
      </select>
    </label>
  </nav>
</header>
