<?php
/** @var array $rows @var array $uraian @var array $kepsek @var array $ktu */
$perJenis = [];
foreach ($rows as $r) {
    $perJenis[$r['jenis_sk']] = ($perJenis[$r['jenis_sk']] ?? 0) + 1;
}
?>
<div class="judul-laporan">
    <h1>Rekapitulasi Arsip SK Pengangkatan Guru dan Karyawan</h1>
    <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
    <div>Keadaan per <?= e(tgl(date('Y-m-d'))) ?></div>
</div>

<table class="tbl">
    <thead>
    <tr><th>No</th><th>Nama / NIP</th><th>Jenis SK</th><th>Nomor SK</th><th>Tanggal SK</th><th>TMT</th><th>Pejabat Penetap</th><th>Pangkat / Jabatan</th><th>Berkas</th></tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="9" class="c">Tidak ada data.</td></tr><?php endif; ?>
    <?php $lalu = null; $no = 0; foreach ($rows as $r): ?>
        <tr>
            <?php if ($r['pegawai_id'] !== $lalu): $lalu = $r['pegawai_id']; $no++; ?>
                <td class="c"><?= $no ?></td>
                <td><strong><?= e(nama_gelar($r)) ?></strong><?= $r['nip'] ? '<br>NIP. ' . e($r['nip']) : '' ?></td>
            <?php else: ?>
                <td></td><td></td>
            <?php endif; ?>
            <td><?= e(JENIS_SK_PENGANGKATAN[$r['jenis_sk']] ?? $r['jenis_sk']) ?></td>
            <td><?= e($r['nomor_sk']) ?><?= ($r['status'] ?? 'terverifikasi') !== 'terverifikasi' ? '<br><em>(' . e(STATUS_SK[$r['status']][0]) . ')</em>' : '' ?></td>
            <td class="text-nowrap"><?= e(tgl($r['tanggal_sk'])) ?></td>
            <td class="text-nowrap"><?= e(tgl($r['tmt'])) ?></td>
            <td><?= e($r['pejabat'] ?? '') ?></td>
            <td><?= e(trim(($r['pangkat_golongan'] ?? '') . ($r['jabatan'] ? ' / ' . $r['jabatan'] : ''), ' /')) ?></td>
            <td class="c"><?= $r['berkas'] ? 'Ada' : 'Belum' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ($rows): ?>
<table class="tbl rekap-kecil">
    <thead><tr><th>Jenis SK</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
    <?php foreach (JENIS_SK_PENGANGKATAN as $k => $lbl): ?><?php if (!empty($perJenis[$k])): ?><tr><td><?= e($lbl) ?></td><td class="num"><?= angka($perJenis[$k]) ?></td></tr><?php endif; ?><?php endforeach; ?>
    </tbody>
    <tfoot>
    <tr><td>Jumlah SK (<?= angka($no) ?> orang)</td><td class="num"><?= angka(count($rows)) ?></td></tr>
    <tr><td>Belum ada berkas scan</td><td class="num"><?= angka(count(array_filter($rows, static fn($r) => !$r['berkas']))) ?></td></tr>
    </tfoot>
</table>
<?php endif; ?>

<?php
$ttd = [['Mengetahui,', 'Kepala Sekolah', (string)$kepsek['nama'], $kepsek['nip']], ['', 'Kepala Tata Usaha', (string)$ktu['nama'], $ktu['nip']]];
require BASE_PATH . '/app/views/laporan/_ttd.php';
