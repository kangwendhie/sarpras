<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_VERSION', '1.10.0');

$configFile = is_file(BASE_PATH . '/config.php') ? BASE_PATH . '/config.php' : BASE_PATH . '/config.sample.php';
$GLOBALS['__config'] = require $configFile;

date_default_timezone_set($GLOBALS['__config']['timezone'] ?? 'Asia/Jakarta');

if (!empty($GLOBALS['__config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('SARPRASSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

require BASE_PATH . '/app/constants.php';
require BASE_PATH . '/app/helpers.php';
require BASE_PATH . '/app/DB.php';
require BASE_PATH . '/app/Auth.php';
require BASE_PATH . '/app/PengajuanService.php';
require BASE_PATH . '/app/Arsip.php';
require BASE_PATH . '/app/Xlsx.php';
require BASE_PATH . '/app/PegawaiImpor.php';
require BASE_PATH . '/app/PegawaiLog.php';
require BASE_PATH . '/app/Penomoran.php';

spl_autoload_register(static function (string $class): void {
    $file = BASE_PATH . '/app/Controllers/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});
