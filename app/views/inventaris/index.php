<div class="page-header">
    <div>
        <h1>Data Inventaris</h1>
        <p class="subtitle">Pendataan barang dan alat milik sekolah beserta kondisinya.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= e(url_with(['export' => 'csv', 'page' => null])) ?>"><i class="bi bi-filetype-csv"></i> Ekspor CSV</a>
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('laporan/inventaris', array_diff_key($_GET, ['r' => 1, 'page' => 1]))) ?>"><i class="bi bi-printer"></i> Cetak</a>
        <?php if ($kelola): ?>
            <a class="btn btn-primary" href="<?= e(url('inventaris/form')) ?>"><i class="bi bi-plus-lg"></i> Tambah Inventaris</a>
        <?php endif; ?>
    </div>
</div>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="r" value="inventaris">
    <div class="row g-2 align-items-end">
        <div class="col-md-4 col-lg-3">
            <label class="form-label small" for="q">Cari</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nama, kode, merk, spesifikasi">
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label small" for="kategori_id">Kategori</label>
            <select class="form-select" id="kategori_id" name="kategori_id">
                <option value="">Semua</option>
                <?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"<?= selected($f['kategori_id'], $k['id']) ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label small" for="lokasi_id">Lokasi</label>
            <select class="form-select" id="lokasi_id" name="lokasi_id">
                <option value="">Semua</option>
                <?php foreach ($lokasi as $l): ?><option value="<?= (int)$l['id'] ?>"<?= selected($f['lokasi_id'], $l['id']) ?>><?= e($l['nama']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label small" for="jurusan_id">Jurusan</label>
            <select class="form-select" id="jurusan_id" name="jurusan_id">
                <option value="">Semua</option>
                <option value="0"<?= selected($f['jurusan_id'], '0') ?>>Umum (non-jurusan)</option>
                <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($f['jurusan_id'], $j['id']) ?>><?= e($j['kode']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-1">
            <label class="form-label small" for="jenis">Jenis</label>
            <select class="form-select" id="jenis" name="jenis">
                <option value="">Semua</option>
                <?php foreach (JENIS_BARANG as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['jenis'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label small" for="kondisi">Kondisi</label>
            <select class="form-select" id="kondisi" name="kondisi">
                <option value="">Semua</option>
                <option value="rusak"<?= selected($f['kondisi'], 'rusak') ?>>Ada yang rusak</option>
                <option value="rusak_berat"<?= selected($f['kondisi'], 'rusak_berat') ?>>Ada rusak berat</option>
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-link" href="<?= e(url('inventaris')) ?>">Atur ulang</a>
        </div>
    </div>
</form>

<div class="d-flex flex-wrap gap-3 small mb-2">
    <span><i class="bi bi-circle-fill text-success"></i> Baik: <strong><?= angka($sum['baik']) ?></strong></span>
    <span><i class="bi bi-circle-fill text-warning"></i> Rusak ringan: <strong><?= angka($sum['rr']) ?></strong></span>
    <span><i class="bi bi-circle-fill text-danger"></i> Rusak berat: <strong><?= angka($sum['rb']) ?></strong></span>
</div>

<form class="card" method="get" action="index.php" target="_blank" id="form-label" data-label-form>
    <input type="hidden" name="r" value="inventaris/label">
    <?php foreach ($f as $k => $v): ?><?php if ($v !== ''): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endif; ?><?php endforeach; ?>
    <?php if ($pg['rows']): ?>
        <div class="card-header bg-white d-flex flex-wrap align-items-center gap-2 fw-normal">
            <span class="fw-semibold me-1"><i class="bi bi-qr-code"></i> Label QR</span>
            <label class="visually-hidden" for="ukuran">Ukuran label</label>
            <select class="form-select form-select-sm w-auto" name="ukuran" id="ukuran">
                <option value="kecil">Kecil (3 kolom)</option>
                <option value="sedang" selected>Sedang (2 kolom)</option>
                <option value="besar">Besar (3 kolom, QR besar)</option>
            </select>
            <label class="visually-hidden" for="salinan">Jumlah label</label>
            <select class="form-select form-select-sm w-auto" name="salinan" id="salinan">
                <option value="1">1 label per barang</option>
                <option value="unit">1 label per unit (sesuai jumlah)</option>
            </select>
            <button class="btn btn-sm btn-primary" data-label-selected disabled><i class="bi bi-printer"></i> Cetak terpilih (<span data-label-count>0</span>)</button>
            <button class="btn btn-sm btn-outline-primary" name="semua" value="1"><i class="bi bi-printer"></i> Cetak semua hasil filter (<?= angka($pg['total']) ?>)</button>
        </div>
    <?php endif; ?>
    <?php if (!$pg['rows']): ?>
        <div class="empty-state">
            <i class="bi bi-box"></i>
            <?php if (array_filter($f)): ?>
                Tidak ada inventaris yang cocok dengan filter. <a href="<?= e(url('inventaris')) ?>">Atur ulang filter</a>
            <?php else: ?>
                Belum ada data inventaris.
                <?php if ($kelola): ?><div class="mt-2"><a class="btn btn-primary btn-sm" href="<?= e(url('inventaris/form')) ?>">Tambah inventaris pertama</a></div><?php endif; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th style="width: 1%"><input class="form-check-input" type="checkbox" data-label-all aria-label="Pilih semua di halaman ini"></th>
                    <th>Kode</th><th>Nama Barang/Alat</th><th>Kategori</th><th>Lokasi</th>
                    <th class="num">Baik</th><th class="num">R. Ringan</th><th class="num">R. Berat</th><th class="num">Jumlah</th><th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pg['rows'] as $r): ?>
                    <tr>
                        <td><input class="form-check-input" type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" data-label-item aria-label="Pilih <?= e($r['nama']) ?>"></td>
                        <td class="text-nowrap small"><?= e($r['kode']) ?></td>
                        <td>
                            <a href="<?= e(url('inventaris/lihat', ['id' => $r['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($r['nama']) ?></a>
                            <div class="small text-muted">
                                <?= e(JENIS_BARANG[$r['jenis']] ?? $r['jenis']) ?><?= $r['merk'] ? ' · ' . e($r['merk']) : '' ?>
                                <?= $r['jurusan_kode'] ? ' · <span class="badge text-bg-light border">' . e($r['jurusan_kode']) . '</span>' : '' ?>
                            </div>
                        </td>
                        <td><?= e($r['kategori_nama'] ?? '-') ?></td>
                        <td><?= e($r['lokasi_nama'] ?? '-') ?></td>
                        <td class="num"><?= angka($r['jumlah_baik']) ?></td>
                        <td class="num<?= $r['jumlah_rusak_ringan'] > 0 ? ' text-warning-emphasis fw-semibold' : '' ?>"><?= angka($r['jumlah_rusak_ringan']) ?></td>
                        <td class="num<?= $r['jumlah_rusak_berat'] > 0 ? ' text-danger fw-semibold' : '' ?>"><?= angka($r['jumlah_rusak_berat']) ?></td>
                        <td class="num fw-semibold"><?= angka($r['jumlah_total']) ?> <span class="text-muted fw-normal small"><?= e($r['satuan']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-light" href="<?= e(url('inventaris/lihat', ['id' => $r['id']])) ?>" aria-label="Lihat <?= e($r['nama']) ?>"><i class="bi bi-eye"></i></a>
                            <?php if ($kelola): ?>
                                <a class="btn btn-sm btn-light" href="<?= e(url('inventaris/form', ['id' => $r['id']])) ?>" aria-label="Ubah <?= e($r['nama']) ?>"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <div class="card-footer bg-white"><?= pager($pg) ?></div>
</form>
