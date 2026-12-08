<?php
$tbl = $cetak ? 'tbl' : 'table table-sm table-hover align-middle mb-0';
$route = 'laporan/rekap';
$csv = true;
?>
<?php if (!$cetak): ?>
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1"><li class="breadcrumb-item"><a href="<?= e(url('laporan')) ?>">Laporan</a></li><li class="breadcrumb-item active" aria-current="page">Rekapitulasi</li></ol></nav>
            <h1><?= e($title) ?></h1>
        </div>
    </div>
    <?php require __DIR__ . '/_filter.php'; ?>
<?php else: ?>
    <div class="judul-laporan">
        <h1>Rekapitulasi Pengajuan Belanja Barang dan Alat</h1>
        <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($cetak): ?><h2 class="sub">A. Ringkasan per Status</h2><?php endif; ?>
<div class="<?= $cetak ? '' : 'card mb-4' ?>">
    <?php if (!$cetak): ?><div class="card-header">Ringkasan per Status</div><?php endif; ?>
    <div class="<?= $cetak ? '' : 'table-responsive' ?>">
        <table class="<?= $tbl ?>">
            <thead><tr><th>Status</th><th class="num">Jumlah Pengajuan</th><th class="num">Nilai Diajukan</th><th class="num">Nilai Disetujui</th></tr></thead>
            <tbody>
            <?php if (!$perStatus): ?>
                <tr><td colspan="4" class="text-center text-muted">Tidak ada data.</td></tr>
            <?php endif; ?>
            <?php foreach (STATUS_PENGAJUAN as $s => [$label]): ?>
                <?php if (!isset($perStatus[$s])) continue; ?>
                <tr>
                    <td><?= $cetak ? e($label) : status_badge($s) ?></td>
                    <td class="num"><?= angka($perStatus[$s]['n']) ?></td>
                    <td class="num"><?= rupiah($perStatus[$s]['diajukan']) ?></td>
                    <td class="num"><?= in_array($s, ['disetujui', 'direalisasi'], true) ? rupiah($perStatus[$s]['disetujui']) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr class="fw-bold">
                <td>Jumlah</td><td class="num"><?= angka($total['n']) ?></td>
                <td class="num"><?= rupiah($total['diajukan']) ?></td>
                <td class="num"><?= rupiah(($perStatus['disetujui']['disetujui'] ?? 0) + ($perStatus['direalisasi']['disetujui'] ?? 0)) ?></td>
            </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if ($cetak): ?><h2 class="sub">B. Daftar Pengajuan</h2><?php endif; ?>
<div class="<?= $cetak ? '' : 'card' ?>">
    <?php if (!$cetak): ?><div class="card-header">Daftar Pengajuan (<?= count($rows) ?>)</div><?php endif; ?>
    <div class="<?= $cetak ? '' : 'table-responsive' ?>">
        <table class="<?= $tbl ?>">
            <thead>
            <tr>
                <th>No</th><th>Nomor</th><th>Tgl Diajukan</th><th>Pengaju / Unit</th><th>Jenis</th><th>Perihal</th>
                <th class="num">Item</th><th class="num">Diajukan</th><th class="num">Disetujui</th><th>Status</th><th>Verifikasi</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="11" class="text-center text-muted py-4">Tidak ada pengajuan yang sesuai filter.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td class="c"><?= $i + 1 ?></td>
                    <td class="text-nowrap"><?= $cetak ? e($r['nomor']) : '<a href="' . e(url('pengajuan/lihat', ['id' => $r['id']])) . '">' . e($r['nomor']) . '</a>' ?></td>
                    <td class="text-nowrap"><?= e(tgl($r['tanggal_diajukan'])) ?></td>
                    <td><?= e($r['pengaju_nama']) ?><div class="small text-muted"><?= e($r['unit']) ?></div></td>
                    <td class="text-nowrap"><?= $r['jenis'] === 'jurusan' ? 'Jurusan ' . e($r['jurusan_kode']) : 'Umum' ?></td>
                    <td><?= e($r['judul']) ?></td>
                    <td class="num"><?= (int)$r['jumlah_item'] ?></td>
                    <td class="num"><?= rupiah($r['total_diajukan']) ?></td>
                    <td class="num"><?= in_array($r['status'], ['disetujui', 'direalisasi'], true) ? rupiah($r['total_disetujui']) : '-' ?></td>
                    <td><?= $cetak ? e(status_label($r['status'])) : status_badge($r['status']) ?></td>
                    <td class="small">
                        <?php if ($r['jenis'] === 'jurusan' && $r['kajur_nama']): ?><div>Kajur: <?= e($r['kajur_nama']) ?>, <?= e(tgl($r['tanggal_verifikasi_kajur'])) ?></div><?php endif; ?>
                        <?php if ($r['sarpras_nama']): ?><div>Sarpras: <?= e($r['sarpras_nama']) ?>, <?= e(tgl($r['tanggal_verifikasi_sarpras'])) ?></div><?php endif; ?>
                        <?php if ($r['catatan_sarpras'] && in_array($r['status'], ['ditolak', 'revisi', 'disetujui', 'direalisasi'], true)): ?><div class="fst-italic">“<?= e($r['catatan_sarpras']) ?>”</div>
                        <?php elseif ($r['catatan_kajur'] && in_array($r['status'], ['ditolak', 'revisi'], true)): ?><div class="fst-italic">“<?= e($r['catatan_kajur']) ?>”</div><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                <tr class="fw-bold">
                    <td colspan="7" class="text-end">Total</td>
                    <td class="num"><?= rupiah($total['diajukan']) ?></td>
                    <td class="num"><?= rupiah(($perStatus['disetujui']['disetujui'] ?? 0) + ($perStatus['direalisasi']['disetujui'] ?? 0)) ?></td>
                    <td colspan="2"></td>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php if ($cetak): ?>
    <?php
    $sar = LaporanController::pejabat('sarpras');
    $ks = LaporanController::pejabat('kepsek');
    $ttd = [['Mengetahui,', 'Kepala Sekolah', $ks['nama'], $ks['nip']]];
    if (has_role('kajur')) {
        $ttd[] = ['', 'Ketua Jurusan ' . user()['jurusan_kode'], user()['nama'], user()['nip']];
    }
    $ttd[] = ['', 'Wakasek Bidang Sarpras', $sar['nama'], $sar['nip']];
    require __DIR__ . '/_ttd.php';
    ?>
<?php endif; ?>
