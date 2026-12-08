<?php
$tbl = $cetak ? 'tbl' : 'table table-sm table-hover align-middle mb-0';
$route = 'laporan/unit';
$csv = false;
$judulGrup = ['jurusan' => 'Pengajuan Jurusan', 'umum' => 'Pengajuan Umum (per Unit)'];
$grand = ['n' => 0, 'nilai_diajukan' => 0.0, 'nilai_disetujui' => 0.0];
?>
<?php if (!$cetak): ?>
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1"><li class="breadcrumb-item"><a href="<?= e(url('laporan')) ?>">Laporan</a></li><li class="breadcrumb-item active" aria-current="page">Per Jurusan &amp; Unit</li></ol></nav>
            <h1><?= e($title) ?></h1>
        </div>
    </div>
    <?php require __DIR__ . '/_filter.php'; ?>
<?php else: ?>
    <div class="judul-laporan">
        <h1>Rekapitulasi Pengajuan per Jurusan dan Unit</h1>
        <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<?php $huruf = 'A'; foreach ($grup as $jenis => $list): ?>
    <?php if (!$list) continue; ?>
    <?php if ($cetak): ?><h2 class="sub"><?= $huruf++ ?>. <?= e($judulGrup[$jenis]) ?></h2><?php endif; ?>
    <div class="<?= $cetak ? '' : 'card mb-4' ?>">
        <?php if (!$cetak): ?><div class="card-header"><?= e($judulGrup[$jenis]) ?></div><?php endif; ?>
        <div class="<?= $cetak ? '' : 'table-responsive' ?>">
            <table class="<?= $tbl ?>">
                <thead>
                <tr>
                    <th><?= $jenis === 'jurusan' ? 'Jurusan' : 'Unit' ?></th><th class="num">Jumlah</th><th class="num">Diproses</th><th class="num">Revisi</th>
                    <th class="num">Disetujui</th><th class="num">Ditolak</th><th class="num">Batal</th><th class="num">Nilai Diajukan</th><th class="num">Nilai Disetujui</th><th class="num">% Disetujui</th>
                </tr>
                </thead>
                <tbody>
                <?php $sub = ['n' => 0, 'nd' => 0.0, 'ns' => 0.0]; ?>
                <?php foreach ($list as $nama => $g): ?>
                    <?php $sub['n'] += $g['n']; $sub['nd'] += $g['nilai_diajukan']; $sub['ns'] += $g['nilai_disetujui']; ?>
                    <tr>
                        <td><?= e($nama) ?></td>
                        <td class="num"><?= $g['n'] ?></td>
                        <td class="num"><?= $g['proses'] ?></td>
                        <td class="num"><?= $g['revisi'] ?></td>
                        <td class="num"><?= $g['disetujui'] ?></td>
                        <td class="num"><?= $g['ditolak'] ?></td>
                        <td class="num"><?= $g['dibatalkan'] ?></td>
                        <td class="num"><?= rupiah($g['nilai_diajukan']) ?></td>
                        <td class="num"><?= rupiah($g['nilai_disetujui']) ?></td>
                        <td class="num"><?= $g['nilai_diajukan'] > 0 ? angka($g['nilai_disetujui'] / $g['nilai_diajukan'] * 100, 1) . '%' : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php $grand['n'] += $sub['n']; $grand['nilai_diajukan'] += $sub['nd']; $grand['nilai_disetujui'] += $sub['ns']; ?>
                </tbody>
                <tfoot>
                <tr class="fw-bold">
                    <td>Subtotal</td><td class="num"><?= $sub['n'] ?></td><td colspan="5"></td>
                    <td class="num"><?= rupiah($sub['nd']) ?></td><td class="num"><?= rupiah($sub['ns']) ?></td>
                    <td class="num"><?= $sub['nd'] > 0 ? angka($sub['ns'] / $sub['nd'] * 100, 1) . '%' : '-' ?></td>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($grand['n'] === 0): ?>
    <div class="<?= $cetak ? '' : 'card' ?>"><div class="empty-state"><i class="bi bi-inbox"></i>Tidak ada pengajuan untuk filter ini.</div></div>
<?php else: ?>
    <div class="<?= $cetak ? '' : 'card' ?>">
        <div class="<?= $cetak ? '' : 'card-body' ?>">
            <strong>Total keseluruhan:</strong> <?= angka($grand['n']) ?> pengajuan · nilai diajukan <?= rupiah($grand['nilai_diajukan']) ?> · nilai disetujui <?= rupiah($grand['nilai_disetujui']) ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($cetak): ?>
    <?php
    $sar = LaporanController::pejabat('sarpras');
    $ks = LaporanController::pejabat('kepsek');
    $ttd = [['Mengetahui,', 'Kepala Sekolah', $ks['nama'], $ks['nip']], ['', 'Wakasek Bidang Sarpras', $sar['nama'], $sar['nip']]];
    require __DIR__ . '/_ttd.php';
    ?>
<?php endif; ?>
