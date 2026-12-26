<?php
/** @var string $jenis @var array $row @var array $errors @var string $kembali */
$d = static fn($v) => ($v === null || $v === '') ? '<span class="text-muted">-</span>' : e($v);
$isPdf = $row['berkas'] && str_ends_with($row['berkas'], '.pdf');
$berkasUrl = $row['berkas'] ? url('sk/berkas', ['jenis' => $jenis, 'id' => $row['id']]) : null;
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('sk/' . $jenis, ['status' => 'menunggu', 'tahun_ajaran' => 'semua'])) ?>"><?= $jenis === 'mengajar' ? 'SK Mengajar' : 'SK Pengangkatan' ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Periksa</li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
        <p class="subtitle"><a href="<?= e(url('pegawai/lihat', ['id' => $row['pegawai_id']])) ?>"><?= e(nama_gelar($row)) ?></a><?= $row['nip'] ? ' · NIP ' . e($row['nip']) : '' ?></p>
    </div>
    <div><?= sk_status_badge($row['status']) ?></div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header">Isian SK</div>
            <div class="card-body">
                <dl class="dl-grid mb-0">
                    <?php if ($jenis === 'mengajar'): ?>
                        <dt>Tahun ajaran</dt><dd><?= e($row['tahun_ajaran']) ?> · Semester <?= e(SEMESTER[$row['semester']] ?? $row['semester']) ?></dd>
                        <dt>Nomor SK</dt><dd class="text-break"><?= e($row['nomor_sk']) ?></dd>
                        <dt>Tanggal SK</dt><dd><?= $row['tanggal_sk'] ? e(tgl($row['tanggal_sk'])) : $d(null) ?></dd>
                        <dt>Mata pelajaran</dt><dd><?= e($row['mapel']) ?></dd>
                        <dt>Kelas</dt><dd><?= $d($row['kelas']) ?></dd>
                        <dt>Jam/minggu</dt><dd><?= (int)$row['jjm'] ?></dd>
                        <dt>Tugas tambahan</dt><dd><?= $d($row['tugas_tambahan']) ?></dd>
                    <?php else: ?>
                        <dt>Jenis SK</dt><dd><?= e(JENIS_SK_PENGANGKATAN[$row['jenis_sk']] ?? $row['jenis_sk']) ?></dd>
                        <dt>Nomor SK</dt><dd class="text-break"><?= e($row['nomor_sk']) ?></dd>
                        <dt>Tanggal SK</dt><dd><?= $row['tanggal_sk'] ? e(tgl($row['tanggal_sk'])) : $d(null) ?></dd>
                        <dt>TMT</dt><dd><?= $row['tmt'] ? e(tgl($row['tmt'])) : $d(null) ?></dd>
                        <dt>Pejabat penetap</dt><dd><?= $d($row['pejabat']) ?></dd>
                        <dt>Pangkat / gol.</dt><dd><?= $d($row['pangkat_golongan']) ?></dd>
                        <dt>Jabatan</dt><dd><?= $d($row['jabatan']) ?></dd>
                    <?php endif; ?>
                    <dt>Keterangan</dt><dd><?= $row['keterangan'] ? nl2br(e($row['keterangan'])) : $d(null) ?></dd>
                    <dt>Dikirim oleh</dt><dd><?= $d($row['penginput']) ?><div class="small text-muted"><?= e(tgl($row['updated_at'] ?: $row['created_at'], true)) ?></div></dd>
                    <?php if ($row['diverifikasi_at']): ?>
                        <dt>Pemeriksaan terakhir</dt><dd><?= $d($row['pemeriksa']) ?><div class="small text-muted"><?= e(tgl($row['diverifikasi_at'], true)) ?></div></dd>
                    <?php endif; ?>
                    <?php if ($row['catatan_verifikasi']): ?>
                        <dt>Catatan</dt><dd><?= nl2br(e($row['catatan_verifikasi'])) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <form method="post" class="card">
            <?= csrf_field() ?>
            <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
            <div class="card-header">Hasil Pemeriksaan</div>
            <div class="card-body">
                <p class="small text-muted">Cocokkan isian di atas dengan scan SK. Bila ada yang keliru, kembalikan dengan catatan agar pengirim memperbaikinya;
                    Anda juga dapat langsung membetulkannya melalui <a href="<?= e(url('sk/' . $jenis . '/form', ['id' => $row['id'], 'kembali' => 'pegawai'])) ?>">formulir ubah</a>.</p>
                <label class="form-label" for="catatan">Catatan untuk pengirim</label>
                <textarea class="form-control<?= isset($errors['catatan']) ? ' is-invalid' : '' ?>" id="catatan" name="catatan" rows="3" placeholder="Wajib bila dikembalikan, mis. nomor SK tidak sesuai scan."><?= e((string)input('catatan')) ?></textarea>
                <?= isset($errors['catatan']) ? '<div class="invalid-feedback d-block">' . e($errors['catatan']) . '</div>' : '' ?>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap gap-2">
                <button class="btn btn-success" name="aksi" value="setujui"><i class="bi bi-check2-circle"></i> Verifikasi (Sesuai)</button>
                <button class="btn btn-outline-danger" name="aksi" value="perbaikan"><i class="bi bi-arrow-return-left"></i> Kembalikan untuk Diperbaiki</button>
            </div>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center">
                <span>Scan SK</span>
                <?php if ($berkasUrl): ?><a class="btn btn-sm btn-outline-primary ms-auto" target="_blank" href="<?= e($berkasUrl) ?>"><i class="bi bi-box-arrow-up-right"></i> Buka di tab baru</a><?php endif; ?>
            </div>
            <?php if (!$berkasUrl): ?>
                <div class="card-body text-muted">Belum ada berkas scan.</div>
            <?php elseif ($isPdf): ?>
                <object class="pratinjau-sk" data="<?= e($berkasUrl) ?>" type="application/pdf" aria-label="Scan SK">
                    <div class="card-body text-muted">Browser ini tidak dapat menampilkan PDF di halaman.
                        <a href="<?= e($berkasUrl) ?>" target="_blank">Buka scan SK di tab baru</a>.</div>
                </object>
            <?php else: ?>
                <div class="card-body text-center"><img class="img-fluid border" src="<?= e($berkasUrl) ?>" alt="Scan SK"></div>
            <?php endif; ?>
        </div>
    </div>
</div>
