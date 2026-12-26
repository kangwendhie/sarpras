<?php
/** @var ?array $row @var array $data @var array $errors @var array $pegawai @var array $tahunAjaran @var string $kembaliKe */
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$v = static fn($k) => e($data[$k] ?? '');
$mandiri = !empty($mandiri);
$batal = $mandiri ? url('data-saya') : ($kembaliKe === 'pegawai' && !empty($data['pegawai_id']) ? url('pegawai/lihat', ['id' => $data['pegawai_id']]) : url('sk/mengajar'));
$jenisSk = 'mengajar';
$labelPegawai = 'Guru';
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e($mandiri ? url('data-saya') : url('sk/mengajar')) ?>"><?= $mandiri ? 'Data Pribadi Saya' : 'SK Mengajar' ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $row ? 'Ubah' : 'Tambah' ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
        <p class="subtitle">SK pembagian tugas mengajar satu guru untuk satu semester.</p>
    </div>
</div>

<?php if ($mandiri): ?>
    <?php if (($row['status'] ?? '') === 'perbaikan' && !empty($row['catatan_verifikasi'])): ?>
        <div class="alert alert-danger d-flex gap-2" style="max-width: 860px">
            <i class="bi bi-arrow-return-left"></i>
            <div><strong>Catatan perbaikan dari Kepala TU:</strong> <?= nl2br(e($row['catatan_verifikasi'])) ?></div>
        </div>
    <?php endif; ?>
    <div class="alert alert-info d-flex gap-2" style="max-width: 860px">
        <i class="bi bi-info-circle-fill"></i>
        <div>SK yang Anda simpan akan <strong>diverifikasi Kepala TU</strong> dengan mencocokkan scan SK. Wajib mengunggah scan SK.
            Selama belum diverifikasi, SK masih dapat Anda ubah atau hapus.</div>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">Periksa kembali isian yang ditandai.<?= isset($errors['berkas']) ? '' : ' Bila tadi memilih berkas, pilih lagi berkasnya.' ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card" style="max-width: 860px" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="kembali" value="<?= e($kembaliKe) ?>">
    <div class="card-body">
        <div class="row g-3">
            <?php require __DIR__ . '/_pilih_pegawai.php'; ?>
            <div class="col-md-4">
                <label class="form-label" for="tahun_ajaran">Tahun ajaran <span class="text-danger">*</span></label>
                <select class="form-select<?= $inv('tahun_ajaran') ?>" id="tahun_ajaran" name="tahun_ajaran" required>
                    <?php foreach ($tahunAjaran as $t): ?><option<?= selected($data['tahun_ajaran'] ?? '', $t) ?>><?= e($t) ?></option><?php endforeach; ?>
                </select>
                <?= $err('tahun_ajaran') ?>
            </div>
            <div class="col-md-4">
                <span class="form-label d-block">Semester <span class="text-danger">*</span></span>
                <?php foreach (SEMESTER as $k => $lbl): ?>
                    <div class="form-check form-check-inline mt-1">
                        <input class="form-check-input" type="radio" name="semester" id="sem-<?= e($k) ?>" value="<?= e($k) ?>"<?= checked(($data['semester'] ?? '') === $k) ?>>
                        <label class="form-check-label" for="sem-<?= e($k) ?>"><?= e($lbl) ?></label>
                    </div>
                <?php endforeach; ?>
                <?= $err('semester') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="jjm">Jam mengajar per minggu <span class="text-danger">*</span></label>
                <input type="number" class="form-control<?= $inv('jjm') ?>" id="jjm" name="jjm" value="<?= $v('jjm') ?: '0' ?>" min="0" max="60" required>
                <?= $err('jjm') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="nomor_sk">Nomor SK <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nomor_sk') ?>" id="nomor_sk" name="nomor_sk" value="<?= $v('nomor_sk') ?>" required placeholder="421.5/045/SMK/VII/2026">
                <?= $err('nomor_sk') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tanggal_sk">Tanggal SK</label>
                <input type="date" class="form-control<?= $inv('tanggal_sk') ?>" id="tanggal_sk" name="tanggal_sk" value="<?= $v('tanggal_sk') ?>">
                <?= $err('tanggal_sk') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="mapel">Mata pelajaran <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('mapel') ?>" id="mapel" name="mapel" value="<?= $v('mapel') ?>" required placeholder="Matematika; Informatika">
                <?= $err('mapel') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="kelas">Kelas yang diampu</label>
                <input class="form-control" id="kelas" name="kelas" value="<?= $v('kelas') ?>" placeholder="X TKJ 1, X TKJ 2, XI TKR 1">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tugas_tambahan">Tugas tambahan</label>
                <input class="form-control" id="tugas_tambahan" name="tugas_tambahan" value="<?= $v('tugas_tambahan') ?>" placeholder="Wali kelas X TKJ 1, Kepala Lab">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="keterangan">Keterangan</label>
                <input class="form-control" id="keterangan" name="keterangan" value="<?= $v('keterangan') ?>">
            </div>
            <?php require __DIR__ . '/_berkas_field.php'; ?>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-<?= $mandiri ? 'send' : 'save' ?>"></i> <?= $mandiri ? 'Simpan &amp; Kirim untuk Verifikasi' : 'Simpan' ?></button>
        <a class="btn btn-outline-secondary" href="<?= e($batal) ?>">Batal</a>
    </div>
</form>
