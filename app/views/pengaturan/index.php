<?php
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-header">
    <div>
        <h1>Pengaturan Sekolah</h1>
        <p class="subtitle">Identitas sekolah ditampilkan pada kop dan tanda tangan laporan.</p>
    </div>
</div>

<form method="post" enctype="multipart/form-data" class="card" style="max-width: 860px" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="nama_sekolah">Nama sekolah <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nama_sekolah') ?>" id="nama_sekolah" name="nama_sekolah" value="<?= e($data['nama_sekolah']) ?>" required>
                <?= $err('nama_sekolah') ?>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="alamat">Alamat</label>
                <input class="form-control" id="alamat" name="alamat" value="<?= e($data['alamat']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kota">Kota / kabupaten</label>
                <input class="form-control" id="kota" name="kota" value="<?= e($data['kota']) ?>">
                <div class="form-text">Dipakai pada tempat &amp; tanggal tanda tangan.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="telepon">Telepon</label>
                <input class="form-control" id="telepon" name="telepon" value="<?= e($data['telepon']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control<?= $inv('email') ?>" id="email" name="email" value="<?= e($data['email']) ?>">
                <?= $err('email') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="website">Website</label>
                <input class="form-control" id="website" name="website" value="<?= e($data['website']) ?>">
            </div>
            <div class="col-md-7">
                <label class="form-label" for="kepsek_nama">Nama kepala sekolah</label>
                <input class="form-control" id="kepsek_nama" name="kepsek_nama" value="<?= e($data['kepsek_nama']) ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label" for="kepsek_nip">NIP kepala sekolah</label>
                <input class="form-control" id="kepsek_nip" name="kepsek_nip" value="<?= e($data['kepsek_nip']) ?>">
            </div>
            <div class="col-md-7">
                <label class="form-label" for="logo">Logo sekolah</label>
                <input type="file" class="form-control<?= $inv('logo') ?>" id="logo" name="logo" accept="image/png,image/jpeg,image/gif,image/webp">
                <div class="form-text">PNG/JPG/GIF/WEBP, maks. 1 MB.</div>
                <?= $err('logo') ?>
            </div>
            <div class="col-md-5 d-flex align-items-end gap-3">
                <?php if ($data['logo']): ?>
                    <img src="<?= e($data['logo']) ?>" alt="Logo saat ini" style="height:64px;width:64px;object-fit:contain" class="border rounded p-1 bg-white">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hapus_logo" value="1" id="hapus_logo">
                        <label class="form-check-label" for="hapus_logo">Hapus logo</label>
                    </div>
                <?php else: ?>
                    <span class="text-muted small">Belum ada logo.</span>
                <?php endif; ?>
            </div>
            <div class="col-12"><h2 class="h6 mt-2 mb-0"><i class="bi bi-qr-code"></i> QR Code Inventaris</h2></div>
            <div class="col-12">
                <label class="form-label" for="base_url">URL aplikasi</label>
                <input class="form-control<?= $inv('base_url') ?>" id="base_url" name="base_url" value="<?= e($data['base_url']) ?>" placeholder="<?= e(base_url()) ?>" inputmode="url">
                <div class="form-text">
                    Alamat yang disimpan di QR code label barang. Isi dengan alamat yang bisa dibuka dari HP di jaringan sekolah,
                    mis. <code>http://192.168.1.10/sarpras</code> atau domain sekolah. Kosongkan untuk memakai alamat saat ini
                    (<code><?= e(base_url()) ?></code>). Bila diubah, label yang sudah tercetak perlu dicetak ulang.
                </div>
                <?= $err('base_url') ?>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="qr_publik" name="qr_publik" value="1"<?= checked($data['qr_publik'] === '1') ?>>
                    <label class="form-check-label" for="qr_publik">Hasil pindai QR dapat dilihat tanpa login</label>
                </div>
                <div class="form-text">Bila aktif, siapa pun yang memindai label melihat nama, kode, lokasi, dan kondisi barang (tanpa harga). Bila nonaktif, pemindai diminta masuk dulu.</div>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="demo" name="demo" value="1"<?= checked($data['demo'] === '1') ?>>
                    <label class="form-check-label" for="demo">Tampilkan daftar akun contoh di halaman masuk (matikan saat dipakai sungguhan)</label>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Pengaturan</button>
    </div>
</form>
