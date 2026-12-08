<?php
$tot = ['baik' => 0, 'rr' => 0, 'rb' => 0, 'jml' => 0, 'nilai' => 0.0];
?>
<div class="judul-laporan">
    <h1>Laporan Data Inventaris Barang dan Alat</h1>
    <?php foreach ($uraian as $k => $v): ?><div><?= e($k) ?>: <?= e($v) ?></div><?php endforeach; ?>
    <div>Keadaan per <?= e(tgl(date('Y-m-d'))) ?></div>
</div>

<table class="tbl">
    <thead>
    <tr>
        <th rowspan="2">No</th><th rowspan="2">Kode</th><th rowspan="2">Nama Barang / Alat</th><th rowspan="2">Merk / Spesifikasi</th>
        <th rowspan="2">Lokasi</th><th rowspan="2">Thn</th><th colspan="3">Kondisi</th><th rowspan="2" class="num">Jumlah</th>
        <th rowspan="2">Satuan</th><th rowspan="2" class="num">Harga Satuan</th><th rowspan="2" class="num">Nilai</th><th rowspan="2">Sumber Dana</th>
    </tr>
    <tr><th>B</th><th>RR</th><th>RB</th></tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="14" class="c">Tidak ada data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
        <?php
        $nilai = (float)$r['harga_satuan'] * (int)$r['jumlah_total'];
        $tot['baik'] += (int)$r['jumlah_baik']; $tot['rr'] += (int)$r['jumlah_rusak_ringan']; $tot['rb'] += (int)$r['jumlah_rusak_berat'];
        $tot['jml'] += (int)$r['jumlah_total']; $tot['nilai'] += $nilai;
        ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td class="text-nowrap"><?= e($r['kode']) ?></td>
            <td><?= e($r['nama']) ?><?= $r['jurusan_kode'] ? ' (' . e($r['jurusan_kode']) . ')' : '' ?></td>
            <td><?= e(trim(($r['merk'] ?? '') . ($r['spesifikasi'] ? ' — ' . $r['spesifikasi'] : ''), ' —')) ?></td>
            <td><?= e($r['lokasi_nama'] ?? '-') ?></td>
            <td class="c"><?= e($r['tahun_perolehan'] ?? '') ?></td>
            <td class="num"><?= angka($r['jumlah_baik']) ?></td>
            <td class="num"><?= angka($r['jumlah_rusak_ringan']) ?></td>
            <td class="num"><?= angka($r['jumlah_rusak_berat']) ?></td>
            <td class="num"><?= angka($r['jumlah_total']) ?></td>
            <td><?= e($r['satuan']) ?></td>
            <td class="num"><?= rupiah($r['harga_satuan']) ?></td>
            <td class="num"><?= rupiah($nilai) ?></td>
            <td><?= e($r['sumber_dana'] ?? '') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
    <tr>
        <td colspan="6" class="num">Jumlah</td>
        <td class="num"><?= angka($tot['baik']) ?></td><td class="num"><?= angka($tot['rr']) ?></td><td class="num"><?= angka($tot['rb']) ?></td>
        <td class="num"><?= angka($tot['jml']) ?></td><td colspan="2"></td><td class="num"><?= rupiah($tot['nilai']) ?></td><td></td>
    </tr>
    </tfoot>
</table>
<div class="small">Keterangan: B = Baik, RR = Rusak Ringan, RB = Rusak Berat.</div>

<?php
$ttd = [['Mengetahui,', 'Kepala Sekolah', (string)$kepsek['nama'], $kepsek['nip']], ['', 'Wakasek Bidang Sarpras', (string)$sarpras['nama'], $sarpras['nip']]];
require __DIR__ . '/_ttd.php';
?>
