<?php
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('inventaris')) ?>">Data Inventaris</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $row ? 'Ubah' : 'Tambah' ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">Periksa kembali isian yang ditandai.</div>
<?php endif; ?>

<form method="post" class="card" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="kode">Kode inventaris</label>
                <input class="form-control<?= $inv('kode') ?>" id="kode" name="kode" value="<?= e($data['kode'] ?? '') ?>" placeholder="Otomatis bila dikosongkan">
                <?= $err('kode') ?>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="nama">Nama barang/alat <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nama') ?>" id="nama" name="nama" value="<?= e($data['nama'] ?? '') ?>" required>
                <?= $err('nama') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="jenis">Jenis</label>
                <select class="form-select" id="jenis" name="jenis">
                    <?php foreach (JENIS_BARANG as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($data['jenis'] ?? '', $k) ?>><?= e($v) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kategori_id">Kategori</label>
                <select class="form-select" id="kategori_id" name="kategori_id">
                    <option value="">— Pilih —</option>
                    <?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"<?= selected($data['kategori_id'] ?? '', $k['id']) ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="merk">Merk / tipe</label>
                <input class="form-control" id="merk" name="merk" value="<?= e($data['merk'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label" for="spesifikasi">Spesifikasi</label>
                <textarea class="form-control" id="spesifikasi" name="spesifikasi" rows="2"><?= e($data['spesifikasi'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="lokasi_id">Lokasi / ruangan</label>
                <select class="form-select" id="lokasi_id" name="lokasi_id">
                    <option value="">— Pilih —</option>
                    <?php foreach ($lokasi as $l): ?><option value="<?= (int)$l['id'] ?>"<?= selected($data['lokasi_id'] ?? '', $l['id']) ?>><?= e($l['nama']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="jurusan_id">Milik jurusan</label>
                <select class="form-select" id="jurusan_id" name="jurusan_id">
                    <option value="">Umum (milik sekolah)</option>
                    <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($data['jurusan_id'] ?? '', $j['id']) ?>><?= e($j['kode'] . ' — ' . $j['nama']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>

        <h2 class="h6 mt-4 mb-3">Jumlah &amp; kondisi</h2>
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <label class="form-label" for="jumlah_baik">Baik</label>
                <input type="number" min="0" class="form-control" id="jumlah_baik" name="jumlah_baik" value="<?= (int)($data['jumlah_baik'] ?? 0) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="jumlah_rusak_ringan">Rusak ringan</label>
                <input type="number" min="0" class="form-control" id="jumlah_rusak_ringan" name="jumlah_rusak_ringan" value="<?= (int)($data['jumlah_rusak_ringan'] ?? 0) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="jumlah_rusak_berat">Rusak berat</label>
                <input type="number" min="0" class="form-control" id="jumlah_rusak_berat" name="jumlah_rusak_berat" value="<?= (int)($data['jumlah_rusak_berat'] ?? 0) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="satuan">Satuan</label>
                <input class="form-control" id="satuan" name="satuan" value="<?= e($data['satuan'] ?? 'unit') ?>" list="satuan-list">
                <datalist id="satuan-list"><?php foreach (['unit', 'buah', 'set', 'paket', 'lembar', 'rim', 'roll', 'eksemplar', 'meter', 'liter'] as $s): ?><option value="<?= $s ?>"><?php endforeach; ?></datalist>
            </div>
        </div>

        <h2 class="h6 mt-4 mb-3">Perolehan</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="harga_satuan">Harga satuan (Rp)</label>
                <input type="number" min="0" step="1" class="form-control" id="harga_satuan" name="harga_satuan" value="<?= e((string)(float)($data['harga_satuan'] ?? 0)) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tahun_perolehan">Tahun perolehan</label>
                <input type="number" min="1950" max="<?= (int)date('Y') + 1 ?>" class="form-control<?= $inv('tahun_perolehan') ?>" id="tahun_perolehan" name="tahun_perolehan" value="<?= e($data['tahun_perolehan'] ?? '') ?>">
                <?= $err('tahun_perolehan') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="sumber_dana">Sumber dana</label>
                <input class="form-control" id="sumber_dana" name="sumber_dana" value="<?= e($data['sumber_dana'] ?? '') ?>" list="dana-list" placeholder="BOS, APBD, Komite, …">
                <datalist id="dana-list"><?php foreach (['BOS', 'BOP', 'APBN', 'APBD', 'Komite', 'Hibah', 'Swadaya'] as $s): ?><option value="<?= $s ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="col-12">
                <label class="form-label" for="keterangan">Keterangan</label>
                <textarea class="form-control" id="keterangan" name="keterangan" rows="2"><?= e($data['keterangan'] ?? '') ?></textarea>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a class="btn btn-light" href="<?= e($row ? url('inventaris/lihat', ['id' => $row['id']]) : url('inventaris')) ?>">Batal</a>
    </div>
</form>
