<?php
// Admin Suhe Jersey — kelola produk, nomor WA toko, dan user admin.
// User awal: username "admin", password di baris bawah ini.
// Setelah itu user dikelola dari menu Pengguna Admin di panel.
$ADMIN_PASSWORD = 'suhe123';

session_start();
$dataFile = __DIR__ . '/../data/products.json';
$usersFile = __DIR__ . '/../data/admin-users.json';
$logFile = __DIR__ . '/../data/admin-log.json';
$uploadDir = __DIR__ . '/../uploads';
$categories = [
    'indonesian-clubs' => 'Indonesian Clubs',
    'goalkeeper' => 'Goalkeeper',
    'custom-jerseys' => 'Custom Jerseys',
    'accessories' => 'Accessories',
];

function loadData($file) {
    $data = ['wa' => '6281234567890', 'products' => []];
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) $data = array_merge($data, $decoded);
    }
    return $data;
}
function saveData($file, $data) {
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0777, true);
    @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}
function loadUsers($file, $seedPassword) {
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded) && !empty($decoded)) return $decoded;
    }
    $users = [[
        'username' => 'admin',
        'password_hash' => password_hash($seedPassword, PASSWORD_DEFAULT),
        'created_at' => date('Y-m-d H:i:s'),
    ]];
    saveUsers($file, $users);
    return $users;
}
function saveUsers($file, $users) {
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0777, true);
    @file_put_contents($file, json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function loadLog($file) {
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) return $decoded;
    }
    return [];
}
function addLog($file, $username, $event) {
    $log = loadLog($file);
    array_unshift($log, [
        'time' => date('Y-m-d H:i:s'),
        'username' => $username !== '' ? $username : '-',
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '-',
    ]);
    $log = array_slice($log, 0, 200);
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0777, true);
    @file_put_contents($file, json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
function csrfField() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function checkCsrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Token keamanan tidak cocok. Balik ke admin dan coba lagi ya.');
    }
}

// Login juga disimpan di cookie bertanda tangan, supaya tetap masuk di Vercel
// (session file di serverless tidak selalu ketemu instance yang sama).
function authCookieValue($username, $secret) {
    return $username . '.' . hash_hmac('sha256', $username, $secret);
}
$cookieUser = '';
if (!empty($_COOKIE['suhe_admin_auth'])) {
    $parts = explode('.', (string) $_COOKIE['suhe_admin_auth'], 2);
    if (count($parts) === 2 && hash_equals(authCookieValue($parts[0], $ADMIN_PASSWORD), (string) $_COOKIE['suhe_admin_auth'])) {
        $cookieUser = $parts[0];
    }
}
$loggedIn = !empty($_SESSION['suhe_admin']) || $cookieUser !== '';
$error = '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);

$currentUser = $_SESSION['suhe_user'] ?? ($cookieUser !== '' ? $cookieUser : 'admin');

// ---- Login / logout ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $username = strtolower(trim((string) ($_POST['username'] ?? 'admin')));
    $password = (string) ($_POST['password'] ?? '');
    $found = null;
    foreach (loadUsers($usersFile, $ADMIN_PASSWORD) as $u) {
        if (($u['username'] ?? '') === $username) $found = $u;
    }
    if ($found && password_verify($password, $found['password_hash'] ?? '')) {
        $_SESSION['suhe_admin'] = true;
        $_SESSION['suhe_user'] = $username;
        setcookie('suhe_admin_auth', authCookieValue($username, $ADMIN_PASSWORD), [
            'expires' => time() + 60 * 60 * 24 * 7,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        addLog($logFile, $username, 'Login berhasil');
        header('Location: ./');
        exit;
    }
    addLog($logFile, $username, 'Login gagal');
    $error = 'Username atau password salah, coba lagi ya.';
}
if (($_GET['action'] ?? '') === 'logout') {
    if (!empty($_SESSION['suhe_user'])) addLog($logFile, $_SESSION['suhe_user'], 'Keluar');
    setcookie('suhe_admin_auth', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
    header('Location: ./');
    exit;
}


// Pengaturan dipecah per bagian: tiap bagian halaman + form + simpan sendiri,
// supaya tidak riweuh satu form raksasa. Kunci data tetap sama.
$settingsSections = [
    'identitas' => [
        'title' => 'Identitas & Logo',
        'desc' => 'Mengubah logo, nama toko, tagline, judul intro, dan label menu navbar di web.',
        'keys' => ['store_name','topbar_text','tagline','hero_title','meta_description',
            'wa_greeting','nav_home','nav_catalog','nav_about','nav_stores'],
    ],
    'profil' => [
        'title' => 'Profil Usaha',
        'desc' => 'Mengubah deskripsi usaha, visi, misi, keunggulan, dan info usaha di web.',
        'keys' => ['short_desc','about','vision','mission','advantages',
            'instagram','address','hours'],
    ],
    'beranda' => [
        'title' => 'Beranda',
        'desc' => 'Mengubah teks tombol dan ringkasan About/kontak di halaman utama.',
        'keys' => ['hero_button_catalog','hero_button_wa','advantages_kicker',
            'advantages_title','advantages_button_catalog','advantages_button_about',
            'home_about_kicker','home_about_title','home_about_text','home_about_button',
            'home_contact_kicker','home_contact_title'],
    ],
    'katalog' => [
        'title' => 'Katalog',
        'desc' => 'Mengubah judul katalog, label sidebar/filter, label kategori, dan batas filter harga.',
        'keys' => ['catalog_title','catalog_subtitle','catalog_search_heading',
            'catalog_search_placeholder','catalog_category_heading','catalog_price_heading',
            'catalog_empty_text','cat_all','cat_new','cat_indonesian','cat_goalkeeper',
            'cat_custom','cat_accessories','cat_sale'],
        'numbers' => ['price_filter_low' => 160000, 'price_filter_high' => 170000],
    ],
    'halaman' => [
        'title' => 'Halaman About, Stores & Produk',
        'desc' => 'Mengubah judul dan teks halaman About, Stores, dan halaman produk.',
        'keys' => ['about_kicker','about_title','about_subtitle','about_profile_heading',
            'vision_label','mission_label','advantages_heading',
            'stores_kicker','stores_title',
            'stores_subtitle','stores_note','product_related_title',
            'product_order_button','product_note','product_notfound_title',
            'product_notfound_text'],
    ],
    'ukuran' => [
        'title' => 'Panduan Ukuran',
        'desc' => 'Mengubah tabel panduan ukuran dan pilihan ukuran di halaman produk.',
        'keys' => ['size_guide_title','size_guide_intro','size_guide_header',
            'size_guide_rows','size_guide_note'],
    ],
    'footer' => [
        'title' => 'Footer',
        'desc' => 'Mengubah deskripsi, judul kolom, dan copyright footer di semua halaman.',
        'keys' => ['footer_desc','footer_quick_heading','footer_category_heading',
            'footer_contact_heading','footer_copyright'],
    ],
    'kontak' => [
        'title' => 'Kontak & Toko Online',
        'desc' => 'Mengubah nomor WhatsApp toko dan link Tokopedia, Shopee, TikTok Shop.',
        'keys' => [],
        'links' => ['link_tokopedia','link_shopee','link_tiktokshop'],
    ],
    'mata-uang' => [
        'title' => 'Mata Uang',
        'desc' => 'Mengubah kurs USD, SGD, dan MYR untuk tampilan harga di katalog dan produk.',
        'keys' => [],
        'numbers' => ['rate_usd' => 16000, 'rate_sgd' => 12500, 'rate_myr' => 3800],
    ],
];

// Pengaturan yang ditampilkan dulu: hanya yang customer perlu ganti di web.
// Bagian lain tetap ada di kode, tinggal ditampilkan lagi kalau diminta.
$visibleSettings = ['identitas', 'profil', 'kontak', 'mata-uang'];
$settingsSections = array_filter($settingsSections, function ($key) use ($visibleSettings) {
    return in_array($key, $visibleSettings, true);
}, ARRAY_FILTER_USE_KEY);

// ---- Aksi admin (wajib login) ----
if ($loggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $data = loadData($dataFile);

    if ($action === 'add_user') {
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $users = loadUsers($usersFile, $ADMIN_PASSWORD);
        $exists = false;
        foreach ($users as $u) if (($u['username'] ?? '') === $username) $exists = true;
        if (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) {
            $_SESSION['notice'] = 'Username harus 3-30 karakter: huruf kecil, angka, titik, strip, atau underscore.';
        } elseif ($exists) {
            $_SESSION['notice'] = 'Username "' . $username . '" sudah dipakai.';
        } elseif (strlen($password) < 6) {
            $_SESSION['notice'] = 'Password user baru minimal 6 karakter.';
        } else {
            $users[] = ['username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at' => date('Y-m-d H:i:s')];
            saveUsers($usersFile, $users);
            addLog($logFile, $currentUser, 'Tambah user: ' . $username);
            $_SESSION['notice'] = 'User "' . $username . '" ditambahkan, sekarang bisa login ke admin.';
        }
        header('Location: ./?view=users');
        exit;
    }

    if ($action === 'delete_user') {
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $users = loadUsers($usersFile, $ADMIN_PASSWORD);
        if ($username === $currentUser) {
            $_SESSION['notice'] = 'Tidak bisa menghapus user yang sedang login.';
        } elseif (count($users) <= 1) {
            $_SESSION['notice'] = 'Tidak bisa menghapus user terakhir.';
        } else {
            $users = array_filter($users, function ($u) use ($username) {
                return ($u['username'] ?? '') !== $username;
            });
            saveUsers($usersFile, $users);
            addLog($logFile, $currentUser, 'Hapus user: ' . $username);
            $_SESSION['notice'] = 'User "' . $username . '" dihapus, tidak bisa login lagi.';
        }
        header('Location: ./?view=users');
        exit;
    }

    if ($action === 'reset_user_password') {
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['new_password'] ?? '');
        $users = loadUsers($usersFile, $ADMIN_PASSWORD);
        if (strlen($password) < 6) {
            $_SESSION['notice'] = 'Password baru minimal 6 karakter.';
        } else {
            $done = false;
            foreach ($users as &$u) {
                if (($u['username'] ?? '') === $username) {
                    $u['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                    $done = true;
                }
            }
            unset($u);
            if ($done) {
                saveUsers($usersFile, $users);
                addLog($logFile, $currentUser, 'Ganti password user: ' . $username);
                $_SESSION['notice'] = 'Password user "' . $username . '" diganti.';
            } else {
                $_SESSION['notice'] = 'User tidak ditemukan.';
            }
        }
        header('Location: ./?view=users');
        exit;
    }


    if ($action === 'update_user') {
        $old = strtolower(trim((string) ($_POST['old_username'] ?? '')));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['new_password'] ?? '');
        $users = loadUsers($usersFile, $ADMIN_PASSWORD);
        $exists = false;
        foreach ($users as $u) {
            if (($u['username'] ?? '') === $username && $username !== $old) $exists = true;
        }
        if (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) {
            $_SESSION['notice'] = 'Username harus 3-30 karakter: huruf kecil, angka, titik, strip, atau underscore.';
        } elseif ($exists) {
            $_SESSION['notice'] = 'Username "' . $username . '" sudah dipakai.';
        } elseif ($password !== '' && strlen($password) < 6) {
            $_SESSION['notice'] = 'Password baru minimal 6 karakter, atau kosongkan kalau tidak diganti.';
        } else {
            $done = false;
            foreach ($users as &$u) {
                if (($u['username'] ?? '') === $old) {
                    $u['username'] = $username;
                    if ($password !== '') $u['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                    $done = true;
                }
            }
            unset($u);
            if ($done) {
                saveUsers($usersFile, $users);
                if ($old === $currentUser) $_SESSION['suhe_user'] = $username;
                addLog($logFile, $currentUser, 'Ubah user: ' . $old . ' menjadi ' . $username);
                $_SESSION['notice'] = 'User "' . $username . '" tersimpan.';
            } else {
                $_SESSION['notice'] = 'User tidak ditemukan.';
            }
        }
        header('Location: ./?view=users');
        exit;
    }

    if ($action === 'save_settings' || $action === 'save_wa') {
        // Simpan HANYA bagian yang sedang dibuka, field bagian lain
        // tidak disentuh sama sekali.
        $sectionKey = (string) ($_POST['section'] ?? '');
        if ($action === 'save_wa') $sectionKey = 'kontak';
        if (!isset($settingsSections[$sectionKey])) $sectionKey = 'identitas';
        $section = $settingsSections[$sectionKey];
        $profileInput = is_array($data['profile'] ?? null) ? $data['profile'] : [];
        $ok = true;

        if ($sectionKey === 'kontak') {
            $wa = preg_replace('/\D+/', '', (string) ($_POST['wa'] ?? ''));
            if (strlen($wa) < 9) {
                $_SESSION['notice'] = 'Nomor WA tidak valid, pengaturan Kontak belum disimpan.';
                $ok = false;
            } else {
                $data['wa'] = $wa;
            }
        }

        if ($ok) {
            foreach ($section['keys'] as $key) {
                if (array_key_exists($key, $_POST)) {
                    $profileInput[$key] = trim((string) $_POST[$key]);
                }
            }
            foreach ($section['links'] ?? [] as $key) {
                if (!array_key_exists($key, $_POST)) continue;
                $url = trim((string) $_POST[$key]);
                if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
                $profileInput[$key] = preg_match('#^https?://[^\s]+$#i', $url) ? $url : '';
            }
            foreach ($section['numbers'] ?? [] as $key => $fallback) {
                if (!array_key_exists($key, $_POST)) continue;
                $num = (float) preg_replace('/[^0-9.]/', '', (string) $_POST[$key]);
                $profileInput[$key] = $num > 0 ? (string) $num : (string) $fallback;
            }
            if ($sectionKey === 'identitas') {
                // Logo: upload baru, atau kembali ke logo bawaan.
                // File logo lama tidak dihapus.
                if (!empty($_POST['reset_logo'])) {
                    $profileInput['logo'] = '';
                }
                if (!empty($_FILES['logo']['tmp_name'])
                    && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
                        || $_FILES['logo']['size'] > 5 * 1024 * 1024) {
                        $_SESSION['notice'] = 'Logo harus JPG/PNG/WebP dan maksimal 5 MB. Pengaturan lain di bagian ini tetap disimpan.';
                    } else {
                        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);
                        $filename = 'logo-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                        if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . '/' . $filename)) {
                            $profileInput['logo'] = 'uploads/' . $filename;
                        }
                    }
                }
            }
            $data['profile'] = $profileInput;
            saveData($dataFile, $data);
            addLog($logFile, $currentUser, 'Ubah pengaturan: ' . $section['title']);
            if (empty($_SESSION['notice'])) {
                $_SESSION['notice'] = 'Pengaturan ' . $section['title'] . ' tersimpan.';
            }
        }
        header('Location: ./?view=settings-' . $sectionKey);
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $data['products'] = array_values(array_filter($data['products'], function ($p) use ($id) {
            return (int) $p['id'] !== $id;
        }));
        saveData($dataFile, $data);
        $_SESSION['notice'] = 'Produk dihapus.';
        header('Location: ./');
        exit;
    }


    if (in_array($action, ['add_category', 'delete_category', 'add_badge', 'delete_badge'], true)) {
        $isCategory = strpos($action, 'category') !== false;
        $key = $isCategory ? 'custom_categories' : 'custom_badges';
        if (!is_array($data[$key] ?? null)) $data[$key] = [];
        if (strpos($action, 'add_') === 0) {
            $label = trim((string) ($_POST['label'] ?? ''));
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($label)), '-');
            if ($label === '' || $slug === '') {
                $_SESSION['notice'] = 'Nama tidak boleh kosong.';
            } elseif (isset($data[$key][$slug]) || in_array($slug, ['all','new','sale','indonesian-clubs','goalkeeper','custom-jerseys','accessories'], true)) {
                $_SESSION['notice'] = '"' . $label . '" sudah ada.';
            } else {
                $data[$key][$slug] = $label;
                saveData($dataFile, $data);
                $_SESSION['notice'] = ($isCategory ? 'Kategori' : 'Badge') . ' "' . $label . '" ditambahkan.';
            }
        } else {
            $slug = (string) ($_POST['slug'] ?? '');
            if (isset($data[$key][$slug])) {
                $label = $data[$key][$slug];
                unset($data[$key][$slug]);
                saveData($dataFile, $data);
                $_SESSION['notice'] = ($isCategory ? 'Kategori' : 'Badge') . ' "' . $label . '" dihapus.';
            }
        }
        header('Location: ./?view=kategori');
        exit;
    }

    if ($action === 'save_product') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $price = (int) preg_replace('/\D+/', '', (string) ($_POST['price'] ?? '0'));
        $category = $_POST['category'] ?? 'indonesian-clubs';
        if (!isset($categories[$category])) $category = 'indonesian-clubs';
        $badge = $_POST['badge'] ?? '';
        $allowedBadges = array_merge(['', 'new', 'sale'],
            array_keys(is_array($data['custom_badges'] ?? null) ? $data['custom_badges'] : []));
        if (!in_array($badge, $allowedBadges, true)) $badge = '';
        $desc = trim((string) ($_POST['desc'] ?? ''));
        $status = ($_POST['status'] ?? 'terbit') === 'draft' ? 'draft' : 'terbit';

        if ($name === '' || $price <= 0) {
            $_SESSION['notice'] = 'Nama dan harga produk wajib diisi dengan benar.';
            header('Location: ./?view=' . ($id ? 'edit&id=' . $id : 'add'));
            exit;
        }

        // Foto: upload baru (opsional saat edit), wajib masuk akal saat tambah
        $image = trim((string) ($_POST['current_image'] ?? ''));
        if (!empty($_FILES['photo']['tmp_name']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed, true) || $_FILES['photo']['size'] > 5 * 1024 * 1024) {
                $_SESSION['notice'] = 'Foto harus JPG/PNG/WebP dan maksimal 5 MB.';
                header('Location: ./?view=' . ($id ? 'edit&id=' . $id : 'add'));
                exit;
            }
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);
            $filename = 'produk-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . '/' . $filename)) {
                $image = 'uploads/' . $filename;
            }
        }
        if ($image === '') $image = 'images/produk/jersey-01.jpg';

        if ($id > 0) {
            foreach ($data['products'] as &$p) {
                if ((int) $p['id'] === $id) {
                    $p = ['id' => $id, 'name' => $name, 'price' => $price, 'category' => $category,
                          'badge' => $badge, 'desc' => $desc, 'image' => $image, 'status' => $status];
                }
            }
            unset($p);
            $_SESSION['notice'] = 'Produk "' . $name . '" tersimpan.';
        } else {
            $maxId = 0;
            foreach ($data['products'] as $p) $maxId = max($maxId, (int) $p['id']);
            $data['products'][] = ['id' => $maxId + 1, 'name' => $name, 'price' => $price,
                'category' => $category, 'badge' => $badge, 'desc' => $desc, 'image' => $image, 'status' => $status];
            $_SESSION['notice'] = 'Produk "' . $name . '" ditambahkan.';
        }
        saveData($dataFile, $data);
        header('Location: ./');
        exit;
    }
}

$data = loadData($dataFile);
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
    'short_desc' => 'PLACEHOLDER — deskripsi singkat usaha belum diisi data asli. Suhe Jersey menjual jersey dan sportswear; katalognya bisa dilihat di bawah dan order lanjut lewat WhatsApp.',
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
$adminLogo = trim((string) ($profile['logo'] ?? ''));
if (!preg_match('#^(uploads|images)/[A-Za-z0-9._/-]+$#', $adminLogo)
    || !is_file(__DIR__ . '/../' . $adminLogo)) {
    $adminLogo = 'images/logo-suhe.png';
}
$adminStoreName = trim((string) ($profile['store_name'] ?? '')) !== ''
    ? $profile['store_name'] : 'Suhe Jersey';
$categories = [
    'indonesian-clubs' => $profile['cat_indonesian'] ?: 'Indonesian Clubs',
    'goalkeeper' => $profile['cat_goalkeeper'] ?: 'Goalkeeper',
    'custom-jerseys' => $profile['cat_custom'] ?: 'Custom Jerseys',
    'accessories' => $profile['cat_accessories'] ?: 'Accessories',
];
$customCategories = is_array($data['custom_categories'] ?? null) ? $data['custom_categories'] : [];
$customBadges = is_array($data['custom_badges'] ?? null) ? $data['custom_badges'] : [];
$categories = array_merge($categories, $customCategories);
$badgeLabels = array_merge(['new' => 'NEW', 'sale' => 'SALE'], $customBadges);
$adminUsers = loadUsers($usersFile, $ADMIN_PASSWORD);
$adminLog = loadLog($logFile);
$view = $_GET['view'] ?? 'list';
$editProduct = null;
if ($view === 'edit') {
    foreach ($data['products'] as $p) {
        if ((int) $p['id'] === (int) ($_GET['id'] ?? 0)) $editProduct = $p;
    }
    if (!$editProduct) $view = 'list';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin <?= e($adminStoreName) ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=23">
</head>
<body>
<?php if (!$loggedIn): ?>
<main class="login-wrap">
  <form class="login-card" method="post">
    <span class="dummy-logo admin-dummy-logo" role="img" aria-label="Logo">Logo</span>
    <h1>Admin <?= e($adminStoreName) ?></h1>
    <p>Masuk buat kelola produk, nomor WA toko, dan user admin.</p>
    <?php if ($error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endif; ?>
    <label>Username
      <input type="text" name="username" required autofocus autocomplete="username" value="admin">
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit" name="action" value="login" class="btn-primary">Masuk Admin</button>
    <a class="back-link" href="../">← Balik ke toko</a>
  </form>
</main>
<?php else: ?>
<header class="topbar">
  <div class="topbar-left">
    <a class="topbar-brand" href="./">
      <span class="dummy-logo admin-dummy-logo" role="img" aria-label="Logo">Logo</span>
      <span><?= e($adminStoreName) ?> <em>Admin</em></span>
    </a>
    <button class="icon-btn" id="sidebarToggle" type="button" aria-label="Buka/tutup menu samping">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="topbar-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="adminSearch" type="search" placeholder="Cari produk, kategori..." autocomplete="off">
      <span class="kbd">Ctrl K</span>
    </div>
  </div>
  <div class="topbar-right">
    <a class="topbar-store" href="../" target="_blank" rel="noopener">Lihat Toko ↗</a>
    <div class="user-chip">
      <span class="user-avatar"><?= e(strtoupper(substr($currentUser, 0, 1))) ?></span>
      <span class="user-meta"><strong><?= e($currentUser) ?></strong><small>Administrator</small></span>
    </div>
    <a class="icon-btn" href="./?action=logout" aria-label="Keluar" title="Keluar">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
    </a>
  </div>
</header>
<div class="admin-layout">
  <div class="sidebar-overlay" id="sidebarOverlay"></div>
  <aside class="admin-sidebar" id="adminSidebar">
    <p class="nav-section">Menu Utama</p>
    <nav>
      <a href="./" class="<?= $view === 'list' || $view === 'edit' ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>
        <span>Produk</span>
      </a>
      <a href="./?view=add" class="<?= $view === 'add' ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
        <span>Tambah Produk</span>
      </a>
    </nav>
    <?php $settingsOpen = $view === 'settings' || strpos($view, 'settings-') === 0; ?>
    <nav class="nav-accordion">
      <button type="button" class="nav-accordion-toggle<?= $settingsOpen ? ' is-active' : '' ?>"
        id="settingsToggle" aria-expanded="<?= $settingsOpen ? 'true' : 'false' ?>"
        aria-controls="settingsSubmenu" data-force-open="<?= $settingsOpen ? '1' : '0' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        <span>Pengaturan</span>
        <svg class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </button>
      <div class="nav-submenu<?= $settingsOpen ? ' is-open' : '' ?>" id="settingsSubmenu">
        <div class="nav-submenu-inner">
          <a href="./?view=settings" class="nav-sub<?= $view === 'settings' ? ' is-active' : '' ?>">
            <span>Semua Pengaturan</span>
          </a>
          <?php foreach ($settingsSections as $secKey => $sec): ?>
          <a href="./?view=settings-<?= e($secKey) ?>" class="nav-sub<?= $view === 'settings-' . $secKey ? ' is-active' : '' ?>">
            <span><?= e($sec['title']) ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </nav>
    <p class="nav-section">Akun &amp; Keamanan</p>
    <nav>
      <a href="./?view=kategori" class="<?= $view === 'kategori' ? 'is-active' : '' ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></svg><span>Kategori &amp; Badge</span></a>
      <a href="./?view=users" class="<?= $view === 'users' ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Pengguna Admin</span>
      </a>
      <a href="./?view=log" class="<?= $view === 'log' ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5M12 7v5l4 2"/></svg>
        <span>Riwayat Login</span>
      </a>
      <a href="../" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-7h-6v7H4a1 1 0 0 1-1-1z"/></svg>
        <span>Lihat Toko</span>
      </a>
    </nav>
    <div class="sidebar-card">
      <strong><?= e($profile['topbar_text'] ?: 'SUHE OFFICIAL') ?></strong>
      <p>Kelola katalog jersey, profil toko, dan user admin dari satu panel.</p>
      <a href="./?view=add">+ Produk Baru</a>
    </div>
  </aside>

  <main class="admin-main">
    <?php if ($notice): ?><p class="alert alert-ok"><?= e($notice) ?></p><?php endif; ?>

    <?php if ($view === 'list'): ?>
      <div class="page-head">
        <h2>Daftar Produk</h2>
        <a class="btn-primary" href="./?view=add">+ Tambah Produk</a>
      </div>
      <?php
        $totalProduk = count($data['products']);
        $totalNew = count(array_filter($data['products'], fn($x) => ($x['badge'] ?? '') === 'new'));
        $totalSale = count(array_filter($data['products'], fn($x) => ($x['badge'] ?? '') === 'sale'));
        $totalKategori = count(array_unique(array_column($data['products'], 'category')));
        // Daftar produk dibatasi per halaman biar ringkas, tidak memanjang.
        $perPage = 10;
        $totalPages = max(1, (int) ceil($totalProduk / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $pageProducts = array_slice($data['products'], ($page - 1) * $perPage, $perPage);
        $rangeStart = $totalProduk === 0 ? 0 : (($page - 1) * $perPage) + 1;
        $rangeEnd = min($totalProduk, $page * $perPage);
      ?>
      <div class="kpi-grid">
        <article class="kpi-card"><div><strong><?= $totalProduk ?></strong><span>Total Produk</span></div><i class="kpi-icon">▦</i></article>
        <article class="kpi-card"><div><strong><?= $totalNew ?></strong><span>New Arrivals</span></div><i class="kpi-icon">↗</i></article>
        <article class="kpi-card"><div><strong><?= $totalSale ?></strong><span>Sale / Outlet</span></div><i class="kpi-icon">%</i></article>
        <article class="kpi-card"><div><strong><?= $totalKategori ?></strong><span>Kategori Terisi</span></div><i class="kpi-icon">☰</i></article>
      </div>
      <p class="muted"><?= $totalProduk ?> produk tampil di toko. Nomor WA toko saat ini: <strong>+<?= e($data['wa']) ?></strong></p>
      <div class="table-wrap product-table-wrap">
      <table class="product-table">
        <thead><tr><th>Foto</th><th>Nama</th><th>Harga</th><th>Kategori</th><th>Badge</th><th>Status</th><th class="actions-head">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($pageProducts as $p): ?>
          <tr>
            <td><span class="dummy-photo admin-dummy-photo">Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span></td>
            <td><strong><?= e($p['name']) ?></strong></td>
            <td><?= rupiah($p['price']) ?></td>
            <td><?= e($categories[$p['category']] ?? $p['category']) ?></td>
            <td><?php if (!empty($p['badge'])): ?><span class="badge badge-<?= e($p['badge']) ?>"><?= e(strtoupper($badgeLabels[$p['badge']] ?? $p['badge'])) ?></span><?php else: ?><span class="muted">—</span><?php endif; ?></td>
            <td><?php if (($p['status'] ?? 'terbit') === 'draft'): ?><span class="badge badge-draft">DRAFT</span><?php else: ?><span class="badge badge-terbit">TERBIT</span><?php endif; ?></td>
            <td class="actions">
              <a class="btn-small btn-icon" href="./?view=edit&id=<?= (int) $p['id'] ?>" title="Edit produk" aria-label="Edit produk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></a>
              <form method="post" onsubmit="return confirm('Hapus produk <?= e(addslashes($p['name'])) ?>?')">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button type="submit" name="action" value="delete" class="btn-small btn-danger btn-icon" title="Hapus produk" aria-label="Hapus produk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <nav class="admin-pagination" aria-label="Halaman daftar produk">
        <span class="muted">Menampilkan <?= $rangeStart ?>-<?= $rangeEnd ?> dari <?= $totalProduk ?> produk</span>
        <span class="admin-page-btns">
          <a class="btn-small<?= $page <= 1 ? ' is-disabled' : '' ?>" href="./?page=<?= max(1, $page - 1) ?>" aria-label="Halaman sebelumnya">‹ Sebelumnya</a>
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a class="btn-small<?= $i === $page ? ' is-active' : '' ?>" href="./?page=<?= $i ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
          <?php endfor; ?>
          <a class="btn-small<?= $page >= $totalPages ? ' is-disabled' : '' ?>" href="./?page=<?= min($totalPages, $page + 1) ?>" aria-label="Halaman berikutnya">Berikutnya ›</a>
        </span>
      </nav>

    <?php elseif ($view === 'add' || $view === 'edit'): $p = $editProduct; ?>
      <div class="page-head"><h2><?= $p ? 'Edit Produk' : 'Tambah Produk' ?></h2></div>
      <form class="product-form" method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $p ? (int) $p['id'] : 0 ?>">
        <input type="hidden" name="current_image" value="<?= e($p['image'] ?? '') ?>">
        <label>Nama produk
          <input type="text" name="name" required value="<?= e($p['name'] ?? '') ?>" placeholder="Contoh: JERSEY 13">
        </label>
        <label>Harga (Rupiah, angka saja)
          <input type="number" name="price" required min="1" step="500" value="<?= e($p['price'] ?? '') ?>" placeholder="150000">
        </label>
        <label>Kategori
          <select name="category">
            <?php foreach ($categories as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= ($p['category'] ?? '') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Badge
          <select name="badge">
            <option value=""<?= empty($p['badge']) ? ' selected' : '' ?>>Tidak ada</option>
            <option value="new"<?= ($p['badge'] ?? '') === 'new' ? ' selected' : '' ?>>NEW (New Arrivals)</option>
            <option value="sale"<?= ($p['badge'] ?? '') === 'sale' ? ' selected' : '' ?>>SALE (Sale / Outlet)</option>
            <?php foreach ($customBadges as $slug => $label): ?>
            <option value="<?= e($slug) ?>"<?= ($p['badge'] ?? '') === $slug ? ' selected' : '' ?>><?= e(strtoupper($label)) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Status katalog
          <select name="status">
            <option value="terbit"<?= ($p['status'] ?? 'terbit') !== 'draft' ? ' selected' : '' ?>>Terbit — tampil di katalog web</option>
            <option value="draft"<?= ($p['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Draft — hanya di admin, belum tampil</option>
          </select>
        </label>
        <label>Deskripsi singkat
          <textarea name="desc" rows="3" placeholder="Cerita singkat jersey ini..."><?= e($p['desc'] ?? '') ?></textarea>
        </label>
        <label>Foto produk <?= $p ? '(kosongkan kalau tidak diganti)' : '' ?>
          <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
        </label>
        <?php if ($p): ?><span class="dummy-photo admin-dummy-preview">Foto bisa dimasukkan admin, sekarang hanya sebagai dummy</span><?php endif; ?>
        <div class="form-actions">
          <a class="btn-ghost" href="./">Batal</a>
          <button type="submit" name="action" value="save_product" class="btn-primary">Simpan Produk</button>
        </div>
      </form>


    <?php elseif ($view === 'kategori'): ?>
      <div class="page-head"><h2>Kategori &amp; Badge</h2></div>
      <p class="muted">Tambah kategori dan badge sendiri. Kategori baru langsung bisa dipilih di form produk dan tampil di katalog kalau ada produknya. Badge baru langsung bisa dipilih di form produk.</p>
      <div class="manage-grid">
        <section class="manage-card">
          <h3>Kategori</h3>
          <form method="post" class="inline-form">
            <?= csrfField() ?>
            <input type="text" name="label" required placeholder="Nama kategori baru">
            <button type="submit" name="action" value="add_category" class="btn-primary">+ Tambah</button>
          </form>
          <ul class="manage-list">
            <?php foreach ($categories as $slug => $label): ?>
            <li><span><?= e($label) ?></span>
              <?php if (isset($customCategories[$slug])): ?>
              <form method="post" onsubmit="return confirm('Hapus kategori <?= e(addslashes($label)) ?>?')">
                <?= csrfField() ?><input type="hidden" name="slug" value="<?= e($slug) ?>">
                <button type="submit" name="action" value="delete_category" class="btn-small btn-danger btn-icon" title="Hapus kategori" aria-label="Hapus kategori"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
              </form>
              <?php else: ?><span class="muted">bawaan</span><?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
        </section>
        <section class="manage-card">
          <h3>Badge</h3>
          <form method="post" class="inline-form">
            <?= csrfField() ?>
            <input type="text" name="label" required placeholder="Nama badge baru, mis. Promo">
            <button type="submit" name="action" value="add_badge" class="btn-primary">+ Tambah</button>
          </form>
          <ul class="manage-list">
            <?php foreach ($badgeLabels as $slug => $label): ?>
            <li><span class="badge badge-<?= e($slug) ?>"><?= e(strtoupper($label)) ?></span>
              <?php if (isset($customBadges[$slug])): ?>
              <form method="post" onsubmit="return confirm('Hapus badge <?= e(addslashes($label)) ?>?')">
                <?= csrfField() ?><input type="hidden" name="slug" value="<?= e($slug) ?>">
                <button type="submit" name="action" value="delete_badge" class="btn-small btn-danger btn-icon" title="Hapus badge" aria-label="Hapus badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
              </form>
              <?php else: ?><span class="muted">bawaan</span><?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
        </section>
      </div>

    <?php elseif ($view === 'users'): ?>
      <div class="page-head"><h2>Pengguna Admin</h2></div>
      <p class="muted">User di sini yang bisa login ke halaman admin. Password tersimpan terenkripsi (hash), tidak bisa dilihat siapa pun.</p>

      <div class="user-top-grid">
        <form class="user-card" method="post">
          <?= csrfField() ?>
          <h3>Tambah Admin</h3>
          <label>Username user baru
            <input type="text" name="username" required pattern="[a-z0-9_.-]{3,30}" placeholder="Contoh: kasir1">
          </label>
          <label>Password user baru (minimal 6 karakter)
            <input type="password" name="password" required minlength="6" autocomplete="new-password">
          </label>
          <button type="submit" name="action" value="add_user" class="btn-primary">+ Tambah User Admin</button>
        </form>

        <form class="user-card" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="username" value="<?= e($currentUser) ?>">
          <h3>Ganti Password</h3>
          <label>Username kamu
            <input type="text" value="<?= e($currentUser) ?>" disabled>
          </label>
          <label>Password baru (minimal 6 karakter)
            <input type="password" name="new_password" required minlength="6" autocomplete="new-password" placeholder="Password baru">
          </label>
          <button type="submit" name="action" value="reset_user_password" class="btn-primary">Ganti Password</button>
        </form>
      </div>

      <h3 class="user-list-title">User yang Sedang Login</h3>
      <div class="user-list">
        <?php foreach ($adminUsers as $u): ?>
        <div class="user-row">
          <form class="user-edit-form" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="old_username" value="<?= e($u['username']) ?>">
            <label>Nama User<?= $u['username'] === $currentUser ? ' (kamu)' : '' ?>
              <input type="text" name="username" required pattern="[a-z0-9_.-]{3,30}" value="<?= e($u['username']) ?>">
            </label>
            <label>Password Baru
              <input type="password" name="new_password" minlength="6" autocomplete="new-password" placeholder="Kosongkan kalau tidak diganti">
            </label>
            <div class="user-row-meta">Dibuat: <?= e($u['created_at'] ?? '-') ?></div>
            <button type="submit" name="action" value="update_user" class="btn-primary">Simpan</button>
          </form>
          <?php if ($u['username'] === $currentUser): ?>
            <span class="muted user-login-note">Sedang login</span>
          <?php else: ?>
          <form method="post" class="user-delete-form" onsubmit="return confirm('Hapus user <?= e(addslashes($u['username'])) ?>? Dia tidak bisa login lagi.')">
            <?= csrfField() ?>
            <input type="hidden" name="username" value="<?= e($u['username']) ?>">
            <button type="submit" name="action" value="delete_user" class="btn-small btn-danger btn-icon" title="Hapus user" aria-label="Hapus user"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>

    <?php elseif ($view === 'log'): ?>
      <div class="page-head"><h2>Riwayat Login/Keluar</h2></div>
      <p class="muted">Catatan siapa login, keluar, gagal login, dan perubahan user admin. Ditampilkan 200 catatan terakhir.</p>
      <div class="table-wrap log-table-wrap">
      <table class="log-table">
        <thead><tr><th>Waktu</th><th>User</th><th>Kejadian</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (!$adminLog): ?>
          <tr><td colspan="4" class="muted">Belum ada catatan. Nanti login/keluar berikutnya muncul di sini.</td></tr>
        <?php endif; ?>
        <?php foreach ($adminLog as $row): ?>
          <tr>
            <td data-label="Waktu"><?= e($row['time'] ?? '-') ?></td>
            <td data-label="User"><strong><?= e($row['username'] ?? '-') ?></strong></td>
            <td data-label="Kejadian"><?= e($row['event'] ?? '-') ?></td>
            <td data-label="IP"><?= e($row['ip'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>

    <?php elseif ($view === 'settings'): ?>
      <div class="page-head"><h2>Pengaturan</h2></div>
      <p class="muted">Pengaturannya dipecah per bagian biar tidak riweuh. Pilih bagian
      yang mau diubah, simpan di halamannya sendiri — bagian lain tidak ikut berubah.</p>
      <div class="settings-index">
        <?php foreach ($settingsSections as $secKey => $sec): ?>
        <a class="settings-card" href="./?view=settings-<?= e($secKey) ?>">
          <strong><?= e($sec['title']) ?></strong>
          <span><?= e($sec['desc']) ?></span>
          <span class="settings-card-open">Buka pengaturan &rarr;</span>
        </a>
        <?php endforeach; ?>
      </div>

    <?php elseif (strpos($view, 'settings-') === 0
        && isset($settingsSections[substr($view, 9)])):
        $secKey = substr($view, 9);
        $sec = $settingsSections[$secKey]; ?>
      <div class="page-head"><h2>Pengaturan: <?= e($sec['title']) ?></h2></div>
      <p class="muted"><?= e($sec['desc']) ?> Kosongkan field teks untuk kembali
      ke tampilan bawaan.</p>
      <?php
        $tf = function ($key, $label, $hint = '') use ($profile) {
            echo '<label>' . e($label)
                . '<input type="text" name="' . e($key) . '" value="' . e($profile[$key] ?? '') . '">'
                . ($hint !== '' ? '<small class="field-hint">' . e($hint) . '</small>' : '')
                . '</label>';
        };
        $ta = function ($key, $label, $rows = 3, $hint = '') use ($profile) {
            echo '<label>' . e($label)
                . '<textarea name="' . e($key) . '" rows="' . (int) $rows . '">'
                . e($profile[$key] ?? '') . '</textarea>'
                . ($hint !== '' ? '<small class="field-hint">' . e($hint) . '</small>' : '')
                . '</label>';
        };
      ?>
      <form class="product-form settings-form" method="post" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="section" value="<?= e($secKey) ?>">

        <?php if ($secKey === 'identitas'): ?>
        <fieldset class="settings-group">
          <legend>Identitas &amp; Logo</legend>
          <div class="logo-setting">
            <span class="dummy-logo admin-dummy-preview">Logo</span>
            <div>
              <label>Logo toko (JPG/PNG/WebP, maks 5 MB)
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">
                <small class="field-hint">Nanti tampil di web kalau foto sudah diaktifkan. Sekarang web dan admin hanya dummy, tanpa foto.</small>
              </label>
              <?php if (!empty($profile['logo'])): ?>
              <label class="check-label">
                <input type="checkbox" name="reset_logo" value="1"> Kembali ke logo bawaan
              </label>
              <?php endif; ?>
            </div>
          </div>
          <?php
            $tf('store_name', 'Nama toko / brand');
            $tf('topbar_text', 'Teks kiri atas navbar', 'Contoh: SUHE OFFICIAL JERSEY STORE');
            $tf('tagline', 'Tagline / kicker kecil di beranda');
            $tf('hero_title', 'Judul besar intro beranda');
            $ta('meta_description', 'Deskripsi web untuk Google (meta description)', 2);
            $tf('wa_greeting', 'Pesan sapaan awal WhatsApp');
            $tf('nav_home', 'Menu navbar: Beranda');
            $tf('nav_catalog', 'Menu navbar: Katalog');
            $tf('nav_about', 'Menu navbar: About');
            $tf('nav_stores', 'Menu navbar: Stores');
          ?>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'profil'): ?>
        <fieldset class="settings-group">
          <legend>Profil Usaha</legend>
          <?php
            $ta('short_desc', 'Deskripsi singkat (intro beranda, About, footer)');
            $ta('about', 'Deskripsi lengkap / Tentang', 5);
            $ta('vision', 'Visi', 2);
            $ta('mission', 'Misi', 3);
            $ta('advantages', 'Keunggulan (satu poin per baris)', 5);
            $tf('instagram', 'Instagram');
            $ta('address', 'Alamat toko', 2);
            $tf('hours', 'Jam operasional');
          ?>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'beranda'): ?>
        <fieldset class="settings-group">
          <legend>Beranda</legend>
          <?php
            $tf('hero_button_catalog', 'Tombol intro: ke katalog');
            $tf('hero_button_wa', 'Tombol intro: WhatsApp');
            $tf('advantages_kicker', 'Keunggulan: kicker kecil');
            $tf('advantages_title', 'Keunggulan: judul');
            $tf('advantages_button_catalog', 'Keunggulan: tombol katalog');
            $tf('advantages_button_about', 'Keunggulan: tombol profil');
            $tf('home_about_kicker', 'Ringkasan About: kicker kecil');
            $tf('home_about_title', 'Ringkasan About: judul');
            $ta('home_about_text', 'Ringkasan About: teks', 2);
            $tf('home_about_button', 'Ringkasan About: tombol');
            $tf('home_contact_kicker', 'Ringkasan kontak beranda: kicker kecil');
            $tf('home_contact_title', 'Ringkasan kontak beranda: judul');
          ?>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'katalog'): ?>
        <fieldset class="settings-group">
          <legend>Katalog</legend>
          <?php
            $tf('catalog_title', 'Judul katalog');
            $ta('catalog_subtitle', 'Subjudul katalog', 2);
            $tf('catalog_search_heading', 'Sidebar: judul pencarian');
            $tf('catalog_search_placeholder', 'Sidebar: teks di kotak pencarian');
            $tf('catalog_category_heading', 'Sidebar: judul kategori');
            $tf('catalog_price_heading', 'Sidebar: judul harga');
            $ta('catalog_empty_text', 'Teks kalau produk tidak ketemu', 2);
            $tf('cat_all', 'Label kategori: semua');
            $tf('cat_new', 'Label kategori: new arrivals');
            $tf('cat_indonesian', 'Label kategori: klub Indonesia');
            $tf('cat_goalkeeper', 'Label kategori: kiper');
            $tf('cat_custom', 'Label kategori: custom');
            $tf('cat_accessories', 'Label kategori: aksesoris');
            $tf('cat_sale', 'Label kategori: sale');
          ?>
          <label>Batas bawah filter harga (Rupiah)
            <input type="number" name="price_filter_low" min="1" step="1000" value="<?= e($profile['price_filter_low']) ?>">
          </label>
          <label>Batas atas filter harga (Rupiah)
            <input type="number" name="price_filter_high" min="1" step="1000" value="<?= e($profile['price_filter_high']) ?>">
          </label>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'halaman'): ?>
        <fieldset class="settings-group">
          <legend>Halaman About, Stores &amp; Produk</legend>
          <?php
            $tf('about_kicker', 'About: kicker kecil');
            $tf('about_title', 'About: judul halaman');
            $ta('about_subtitle', 'About: subjudul (kosong = deskripsi singkat)', 2);
            $tf('about_profile_heading', 'About: judul profil usaha');
            $tf('vision_label', 'About: label visi');
            $tf('mission_label', 'About: label misi');
            $tf('advantages_heading', 'About: judul keunggulan');
            $tf('stores_kicker', 'Stores: kicker kecil');
            $tf('stores_title', 'Stores: judul halaman');
            $ta('stores_subtitle', 'Stores: subjudul', 2);
            $ta('stores_note', 'Stores: catatan di bawah info toko', 2);
            $tf('product_related_title', 'Produk: judul jersey sejenis');
            $tf('product_order_button', 'Produk: tombol pesan WhatsApp');
            $ta('product_note', 'Produk: catatan di bawah tombol pesan (kosong = bawaan)', 2);
            $tf('product_notfound_title', 'Produk tidak ditemukan: judul');
            $ta('product_notfound_text', 'Produk tidak ditemukan: teks', 2);
          ?>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'ukuran'): ?>
        <fieldset class="settings-group">
          <legend>Panduan Ukuran</legend>
          <?php
            $tf('size_guide_title', 'Judul panduan ukuran');
            $ta('size_guide_intro', 'Teks pembuka panduan ukuran', 2);
            $tf('size_guide_header', 'Kepala tabel (pisah kolom dengan tanda |)', 'Contoh: Ukuran | Lebar Dada | Panjang');
            $ta('size_guide_rows', 'Isi tabel ukuran', 5,
                'Satu baris per ukuran, kolom dipisah tanda |. Contoh baris: M | 51 | 70 — kolom pertama jadi pilihan ukuran di halaman produk.');
            $ta('size_guide_note', 'Catatan di bawah tabel ukuran', 2);
          ?>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'footer'): ?>
        <fieldset class="settings-group">
          <legend>Footer</legend>
          <?php
            $ta('footer_desc', 'Deskripsi singkat footer (kosong = deskripsi singkat profil)', 2);
            $tf('footer_quick_heading', 'Judul kolom tautan cepat');
            $tf('footer_category_heading', 'Judul kolom kategori');
            $tf('footer_contact_heading', 'Judul kolom kontak');
            $ta('footer_copyright', 'Teks baris bawah / copyright (kosong = bawaan)', 2,
                'Boleh pakai {year} untuk tahun dan {store} untuk nama toko.');
          ?>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'kontak'): ?>
        <fieldset class="settings-group">
          <legend>Kontak &amp; Toko Online</legend>
          <label>Nomor WhatsApp toko (format internasional, contoh 62812xxxxxxx)
            <input type="tel" name="wa" required value="<?= e($data['wa']) ?>">
            <small class="field-hint">Dipakai tombol Chat WhatsApp dan Pesan via WhatsApp. Web ini profil + katalog saja, pemesanan lewat WA atau toko online.</small>
          </label>
          <label>Link Tokopedia (kosongkan kalau belum ada — tombolnya tidak tampil)
            <input type="url" name="link_tokopedia" value="<?= e($profile['link_tokopedia']) ?>" placeholder="https://www.tokopedia.com/namatoko">
          </label>
          <label>Link Shopee (kosongkan kalau belum ada)
            <input type="url" name="link_shopee" value="<?= e($profile['link_shopee']) ?>" placeholder="https://shopee.co.id/namatoko">
          </label>
          <label>Link TikTok Shop (kosongkan kalau belum ada)
            <input type="url" name="link_tiktokshop" value="<?= e($profile['link_tiktokshop']) ?>" placeholder="https://www.tiktok.com/@namatoko">
          </label>
        </fieldset>
        <?php endif; ?>

        <?php if ($secKey === 'mata-uang'): ?>
        <fieldset class="settings-group">
          <legend>Mata Uang</legend>
          <p class="muted">Kurs contoh untuk tampilan harga: berapa Rupiah untuk 1 mata uang asing.</p>
          <label>1 USD = Rp
            <input type="number" name="rate_usd" min="1" step="any" value="<?= e($profile['rate_usd']) ?>">
          </label>
          <label>1 SGD = Rp
            <input type="number" name="rate_sgd" min="1" step="any" value="<?= e($profile['rate_sgd']) ?>">
          </label>
          <label>1 MYR = Rp
            <input type="number" name="rate_myr" min="1" step="any" value="<?= e($profile['rate_myr']) ?>">
          </label>
        </fieldset>
        <?php endif; ?>

        <div class="form-actions">
          <a class="btn-ghost" href="./?view=settings">← Semua Pengaturan</a>
          <button type="submit" name="action" value="save_settings" class="btn-primary">Simpan <?= e($sec['title']) ?></button>
        </div>
      </form>
    <?php endif; ?>
  </main>
</div>
<?php endif; ?>
<script>
(function () {
  var toggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('adminSidebar');
  var overlay = document.getElementById('sidebarOverlay');
  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('is-open');
    if (overlay) overlay.classList.remove('is-open');
  }
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      if (window.innerWidth <= 920) {
        sidebar.classList.toggle('is-open');
        if (overlay) overlay.classList.toggle('is-open');
      } else {
        document.body.classList.toggle('sidebar-collapsed');
      }
    });
  }
  if (overlay) overlay.addEventListener('click', closeSidebar);

  var settingsToggle = document.getElementById('settingsToggle');
  var settingsSubmenu = document.getElementById('settingsSubmenu');
  if (settingsToggle && settingsSubmenu) {
    var setSettingsOpen = function (open) {
      settingsSubmenu.classList.toggle('is-open', open);
      settingsToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    // Di halaman pengaturan: otomatis terbuka. Di halaman lain: ikuti
    // pilihan terakhir pengguna, kalau belum pernah memilih ya tertutup.
    if (settingsToggle.dataset.forceOpen !== '1') {
      try {
        setSettingsOpen(localStorage.getItem('suheSettingsOpen') === '1');
      } catch (e) { setSettingsOpen(false); }
    }
    settingsToggle.addEventListener('click', function () {
      var open = !settingsSubmenu.classList.contains('is-open');
      setSettingsOpen(open);
      try { localStorage.setItem('suheSettingsOpen', open ? '1' : '0'); } catch (e) {}
    });
  }

  var search = document.getElementById('adminSearch');
  if (search) {
    document.addEventListener('keydown', function (event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        search.focus();
      }
    });
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      document.querySelectorAll('.admin-main tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
    search.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !document.querySelector('.admin-main tbody')) {
        window.location.href = './';
      }
    });
  }
})();
</script>
</body>
</html>
