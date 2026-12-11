<?php /** Halaman publik hasil pindai QR (hanya bila diaktifkan admin). Tidak menampilkan harga. */ ?>
<main class="container py-4" style="max-width: 520px">
    <div class="card border-0 shadow-lg">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-3 text-muted small">
                <?php if (setting('logo')): ?><img src="<?= e(setting('logo')) ?>" alt="" style="width:28px;height:28px;object-fit:contain"><?php endif; ?>
                <span><?= e(setting('nama_sekolah', 'Sekolah')) ?> · Data Inventaris</span>
            </div>
            <h1 class="h4 mb-1"><?= e($row['nama']) ?></h1>
            <div class="mb-3"><code><?= e($row['kode']) ?></code> · <?= e(JENIS_BARANG[$row['jenis']] ?? $row['jenis']) ?></div>
            <dl class="dl-grid mb-3">
                <dt>Kategori</dt><dd><?= e($row['kategori_nama'] ?? '-') ?></dd>
                <dt>Merk / tipe</dt><dd><?= e($row['merk'] ?: '-') ?></dd>
                <dt>Lokasi</dt><dd><?= e($row['lokasi_nama'] ?? '-') ?></dd>
                <dt>Jurusan</dt><dd><?= e($row['jurusan_nama'] ?? 'Umum (milik sekolah)') ?></dd>
                <dt>Tahun perolehan</dt><dd><?= e($row['tahun_perolehan'] ?: '-') ?></dd>
            </dl>
            <div class="row g-2 text-center mb-4">
                <div class="col-4"><div class="p-2 rounded bg-soft-success"><div class="fw-bold fs-5"><?= angka($row['jumlah_baik']) ?></div><div class="small">Baik</div></div></div>
                <div class="col-4"><div class="p-2 rounded bg-soft-warning"><div class="fw-bold fs-5"><?= angka($row['jumlah_rusak_ringan']) ?></div><div class="small">Rusak ringan</div></div></div>
                <div class="col-4"><div class="p-2 rounded bg-soft-danger"><div class="fw-bold fs-5"><?= angka($row['jumlah_rusak_berat']) ?></div><div class="small">Rusak berat</div></div></div>
            </div>
            <a class="btn btn-primary w-100" href="<?= e(url('login')) ?>"><i class="bi bi-box-arrow-in-right"></i> Masuk untuk data lengkap</a>
        </div>
    </div>
</main>
