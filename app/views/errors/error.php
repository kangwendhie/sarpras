<div class="<?= user() ? '' : 'container py-5' ?>">
    <div class="card border-0 shadow-sm mx-auto" style="max-width: 560px">
        <div class="card-body p-4 text-center">
            <div class="display-5 fw-bold text-primary mb-2"><?= (int)$code ?></div>
            <h1 class="h4"><?= e($title) ?></h1>
            <?php if ($message): ?><p class="text-muted"><?= e($message) ?></p><?php endif; ?>
            <a href="<?= e(url(user() ? 'dashboard' : 'login')) ?>" class="btn btn-primary mt-2">
                <i class="bi bi-house"></i> <?= user() ? 'Kembali ke Dashboard' : 'Ke Halaman Masuk' ?>
            </a>
        </div>
    </div>
</div>
