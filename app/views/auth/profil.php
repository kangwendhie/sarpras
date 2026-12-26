<?php $err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : ''; ?>
<div class="page-header">
    <div>
        <h1>Profil Saya</h1>
        <p class="subtitle"><?= e(role_label($u['role'])) ?><?= $u['jurusan_nama'] ? ' · ' . e($u['jurusan_nama']) : '' ?><?= $u['unit'] ? ' · ' . e($u['unit']) : '' ?></p>
    </div>
</div>
<?php if (!empty($u['wajib_ganti_password'])): ?>
    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="bi bi-shield-lock-fill"></i>
        <div><strong>Ganti kata sandi Anda terlebih dahulu.</strong> Akun ini masih memakai kata sandi awal dari sekolah.
            Isi kata sandi lama dengan kata sandi awal tersebut, lalu buat kata sandi baru. Menu lain dapat dipakai setelah kata sandi diganti.</div>
    </div>
<?php endif; ?>
<div class="row g-4">
    <div class="col-lg-6<?= !empty($u['wajib_ganti_password']) ? ' order-lg-2' : '' ?>">
        <div class="card h-100">
            <div class="card-header">Data Diri</div>
            <div class="card-body">
                <?php if (pegawai_saya_id()): ?>
                    <dl class="dl-grid mb-3">
                        <dt>Nama pengguna</dt><dd><code><?= e($u['username']) ?></code></dd>
                        <dt>Nama</dt><dd><?= e($u['nama']) ?></dd>
                        <dt>NIP / NUPTK</dt><dd><?= e($u['nip'] ?: '-') ?></dd>
                        <dt>Email</dt><dd class="text-break"><?= e($u['email'] ?: '-') ?></dd>
                        <dt>Telepon</dt><dd><?= e($u['telepon'] ?: '-') ?></dd>
                    </dl>
                    <p class="small text-muted">Akun Anda terhubung ke data guru &amp; karyawan sekolah. Data diri diperbarui melalui menu Data Pribadi Saya.</p>
                    <a class="btn btn-primary" href="<?= e(url('data-saya')) ?>"><i class="bi bi-person-badge"></i> Buka Data Pribadi Saya</a>
                <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="profil">
                    <div class="mb-3">
                        <label class="form-label">Nama pengguna</label>
                        <input class="form-control" value="<?= e($u['username']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nama">Nama lengkap <span class="text-danger">*</span></label>
                        <input class="form-control<?= isset($errors['nama']) ? ' is-invalid' : '' ?>" id="nama" name="nama" value="<?= e($u['nama']) ?>" required>
                        <?= $err('nama') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nip">NIP / NUPTK</label>
                        <input class="form-control" id="nip" name="nip" value="<?= e($u['nip']) ?>">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" value="<?= e($u['email']) ?>">
                            <?= $err('email') ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="telepon">Telepon</label>
                            <input class="form-control" id="telepon" name="telepon" value="<?= e($u['telepon']) ?>">
                        </div>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Profil</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Ubah Kata Sandi</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="password">
                    <div class="mb-3">
                        <label class="form-label" for="pl">Kata sandi lama</label>
                        <input type="password" class="form-control<?= isset($errors['password_lama']) ? ' is-invalid' : '' ?>" id="pl" name="password_lama" required autocomplete="current-password">
                        <?= $err('password_lama') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pb">Kata sandi baru</label>
                        <input type="password" class="form-control<?= isset($errors['password_baru']) ? ' is-invalid' : '' ?>" id="pb" name="password_baru" minlength="6" required autocomplete="new-password">
                        <div class="form-text">Minimal 6 karakter.</div>
                        <?= $err('password_baru') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pk">Ulangi kata sandi baru</label>
                        <input type="password" class="form-control<?= isset($errors['password_konfirmasi']) ? ' is-invalid' : '' ?>" id="pk" name="password_konfirmasi" required autocomplete="new-password">
                        <?= $err('password_konfirmasi') ?>
                    </div>
                    <button class="btn btn-outline-primary"><i class="bi bi-key"></i> Ubah Kata Sandi</button>
                </form>
            </div>
        </div>
    </div>
</div>
