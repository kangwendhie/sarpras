<?php
$stat = static function (string $label, string $value, string $icon, string $tone, ?string $href = null, string $note = ''): string {
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    $close = $href ? 'a' : 'div';
    return '<' . $tag . ' class="card stat-card h-100"><div class="card-body d-flex gap-3 align-items-center">'
        . '<div class="stat-icon bg-soft-' . $tone . '"><i class="bi bi-' . $icon . '"></i></div>'
        . '<div class="min-w-0"><div class="stat-value' . (str_starts_with($value, 'Rp') ? ' money' : '') . '">' . $value . '</div><div class="stat-label">' . e($label) . '</div>'
        . ($note ? '<div class="small text-muted">' . $note . '</div>' : '') . '</div></div></' . $close . '>';
};
?>
<div class="page-header">
    <div>
        <h1>Halo, <?= e($u['nama']) ?></h1>
        <p class="subtitle"><?= e(role_label($u['role'])) ?><?= $u['jurusan_nama'] ? ' · ' . e($u['jurusan_nama']) : '' ?> · <?= e(tgl(date('Y-m-d'))) ?></p>
    </div>
</div>
<?php if (has_role('admin') && setting('nama_sekolah') === ''): ?>
    <div class="alert alert-info d-flex flex-wrap align-items-center gap-2" role="status">
        <i class="bi bi-info-circle"></i>
        <span class="me-auto">Aplikasi masih kosong. Mulai dengan mengisi identitas sekolah, lalu data master, pengguna, dan inventaris.</span>
        <a class="btn btn-sm btn-primary" href="<?= e(url('pengaturan')) ?>">Isi Pengaturan Sekolah</a>
    </div>
<?php endif; ?>

<?php if (has_role(...ROLES_KEPEGAWAIAN_KELOLA) && ($skMenunggu = SkController::jumlahMenunggu()) && array_sum($skMenunggu)): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2" role="status">
        <i class="bi bi-hourglass-split"></i>
        <span class="me-auto"><?= angka(array_sum($skMenunggu)) ?> SK kiriman guru/karyawan menunggu verifikasi.</span>
        <?php if ($skMenunggu['pengangkatan']): ?><a class="btn btn-sm btn-warning" href="<?= e(url('sk/pengangkatan', ['status' => 'menunggu'])) ?>">SK Pengangkatan (<?= angka($skMenunggu['pengangkatan']) ?>)</a><?php endif; ?>
        <?php if ($skMenunggu['mengajar']): ?><a class="btn btn-sm btn-warning" href="<?= e(url('sk/mengajar', ['status' => 'menunggu', 'tahun_ajaran' => 'semua'])) ?>">SK Mengajar (<?= angka($skMenunggu['mengajar']) ?>)</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($nPerbaikan = SkController::jumlahPerbaikanSaya()): ?>
    <div class="alert alert-danger d-flex flex-wrap align-items-center gap-2" role="status">
        <i class="bi bi-arrow-return-left"></i>
        <span class="me-auto"><?= angka($nPerbaikan) ?> SK yang Anda kirim dikembalikan Kepala TU untuk diperbaiki.</span>
        <a class="btn btn-sm btn-danger" href="<?= e(url('data-saya')) ?>">Lihat &amp; Perbaiki</a>
    </div>
<?php endif; ?>
<?php if ($kosong = DataSayaController::pengingat()): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2" role="status">
        <i class="bi bi-person-exclamation"></i>
        <span class="me-auto">Data pribadi Anda belum lengkap (<?= e(implode(', ', $kosong)) ?>).</span>
        <a class="btn btn-sm btn-warning" href="<?= e(url('data-saya/ubah')) ?>">Lengkapi Data Pribadi</a>
    </div>
<?php endif; ?>

<?php require BASE_PATH . '/app/views/partials/cutoff.php'; ?>

<?php if ($antrean || has_role('kajur', 'sarpras')): ?>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center">
            <span><i class="bi bi-patch-check me-1"></i> Menunggu Verifikasi Anda</span>
            <a href="<?= e(url('verifikasi')) ?>" class="ms-auto small">Lihat semua</a>
        </div>
        <?php if (!$antrean): ?>
            <div class="empty-state"><i class="bi bi-check2-circle"></i>Tidak ada pengajuan yang menunggu verifikasi.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Nomor</th><th>Judul</th><th>Pengaju</th><th>Diajukan</th><th class="num">Total</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($antrean as $p): ?>
                        <tr>
                            <td class="text-nowrap"><?= e($p['nomor']) ?></td>
                            <td><?= e($p['judul']) ?><?= !empty($p['jurusan_kode']) ? ' <span class="badge text-bg-light border">' . e($p['jurusan_kode']) . '</span>' : '' ?></td>
                            <td><?= e($p['pengaju_nama']) ?></td>
                            <td class="text-nowrap"><?= e(tgl($p['tanggal_diajukan'])) ?></td>
                            <td class="num"><?= rupiah($p['total_diajukan']) ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-primary" href="<?= e(url('pengajuan/lihat', ['id' => $p['id']])) ?>">Verifikasi</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($ringkas !== null): ?>
    <h2 class="h6 text-muted text-uppercase mb-3">Ringkasan periode berjalan<?= has_role('kajur') ? ' · Jurusan ' . e($u['jurusan_kode']) : '' ?></h2>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><?= $stat('Pengajuan masuk', angka($ringkas['jumlah']), 'inboxes', 'primary', url('pengajuan/semua', ['periode_id' => $periode['id']])) ?></div>
        <div class="col-sm-6 col-xl-3"><?= $stat('Menunggu verifikasi', angka(($ringkas['status']['menunggu_kajur'] ?? 0) + ($ringkas['status']['menunggu_sarpras'] ?? 0)), 'hourglass', 'warning',
                null, 'Kajur: ' . (int)($ringkas['status']['menunggu_kajur'] ?? 0) . ' · Sarpras: ' . (int)($ringkas['status']['menunggu_sarpras'] ?? 0)) ?></div>
        <div class="col-sm-6 col-xl-3"><?= $stat('Total diajukan', rupiah($ringkas['diajukan']), 'cash-stack', 'info', null,
                !has_role('kajur') && (float)$periode['pagu_anggaran'] > 0 ? 'Pagu: ' . rupiah($periode['pagu_anggaran']) : '') ?></div>
        <div class="col-sm-6 col-xl-3"><?= $stat('Total disetujui', rupiah($ringkas['disetujui']), 'check2-circle', 'success', null,
                angka(($ringkas['status']['disetujui'] ?? 0) + ($ringkas['status']['direalisasi'] ?? 0)) . ' pengajuan') ?></div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php if (has_role(...ROLES_PENGAJU)): ?>
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center">
                    <span><i class="bi bi-cart-check me-1"></i> Pengajuan Saya</span>
                    <a href="<?= e(url('pengajuan')) ?>" class="ms-auto small">Lihat semua</a>
                </div>
                <div class="card-body pb-0">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php foreach (['draft', 'menunggu_kajur', 'menunggu_sarpras', 'revisi', 'disetujui', 'ditolak', 'direalisasi'] as $s): ?>
                            <?php if (($saya[$s] ?? 0) > 0): ?>
                                <a class="text-decoration-none" href="<?= e(url('pengajuan', ['status' => $s])) ?>"><?= status_badge($s) ?> <strong class="text-body"><?= (int)$saya[$s] ?></strong></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php if (($saya['revisi'] ?? 0) > 0): ?>
                        <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle"></i> Ada <?= (int)$saya['revisi'] ?> pengajuan yang perlu Anda revisi.</div>
                    <?php endif; ?>
                </div>
                <?php if (!$terbaru): ?>
                    <div class="empty-state"><i class="bi bi-cart"></i>Anda belum membuat pengajuan.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($terbaru as $p): ?>
                            <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="<?= e(url('pengajuan/lihat', ['id' => $p['id']])) ?>">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate"><?= e($p['judul']) ?></div>
                                    <div class="small text-muted"><?= e($p['nomor']) ?> · <?= e(JENIS_PENGAJUAN[$p['jenis']]) ?> · <?= rupiah($p['total_diajukan']) ?></div>
                                </div>
                                <?= status_badge($p['status']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($perUnit): ?>
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">Nilai pengajuan per jurusan / unit (periode berjalan)</div>
                <div class="card-body">
                    <?php $max = max(array_map(static fn($r) => (float)$r['diajukan'], $perUnit)) ?: 1; ?>
                    <?php foreach ($perUnit as $r): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?= e($r['nama']) ?> <span class="text-muted">(<?= (int)$r['n'] ?> pengajuan)</span></span>
                                <strong><?= rupiah($r['diajukan']) ?></strong>
                            </div>
                            <div class="progress" style="height: 8px" role="progressbar" aria-label="<?= e($r['nama']) ?>" aria-valuenow="<?= (int)round((float)$r['diajukan'] / $max * 100) ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= round((float)$r['diajukan'] / $max * 100, 1) ?>%; background: var(--brand)"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center">
                <span><i class="bi bi-box-seam me-1"></i> Ringkasan Inventaris</span>
                <a href="<?= e(url('inventaris')) ?>" class="ms-auto small">Buka data</a>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center mb-3">
                    <div class="col-6"><div class="stat-value"><?= angka($inv['jenis']) ?></div><div class="stat-label">Jenis barang/alat</div></div>
                    <div class="col-6"><div class="stat-value"><?= angka($inv['unit']) ?></div><div class="stat-label">Total unit</div></div>
                </div>
                <?php $tot = max(1, (int)$inv['unit']); ?>
                <div class="progress-stacked mb-2" style="height: 12px">
                    <div class="progress" role="progressbar" aria-label="Baik" style="width: <?= round($inv['baik'] / $tot * 100, 1) ?>%"><div class="progress-bar bg-success"></div></div>
                    <div class="progress" role="progressbar" aria-label="Rusak ringan" style="width: <?= round($inv['rr'] / $tot * 100, 1) ?>%"><div class="progress-bar bg-warning"></div></div>
                    <div class="progress" role="progressbar" aria-label="Rusak berat" style="width: <?= round($inv['rb'] / $tot * 100, 1) ?>%"><div class="progress-bar bg-danger"></div></div>
                </div>
                <div class="d-flex flex-wrap gap-3 small">
                    <span><i class="bi bi-circle-fill text-success"></i> Baik <?= angka($inv['baik']) ?></span>
                    <span><i class="bi bi-circle-fill text-warning"></i> Rusak ringan <?= angka($inv['rr']) ?></span>
                    <span><i class="bi bi-circle-fill text-danger"></i> Rusak berat <?= angka($inv['rb']) ?></span>
                </div>
                <?php if (has_role(...ROLES_PIMPINAN)): ?>
                    <hr>
                    <div class="small text-muted">Estimasi nilai aset</div>
                    <div class="fw-semibold"><?= rupiah($inv['nilai']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
