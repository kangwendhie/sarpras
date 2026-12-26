<?php
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('pengguna')) ?>">Pengguna</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $row ? 'Ubah' : 'Tambah' ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
    </div>
</div>

<form method="post" class="card" style="max-width: 860px" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label" for="nama">Nama lengkap (dengan gelar) <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nama') ?>" id="nama" name="nama" value="<?= e($data['nama'] ?? '') ?>" required>
                <?= $err('nama') ?>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="nip">NIP / NUPTK</label>
                <input class="form-control" id="nip" name="nip" value="<?= e($data['nip'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="username">Nama pengguna <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('username') ?>" id="username" name="username" value="<?= e($data['username'] ?? '') ?>" required autocomplete="off">
                <?= $err('username') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password">Kata sandi<?= $row ? '' : ' <span class="text-danger">*</span>' ?></label>
                <input type="password" class="form-control<?= $inv('password') ?>" id="password" name="password" autocomplete="new-password"<?= $row ? '' : ' required' ?>>
                <div class="form-text"><?= $row ? 'Kosongkan bila tidak ingin mengubah kata sandi.' : 'Minimal 6 karakter.' ?></div>
                <?= $err('password') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="role">Peran <span class="text-danger">*</span></label>
                <select class="form-select<?= $inv('role') ?>" id="role" name="role" required>
                    <?php foreach (ROLES as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($data['role'] ?? '', $k) ?>><?= e($v) ?></option><?php endforeach; ?>
                </select>
                <?= $err('role') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="jurusan_id">Jurusan</label>
                <select class="form-select<?= $inv('jurusan_id') ?>" id="jurusan_id" name="jurusan_id">
                    <option value="">— Tidak ada —</option>
                    <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($data['jurusan_id'] ?? '', $j['id']) ?>><?= e($j['kode'] . ' — ' . $j['nama']) ?></option><?php endforeach; ?>
                </select>
                <div class="form-text">Wajib untuk Ketua Jurusan. Isi untuk guru jurusan agar dapat membuat pengajuan jurusan.</div>
                <?= $err('jurusan_id') ?>
            </div>
            <div class="col-12">
                <label class="form-label" for="unit">Unit / bidang / mata pelajaran</label>
                <input class="form-control" id="unit" name="unit" value="<?= e($data['unit'] ?? '') ?>" placeholder="mis. Wakasek Kurikulum, Tata Usaha, Guru Matematika">
                <div class="form-text">Ditampilkan sebagai unit pengaju pada pengajuan umum dan laporan.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control<?= $inv('email') ?>" id="email" name="email" value="<?= e($data['email'] ?? '') ?>">
                <?= $err('email') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="telepon">Telepon</label>
                <input class="form-control" id="telepon" name="telepon" value="<?= e($data['telepon'] ?? '') ?>">
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1"<?= checked(!empty($data['aktif'])) ?>>
                    <label class="form-check-label" for="aktif">Akun aktif (dapat masuk ke aplikasi)</label>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a class="btn btn-light" href="<?= e(url('pengguna')) ?>">Batal</a>
    </div>
</form>

<?php if ($row && (int)$row['id'] !== uid()): ?>
    <div class="card mt-4" style="max-width: 860px">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div>
                <div class="fw-semibold">Atur ulang kata sandi</div>
                <div class="small text-muted">Untuk pengguna yang lupa kata sandi. Kata sandi menjadi <code><?= e(PASSWORD_AWAL) ?></code> dan wajib diganti saat masuk berikutnya.
                    <?php if (!empty($row['wajib_ganti_password'])): ?><br><span class="badge text-bg-warning">Saat ini masih memakai kata sandi awal</span><?php endif; ?></div>
            </div>
            <form method="post" action="<?= e(url('pengguna/reset')) ?>" data-confirm="Atur ulang kata sandi <?= e($row['nama']) ?> menjadi <?= e(PASSWORD_AWAL) ?>?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button class="btn btn-outline-warning"><i class="bi bi-arrow-counterclockwise"></i> Atur Ulang ke <?= e(PASSWORD_AWAL) ?></button>
            </form>
        </div>
    </div>
<?php endif; ?>
