<?php
/** @var array $pg @var array $f @var array $tahun @var bool $kelola */
$saringan = array_diff_key($_GET, ['r' => 1, 'page' => 1, 'export' => 1]);
?>
<div class="page-header">
    <div>
        <h1>Arsip SK Pengangkatan</h1>
        <p class="subtitle">SK pengangkatan, kenaikan pangkat, dan mutasi seluruh guru dan karyawan beserta berkas scan-nya.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= e(url('sk/pengangkatan', $saringan + ['export' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i> Ekspor CSV</a>
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('sk/pengangkatan', $saringan + ['cetak' => '1'])) ?>"><i class="bi bi-printer"></i> Cetak Rekap</a>
        <?php if ($kelola): ?><a class="btn btn-primary" href="<?= e(url('sk/pengangkatan/form')) ?>"><i class="bi bi-plus-lg"></i> Tambah SK</a><?php endif; ?>
    </div>
</div>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="r" value="sk/pengangkatan">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small" for="q">Cari</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nama, NIP, nomor SK">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="jenis_sk">Jenis SK</label>
            <select class="form-select" id="jenis_sk" name="jenis_sk">
                <option value="">Semua</option>
                <?php foreach (JENIS_SK_PENGANGKATAN as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['jenis_sk'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="jenis">Pegawai</label>
            <select class="form-select" id="jenis" name="jenis">
                <option value="">Semua</option>
                <option value="guru"<?= selected($f['jenis'], 'guru') ?>>Guru</option>
                <option value="karyawan"<?= selected($f['jenis'], 'karyawan') ?>>Karyawan</option>
            </select>
        </div>
        <div class="col-6 col-md-1">
            <label class="form-label small" for="tahun">Tahun</label>
            <select class="form-select" id="tahun" name="tahun">
                <option value="">Semua</option>
                <?php foreach ($tahun as $t): ?><option<?= selected($f['tahun'], $t) ?>><?= e($t) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua</option>
                <?php foreach (STATUS_SK as $k => [$lbl]): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($lbl) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-link text-nowrap" href="<?= e(url('sk/pengangkatan')) ?>">Atur ulang</a>
        </div>
    </div>
</form>

<?php $nMenunggu = $kelola ? SkController::jumlahMenunggu()['pengangkatan'] : 0; ?>
<?php if ($nMenunggu && $f['status'] !== 'menunggu'): ?>
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="status">
        <i class="bi bi-hourglass-split"></i>
        <span><?= angka($nMenunggu) ?> SK kiriman guru/karyawan menunggu verifikasi.</span>
        <a class="alert-link" href="<?= e(url('sk/pengangkatan', ['status' => 'menunggu'])) ?>">Tampilkan</a>
    </div>
<?php endif; ?>

<div class="card">
    <?php if (!$pg['rows']): ?>
        <div class="empty-state">
            <i class="bi bi-file-earmark-text"></i>
            <?php if (array_filter($f)): ?>
                Tidak ada SK yang cocok dengan filter. <a href="<?= e(url('sk/pengangkatan')) ?>">Atur ulang filter</a>
            <?php else: ?>
                Belum ada SK pengangkatan yang diarsipkan.
                <?php if ($kelola): ?><div class="mt-2"><a class="btn btn-primary btn-sm" href="<?= e(url('sk/pengangkatan/form')) ?>">Tambah SK pertama</a></div><?php endif; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nama</th><th>Jenis SK</th><th>Nomor SK</th><th>Tanggal SK</th><th>TMT</th><th>Berkas</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pg['rows'] as $s): ?>
                    <tr>
                        <td>
                            <a class="fw-semibold text-decoration-none" href="<?= e(url('pegawai/lihat', ['id' => $s['pegawai_id']])) ?>#sk-pengangkatan"><?= e(nama_gelar($s)) ?></a>
                            <div class="small text-muted"><?= $s['nip'] ? 'NIP ' . e($s['nip']) : ($s['jenis_pegawai'] === 'guru' ? 'Guru' : 'Karyawan') ?></div>
                        </td>
                        <td><?= e(JENIS_SK_PENGANGKATAN[$s['jenis_sk']] ?? $s['jenis_sk']) ?></td>
                        <td class="text-break"><?= e($s['nomor_sk']) ?><?= $s['status'] !== 'terverifikasi' ? '<div>' . sk_status_badge($s['status']) . '</div>' : '' ?></td>
                        <td class="text-nowrap"><?= e(tgl($s['tanggal_sk'])) ?></td>
                        <td class="text-nowrap"><?= e(tgl($s['tmt'])) ?></td>
                        <td>
                            <?php if ($s['berkas']): ?>
                                <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= e(url('sk/berkas', ['jenis' => 'pengangkatan', 'id' => $s['id']])) ?>"><i class="bi bi-paperclip"></i> Lihat</a>
                            <?php else: ?>
                                <span class="badge text-bg-light border text-muted">Belum ada</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($kelola && $s['status'] !== 'terverifikasi'): ?>
                                <a class="btn btn-sm btn-warning" href="<?= e(url('sk/periksa', ['jenis' => 'pengangkatan', 'id' => $s['id']])) ?>"><i class="bi bi-clipboard-check"></i> Periksa</a>
                            <?php endif; ?>
                            <?php if ($kelola): ?>
                                <a class="btn btn-sm btn-light" href="<?= e(url('sk/pengangkatan/form', ['id' => $s['id']])) ?>" aria-label="Ubah SK <?= e($s['nomor_sk']) ?>"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="<?= e(url('sk/hapus')) ?>" class="d-inline" data-confirm="Hapus SK nomor <?= e($s['nomor_sk']) ?> beserta berkasnya?">
                                    <?= csrf_field() ?><input type="hidden" name="jenis" value="pengangkatan"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button class="btn btn-sm btn-light text-danger" aria-label="Hapus SK <?= e($s['nomor_sk']) ?>"><i class="bi bi-trash"></i></button>
                                </form>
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
