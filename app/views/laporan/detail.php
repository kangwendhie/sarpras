<?php
$sudah = in_array($p['status'], ['disetujui', 'direalisasi'], true);
$viaKajur = $p['jenis'] === 'jurusan';
?>
<div class="judul-laporan">
    <h1>Formulir Pengajuan Belanja Barang dan Alat</h1>
    <div>Nomor: <?= e($p['nomor']) ?></div>
</div>

<table class="info">
    <tr><td style="width: 150px">Perihal</td><td>:</td><td><strong><?= e($p['judul']) ?></strong></td></tr>
    <tr><td>Jenis pengajuan</td><td>:</td><td><?= e(JENIS_PENGAJUAN[$p['jenis']]) ?><?= $p['jurusan_nama'] ? ' — ' . e($p['jurusan_nama']) : '' ?></td></tr>
    <tr><td>Pengaju</td><td>:</td><td><?= e($p['pengaju_nama']) ?><?= $p['pengaju_nip'] ? ' (NIP ' . e($p['pengaju_nip']) . ')' : '' ?></td></tr>
    <tr><td>Unit</td><td>:</td><td><?= e($p['unit'] ?: '-') ?></td></tr>
    <tr><td>Periode</td><td>:</td><td><?= e($p['periode_nama']) ?> (TA <?= e($p['tahun_anggaran']) ?>) — cut off <?= e(tgl($p['batas_pengajuan'], true)) ?></td></tr>
    <tr><td>Tanggal diajukan</td><td>:</td><td><?= e(tgl($p['tanggal_diajukan'], true)) ?></td></tr>
    <tr><td>Prioritas</td><td>:</td><td><?= e(PRIORITAS[$p['prioritas']][0] ?? '-') ?></td></tr>
    <tr><td>Status</td><td>:</td><td><span class="badge-print"><?= e(status_label($p['status'])) ?></span></td></tr>
    <tr><td>Alasan / kebutuhan</td><td>:</td><td><?= nl2br(e($p['alasan'] ?: '-')) ?></td></tr>
</table>

<h2 class="sub">A. Rincian Barang / Alat</h2>
<table class="tbl">
    <thead>
    <tr>
        <th>No</th><th>Nama Barang / Alat</th><th>Spesifikasi</th><th>Jenis</th><th class="num">Jumlah</th><th>Satuan</th><th class="num">Harga Satuan</th><th class="num">Jumlah Harga</th>
        <?php if ($sudah): ?><th class="num">Disetujui</th><th class="num">Nilai Disetujui</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $i => $it): ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td><?= e($it['nama_barang']) ?><?= $it['keterangan'] ? '<div><em>' . e($it['keterangan']) . '</em></div>' : '' ?></td>
            <td><?= nl2br(e($it['spesifikasi'] ?: '-')) ?></td>
            <td><?= e(JENIS_BARANG[$it['jenis']] ?? $it['jenis']) ?></td>
            <td class="num"><?= angka($it['jumlah']) ?></td>
            <td><?= e($it['satuan']) ?></td>
            <td class="num"><?= rupiah($it['harga_satuan']) ?></td>
            <td class="num"><?= rupiah((int)$it['jumlah'] * (float)$it['harga_satuan']) ?></td>
            <?php if ($sudah): ?>
                <td class="num"><?= angka($it['jumlah_disetujui']) ?></td>
                <td class="num"><?= rupiah((int)$it['jumlah_disetujui'] * (float)$it['harga_satuan']) ?></td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
    <tr>
        <td colspan="7" class="num">Total</td>
        <td class="num"><?= rupiah($p['total_diajukan']) ?></td>
        <?php if ($sudah): ?><td></td><td class="num"><?= rupiah($p['total_disetujui']) ?></td><?php endif; ?>
    </tr>
    </tfoot>
</table>

<h2 class="sub">B. Hasil Verifikasi</h2>
<table class="tbl">
    <thead><tr><th style="width: 22%">Tahap</th><th style="width: 24%">Verifikator</th><th style="width: 16%">Tanggal</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php if ($viaKajur): ?>
        <tr>
            <td>Verifikasi Ketua Jurusan</td>
            <td><?= e($p['kajur_nama'] ?: '-') ?></td>
            <td><?= e(tgl($p['tanggal_verifikasi_kajur'], true)) ?></td>
            <td><?= nl2br(e($p['catatan_kajur'] ?: ($p['status'] === 'menunggu_kajur' ? 'Menunggu verifikasi' : '-'))) ?></td>
        </tr>
    <?php endif; ?>
    <tr>
        <td>Verifikasi Wakasek Sarpras</td>
        <td><?= e($p['sarpras_nama'] ?: '-') ?></td>
        <td><?= e(tgl($p['tanggal_verifikasi_sarpras'], true)) ?></td>
        <td><?= nl2br(e($p['catatan_sarpras'] ?: ($p['status'] === 'menunggu_sarpras' ? 'Menunggu verifikasi' : '-'))) ?></td>
    </tr>
    <?php if ($p['tanggal_realisasi']): ?>
        <tr><td>Realisasi pengadaan</td><td>-</td><td><?= e(tgl($p['tanggal_realisasi'])) ?></td><td><?= nl2br(e($p['catatan_realisasi'] ?: '-')) ?></td></tr>
    <?php endif; ?>
    </tbody>
</table>

<h2 class="sub">C. Riwayat Proses</h2>
<table class="tbl">
    <thead><tr><th>No</th><th>Waktu</th><th>Oleh</th><th>Aktivitas</th><th>Status</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $i => $l): ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td class="text-nowrap"><?= e(tgl($l['created_at'], true)) ?></td>
            <td><?= e($l['user_nama'] ?? '-') ?><?= $l['user_role'] ? '<div class="small">' . e(role_label($l['user_role'])) . '</div>' : '' ?></td>
            <td><?= e(LOG_AKSI[$l['aksi']] ?? $l['aksi']) ?></td>
            <td><?= e($l['status_ke'] ? status_label($l['status_ke']) : '-') ?></td>
            <td><?= nl2br(e($l['catatan'] ?? '')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php
$ttd = [['', 'Pengaju', $p['pengaju_nama'], $p['pengaju_nip']]];
if ($viaKajur) {
    $ttd[] = ['Diverifikasi oleh,', 'Ketua Jurusan ' . $p['jurusan_kode'], (string)$p['kajur_nama'], $p['kajur_nip']];
}
$ttd[] = ['Diverifikasi oleh,', 'Wakasek Bidang Sarpras', (string)$sarpras['nama'], $sarpras['nip']];
$ttdBawah = [['Mengetahui,', 'Kepala Sekolah', (string)$kepsek['nama'], $kepsek['nip']]];
require __DIR__ . '/_ttd.php';
?>
