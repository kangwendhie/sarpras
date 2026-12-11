<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('inventaris')) ?>">Data Inventaris</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($row['kode']) ?></li>
        </ol></nav>
        <h1><?= e($row['nama']) ?></h1>
        <p class="subtitle"><?= e($row['kode']) ?> · <?= e(JENIS_BARANG[$row['jenis']] ?? $row['jenis']) ?></p>
    </div>
    <?php if ($kelola): ?>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="<?= e(url('inventaris/form', ['id' => $row['id']])) ?>"><i class="bi bi-pencil"></i> Ubah</a>
            <form method="post" action="<?= e(url('inventaris/hapus')) ?>" data-confirm="Hapus inventaris &quot;<?= e($row['nama']) ?>&quot;? Data yang dihapus tidak dapat dikembalikan.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Informasi Barang/Alat</div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Kategori</dt><dd><?= e($row['kategori_nama'] ?? '-') ?></dd>
                    <dt>Merk / Tipe</dt><dd><?= e($row['merk'] ?: '-') ?></dd>
                    <dt>Spesifikasi</dt><dd><?= nl2br(e($row['spesifikasi'] ?: '-')) ?></dd>
                    <dt>Lokasi</dt><dd><?= e($row['lokasi_nama'] ?? '-') ?></dd>
                    <dt>Jurusan</dt><dd><?= e($row['jurusan_nama'] ?? 'Umum (milik sekolah)') ?></dd>
                    <dt>Tahun perolehan</dt><dd><?= e($row['tahun_perolehan'] ?: '-') ?></dd>
                    <dt>Sumber dana</dt><dd><?= e($row['sumber_dana'] ?: '-') ?></dd>
                    <dt>Harga satuan</dt><dd><?= rupiah($row['harga_satuan']) ?></dd>
                    <dt>Nilai total</dt><dd class="fw-semibold"><?= rupiah((float)$row['harga_satuan'] * (int)$row['jumlah_total']) ?></dd>
                    <dt>Keterangan</dt><dd><?= nl2br(e($row['keterangan'] ?: '-')) ?></dd>
                    <?php if ($asal): ?>
                        <dt>Asal pengadaan</dt>
                        <dd><a href="<?= e(url('pengajuan/lihat', ['id' => $asal['id']])) ?>"><?= e($asal['nomor']) ?></a> — <?= e($asal['judul']) ?></dd>
                    <?php endif; ?>
                    <dt>Terakhir diubah</dt><dd><?= e(tgl($row['updated_at'], true)) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center"><i class="bi bi-qr-code me-2"></i>QR Code Barang</div>
            <div class="card-body">
                <div class="d-flex gap-3 align-items-center">
                    <div class="qr-box" data-qr="<?= e(qr_url((int)$row['id'])) ?>" data-qr-label="QR code <?= e($row['kode']) ?>"></div>
                    <div class="min-w-0">
                        <div class="fw-semibold"><?= e($row['kode']) ?></div>
                        <div class="small text-muted mb-2">Pindai dengan kamera HP untuk membuka data barang ini.</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-primary" target="_blank" href="<?= e(url('inventaris/label', ['ids' => [$row['id']]])) ?>"><i class="bi bi-printer"></i> Cetak Label</a>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-qr-download="<?= e(qr_url((int)$row['id'])) ?>"
                                    data-caption="<?= e($row['kode'] . "\n" . $row['nama']) ?>"
                                    data-filename="QR-<?= e(preg_replace('/[^A-Za-z0-9_-]+/', '-', $row['kode'])) ?>.png"><i class="bi bi-download"></i> Unduh PNG</button>
                        </div>
                    </div>
                </div>
                <?php if (qr_url_lokal() && has_role('admin', 'sarpras')): ?>
                    <div class="alert alert-warning small mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle"></i> QR berisi alamat <code><?= e(base_url()) ?></code> yang hanya bisa dibuka dari komputer ini.
                        <?= has_role('admin') ? 'Atur <a href="' . e(url('pengaturan')) . '">URL aplikasi</a> (mis. alamat IP server di jaringan sekolah) sebelum mencetak label.' : 'Minta admin mengatur URL aplikasi di Pengaturan Sekolah sebelum mencetak label.' ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Jumlah &amp; Kondisi</div>
            <div class="card-body">
                <div class="display-6 fw-bold"><?= angka($row['jumlah_total']) ?> <span class="fs-5 text-muted"><?= e($row['satuan']) ?></span></div>
                <ul class="list-group list-group-flush mt-3">
                    <li class="list-group-item d-flex justify-content-between px-0"><span><i class="bi bi-circle-fill text-success"></i> Baik</span><strong><?= angka($row['jumlah_baik']) ?></strong></li>
                    <li class="list-group-item d-flex justify-content-between px-0"><span><i class="bi bi-circle-fill text-warning"></i> Rusak ringan</span><strong><?= angka($row['jumlah_rusak_ringan']) ?></strong></li>
                    <li class="list-group-item d-flex justify-content-between px-0"><span><i class="bi bi-circle-fill text-danger"></i> Rusak berat</span><strong><?= angka($row['jumlah_rusak_berat']) ?></strong></li>
                </ul>
                <?php if ($kelola): ?>
                    <button class="btn btn-outline-primary btn-sm mt-3" type="button" data-bs-toggle="collapse" data-bs-target="#ubah-kondisi"
                            aria-expanded="false" aria-controls="ubah-kondisi"><i class="bi bi-clipboard-check"></i> Ubah Kondisi</button>
                    <div class="collapse" id="ubah-kondisi">
                        <div class="border-top mt-3 pt-3"><?php $kembali = 'lihat'; require __DIR__ . '/_kondisi_form.php'; ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header">Riwayat Kondisi</div>
            <div class="card-body"><?php require __DIR__ . '/_riwayat_kondisi.php'; ?></div>
        </div>
    </div>
</div>
