<?php
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('periode')) ?>">Periode &amp; Cut Off</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $row ? 'Ubah' : 'Baru' ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
    </div>
</div>

<form method="post" class="card" style="max-width: 760px" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="nama">Nama periode <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nama') ?>" id="nama" name="nama" value="<?= e($data['nama'] ?? '') ?>" required placeholder="mis. Pengajuan Belanja Semester Genap 2026/2027">
                <?= $err('nama') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tahun_anggaran">Tahun anggaran <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('tahun_anggaran') ?>" id="tahun_anggaran" name="tahun_anggaran" value="<?= e($data['tahun_anggaran'] ?? '') ?>" required>
                <?= $err('tahun_anggaran') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tanggal_buka">Pengajuan dibuka <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control<?= $inv('tanggal_buka') ?>" id="tanggal_buka" name="tanggal_buka" value="<?= e(dt_input($data['tanggal_buka'] ?? null)) ?>" required>
                <?= $err('tanggal_buka') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="batas_pengajuan">Batas pengajuan (cut off) <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control<?= $inv('batas_pengajuan') ?>" id="batas_pengajuan" name="batas_pengajuan" value="<?= e(dt_input($data['batas_pengajuan'] ?? null)) ?>" required aria-describedby="cutoff-help">
                <div class="form-text" id="cutoff-help">Setelah waktu ini, pengajuan baru tidak dapat dikirim.</div>
                <?= $err('batas_pengajuan') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pagu_anggaran">Pagu anggaran (Rp)</label>
                <input type="number" min="0" step="1" class="form-control" id="pagu_anggaran" name="pagu_anggaran" value="<?= e((string)(float)($data['pagu_anggaran'] ?? 0)) ?>">
                <div class="form-text">Opsional, sebagai acuan serapan anggaran. Isi 0 bila tidak dipakai.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="aktif"<?= selected($data['status'] ?? '', 'aktif') ?>>Aktif</option>
                    <option value="ditutup"<?= selected($data['status'] ?? '', 'ditutup') ?>>Ditutup</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="keterangan">Keterangan / pengumuman</label>
                <textarea class="form-control" id="keterangan" name="keterangan" rows="3" placeholder="Informasi untuk pengaju, mis. prioritas belanja periode ini."><?= e($data['keterangan'] ?? '') ?></textarea>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a class="btn btn-light" href="<?= e(url('periode')) ?>">Batal</a>
    </div>
</form>
