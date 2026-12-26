<?php
/** @var ?array $hasil @var ?string $galat @var string $mode @var ?array $berkas @var string $token @var array $jurusan */
$label = [
    'baru'     => ['Baru', 'success'],
    'perbarui' => ['Diperbarui', 'info'],
    'lewati'   => ['Dilewati', 'secondary'],
    'galat'    => ['Perlu diperbaiki', 'danger'],
];
$hitung = array_fill_keys(array_keys($label), 0);
foreach ($hasil ?? [] as $r) {
    $hitung[$r['aksi']]++;
}
$akanDisimpan = $hitung['baru'] + $hitung['perbarui'];
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('pegawai')) ?>">Guru &amp; Karyawan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Impor</li>
        </ol></nav>
        <h1>Impor Data Guru &amp; Karyawan</h1>
        <p class="subtitle">Masukkan banyak data sekaligus dari template Excel. Data diperiksa dan ditampilkan dulu sebelum disimpan.</p>
    </div>
</div>

<?php if ($galat): ?>
    <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> <?= e($galat) ?></div>
<?php endif; ?>

<?php if ($hasil === null): ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><span class="badge rounded-pill text-bg-primary me-1">1</span> Unduh &amp; isi template</div>
            <div class="card-body">
                <a class="btn btn-success mb-3" href="<?= e(url('pegawai/template')) ?>"><i class="bi bi-file-earmark-excel"></i> Unduh Template Excel</a>
                <ul class="small ps-3 mb-0 vstack gap-1">
                    <li>Satu orang per baris, mulai baris ke-2. Jangan mengubah judul kolom.</li>
                    <li>Wajib diisi: <strong>Nama Lengkap</strong>, <strong>Jenis</strong> (Guru/Karyawan), <strong>Jenis Kelamin</strong> (L/P), dan <strong>Status Kepegawaian</strong>. Kolom lain boleh menyusul.</li>
                    <li>Kolom NIP, NUPTK, NIK, telepon, dan tanggal sudah berformat Teks agar angka panjang tidak berubah. Saat menyalin dari file lain, pakai <em>Tempel Khusus &gt; Nilai</em>.</li>
                    <li>Tanggal ditulis tanggal-bulan-tahun, mis. <code>12-05-1987</code>.</li>
                    <li>Kolom berpilihan (Jenis, Status, Agama, Pendidikan, dll.) memiliki daftar pilihan di Excel.</li>
                    <?php if ($jurusan): ?>
                        <li>Kode jurusan: <?= implode(', ', array_map(static fn($j) => '<code>' . e($j['kode']) . '</code>', $jurusan)) ?>.</li>
                    <?php endif; ?>
                    <li>Petunjuk lengkap ada di lembar <em>Petunjuk</em> pada template.</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <form class="card h-100" method="post" enctype="multipart/form-data" action="<?= e(url('pegawai/impor')) ?>">
            <?= csrf_field() ?>
            <div class="card-header"><span class="badge rounded-pill text-bg-primary me-1">2</span> Unggah berkas</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="berkas">Berkas data <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" id="berkas" name="berkas" required
                           accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" data-max-mb="<?= PegawaiImpor::MAKS_MB ?>" aria-describedby="berkas-help">
                    <div class="form-text" id="berkas-help">Excel <code>.xlsx</code> (disarankan) atau <code>.csv</code>; maksimal <?= PegawaiImpor::MAKS_MB ?> MB dan <?= angka(PegawaiImpor::MAKS_BARIS) ?> baris.</div>
                </div>
                <fieldset>
                    <legend class="form-label fs-6">Bila data sudah ada di aplikasi</legend>
                    <div class="form-text mt-0 mb-2">Dicocokkan berdasarkan NIP, NUPTK, atau NIK; bila ketiganya kosong, berdasarkan nama.</div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="mode" id="mode-lewati" value="lewati"<?= checked($mode === 'lewati') ?>>
                        <label class="form-check-label" for="mode-lewati"><strong>Lewati</strong> — hanya tambahkan data baru</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="mode" id="mode-perbarui" value="perbarui"<?= checked($mode === 'perbarui') ?>>
                        <label class="form-check-label" for="mode-perbarui"><strong>Perbarui</strong> — timpa dengan isian di berkas (kolom yang kosong di berkas tidak mengubah data lama)</label>
                    </div>
                </fieldset>
            </div>
            <div class="card-footer bg-white">
                <button class="btn btn-primary"><i class="bi bi-search"></i> Periksa Data</button>
                <span class="small text-muted ms-2">Belum ada yang disimpan pada langkah ini.</span>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div>
                <div class="small text-muted">Berkas</div>
                <div class="fw-semibold text-break"><i class="bi bi-file-earmark-spreadsheet text-success"></i> <?= e($berkas['nama']) ?></div>
                <div class="small text-muted"><?= angka(count($hasil)) ?> baris data · mode <?= $mode === 'perbarui' ? 'perbarui data yang ada' : 'lewati data yang ada' ?></div>
            </div>
            <div class="d-flex flex-wrap gap-2 ms-lg-auto" role="list" aria-label="Ringkasan pemeriksaan">
                <?php foreach ($label as $k => [$lbl, $warna]): ?>
                    <?php if ($k === 'perbarui' && $mode !== 'perbarui') continue; ?>
                    <div class="ringkas-impor border-<?= $warna ?>" role="listitem">
                        <div class="fs-4 fw-bold text-<?= $warna === 'secondary' ? 'body' : $warna ?>"><?= angka($hitung[$k]) ?></div>
                        <div class="small text-muted"><?= e($lbl) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if (!empty($berkas['abaikan'])): ?>
            <div class="alert alert-info small mt-3 mb-0">Kolom berikut tidak dikenali dan diabaikan: <?= e(implode(', ', $berkas['abaikan'])) ?>.</div>
        <?php endif; ?>
    </div>
    <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-2">
        <form method="post" action="<?= e(url('pegawai/impor/simpan')) ?>" class="m-0">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <button class="btn btn-primary"<?= $akanDisimpan ? '' : ' disabled' ?>><i class="bi bi-check2-circle"></i> Simpan <?= angka($akanDisimpan) ?> Data</button>
        </form>
        <a class="btn btn-outline-secondary" href="<?= e(url('pegawai/impor')) ?>"><i class="bi bi-arrow-repeat"></i> Unggah berkas lain</a>
        <span class="small text-muted">
            <?php if ($hitung['galat']): ?>
                <?= angka($hitung['galat']) ?> baris bermasalah tidak ikut disimpan. Anda bisa menyimpan yang benar dulu, lalu memperbaiki dan mengimpor ulang berkas yang sama.
            <?php elseif (!$akanDisimpan): ?>
                Tidak ada data baru atau perubahan untuk disimpan.
            <?php else: ?>
                Semua baris siap disimpan.
            <?php endif; ?>
        </span>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center flex-wrap gap-2">
        <span>Hasil pemeriksaan per baris</span>
        <?php if ($hitung['galat']): ?>
            <div class="form-check form-switch ms-auto mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="hanya-galat" data-saring-galat="#tabel-impor">
                <label class="form-check-label small" for="hanya-galat">Tampilkan hanya baris bermasalah</label>
            </div>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="tabel-impor">
            <thead><tr><th class="num">Baris</th><th style="min-width: 15rem">Nama</th><th>Jenis / Status</th><th>Hasil</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php foreach ($hasil as $r): [$lbl, $warna] = $label[$r['aksi']]; ?>
                <tr class="<?= $r['aksi'] === 'galat' ? 'baris-galat' : '' ?>">
                    <td class="num text-muted"><?= (int)$r['baris'] ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($r['tampil']['nama'] ?: '(tanpa nama)') ?></div>
                        <div class="small text-muted"><?= e($r['tampil']['nomor']) ?></div>
                    </td>
                    <td class="small"><?= e($r['tampil']['jenis']) ?><div class="text-muted"><?= e($r['tampil']['status']) ?></div></td>
                    <td><span class="badge text-bg-<?= $warna ?>"><?= e($lbl) ?></span></td>
                    <td class="small">
                        <?php if (count($r['pesan']) === 1): ?>
                            <span class="<?= $r['aksi'] === 'galat' ? 'text-danger' : '' ?>"><?= e($r['pesan'][0]) ?></span>
                        <?php elseif ($r['pesan']): ?>
                            <ul class="mb-0 ps-3 <?= $r['aksi'] === 'galat' ? 'text-danger' : '' ?>"><?php foreach ($r['pesan'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
                        <?php else: ?>
                            <span class="text-muted">Siap ditambahkan.</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
