<?php
// Pintu masuk PHP untuk Vercel (runtime vercel-php hanya menjalankan file di api/).
// Di WAMP file ini tidak dipakai, halaman PHP dibuka langsung seperti biasa.
$path = $_GET['path'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = '/' . ltrim((string) $path, '/');
$root = dirname(__DIR__);

$routes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/katalog.php' => 'katalog.php',
    '/about.php' => 'about.php',
    '/stores.php' => 'stores.php',
    '/product.php' => 'product.php',
    '/admin' => 'admin/index.php',
    '/admin/' => 'admin/index.php',
    '/admin/index.php' => 'admin/index.php',
];

if (!isset($routes[$path])) {
    http_response_code(404);
    echo 'Halaman tidak ditemukan.';
    exit;
}

$file = $root . '/' . $routes[$path];
chdir(dirname($file));
require $file;
