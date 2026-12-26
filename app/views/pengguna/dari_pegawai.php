<?php
/** @var array $opsi @var array $format @var array $calon @var array $ada @var int $jmlAwal */
$tautkan = array_filter($ada, static fn($a) => $a['tautkan']);
$statusAkun = static function (array $u): string {
    if (!$u['aktif']) {
        return '<span class="badge text-bg-secondary">Nonaktif</span>';
    }
    return !empty($u['wajib_ganti_password'])
        ? '<span class="badge text-bg-warning">Kata sandi awal</span>'
        : '<span class="badge text-bg-success">Aktif</span>';
};
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('pengguna')) ?>">Pengguna</a></li>
            <li class="breadcrumb-item active" aria-current="page">Buat dari Data Guru &amp; Karyawan</li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
        <p class="subtitle">Buat akun sekaligus untuk guru dan karyawan aktif yang belum punya akun.</p>
    </div>
    <?php if ($jmlAwal): ?>
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('pengguna/cetak-akun', ['jenis' => $opsi['jenis']])) ?>">
            <i class="bi bi-printer"></i> Cetak Daftar Akun (<?= angka($jmlAwal) ?>)
        </a>
    <?php endif; ?>
</div>

<div class="alert alert-info d-flex gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <div>
        Semua akun baru memakai kata sandi awal <strong><code class="text-reset"><?= e(PASSWORD_AWAL) ?></code></strong>.
        Saat pertama masuk, pengguna <strong>wajib mengganti kata sandi</strong> sebelum dapat memakai aplikasi.
        Peran <em>Guru</em> dapat membuat pengajuan belanja dan melihat inventaris, sehingga cocok juga untuk karyawan.
        Peran khusus seperti Ketua Jurusan diatur satu per satu di menu Pengguna setelah akun dibuat.
    </div>
</div>

<form class="filter-bar" method="get">
    <input type="hidden" name="r" value="pengguna/dari-pegawai">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small" for="jenis">Tampilkan</label>
            <select class="form-select" id="jenis" name="jenis">
                <?php foreach (['' => 'Semua', 'guru' => 'Guru saja', 'karyawan' => 'Karyawan saja'] as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($opsi['jenis'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small" for="format">Nama pengguna</label>
            <select class="form-select" id="format" name="format">
                <?php foreach ($format as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($opsi['format'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="peran_guru">Peran untuk guru</label>
            <select class="form-select" id="peran_guru" name="peran_guru">
                <?php foreach (ROLES_AKUN_MASSAL as $k): ?><option value="<?= e($k) ?>"<?= selected($opsi['peran_guru'], $k) ?>><?= e(role_label($k)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="peran_karyawan">Peran untuk karyawan</label>
            <select class="form-select" id="peran_karyawan" name="peran_karyawan">
                <?php foreach (ROLES_AKUN_MASSAL as $k): ?><option value="<?= e($k) ?>"<?= selected($opsi['peran_karyawan'], $k) ?>><?= e(role_label($k)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-outline-primary w-100"><i class="bi bi-arrow-repeat"></i> Terapkan</button>
        </div>
    </div>
</form>

<form method="post" action="<?= e(url('pengguna/dari-pegawai')) ?>">
    <?= csrf_field() ?>
    <?php foreach (['format', 'peran_guru', 'peran_karyawan', 'jenis'] as $k): ?>
        <input type="hidden" name="<?= $k ?>" value="<?= e($opsi[$k]) ?>">
    <?php endforeach; ?>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Belum punya akun <span class="badge text-bg-light border"><?= angka(count($calon)) ?></span></span>
        </div>
        <?php if (!$calon && !$ada): ?>
            <div class="empty-state"><i class="bi bi-person-vcard"></i>Belum ada data guru &amp; karyawan aktif.
                <div class="mt-2"><a href="<?= e(url('pegawai')) ?>">Tambah atau impor data di menu Guru &amp; Karyawan</a></div>
            </div>
        <?php elseif (!$calon): ?>
            <div class="empty-state"><i class="bi bi-check2-circle"></i>Semua guru &amp; karyawan aktif<?= $opsi['jenis'] ? ' (' . e(strtolower(JENIS_PEGAWAI[$opsi['jenis']])) . ')' : '' ?> sudah punya akun.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr>
                        <th style="width:2.5rem"><input class="form-check-input" type="checkbox" data-pilih-semua="pilih-calon" checked aria-label="Pilih semua"></th>
                        <th>Nama</th><th>Jenis</th><th>Jurusan</th><th>Nama Pengguna</th><th>Peran</th><th>Catatan</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($calon as $c): $p = $c['p']; $cid = 'pc' . (int)$p['id']; ?>
                        <tr>
                            <td><input class="form-check-input" type="checkbox" name="pilih[]" value="<?= (int)$p['id'] ?>" id="<?= $cid ?>" data-pilih="pilih-calon"<?= $c['mirip'] ? '' : ' checked' ?>></td>
                            <td><label for="<?= $cid ?>" class="fw-semibold"><?= e(nama_gelar($p)) ?></label>
                                <div class="small text-muted"><?= $p['nip'] ? 'NIP ' . e($p['nip']) : ($p['nuptk'] ? 'NUPTK ' . e($p['nuptk']) : '') ?></div></td>
                            <td><?= e(JENIS_PEGAWAI[$p['jenis']] ?? $p['jenis']) ?></td>
                            <td><?= $p['jurusan_kode'] ? '<span class="badge text-bg-light border">' . e($p['jurusan_kode']) . '</span>' : '' ?></td>
                            <td><code><?= e($c['username']) ?></code></td>
                            <td class="text-nowrap"><?= e(role_label($c['role'])) ?></td>
                            <td class="small">
                                <?php if ($c['mirip']): ?>
                                    <span class="text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i>
                                    Mungkin sudah punya akun <code><?= e($c['mirip']['username']) ?></code> (nama sama). Tidak dicentang.</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($calon || $tautkan): ?>
            <div class="card-footer bg-white d-flex flex-wrap gap-2 align-items-center">
                <button class="btn btn-primary" data-confirm="Buat akun untuk guru/karyawan yang dicentang dengan kata sandi awal <?= e(PASSWORD_AWAL) ?>?">
                    <i class="bi bi-person-plus"></i> Buat Akun untuk yang Dicentang
                </button>
                <span class="small text-muted"><span data-hitung-pilih="pilih-calon"></span></span>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($ada): ?>
        <div class="card">
            <div class="card-header">Sudah punya akun <span class="badge text-bg-light border"><?= angka(count($ada)) ?></span></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Nama</th><th>Jenis</th><th>Nama Pengguna</th><th>Peran</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($ada as $a): $p = $a['p']; $u = $a['u']; ?>
                        <tr>
                            <td><div class="fw-semibold"><?= e(nama_gelar($p)) ?></div><div class="small text-muted"><?= $p['nip'] ? 'NIP ' . e($p['nip']) : '' ?></div></td>
                            <td><?= e(JENIS_PEGAWAI[$p['jenis']] ?? $p['jenis']) ?></td>
                            <td><code><?= e($u['username']) ?></code></td>
                            <td class="text-nowrap"><?= e(role_label($u['role'])) ?></td>
                            <td><?= $statusAkun($u) ?></td>
                            <td class="small">
                                <?php if ($a['tautkan']): ?>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="pilih[]" value="<?= (int)$p['id'] ?>" id="pt<?= (int)$p['id'] ?>" checked>
                                        <label class="form-check-label" for="pt<?= (int)$p['id'] ?>">Tautkan ke data ini (NIP sama)</label>
                                    </div>
                                <?php else: ?>
                                    <a href="<?= e(url('pengguna/form', ['id' => $u['id']])) ?>">Ubah akun</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</form>
