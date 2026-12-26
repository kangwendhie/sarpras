<?php
/** @var array $rows @var array $uraian @var array $kepsek @var array $ktu */
// Kelompokkan per tahun ajaran & semester; jumlah jam per guru dihitung di dalam kelompok.
$grup = [];
foreach ($rows as $r) {
    $grup[$r['tahun_ajaran'] . '|' . $r['semester']][] = $r;
}
?>
<div class="judul-laporan">
    <h1>Rekapitulasi SK Pembagian Tugas Mengajar Guru</h1>
    <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
</div>

<?php if (!$rows): ?>
    <table class="tbl"><tbody><tr><td class="c">Tidak ada data.</td></tr></tbody></table>
<?php endif; ?>

<?php foreach ($grup as $kunci => $isi): ?>
    <?php
    [$ta, $smt] = explode('|', $kunci);
    $total = array_sum(array_map(static fn($r) => (int)$r['jjm'], $isi));
    $guru = count(array_unique(array_column($isi, 'pegawai_id')));
    ?>
    <?php if (count($grup) > 1): ?><h2 class="sub">Tahun Ajaran <?= e($ta) ?> — Semester <?= e(SEMESTER[$smt] ?? $smt) ?></h2><?php endif; ?>
    <table class="tbl">
        <thead>
        <tr><th>No</th><th>Nama Guru / NIP</th><th>Mata Pelajaran</th><th>Kelas</th><th class="num">JJM</th><th>Tugas Tambahan</th><th>Nomor / Tanggal SK</th></tr>
        </thead>
        <tbody>
        <?php $lalu = null; $no = 0; foreach ($isi as $r): ?>
            <tr>
                <?php if ($r['pegawai_id'] !== $lalu): $lalu = $r['pegawai_id']; $no++; ?>
                    <td class="c"><?= $no ?></td>
                    <td><strong><?= e(nama_gelar($r)) ?></strong><?= $r['nip'] ? '<br>NIP. ' . e($r['nip']) : '' ?></td>
                <?php else: ?>
                    <td></td><td></td>
                <?php endif; ?>
                <td><?= e($r['mapel']) ?></td>
                <td><?= e($r['kelas'] ?? '') ?></td>
                <td class="num"><?= (int)$r['jjm'] ?></td>
                <td><?= e($r['tugas_tambahan'] ?? '') ?></td>
                <td><?= e($r['nomor_sk']) ?><?= $r['tanggal_sk'] ? '<br>' . e(tgl($r['tanggal_sk'])) : '' ?><?= ($r['status'] ?? 'terverifikasi') !== 'terverifikasi' ? '<br><em>(' . e(STATUS_SK[$r['status']][0]) . ')</em>' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr><td colspan="4" class="num">Jumlah (<?= angka($guru) ?> guru)</td><td class="num"><?= angka($total) ?></td><td colspan="2"></td></tr>
        </tfoot>
    </table>
<?php endforeach; ?>
<div class="small">Keterangan: JJM = jumlah jam mengajar per minggu.</div>

<?php
$ttd = [['Mengetahui,', 'Kepala Sekolah', (string)$kepsek['nama'], $kepsek['nip']], ['', 'Kepala Tata Usaha', (string)$ktu['nama'], $ktu['nip']]];
require BASE_PATH . '/app/views/laporan/_ttd.php';
