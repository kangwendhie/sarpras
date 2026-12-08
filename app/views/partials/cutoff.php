<?php
/** @var ?array $periode  @var string $state */
$msg = [
    'tidak_ada'    => ['Belum ada periode pengajuan yang aktif.', 'Pengajuan belanja belum dapat dibuat. Wakasek Sarpras akan membuka periode pengajuan.'],
    'belum_dibuka' => ['Periode pengajuan belum dibuka.', $periode ? 'Pengajuan dibuka ' . tgl($periode['tanggal_buka'], true) . '.' : ''],
    'terbuka'      => ['Periode pengajuan sedang dibuka.', $periode ? 'Batas akhir (cut off): ' . tgl($periode['batas_pengajuan'], true) . ' — ' . sisa_waktu($periode['batas_pengajuan']) . '.' : ''],
    'lewat_cutoff' => ['Batas pengajuan (cut off) telah berakhir.', $periode ? 'Cut off: ' . tgl($periode['batas_pengajuan'], true) . '. Pengajuan baru tidak dapat dikirim; proses verifikasi tetap berjalan.' : ''],
    'ditutup'      => ['Periode pengajuan ditutup.', ''],
][$state];
$open = $state === 'terbuka';
?>
<div class="card cutoff-banner<?= $open ? '' : ' closed' ?> mb-4">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div class="stat-icon <?= $open ? 'bg-soft-success' : 'bg-soft-danger' ?> rounded-3 d-none d-sm-grid" style="width:46px;height:46px;place-items:center;font-size:1.35rem">
            <i class="bi bi-<?= $open ? 'hourglass-split' : 'calendar-x' ?>"></i>
        </div>
        <div class="flex-grow-1">
            <?php if ($periode): ?><div class="small text-muted"><?= e($periode['nama']) ?> · TA <?= e($periode['tahun_anggaran']) ?></div><?php endif; ?>
            <div class="fw-semibold"><?= e($msg[0]) ?></div>
            <?php if ($msg[1]): ?><div class="small"><?= e($msg[1]) ?></div><?php endif; ?>
        </div>
        <?php if ($open && has_role(...ROLES_PENGAJU)): ?>
            <a href="<?= e(url('pengajuan/form')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Buat Pengajuan</a>
        <?php endif; ?>
        <?php if (has_role('sarpras', 'admin')): ?>
            <a href="<?= e(url('periode')) ?>" class="btn btn-outline-primary"><i class="bi bi-calendar-range"></i> Atur Periode</a>
        <?php endif; ?>
    </div>
</div>
