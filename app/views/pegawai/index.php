<?php
/** @var array $pg @var array $f @var array $ringkas @var bool $kelola @var array $mandiriBaru */
$saringan = array_diff_key($_GET, ['r' => 1, 'page' => 1, 'export' => 1]);
if (!array_key_exists('aktif', $saringan)) {
    $saringan['aktif'] = $f['aktif'];
}
?>
<div class="page-header">
    <div>
        <h1>Data Guru &amp; Karyawan</h1>
        <p class="subtitle">Data pribadi, kepegawaian, dan arsip SK setiap guru dan tenaga kependidikan.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= e(url('pegawai', $saringan + ['export' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i> Ekspor CSV</a>
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('pegawai/cetak', $saringan)) ?>"><i class="bi bi-printer"></i> Cetak Daftar</a>
        <?php if ($kelola): ?>
            <a class="btn btn-outline-primary" href="<?= e(url('pegawai/impor')) ?>"><i class="bi bi-file-earmark-arrow-up"></i> Impor Excel</a>
            <a class="btn btn-primary" href="<?= e(url('pegawai/form')) ?>"><i class="bi bi-person-plus"></i> Tambah</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mandiriBaru): ?>
    <div class="alert alert-info small" role="status">
        <i class="bi bi-person-check me-1"></i>
        <strong>Diperbarui sendiri oleh guru/karyawan (14 hari terakhir):</strong>
        <?php foreach ($mandiriBaru as $i => $m): ?><?= $i ? ', ' : ' ' ?><a class="alert-link" href="<?= e(url('pegawai/lihat', ['id' => $m['id']])) ?>#riwayat"><?= e(nama_gelar($m)) ?></a> <span class="text-muted">(<?= e(tgl($m['waktu'])) ?>)</span><?php endforeach; ?>.
        Periksa perubahannya di bagian <em>Riwayat Perubahan Data</em> pada halaman masing-masing.
    </div>
<?php endif; ?>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="r" value="pegawai">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small" for="q">Cari</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nama, NIP, NUPTK, jabatan, mapel">
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label small" for="jenis">Jenis</label>
            <select class="form-select" id="jenis" name="jenis">
                <option value="">Semua</option>
                <?php foreach (JENIS_PEGAWAI as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['jenis'], $k) ?>><?= e($k === 'guru' ? 'Guru' : 'Karyawan') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label small" for="status">Status kepegawaian</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua</option>
                <?php foreach (STATUS_PEGAWAI as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="aktif">Keadaan</label>
            <select class="form-select" id="aktif" name="aktif">
                <option value="1"<?= selected($f['aktif'], '1') ?>>Aktif</option>
                <option value="0"<?= selected($f['aktif'], '0') ?>>Tidak aktif</option>
                <option value="semua"<?= selected($f['aktif'], 'semua') ?>>Semua</option>
            </select>
        </div>
        <div class="col-6 col-lg-2 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-link text-nowrap" href="<?= e(url('pegawai')) ?>">Atur ulang</a>
        </div>
    </div>
</form>

<div class="d-flex flex-wrap gap-3 small mb-2">
    <span>Total: <strong><?= angka($ringkas['total']) ?></strong></span>
    <span><i class="bi bi-mortarboard"></i> Guru: <strong><?= angka($ringkas['guru']) ?></strong></span>
    <span><i class="bi bi-briefcase"></i> Karyawan: <strong><?= angka($ringkas['karyawan']) ?></strong></span>
</div>

<div class="card">
    <?php if (!$pg['rows']): ?>
        <div class="empty-state">
            <i class="bi bi-person-vcard"></i>
            <?php if ($f['q'] !== '' || $f['jenis'] !== '' || $f['status'] !== '' || $f['aktif'] !== '1'): ?>
                Tidak ada data yang cocok dengan filter. <a href="<?= e(url('pegawai')) ?>">Atur ulang filter</a>
            <?php else: ?>
                Belum ada data guru dan karyawan.
                <?php if ($kelola): ?>
                    <div class="mt-2 d-flex gap-2 justify-content-center flex-wrap">
                        <a class="btn btn-primary btn-sm" href="<?= e(url('pegawai/form')) ?>">Tambah data pertama</a>
                        <a class="btn btn-outline-primary btn-sm" href="<?= e(url('pegawai/impor')) ?>"><i class="bi bi-file-earmark-arrow-up"></i> Impor banyak data dari Excel</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr><th>Nama</th><th>Jenis / Status</th><th>Jabatan / Mata Pelajaran</th><th class="text-center">L/P</th><th>Arsip SK</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($pg['rows'] as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($p['foto']): ?>
                                    <img class="avatar-foto" src="<?= e(url('pegawai/foto', ['id' => $p['id']])) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="avatar-foto avatar-inisial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['nama'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <a class="fw-semibold text-decoration-none" href="<?= e(url('pegawai/lihat', ['id' => $p['id']])) ?>"><?= e(nama_gelar($p)) ?></a>
                                    <?php if (!$p['aktif']): ?><span class="badge text-bg-secondary ms-1">Tidak aktif</span><?php endif; ?>
                                    <div class="small text-muted">
                                        <?= $p['nip'] ? 'NIP ' . e($p['nip']) : ($p['nuptk'] ? 'NUPTK ' . e($p['nuptk']) : 'NIP/NUPTK belum diisi') ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?= $p['jenis'] === 'guru' ? 'Guru' : 'Karyawan' ?>
                            <div class="small text-muted"><?= e(STATUS_PEGAWAI[$p['status_kepegawaian']] ?? $p['status_kepegawaian']) ?></div>
                        </td>
                        <td>
                            <?= e($p['jabatan'] ?: '-') ?>
                            <?php if ($p['mapel'] || $p['jurusan_kode']): ?>
                                <div class="small text-muted"><?= e($p['mapel'] ?? '') ?><?= $p['jurusan_kode'] ? ' <span class="badge text-bg-light border">' . e($p['jurusan_kode']) . '</span>' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= e($p['jenis_kelamin']) ?></td>
                        <td class="small text-nowrap">
                            <span class="badge <?= $p['jml_skp'] ? 'bg-soft-primary' : 'text-bg-light border text-muted' ?>" title="SK pengangkatan"><?= (int)$p['jml_skp'] ?> pengangkatan</span>
                            <?php if ($p['jenis'] === 'guru' || $p['jml_skm']): ?>
                                <span class="badge <?= $p['jml_skm'] ? 'bg-soft-info' : 'text-bg-light border text-muted' ?>" title="SK mengajar"><?= (int)$p['jml_skm'] ?> mengajar</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-light" href="<?= e(url('pegawai/lihat', ['id' => $p['id']])) ?>" aria-label="Lihat <?= e($p['nama']) ?>"><i class="bi bi-eye"></i></a>
                            <a class="btn btn-sm btn-light" target="_blank" href="<?= e(url('pegawai/biodata', ['id' => $p['id']])) ?>" aria-label="Cetak biodata <?= e($p['nama']) ?>"><i class="bi bi-printer"></i></a>
                            <?php if ($kelola): ?>
                                <a class="btn btn-sm btn-light" href="<?= e(url('pegawai/form', ['id' => $p['id']])) ?>" aria-label="Ubah <?= e($p['nama']) ?>"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white"><?= pager($pg) ?></div>
    <?php endif; ?>
</div>
