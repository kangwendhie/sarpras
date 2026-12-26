<?php
/** @var ?array $row @var array $data @var array $errors @var array $pegawai @var string $kembaliKe */
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$v = static fn($k) => e($data[$k] ?? '');
$mandiri = !empty($mandiri);
$batal = $mandiri ? url('data-saya') : ($kembaliKe === 'pegawai' && !empty($data['pegawai_id']) ? url('pegawai/lihat', ['id' => $data['pegawai_id']]) : url('sk/pengangkatan'));
$jenisSk = 'pengangkatan';
$labelPegawai = 'Guru / karyawan';
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e($mandiri ? url('data-saya') : url('sk/pengangkatan')) ?>"><?= $mandiri ? 'Data Pribadi Saya' : 'SK Pengangkatan' ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $row ? 'Ubah' : 'Tambah' ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
        <p class="subtitle">SK CPNS/PNS, PPPK, pengangkatan yayasan, honorer, kenaikan pangkat, mutasi, pembagian tugas, dan lainnya.</p>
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
            <div class="col-md-6">
                <label class="form-label" for="jenis_sk">Jenis SK <span class="text-danger">*</span></label>
                <select class="form-select<?= $inv('jenis_sk') ?>" id="jenis_sk" name="jenis_sk" required>
                    <option value="">— Pilih —</option>
                    <?php foreach (JENIS_SK_PENGANGKATAN as $k => $lbl): ?><option value="<?= e($k) ?>"<?= selected($data['jenis_sk'] ?? '', $k) ?>><?= e($lbl) ?></option><?php endforeach; ?>
                </select>
                <?= $err('jenis_sk') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="nomor_sk">Nomor SK <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nomor_sk') ?>" id="nomor_sk" name="nomor_sk" value="<?= $v('nomor_sk') ?>" required placeholder="800/123/Disdik/2024">
                <?= $err('nomor_sk') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tanggal_sk">Tanggal SK <span class="text-danger">*</span></label>
                <input type="date" class="form-control<?= $inv('tanggal_sk') ?>" id="tanggal_sk" name="tanggal_sk" value="<?= $v('tanggal_sk') ?>" required>
                <?= $err('tanggal_sk') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="tmt">TMT (terhitung mulai tanggal)</label>
                <input type="date" class="form-control<?= $inv('tmt') ?>" id="tmt" name="tmt" value="<?= $v('tmt') ?>">
                <?= $err('tmt') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="pejabat">Pejabat penetap</label>
                <input class="form-control" id="pejabat" name="pejabat" value="<?= $v('pejabat') ?>" placeholder="Kepala Dinas Pendidikan Provinsi">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="pangkat_golongan">Pangkat / gol.</label>
                <input class="form-control" id="pangkat_golongan" name="pangkat_golongan" value="<?= $v('pangkat_golongan') ?>" placeholder="III-a">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="jabatan">Jabatan</label>
                <input class="form-control" id="jabatan" name="jabatan" value="<?= $v('jabatan') ?>" placeholder="Guru Ahli Pertama">
            </div>
            <div class="col-12">
                <label class="form-label" for="keterangan">Keterangan</label>
                <textarea class="form-control" id="keterangan" name="keterangan" rows="2"><?= $v('keterangan') ?></textarea>
            </div>
            <?php require __DIR__ . '/_berkas_field.php'; ?>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-<?= $mandiri ? 'send' : 'save' ?>"></i> <?= $mandiri ? 'Simpan &amp; Kirim untuk Verifikasi' : 'Simpan' ?></button>
        <a class="btn btn-outline-secondary" href="<?= e($batal) ?>">Batal</a>
    </div>
</form>
