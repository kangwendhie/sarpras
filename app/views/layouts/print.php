<?php
/** @var string $content */
$logo = setting('logo');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Laporan') ?></title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/print.css') ?>">
</head>
<body class="<?= e($orientation ?? 'portrait') ?><?= !empty($tanpaKop) ? ' label-page' : '' ?>">
<div class="print-toolbar no-print">
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / Simpan PDF</button>
    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="history.length > 1 ? history.back() : window.close()"><i class="bi bi-arrow-left"></i> Kembali</button>
    <?= $toolbar ?? '' ?>
</div>
<div class="paper">
    <?php if (empty($tanpaKop)): ?>
    <header class="kop">
        <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Logo sekolah" class="kop-logo"><?php endif; ?>
        <div class="kop-text">
            <div class="kop-nama"><?= e(mb_strtoupper(setting('nama_sekolah', 'Nama Sekolah'))) ?></div>
            <div><?= e(setting('alamat')) ?><?= setting('kota') ? ', ' . e(setting('kota')) : '' ?></div>
            <div class="small">
                <?= setting('telepon') ? 'Telp. ' . e(setting('telepon')) : '' ?>
                <?= setting('email') ? ' · Email: ' . e(setting('email')) : '' ?>
                <?= setting('website') ? ' · ' . e(setting('website')) : '' ?>
            </div>
        </div>
    </header>
    <?php endif; ?>
    <?= $content ?>
    <?php if (empty($tanpaKop)): ?>
    <div class="print-meta">Dicetak dari SIM Sarpras oleh <?= e(user()['nama'] ?? '-') ?> pada <?= e(tgl(now(), true)) ?></div>
    <?php endif; ?>
</div>
<?php if (!empty($qr)): ?>
<script src="<?= asset('vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= asset('js/qr.js') ?>"></script>
<?php endif; ?>
</body>
</html>
