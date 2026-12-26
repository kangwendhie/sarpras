<?php
/** @var array $rows @var array $uraian @var array $kepsek @var array $ktu */
$rekap = ['L' => 0, 'P' => 0, 'guru' => 0, 'karyawan' => 0];
$perStatus = array_fill_keys(array_keys(STATUS_PEGAWAI), 0);
foreach ($rows as $r) {
    $rekap[$r['jenis_kelamin']] = ($rekap[$r['jenis_kelamin']] ?? 0) + 1;
    $rekap[$r['jenis']] = ($rekap[$r['jenis']] ?? 0) + 1;
    $perStatus[$r['status_kepegawaian']] = ($perStatus[$r['status_kepegawaian']] ?? 0) + 1;
}
?>
<div class="judul-laporan">
    <h1>Daftar Guru dan Karyawan</h1>
    <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
    <div>Keadaan per <?= e(tgl(date('Y-m-d'))) ?></div>
</div>

<table class="tbl">
    <thead>
    <tr>
        <th>No</th><th>Nama / NIP</th><th>NUPTK</th><th>L/P</th><th>Tempat, Tgl Lahir</th><th>Pendidikan</th>
        <th>Status</th><th>Pangkat / Gol.</th><th>Jabatan / Mata Pelajaran</th><th>TMT</th>
    </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="10" class="c">Tidak ada data.</td></tr><?php endif; ?>
    <?php $jenisLalu = null; foreach ($rows as $i => $r): ?>
        <?php if ($r['jenis'] !== $jenisLalu): $jenisLalu = $r['jenis']; ?>
            <tr><td colspan="10"><strong><?= e(JENIS_PEGAWAI[$r['jenis']] ?? $r['jenis']) ?></strong></td></tr>
        <?php endif; ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td><strong><?= e(nama_gelar($r)) ?></strong><?= $r['nip'] ? '<br>NIP. ' . e($r['nip']) : '' ?><?= $r['aktif'] ? '' : '<br><em>(tidak aktif)</em>' ?></td>
            <td class="text-nowrap"><?= e($r['nuptk'] ?? '') ?></td>
            <td class="c"><?= e($r['jenis_kelamin']) ?></td>
            <td><?= e(trim(($r['tempat_lahir'] ?? '') . ($r['tanggal_lahir'] ? ', ' . tgl($r['tanggal_lahir']) : ''), ', ')) ?></td>
            <td><?= e(trim(($r['pendidikan'] ?? '') . ' ' . ($r['prodi'] ?? ''))) ?></td>
            <td><?= e(STATUS_PEGAWAI[$r['status_kepegawaian']] ?? '') ?></td>
            <td><?= e($r['pangkat_golongan'] ?? '') ?></td>
            <td><?= implode('<br>', array_map('e', array_filter([$r['jabatan'], $r['mapel'] ? $r['mapel'] . ($r['jurusan_kode'] ? ' (' . $r['jurusan_kode'] . ')' : '') : null]))) ?></td>
            <td class="text-nowrap"><?= $r['tmt_kerja'] ? e(tgl($r['tmt_kerja'])) : '' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ($rows): ?>
<table class="tbl rekap-kecil">
    <thead><tr><th colspan="2">Rekapitulasi</th></tr></thead>
    <tbody>
    <tr><td>Guru</td><td class="num"><?= angka($rekap['guru']) ?></td></tr>
    <tr><td>Tenaga kependidikan / karyawan</td><td class="num"><?= angka($rekap['karyawan']) ?></td></tr>
    <tr><td>Laki-laki / Perempuan</td><td class="num"><?= angka($rekap['L']) ?> / <?= angka($rekap['P']) ?></td></tr>
    <?php foreach ($perStatus as $k => $n): ?><?php if ($n): ?><tr><td><?= e(STATUS_PEGAWAI[$k] ?? $k) ?></td><td class="num"><?= angka($n) ?></td></tr><?php endif; ?><?php endforeach; ?>
    </tbody>
    <tfoot><tr><td>Jumlah</td><td class="num"><?= angka(count($rows)) ?></td></tr></tfoot>
</table>
<?php endif; ?>

<?php
$ttd = [['Mengetahui,', 'Kepala Sekolah', (string)$kepsek['nama'], $kepsek['nip']], ['', 'Kepala Tata Usaha', (string)$ktu['nama'], $ktu['nip']]];
require BASE_PATH . '/app/views/laporan/_ttd.php';
