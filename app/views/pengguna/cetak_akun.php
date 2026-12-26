<?php
/** @var array $rows @var string $jenis */
$nomor = static function (?string $n): string {
    if (!$n) {
        return '';
    }
    $label = strlen($n) === 18 ? 'NIP' : (strlen($n) === 16 ? 'NUPTK' : 'NIP/NUPTK');
    return '<br><small>' . $label . '. ' . e($n) . '</small>';
};
?>
<div class="judul-laporan">
    <h1>Daftar Akun Pengguna</h1>
    <div>Aplikasi <?= e(app_name()) ?><?= isset(JENIS_PEGAWAI[$jenis]) ? ' · ' . e(JENIS_PEGAWAI[$jenis]) : '' ?></div>
    <div>Keadaan per <?= e(tgl(date('Y-m-d'))) ?></div>
</div>

<div class="petunjuk-akun">
    <strong>Cara masuk:</strong>
    buka <strong><?= e(base_url()) ?></strong>, masukkan <em>nama pengguna</em> dan kata sandi awal
    <strong><?= e(PASSWORD_AWAL) ?></strong>, lalu buat kata sandi baru (minimal 6 karakter) saat diminta.
    Kata sandi baru jangan diberitahukan kepada orang lain.
</div>

<table class="tbl">
    <thead>
    <tr><th style="width:2.2rem">No</th><th>Nama / NIP</th><th>Jabatan / Unit</th><th>Nama Pengguna</th><th>Kata Sandi Awal</th><th style="width:22%">Tanda Terima</th></tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="c">Semua akun sudah mengganti kata sandi awal.</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td class="c"><?= $i + 1 ?></td>
            <td><strong><?= e($r['nama']) ?></strong><?= $nomor($r['nip']) ?></td>
            <td><?= e($r['role'] === 'guru' && $r['unit'] ? $r['unit'] : role_label($r['role'])) ?></td>
            <td class="akun-mono"><?= e($r['username']) ?></td>
            <td class="akun-mono"><?= e(PASSWORD_AWAL) ?></td>
            <td><span class="small"><?= $i + 1 ?>.</span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="small">Daftar ini hanya memuat akun aktif yang belum mengganti kata sandi awal. Setelah pengguna mengganti kata sandi, namanya tidak lagi tercantum.</p>
