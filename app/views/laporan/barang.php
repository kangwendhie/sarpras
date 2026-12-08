<?php
$tbl = $cetak ? 'tbl' : 'table table-sm table-hover align-middle mb-0';
$route = 'laporan/barang';
$csv = true;
$noAllStatus = true;
$tot = ['nd' => 0.0, 'ns' => 0.0];
foreach ($grup as $g) {
    $tot['nd'] += $g['nilai_diajukan'];
    $tot['ns'] += $g['nilai_disetujui'];
}
$tampilSetuju = in_array($f['status'], ['disetujui_semua', 'disetujui', 'direalisasi', 'semua', ''], true);
?>
<?php if (!$cetak): ?>
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1"><li class="breadcrumb-item"><a href="<?= e(url('laporan')) ?>">Laporan</a></li><li class="breadcrumb-item active" aria-current="page">Rekap Barang</li></ol></nav>
            <h1><?= e($title) ?></h1>
            <p class="subtitle">Item dengan nama dan satuan yang sama digabung. Bawaan: pengajuan yang disetujui &amp; direalisasi.</p>
        </div>
    </div>
    <?php require __DIR__ . '/_filter.php'; ?>
<?php else: ?>
    <div class="judul-laporan">
        <h1>Rekapitulasi Kebutuhan Barang dan Alat</h1>
        <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="<?= $cetak ? '' : 'card' ?>">
    <?php if (!$cetak): ?><div class="card-header"><?= count($grup) ?> jenis barang/alat</div><?php endif; ?>
    <div class="<?= $cetak ? '' : 'table-responsive' ?>">
        <table class="<?= $tbl ?>">
            <thead>
            <tr>
                <th>No</th><th>Nama Barang / Alat</th><th>Jenis</th><th class="num">Jml Diajukan</th>
                <?php if ($tampilSetuju): ?><th class="num">Jml Disetujui</th><?php endif; ?>
                <th>Satuan</th><th class="num">Harga Satuan</th><th class="num">Nilai Diajukan</th>
                <?php if ($tampilSetuju): ?><th class="num">Nilai Disetujui</th><?php endif; ?>
                <th>Diajukan oleh</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$grup): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada item untuk filter ini.</td></tr>
            <?php endif; ?>
            <?php $i = 0; foreach ($grup as $g): ?>
                <tr>
                    <td class="c"><?= ++$i ?></td>
                    <td><?= e($g['nama']) ?></td>
                    <td><?= e(JENIS_BARANG[$g['jenis']] ?? $g['jenis']) ?></td>
                    <td class="num"><?= angka($g['diajukan']) ?></td>
                    <?php if ($tampilSetuju): ?><td class="num fw-semibold"><?= angka($g['disetujui']) ?></td><?php endif; ?>
                    <td><?= e($g['satuan']) ?></td>
                    <td class="num"><?= $g['harga_min'] == $g['harga_max'] ? rupiah($g['harga_min']) : rupiah($g['harga_min']) . ' – ' . rupiah($g['harga_max']) ?></td>
                    <td class="num"><?= rupiah($g['nilai_diajukan']) ?></td>
                    <?php if ($tampilSetuju): ?><td class="num"><?= rupiah($g['nilai_disetujui']) ?></td><?php endif; ?>
                    <td class="small"><?= e(implode(', ', array_keys($g['pengguna']))) ?> <span class="text-muted">(<?= count($g['pengajuan']) ?> pengajuan)</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($grup): ?>
                <tfoot>
                <tr class="fw-bold">
                    <td colspan="<?= $tampilSetuju ? 7 : 6 ?>" class="text-end">Total</td>
                    <td class="num"><?= rupiah($tot['nd']) ?></td>
                    <?php if ($tampilSetuju): ?><td class="num"><?= rupiah($tot['ns']) ?></td><?php endif; ?>
                    <td></td>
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
    $ttd = [['Mengetahui,', 'Kepala Sekolah', $ks['nama'], $ks['nip']], ['', 'Wakasek Bidang Sarpras', $sar['nama'], $sar['nip']]];
    require __DIR__ . '/_ttd.php';
    ?>
<?php endif; ?>
