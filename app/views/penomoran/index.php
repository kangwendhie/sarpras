<?php
/** @var array $isian @var array $baris @var array $errors @var array $jurusan */
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$contohJurusan = $jurusan[0] ?? 'TKJ';
?>
<div class="page-header">
    <div>
        <h1>Pengaturan Penomoran</h1>
        <p class="subtitle">Atur format kode inventaris dan nomor pengajuan yang dibuat otomatis oleh aplikasi.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">Periksa kembali isian yang ditandai.</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-8">
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <?php foreach (Penomoran::JENIS as $jenis => $d): $c = $isian[$jenis]; ?>
                <div class="card mb-4" data-penomoran>
                    <div class="card-header d-flex flex-wrap align-items-center gap-2">
                        <span><?= e($d['label']) ?></span>
                        <span class="small text-muted ms-auto">Bawaan: <code><?= e($d['format']) ?></code></span>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted"><?= e($d['ket']) ?></p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="<?= $jenis ?>_format">Format</label>
                                <input class="form-control font-monospace<?= $inv("{$jenis}_format") ?>" id="<?= $jenis ?>_format" name="<?= $jenis ?>_format"
                                       value="<?= e($c['format']) ?>" maxlength="80" autocomplete="off" data-format required>
                                <?= $err("{$jenis}_format") ?>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="<?= $jenis ?>_digit">Digit {NO}</label>
                                <input type="number" class="form-control" id="<?= $jenis ?>_digit" name="<?= $jenis ?>_digit" min="1" max="8" value="<?= (int)$c['digit'] ?>" data-digit>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="<?= $jenis ?>_reset">Nomor urut kembali ke 1</label>
                                <select class="form-select" id="<?= $jenis ?>_reset" name="<?= $jenis ?>_reset">
                                    <?php foreach (Penomoran::RESET as $k => $lbl): ?><option value="<?= e($k) ?>"<?= selected($c['reset'], $k) ?>><?= e($lbl) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="small text-muted">Pratinjau nomor berikutnya: <code class="fs-6" data-pratinjau><?= e($baris[$jenis][0]['contoh'] ?? '') ?></code></div>
                            </div>
                        </div>

                        <h2 class="form-section mt-4">Nomor urut berikutnya <?= $c['reset'] === 'tahunan' ? '(tahun ' . date('Y') . ')' : ($c['reset'] === 'bulanan' ? '(' . BULAN[(int)date('n')] . ' ' . date('Y') . ')' : '') ?></h2>
                        <div class="row g-2">
                            <?php foreach ($baris[$jenis] as $b): ?>
                                <div class="col-sm-6 col-lg-4" data-baris data-jurusan="<?= e($b['kode'] ?? ($jenis === 'pengajuan_jurusan' ? $contohJurusan : 'UMUM')) ?>">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><?= $b['kode'] === null ? (count($baris[$jenis]) > 1 ? 'UMUM' : 'No. urut') : e($b['kode']) ?></span>
                                        <input type="number" class="form-control<?= $inv($b['nama']) ?>" name="<?= e($b['nama']) ?>" min="1" value="<?= (int)$b['berikutnya'] ?>" data-no
                                               aria-label="Nomor urut berikutnya <?= e($b['kode'] ?? '') ?>">
                                        <input type="hidden" name="<?= e($b['nama']) ?>_awal" value="<?= (int)$b['berikutnya'] ?>">
                                    </div>
                                    <div class="small text-muted mt-1 text-truncate" title="<?= e($b['contoh']) ?>">Berikutnya: <code data-contoh><?= e($b['contoh']) ?></code></div>
                                    <?= $err($b['nama']) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Pengaturan</button>
        </form>
    </div>
    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header">Penanda yang dapat dipakai</div>
            <div class="card-body">
                <dl class="small mb-0">
                    <?php foreach (Penomoran::PENANDA as $k => $v): ?>
                        <dt><code><?= e($k) ?></code></dt><dd class="text-muted"><?= e($v) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Contoh format</div>
            <div class="card-body small">
                <ul class="mb-3 ps-3">
                    <li><code>{NO}/SARPRAS/{ROMAWI}/{TAHUN}</code> → 001/SARPRAS/VII/2026</li>
                    <li><code>BRG.{JURUSAN}.{TH}.{NO}</code> → BRG.TKJ.26.0001</li>
                    <li><code>027/{NO}/SMK/{TAHUN}</code> → 027/0012/SMK/2026</li>
                </ul>
                <p class="text-muted mb-2">Nomor yang sudah ada tidak berubah; format baru hanya berlaku untuk nomor berikutnya.
                    Nomor yang sudah terpakai selalu dilewati, sehingga tidak akan ada nomor ganda.</p>
                <p class="text-muted mb-0">Bila format memuat <code>{JURUSAN}</code>, tiap jurusan memiliki nomor urut sendiri.
                    Atur <em>nomor urut berikutnya</em> bila sebelumnya sudah memakai penomoran manual, mis. isi 121 bila nomor terakhir 120.</p>
            </div>
        </div>
    </div>
</div>
