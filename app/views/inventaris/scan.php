<?php
/**
 * Halaman hasil pindai QR. Terbuka tanpa login: nama, kode, lokasi, tahun perolehan, jumlah & kondisi.
 * Admin/Wakasek Sarpras yang sudah masuk: formulir ubah kondisi + riwayat singkat.
 * @var array $row @var bool $kelola @var array $riwayat @var ?string $cekTerakhir
 */
$u = user();
?>
<main class="container py-4 scan-page">
    <div class="card border-0 shadow-lg">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-3 text-muted small">
                <?php if (setting('logo')): ?><img src="<?= e(setting('logo')) ?>" alt="" style="width:28px;height:28px;object-fit:contain"><?php endif; ?>
                <span><?= e(setting('nama_sekolah', 'Sekolah')) ?> · Data Inventaris</span>
            </div>

            <?php foreach (flashes() as [$type, $msg]): ?>
                <div class="alert alert-<?= e($type) ?> small py-2" role="<?= $type === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
            <?php endforeach; ?>

            <h1 class="h4 mb-1"><?= e($row['nama']) ?></h1>
            <div class="mb-3"><code><?= e($row['kode']) ?></code></div>
            <dl class="dl-grid mb-0">
                <dt>Lokasi</dt><dd><?= e($row['lokasi_nama'] ?? '-') ?></dd>
                <dt>Tahun pengadaan</dt><dd><?= e($row['tahun_perolehan'] ?: '-') ?></dd>
                <dt>Jumlah</dt><dd><?= angka($row['jumlah_total']) ?> <?= e($row['satuan']) ?></dd>
            </dl>

            <h2 class="h6 mt-4 mb-2">Kondisi Barang</h2>
            <div class="row g-2 text-center" data-kondisi-ringkas>
                <div class="col-4"><div class="p-2 rounded bg-soft-success"><div class="fw-bold fs-5"><?= angka($row['jumlah_baik']) ?></div><div class="small">Baik</div></div></div>
                <div class="col-4"><div class="p-2 rounded bg-soft-warning"><div class="fw-bold fs-5"><?= angka($row['jumlah_rusak_ringan']) ?></div><div class="small">Rusak ringan</div></div></div>
                <div class="col-4"><div class="p-2 rounded bg-soft-danger"><div class="fw-bold fs-5"><?= angka($row['jumlah_rusak_berat']) ?></div><div class="small">Rusak berat</div></div></div>
            </div>
            <?php if ($cekTerakhir): ?>
                <div class="small text-muted mt-2">Kondisi terakhir diperbarui <?= e(tgl((string)$cekTerakhir, true)) ?></div>
            <?php endif; ?>

            <hr class="my-4">

            <?php if ($kelola): ?>
                <h2 class="h6 mb-3"><i class="bi bi-clipboard-check"></i> Ubah Kondisi Barang</h2>
                <?php $kembali = 'scan'; require __DIR__ . '/_kondisi_form.php'; ?>
                <details class="mt-4">
                    <summary class="small fw-semibold">Riwayat kondisi terakhir</summary>
                    <div class="mt-2"><?php require __DIR__ . '/_riwayat_kondisi.php'; ?></div>
                </details>
                <div class="d-flex justify-content-between align-items-center mt-4 small">
                    <a href="<?= e(url('inventaris/lihat', ['id' => $row['id']])) ?>"><i class="bi bi-box-arrow-up-right"></i> Detail lengkap</a>
                    <span class="text-muted text-truncate ms-2"><?= e($u['nama']) ?></span>
                </div>
            <?php elseif ($u): ?>
                <p class="small text-muted mb-3">Perubahan kondisi barang hanya dapat dilakukan oleh Admin atau Wakasek Bidang Sarpras.</p>
                <a class="btn btn-outline-primary w-100" href="<?= e(url('inventaris/lihat', ['id' => $row['id']])) ?>"><i class="bi bi-box-arrow-up-right"></i> Lihat detail lengkap</a>
            <?php else: ?>
                <a class="btn btn-outline-primary w-100" href="<?= e(url('scan/masuk', ['id' => $row['id']])) ?>"><i class="bi bi-box-arrow-in-right"></i> Masuk untuk ubah kondisi</a>
                <p class="small text-muted text-center mt-2 mb-0">Khusus Admin dan Wakasek Bidang Sarpras.</p>
            <?php endif; ?>
        </div>
    </div>
</main>
<script src="<?= asset('js/app.js') ?>" defer></script>
