<?php
/** @var array $pg @var array $f @var int $jjm @var array $tahunAjaran @var bool $kelola */
$saringan = array_diff_key($_GET, ['r' => 1, 'page' => 1, 'export' => 1]);
if (!array_key_exists('tahun_ajaran', $saringan)) {
    $saringan['tahun_ajaran'] = $f['tahun_ajaran'];
}
?>
<div class="page-header">
    <div>
        <h1>Arsip SK Mengajar</h1>
        <p class="subtitle">SK pembagian tugas mengajar guru per tahun ajaran dan semester, beserta jam mengajar per minggu.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= e(url('sk/mengajar', $saringan + ['export' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i> Ekspor CSV</a>
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('sk/mengajar', $saringan + ['cetak' => '1'])) ?>"><i class="bi bi-printer"></i> Cetak Rekap</a>
        <?php if ($kelola): ?><a class="btn btn-primary" href="<?= e(url('sk/mengajar/form')) ?>"><i class="bi bi-plus-lg"></i> Tambah SK</a><?php endif; ?>
    </div>
</div>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="r" value="sk/mengajar">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small" for="q">Cari</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nama guru, NIP, nomor SK, mapel, kelas">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="tahun_ajaran">Tahun ajaran</label>
            <select class="form-select" id="tahun_ajaran" name="tahun_ajaran">
                <option value="semua"<?= selected($f['tahun_ajaran'], 'semua') ?>>Semua</option>
                <?php foreach ($tahunAjaran as $t): ?><option<?= selected($f['tahun_ajaran'], $t) ?>><?= e($t) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="semester">Semester</label>
            <select class="form-select" id="semester" name="semester">
                <option value="">Semua</option>
                <?php foreach (SEMESTER as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['semester'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua</option>
                <?php foreach (STATUS_SK as $k => [$lbl]): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($lbl) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-link text-nowrap" href="<?= e(url('sk/mengajar')) ?>">Atur ulang</a>
        </div>
    </div>
</form>

<?php $nMenunggu = $kelola ? SkController::jumlahMenunggu()['mengajar'] : 0; ?>
<?php if ($nMenunggu && $f['status'] !== 'menunggu'): ?>
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="status">
        <i class="bi bi-hourglass-split"></i>
        <span><?= angka($nMenunggu) ?> SK kiriman guru/karyawan menunggu verifikasi.</span>
        <a class="alert-link" href="<?= e(url('sk/mengajar', ['status' => 'menunggu', 'tahun_ajaran' => 'semua'])) ?>">Tampilkan</a>
    </div>
<?php endif; ?>

<?php if ($pg['rows']): ?>
    <div class="small mb-2">Jumlah jam mengajar per minggu (hasil filter): <strong><?= angka($jjm) ?> jam</strong></div>
<?php endif; ?>

<div class="card">
    <?php if (!$pg['rows']): ?>
        <div class="empty-state">
            <i class="bi bi-journal-bookmark"></i>
            Belum ada SK mengajar<?= preg_match('~^\d{4}/\d{4}$~', $f['tahun_ajaran']) ? ' untuk tahun ajaran ' . e($f['tahun_ajaran']) : '' ?><?= isset(SEMESTER[$f['semester']]) ? ' semester ' . e(SEMESTER[$f['semester']]) : '' ?>.
            <?php if ($f['tahun_ajaran'] !== 'semua' || $f['q'] !== '' || $f['semester'] !== ''): ?><a href="<?= e(url('sk/mengajar', ['tahun_ajaran' => 'semua'])) ?>">Tampilkan semua tahun ajaran</a><?php endif; ?>
            <?php if ($kelola): ?><div class="mt-2"><a class="btn btn-primary btn-sm" href="<?= e(url('sk/mengajar/form')) ?>">Tambah SK mengajar</a></div><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nama guru</th><th>Tahun ajaran</th><th>Mata pelajaran / kelas</th><th class="num">Jam/minggu</th><th>Nomor SK</th><th>Berkas</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pg['rows'] as $s): ?>
                    <tr>
                        <td>
                            <a class="fw-semibold text-decoration-none" href="<?= e(url('pegawai/lihat', ['id' => $s['pegawai_id']])) ?>#sk-mengajar"><?= e(nama_gelar($s)) ?></a>
                            <div class="small text-muted"><?= $s['nip'] ? 'NIP ' . e($s['nip']) : ($s['nuptk'] ? 'NUPTK ' . e($s['nuptk']) : '') ?></div>
                        </td>
                        <td class="text-nowrap"><?= e($s['tahun_ajaran']) ?><div class="small text-muted">Semester <?= e(SEMESTER[$s['semester']] ?? $s['semester']) ?></div></td>
                        <td><?= e($s['mapel']) ?><div class="small text-muted"><?= e($s['kelas'] ?? '') ?><?= $s['tugas_tambahan'] ? ($s['kelas'] ? ' · ' : '') . e($s['tugas_tambahan']) : '' ?></div></td>
                        <td class="num"><?= (int)$s['jjm'] ?></td>
                        <td class="text-break"><?= e($s['nomor_sk']) ?><?= $s['tanggal_sk'] ? '<div class="small text-muted">' . e(tgl($s['tanggal_sk'])) . '</div>' : '' ?><?= $s['status'] !== 'terverifikasi' ? '<div>' . sk_status_badge($s['status']) . '</div>' : '' ?></td>
                        <td>
                            <?php if ($s['berkas']): ?>
                                <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= e(url('sk/berkas', ['jenis' => 'mengajar', 'id' => $s['id']])) ?>"><i class="bi bi-paperclip"></i> Lihat</a>
                            <?php else: ?>
                                <span class="badge text-bg-light border text-muted">Belum ada</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($kelola && $s['status'] !== 'terverifikasi'): ?>
                                <a class="btn btn-sm btn-warning" href="<?= e(url('sk/periksa', ['jenis' => 'mengajar', 'id' => $s['id']])) ?>"><i class="bi bi-clipboard-check"></i> Periksa</a>
                            <?php endif; ?>
                            <?php if ($kelola): ?>
                                <a class="btn btn-sm btn-light" href="<?= e(url('sk/mengajar/form', ['id' => $s['id']])) ?>" aria-label="Ubah SK <?= e($s['nomor_sk']) ?>"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="<?= e(url('sk/hapus')) ?>" class="d-inline" data-confirm="Hapus SK mengajar <?= e(nama_gelar($s)) ?> (<?= e($s['tahun_ajaran']) ?>) beserta berkasnya?">
                                    <?= csrf_field() ?><input type="hidden" name="jenis" value="mengajar"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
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
