<?php
declare(strict_types=1);

/**
 * Instalasi database SIM Sarpras.
 *
 * Web : buka http://localhost/sarpras/install.php
 * CLI : php install.php [--demo] [--admin-password=RAHASIA]
 */
require __DIR__ . '/app/bootstrap.php';
require BASE_PATH . '/database/seed.php';
require BASE_PATH . '/database/migrate.php';

function run_install(string $adminPassword, bool $demo): void
{
    $schema = require BASE_PATH . '/database/schema.php';
    $pdo = DB::pdo();
    foreach ($schema(DB::driver()) as $sql) {
        $pdo->exec($sql);
    }
    DB::tx(static function () use ($adminPassword, $demo) {
        seed_default($adminPassword);
        if ($demo) {
            seed_demo();
        }
    });
    migrate_db();
    if (!is_dir(BASE_PATH . '/storage')) {
        mkdir(BASE_PATH . '/storage', 0775, true);
    }
    file_put_contents(BASE_PATH . '/storage/installed.lock', 'Terinstal: ' . now() . PHP_EOL);
}

if (PHP_SAPI === 'cli') {
    if (is_installed()) {
        fwrite(STDERR, "Aplikasi sudah terinstal. Hapus storage/installed.lock (dan database) untuk instal ulang.\n");
        exit(1);
    }
    $demo = in_array('--demo', $argv, true);
    $pass = 'admin123';
    foreach ($argv as $a) {
        if (str_starts_with($a, '--admin-password=')) {
            $pass = substr($a, 17);
        }
    }
    run_install($pass, $demo);
    echo "Instalasi selesai. Login: admin / $pass" . ($demo ? " (akun contoh berkata sandi: password)" : '') . "\n";
    exit(0);
}

$error = null;
$done = false;
if (!is_installed() && is_post()) {
    csrf_verify();
    $pass = (string)($_POST['password'] ?? '');
    if (strlen($pass) < 6) {
        $error = 'Kata sandi administrator minimal 6 karakter.';
    } elseif ($pass !== (string)($_POST['password2'] ?? '')) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } else {
        try {
            run_install($pass, !empty($_POST['demo']));
            $done = true;
        } catch (Throwable $e) {
            $error = 'Instalasi gagal: ' . $e->getMessage();
        }
    }
}
$driver = DB::driver();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalasi SIM Sarpras</title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
<main class="container py-5" style="max-width: 560px">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h1 class="h4 mb-1"><i class="bi bi-box-seam text-primary"></i> Instalasi SIM Sarpras</h1>
            <p class="text-muted small mb-4">Database: <strong><?= e(strtoupper($driver)) ?></strong>
                <?= $driver === 'sqlite' ? '(' . e(cfg('db.sqlite_path')) . ')' : '(' . e(cfg('db.database')) . ' @ ' . e(cfg('db.host')) . ')' ?></p>

            <?php if (is_installed() && !$done): ?>
                <div class="alert alert-info mb-3">Aplikasi sudah terinstal.</div>
                <a href="index.php" class="btn btn-primary">Buka Aplikasi</a>
            <?php elseif ($done): ?>
                <div class="alert alert-success">
                    <strong>Instalasi berhasil.</strong> Masuk dengan nama pengguna <code>admin</code> dan kata sandi yang Anda buat.
                    <?php if (!empty($_POST['demo'])): ?><br>Semua akun contoh memakai kata sandi <code>password</code>.<?php endif; ?>
                </div>
                <a href="index.php?r=login" class="btn btn-primary">Masuk ke Aplikasi</a>
            <?php else: ?>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="password">Kata sandi administrator <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" minlength="6" required autocomplete="new-password">
                        <div class="form-text">Nama pengguna administrator: <code>admin</code>. Minimal 6 karakter.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password2">Ulangi kata sandi <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password2" name="password2" required autocomplete="new-password">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="demo" value="1" id="demo">
                        <label class="form-check-label" for="demo">Isi dengan data contoh (jurusan, pengguna, inventaris, pengajuan)</label>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-database-check"></i> Instal Sekarang</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>
