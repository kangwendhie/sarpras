<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    header('Location: install.php');
    exit;
}

if ((int)setting('db_versi', '1') < DB_VERSI) {
    // Pembaruan aplikasi yang menambah tabel: perbarui database otomatis (data lama tetap).
    require BASE_PATH . '/database/migrate.php';
    try {
        migrate_db();
    } catch (Throwable $e) {
        error_log('Migrasi database gagal: ' . $e);
        abort(500, 'Pembaruan database gagal. Periksa log server atau hubungi administrator.');
    }
}

$routes = require BASE_PATH . '/app/routes.php';
$route = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
if ($route === '') {
    $route = user() ? 'dashboard' : 'login';
}

if (!isset($routes[$route])) {
    abort(404, 'Halaman yang Anda cari tidak tersedia.');
}

[$class, $method, $public] = $routes[$route] + [2 => false];

if (is_post()) {
    csrf_verify();
}
if (!$public && !user()) {
    if (!is_post()) {
        // Kembali ke halaman ini setelah masuk (mis. dari pindaian QR).
        $_SESSION['intended'] = (string)($_SERVER['QUERY_STRING'] ?? '');
    }
    flash('warning', 'Silakan masuk terlebih dahulu.');
    redirect('login');
}

if (!$public && (int)(user()['wajib_ganti_password'] ?? 0) === 1 && !in_array($route, ['profil', 'logout'], true)) {
    // Akun yang masih memakai kata sandi awal wajib menggantinya sebelum memakai aplikasi.
    redirect('profil');
}

try {
    $class::$method();
} catch (Throwable $e) {
    error_log((string)$e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (cfg('debug')) {
        throw $e;
    }
    abort(500, 'Terjadi kesalahan pada server. Silakan coba lagi atau hubungi administrator.');
}
