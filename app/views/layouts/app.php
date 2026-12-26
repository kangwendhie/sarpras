<?php
/** @var string $content */
$u = user();
$r = (string)($_GET['r'] ?? 'dashboard');
$menunggu = PengajuanService::jumlahMenunggu($u);
$isActive = static function (string ...$prefixes) use ($r): string {
    foreach ($prefixes as $p) {
        if ($r === $p || ($p !== 'pengajuan' && str_starts_with($r, $p . '/'))) {
            return ' active';
        }
    }
    return '';
};
$menu = [];
$menu[] = ['Utama', null, null];
$menu[] = ['Dashboard', 'dashboard', 'speedometer2'];
$menu[] = ['Data Inventaris', 'inventaris', 'box-seam'];
if (pegawai_saya_id()) {
    $menu[] = ['Data Pribadi Saya', 'data-saya', 'person-badge'];
}
$menu[] = ['Pengajuan Belanja', null, null];
if (has_role(...ROLES_PENGAJU)) {
    $menu[] = ['Pengajuan Saya', 'pengajuan', 'cart-plus', ['pengajuan/form']];
}
if (has_role('kajur', 'sarpras')) {
    $menu[] = ['Verifikasi', 'verifikasi', 'patch-check', [], $menunggu];
}
if (has_role('kajur', ...ROLES_PIMPINAN)) {
    $menu[] = [has_role('kajur') ? 'Pengajuan Jurusan' : 'Semua Pengajuan', 'pengajuan/semua', 'collection'];
}
if (has_role('sarpras', 'admin')) {
    $menu[] = ['Periode & Cut Off', 'periode', 'calendar-range'];
}
if (has_role('kajur', ...ROLES_PIMPINAN)) {
    $menu[] = ['Laporan', null, null];
    $menu[] = ['Laporan', 'laporan', 'file-earmark-bar-graph'];
}
if (has_role('sarpras', 'admin')) {
    $menu[] = ['Pengelolaan', null, null];
    $menu[] = ['Data Master', 'master', 'database'];
    $menu[] = ['Pengaturan Penomoran', 'penomoran', 'hash'];
}
if (has_role('admin')) {
    $menu[] = ['Pengguna', 'pengguna', 'people'];
    $menu[] = ['Pengaturan Sekolah', 'pengaturan', 'gear'];
}
if (has_role(...ROLES_KEPEGAWAIAN_LIHAT)) {
    $menu[] = ['Kepegawaian', null, null];
    $menu[] = ['Guru & Karyawan', 'pegawai', 'person-vcard'];
    $skMenunggu = has_role(...ROLES_KEPEGAWAIAN_KELOLA) ? SkController::jumlahMenunggu() : ['pengangkatan' => 0, 'mengajar' => 0];
    $menu[] = ['SK Pengangkatan', 'sk/pengangkatan', 'file-earmark-text', [], $skMenunggu['pengangkatan']];
    $menu[] = ['SK Mengajar', 'sk/mengajar', 'journal-bookmark', [], $skMenunggu['mengajar']];
    $menu[] = ['Laporan Kepegawaian', 'kepegawaian/laporan', 'printer'];
}
$logo = setting('logo');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Dashboard') . ' · ' . app_name()) ?></title>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<a href="#main" class="visually-hidden-focusable skip-link">Lewati ke konten</a>
<div class="app-shell">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menu utama">
        <div class="sidebar-brand">
            <?php if ($logo): ?>
                <img src="<?= e($logo) ?>" alt="" class="brand-logo">
            <?php else: ?>
                <span class="brand-icon"><i class="bi bi-buildings"></i></span>
            <?php endif; ?>
            <div class="lh-sm">
                <div class="fw-semibold">SIM Sarpras</div>
                <div class="small opacity-75 text-truncate" style="max-width: 170px"><?= e(setting('nama_sekolah', 'Sekolah')) ?></div>
            </div>
            <button type="button" class="btn-close btn-close-white ms-auto d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as $m): ?>
                <?php if ($m[1] === null): ?>
                    <div class="nav-heading"><?= e($m[0]) ?></div>
                <?php else: ?>
                    <a class="nav-link<?= $isActive($m[1], ...($m[3] ?? [])) ?>"
                       href="<?= e(url($m[1])) ?>"<?= $isActive($m[1], ...($m[3] ?? [])) ? ' aria-current="page"' : '' ?>>
                        <i class="bi bi-<?= e($m[2]) ?>"></i><span><?= e($m[0]) ?></span>
                        <?php if (!empty($m[4])): ?><span class="badge rounded-pill text-bg-warning ms-auto"><?= (int)$m[4] ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="fw-semibold text-truncate d-none d-sm-block"><?= e($title ?? '') ?></div>
            <div class="dropdown ms-auto">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span>
                    <span class="text-start lh-sm d-none d-md-block">
                        <span class="d-block small fw-semibold"><?= e($u['nama']) ?></span>
                        <span class="d-block text-muted" style="font-size: .75rem"><?= e(role_label($u['role'])) ?><?= $u['jurusan_kode'] ? ' · ' . e($u['jurusan_kode']) : '' ?></span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if (pegawai_saya_id()): ?>
                        <li><a class="dropdown-item" href="<?= e(url('data-saya')) ?>"><i class="bi bi-person-badge me-2"></i>Data Pribadi Saya</a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item" href="<?= e(url('profil')) ?>"><i class="bi bi-person-circle me-2"></i>Profil &amp; Kata Sandi</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="post" action="<?= e(url('logout')) ?>">
                            <?= csrf_field() ?>
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main id="main" class="content">
            <?php foreach (flashes() as [$type, $msg]): ?>
                <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="<?= $type === 'danger' ? 'alert' : 'status' ?>">
                    <?= e($msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
        <footer class="app-footer">&copy; <?= date('Y') ?> <?= e(setting('nama_sekolah', 'Sekolah')) ?> · SIM Sarpras v<?= APP_VERSION ?></footer>
    </div>
</div>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($qr)): ?>
<script src="<?= asset('vendor/qrcode/qrcode.js') ?>"></script>
<script src="<?= asset('js/qr.js') ?>"></script>
<?php endif; ?>
</body>
</html>
