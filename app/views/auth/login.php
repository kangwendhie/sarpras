<main class="container d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="w-100 auth-card">
        <div class="card border-0 shadow-lg">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <?php if (setting('logo')): ?>
                        <img src="<?= e(setting('logo')) ?>" alt="Logo sekolah" style="width:72px;height:72px;object-fit:contain">
                    <?php else: ?>
                        <div class="auth-logo"><i class="bi bi-buildings"></i></div>
                    <?php endif; ?>
                    <h1 class="h4 mt-3 mb-0">SIM Sarpras</h1>
                    <p class="text-muted mb-0"><?= e(setting('nama_sekolah', 'Sistem Informasi Sarana Prasarana')) ?></p>
                </div>

                <?php foreach (flashes() as [$type, $msg]): ?>
                    <div class="alert alert-<?= e($type) ?> py-2" role="status"><?= e($msg) ?></div>
                <?php endforeach; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('login')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="username">Nama pengguna</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password">Kata sandi</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                        </div>
                    </div>
                    <button class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
                </form>
            </div>
        </div>
    </div>
</main>
