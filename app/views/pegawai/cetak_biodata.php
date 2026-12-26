<?php
/** @var array $p @var array $skp @var array $skm @var array $kepsek */
$x = static fn($v) => ($v === null || $v === '') ? '-' : e($v);
$baris = [
    'A. Identitas' => [
        'Nama lengkap' => nama_gelar($p),
        'NIP' => $p['nip'],
        'NUPTK' => $p['nuptk'],
        'NIK' => $p['nik'],
        'Jenis kelamin' => $p['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki',
        'Tempat, tanggal lahir' => trim(($p['tempat_lahir'] ?? '') . ($p['tanggal_lahir'] ? ', ' . tgl($p['tanggal_lahir']) : ''), ', '),
        'Agama' => $p['agama'],
        'Status perkawinan' => $p['status_kawin'],
    ],
    'B. Kepegawaian' => [
        'Jenis' => JENIS_PEGAWAI[$p['jenis']] ?? $p['jenis'],
        'Status kepegawaian' => STATUS_PEGAWAI[$p['status_kepegawaian']] ?? '',
        'Pangkat / golongan' => $p['pangkat_golongan'],
        'Jabatan / tugas' => $p['jabatan'],
        'Mata pelajaran' => $p['jenis'] === 'guru' ? $p['mapel'] : null,
        'Jurusan' => $p['jurusan_nama'],
        'TMT bertugas' => $p['tmt_kerja'] ? tgl($p['tmt_kerja']) : null,
        'Keadaan' => $p['aktif'] ? 'Aktif' : 'Tidak aktif',
    ],
    'C. Pendidikan Terakhir' => [
        'Jenjang / program studi' => trim(($p['pendidikan'] ?? '') . ' ' . ($p['prodi'] ?? '')),
        'Perguruan tinggi / sekolah' => $p['perguruan_tinggi'],
        'Tahun lulus' => $p['tahun_lulus'],
    ],
    'D. Alamat & Kontak' => [
        'Alamat' => $p['alamat'],
        'Telepon / HP' => $p['telepon'],
        'Email' => $p['email'],
    ],
];
if ($p['jenis'] !== 'guru') {
    unset($baris['B. Kepegawaian']['Mata pelajaran']);
}
?>
<div class="judul-laporan">
    <h1>Biodata <?= $p['jenis'] === 'guru' ? 'Guru' : 'Tenaga Kependidikan' ?></h1>
</div>

<div class="biodata">
    <div class="biodata-foto">
        <?php if ($p['foto']): ?>
            <img src="<?= e(url('pegawai/foto', ['id' => $p['id']])) ?>" alt="Foto <?= e($p['nama']) ?>">
        <?php else: ?>
            <div class="foto-3x4">Pas foto<br>3 × 4</div>
        <?php endif; ?>
    </div>
    <table class="info biodata-info">
        <?php foreach ($baris as $judul => $isi): ?>
            <tr><td colspan="3" class="biodata-sub"><?= e($judul) ?></td></tr>
            <?php foreach ($isi as $k => $v): ?>
                <tr><td class="biodata-k"><?= e($k) ?></td><td>:</td><td><?= $k === 'Alamat' && $v ? nl2br(e($v)) : $x($v) ?></td></tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </table>
</div>

<h2 class="sub">E. Riwayat SK Pengangkatan</h2>
<table class="tbl">
    <thead><tr><th>No</th><th>Jenis SK</th><th>Nomor SK</th><th>Tanggal SK</th><th>TMT</th><th>Pejabat Penetap</th><th>Pangkat / Jabatan</th></tr></thead>
    <tbody>
    <?php if (!$skp): ?><tr><td colspan="7" class="c">Belum ada data.</td></tr><?php endif; ?>
    <?php foreach ($skp as $i => $s): ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td><?= e(JENIS_SK_PENGANGKATAN[$s['jenis_sk']] ?? $s['jenis_sk']) ?></td>
            <td><?= e($s['nomor_sk']) ?><?= ($s['status'] ?? 'terverifikasi') !== 'terverifikasi' ? '<br><em>(' . e(STATUS_SK[$s['status']][0]) . ')</em>' : '' ?></td>
            <td class="text-nowrap"><?= e(tgl($s['tanggal_sk'])) ?></td>
            <td class="text-nowrap"><?= e(tgl($s['tmt'])) ?></td>
            <td><?= e($s['pejabat'] ?? '') ?></td>
            <td><?= e(trim(($s['pangkat_golongan'] ?? '') . ($s['jabatan'] ? ' / ' . $s['jabatan'] : ''), ' /')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ($p['jenis'] === 'guru' || $skm): ?>
<h2 class="sub">F. Riwayat SK Mengajar</h2>
<table class="tbl">
    <thead><tr><th>No</th><th>Tahun Ajaran</th><th>Smt</th><th>Mata Pelajaran</th><th>Kelas</th><th class="num">JJM</th><th>Tugas Tambahan</th><th>Nomor SK</th></tr></thead>
    <tbody>
    <?php if (!$skm): ?><tr><td colspan="8" class="c">Belum ada data.</td></tr><?php endif; ?>
    <?php foreach ($skm as $i => $s): ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td class="text-nowrap"><?= e($s['tahun_ajaran']) ?></td>
            <td><?= e(SEMESTER[$s['semester']] ?? $s['semester']) ?></td>
            <td><?= e($s['mapel']) ?></td>
            <td><?= e($s['kelas'] ?? '') ?></td>
            <td class="num"><?= (int)$s['jjm'] ?></td>
            <td><?= e($s['tugas_tambahan'] ?? '') ?></td>
            <td><?= e($s['nomor_sk']) ?><?= ($s['status'] ?? 'terverifikasi') !== 'terverifikasi' ? '<br><em>(' . e(STATUS_SK[$s['status']][0]) . ')</em>' : '' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<p class="small">Demikian biodata ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>

<?php
$ttd = [['Mengetahui,', 'Kepala Sekolah', (string)$kepsek['nama'], $kepsek['nip']], ['', 'Yang bersangkutan', nama_gelar($p), $p['nip']]];
require BASE_PATH . '/app/views/laporan/_ttd.php';
