<?php
/** @var array $p @var array $skp @var array $skm @var bool $kelola @var ?array $akun @var array $riwayat @var bool $mandiri */
$mandiri = !empty($mandiri);
$d = static fn($v) => ($v === null || $v === '') ? '<span class="text-muted">-</span>' : e($v);
$berkasLink = static function (string $jenis, array $s): string {
    if (!$s['berkas']) {
        return '<span class="badge text-bg-light border text-muted">Belum ada berkas</span>';
    }
    return '<a class="btn btn-sm btn-outline-primary" target="_blank" href="' . e(url('sk/berkas', ['jenis' => $jenis, 'id' => $s['id']])) . '">'
        . '<i class="bi bi-file-earmark-' . (str_ends_with($s['berkas'], '.pdf') ? 'pdf' : 'image') . '"></i> Lihat</a>';
};
$hapusForm = static function (string $jenis, array $s): string {
    return '<form method="post" action="' . e(url('sk/hapus')) . '" class="d-inline" data-confirm="Hapus ' . ($jenis === 'mengajar' ? 'SK mengajar' : 'SK pengangkatan')
        . ' nomor ' . e($s['nomor_sk']) . ' beserta berkasnya?">' . csrf_field()
        . '<input type="hidden" name="jenis" value="' . $jenis . '"><input type="hidden" name="id" value="' . (int)$s['id'] . '">'
        . '<input type="hidden" name="kembali" value="pegawai">'
        . '<button class="btn btn-sm btn-light text-danger" aria-label="Hapus SK ' . e($s['nomor_sk']) . '"><i class="bi bi-trash"></i></button></form>';
};
// Kolom aksi SK: Kepala TU (periksa/ubah/hapus) atau pemilik SK yang belum diverifikasi (ubah/hapus).
$aksiSk = static function (string $jenis, array $s) use ($kelola, $mandiri, $hapusForm): string {
    $h = '';
    if ($kelola && $s['status'] !== 'terverifikasi') {
        $h .= '<a class="btn btn-sm btn-warning" href="' . e(url('sk/periksa', ['jenis' => $jenis, 'id' => $s['id'], 'kembali' => 'pegawai'])) . '"><i class="bi bi-clipboard-check"></i> Periksa</a> ';
    }
    if ($kelola || ($mandiri && $s['status'] !== 'terverifikasi')) {
        $h .= '<a class="btn btn-sm btn-light" href="' . e(url('sk/' . $jenis . '/form', ['id' => $s['id'], 'kembali' => 'pegawai'])) . '" aria-label="Ubah SK ' . e($s['nomor_sk']) . '"><i class="bi bi-pencil"></i></a> '
            . $hapusForm($jenis, $s);
    }
    return $h;
};
$statusSk = static function (array $s) use ($mandiri): string {
    $h = '';
    if ($mandiri || $s['status'] !== 'terverifikasi') {
        $h .= '<div>' . sk_status_badge($s['status']) . '</div>';
    }
    if ($s['status'] === 'perbaikan' && $s['catatan_verifikasi']) {
        $h .= '<div class="small text-danger"><i class="bi bi-arrow-return-left"></i> ' . e($s['catatan_verifikasi']) . '</div>';
    }
    return $h;
};
$adaAksi = $kelola || $mandiri;
$umur = $p['tanggal_lahir'] ? (new DateTime($p['tanggal_lahir']))->diff(new DateTime())->y : null;
$masaKerja = $p['tmt_kerja'] ? (new DateTime($p['tmt_kerja']))->diff(new DateTime()) : null;
?>
<div class="page-header">
    <div>
        <?php if ($mandiri): ?>
        <h1>Data Pribadi Saya</h1>
        <p class="subtitle mb-0 fw-semibold"><?= e(nama_gelar($p)) ?></p>
        <?php else: ?>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('pegawai')) ?>">Guru &amp; Karyawan</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($p['nama']) ?></li>
        </ol></nav>
        <h1><?= e(nama_gelar($p)) ?></h1>
        <?php endif; ?>
        <p class="subtitle">
            <?= e(JENIS_PEGAWAI[$p['jenis']] ?? $p['jenis']) ?> · <?= e(STATUS_PEGAWAI[$p['status_kepegawaian']] ?? '') ?>
            <?php if (!$p['aktif']): ?><span class="badge text-bg-secondary ms-1">Tidak aktif</span><?php endif; ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('pegawai/biodata', ['id' => $p['id']])) ?>"><i class="bi bi-printer"></i> Cetak Biodata</a>
        <?php if ($mandiri): ?>
            <a class="btn btn-primary" href="<?= e(url('data-saya/ubah')) ?>"><i class="bi bi-pencil-square"></i> Perbarui Data Saya</a>
        <?php endif; ?>
        <?php if ($kelola): ?>
            <a class="btn btn-primary" href="<?= e(url('pegawai/form', ['id' => $p['id']])) ?>"><i class="bi bi-pencil"></i> Ubah</a>
            <form method="post" action="<?= e(url('pegawai/hapus')) ?>" data-confirm="Hapus data <?= e(nama_gelar($p)) ?> beserta seluruh arsip SK dan berkasnya? Data yang dihapus tidak dapat dikembalikan. Untuk pegawai yang pindah/pensiun, cukup tandai tidak aktif.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($mandiri): ?>
    <?php if (!empty($kosong)): ?>
        <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center" role="status">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span>Data Anda belum lengkap: <?= e(implode(', ', $kosong)) ?>.</span>
            <a class="alert-link" href="<?= e(url('data-saya/ubah')) ?>">Lengkapi sekarang</a>
        </div>
    <?php endif; ?>
    <p class="text-muted small">Anda dapat memperbarui seluruh data pribadi melalui tombol <em>Perbarui Data Saya</em>; setiap perubahan tercatat dan dapat dilihat Kepala TU.
        SK yang Anda tambahkan sendiri akan diverifikasi Kepala TU terlebih dahulu.</p>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <?php if ($p['foto']): ?>
                    <img class="foto-pegawai mb-3" src="<?= e(url('pegawai/foto', ['id' => $p['id']])) ?>" alt="Foto <?= e($p['nama']) ?>">
                <?php else: ?>
                    <div class="foto-pegawai foto-kosong mb-3 mx-auto" aria-hidden="true"><i class="bi bi-person"></i></div>
                <?php endif; ?>
                <div class="fw-semibold"><?= e(nama_gelar($p)) ?></div>
                <div class="small text-muted mb-3"><?= $p['nip'] ? 'NIP ' . e($p['nip']) : 'NIP -' ?></div>
                <dl class="dl-grid text-start small mb-0">
                    <dt>Jabatan</dt><dd><?= $d($p['jabatan']) ?></dd>
                    <?php if ($p['jenis'] === 'guru'): ?><dt>Mapel</dt><dd><?= $d($p['mapel']) ?></dd><?php endif; ?>
                    <dt>Jurusan</dt><dd><?= $d($p['jurusan_nama']) ?></dd>
                    <dt>TMT</dt><dd><?= $p['tmt_kerja'] ? e(tgl($p['tmt_kerja'])) . '<div class="text-muted">masa kerja ' . $masaKerja->y . ' th ' . $masaKerja->m . ' bln</div>' : $d(null) ?></dd>
                    <dt>Telepon</dt><dd><?= $d($p['telepon']) ?></dd>
                    <dt>Email</dt><dd class="text-break"><?= $d($p['email']) ?></dd>
                </dl>
                <?php if ($akun !== null): $u = $akun['u']; ?>
                    <div class="akun-pegawai text-start small mt-3 pt-3 border-top">
                        <div class="fw-semibold mb-1"><i class="bi bi-person-lock"></i> Akun aplikasi</div>
                        <?php if ($u && !$akun['tautkan']): ?>
                            <a href="<?= e(url('pengguna/form', ['id' => $u['id']])) ?>"><code><?= e($u['username']) ?></code></a> · <?= e(role_label($u['role'])) ?>
                            <?= !$u['aktif'] ? '<span class="badge text-bg-secondary">Nonaktif</span>' : ($u['wajib_ganti_password'] ? '<span class="badge text-bg-warning">Kata sandi awal</span>' : '') ?>
                        <?php elseif ($u): ?>
                            <div class="text-muted mb-2">Ada akun <code><?= e($u['username']) ?></code> dengan NIP yang sama.</div>
                            <form method="post" action="<?= e(url('pengguna/dari-pegawai')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="pilih[]" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="kembali" value="pegawai">
                                <button class="btn btn-sm btn-outline-primary"><i class="bi bi-link-45deg"></i> Tautkan Akun</button>
                            </form>
                        <?php elseif ($p['aktif']): ?>
                            <div class="text-muted mb-2">Belum punya akun.</div>
                            <form method="post" action="<?= e(url('pengguna/dari-pegawai')) ?>" data-confirm="Buat akun untuk <?= e(nama_gelar($p)) ?> dengan kata sandi awal <?= e(PASSWORD_AWAL) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="pilih[]" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="jenis" value="<?= e($p['jenis']) ?>">
                                <input type="hidden" name="kembali" value="pegawai">
                                <button class="btn btn-sm btn-outline-primary"><i class="bi bi-person-plus"></i> Buat Akun</button>
                            </form>
                        <?php else: ?>
                            <div class="text-muted">Belum punya akun.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">Data Pribadi</div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h2 class="form-section mt-0">Identitas</h2>
                        <dl class="dl-grid mb-0">
                            <dt>NIK</dt><dd><?= $d($p['nik']) ?></dd>
                            <dt>NUPTK</dt><dd><?= $d($p['nuptk']) ?></dd>
                            <dt>Jenis kelamin</dt><dd><?= $p['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki' ?></dd>
                            <dt>Tempat, tgl lahir</dt><dd><?= e(trim(($p['tempat_lahir'] ?? '') . ($p['tanggal_lahir'] ? ', ' . tgl($p['tanggal_lahir']) : ''), ', ') ?: '-') ?><?= $umur !== null ? ' <span class="text-muted text-nowrap">(' . $umur . ' th)</span>' : '' ?></dd>
                            <dt>Agama</dt><dd><?= $d($p['agama']) ?></dd>
                            <dt>Status kawin</dt><dd><?= $d($p['status_kawin']) ?></dd>
                            <dt>Alamat</dt><dd><?= $p['alamat'] ? nl2br(e($p['alamat'])) : $d(null) ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h2 class="form-section mt-0">Kepegawaian &amp; Pendidikan</h2>
                        <dl class="dl-grid mb-0">
                            <dt>Status</dt><dd><?= e(STATUS_PEGAWAI[$p['status_kepegawaian']] ?? '-') ?></dd>
                            <dt>Pangkat / gol.</dt><dd><?= $d($p['pangkat_golongan']) ?></dd>
                            <dt>Pendidikan</dt><dd><?= $d(trim(($p['pendidikan'] ?? '') . ' ' . ($p['prodi'] ?? ''))) ?></dd>
                            <dt>Perguruan tinggi</dt><dd><?= $d($p['perguruan_tinggi']) ?><?= $p['tahun_lulus'] ? ' <span class="text-muted">(' . (int)$p['tahun_lulus'] . ')</span>' : '' ?></dd>
                            <?php if (!$mandiri): ?><dt>Keterangan</dt><dd><?= $p['keterangan'] ? nl2br(e($p['keterangan'])) : $d(null) ?></dd><?php endif; ?>
                            <dt>Diperbarui</dt><dd><?= e(tgl($p['updated_at'], true)) ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4" id="sk-pengangkatan">
    <div class="card-header d-flex align-items-center">
        <span><i class="bi bi-file-earmark-text me-1"></i> Arsip SK Pengangkatan <span class="badge text-bg-light border ms-1"><?= count($skp) ?></span></span>
        <?php if ($kelola): ?>
            <a class="btn btn-sm btn-primary ms-auto" href="<?= e(url('sk/pengangkatan/form', ['pegawai_id' => $p['id'], 'kembali' => 'pegawai'])) ?>"><i class="bi bi-plus-lg"></i> Tambah SK</a>
        <?php elseif ($mandiri): ?>
            <a class="btn btn-sm btn-primary ms-auto" href="<?= e(url('sk/pengangkatan/form')) ?>"><i class="bi bi-plus-lg"></i> Tambah SK Saya</a>
        <?php endif; ?>
    </div>
    <?php if (!$skp): ?>
        <div class="card-body text-muted small">Belum ada SK pengangkatan yang diarsipkan.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Jenis SK</th><th>Nomor SK</th><th>Tanggal SK</th><th>TMT</th><th>Pejabat penetap</th><th>Berkas</th><?php if ($adaAksi): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($skp as $s): ?>
                    <tr>
                        <td><?= e(JENIS_SK_PENGANGKATAN[$s['jenis_sk']] ?? $s['jenis_sk']) ?><?= $s['pangkat_golongan'] ? '<div class="small text-muted">' . e($s['pangkat_golongan']) . '</div>' : '' ?></td>
                        <td class="text-break"><?= e($s['nomor_sk']) ?><?= $statusSk($s) ?></td>
                        <td class="text-nowrap"><?= e(tgl($s['tanggal_sk'])) ?></td>
                        <td class="text-nowrap"><?= e(tgl($s['tmt'])) ?></td>
                        <td><?= $d($s['pejabat']) ?></td>
                        <td><?= $berkasLink('pengangkatan', $s) ?></td>
                        <?php if ($adaAksi): ?><td class="text-end text-nowrap"><?= $aksiSk('pengangkatan', $s) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($p['jenis'] === 'guru' || $skm): ?>
<div class="card" id="sk-mengajar">
    <div class="card-header d-flex align-items-center">
        <span><i class="bi bi-journal-bookmark me-1"></i> Arsip SK Mengajar <span class="badge text-bg-light border ms-1"><?= count($skm) ?></span></span>
        <?php if ($kelola && $p['jenis'] === 'guru'): ?>
            <a class="btn btn-sm btn-primary ms-auto" href="<?= e(url('sk/mengajar/form', ['pegawai_id' => $p['id'], 'kembali' => 'pegawai'])) ?>"><i class="bi bi-plus-lg"></i> Tambah SK</a>
        <?php elseif ($mandiri && $p['jenis'] === 'guru'): ?>
            <a class="btn btn-sm btn-primary ms-auto" href="<?= e(url('sk/mengajar/form')) ?>"><i class="bi bi-plus-lg"></i> Tambah SK Saya</a>
        <?php endif; ?>
    </div>
    <?php if (!$skm): ?>
        <div class="card-body text-muted small">Belum ada SK mengajar (pembagian tugas mengajar) yang diarsipkan.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Tahun ajaran</th><th>Mata pelajaran / kelas</th><th class="num">Jam/minggu</th><th>Tugas tambahan</th><th>Nomor SK</th><th>Berkas</th><?php if ($adaAksi): ?><th></th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($skm as $s): ?>
                    <tr>
                        <td class="text-nowrap"><?= e($s['tahun_ajaran']) ?><div class="small text-muted">Semester <?= e(SEMESTER[$s['semester']] ?? $s['semester']) ?></div></td>
                        <td><?= e($s['mapel']) ?><?= $s['kelas'] ? '<div class="small text-muted">' . e($s['kelas']) . '</div>' : '' ?></td>
                        <td class="num"><?= (int)$s['jjm'] ?></td>
                        <td><?= $d($s['tugas_tambahan']) ?></td>
                        <td class="text-break"><?= e($s['nomor_sk']) ?><?= $s['tanggal_sk'] ? '<div class="small text-muted">' . e(tgl($s['tanggal_sk'])) . '</div>' : '' ?><?= $statusSk($s) ?></td>
                        <td><?= $berkasLink('mengajar', $s) ?></td>
                        <?php if ($adaAksi): ?><td class="text-end text-nowrap"><?= $aksiSk('mengajar', $s) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$mandiri && $riwayat): ?>
<div class="card mt-4" id="riwayat">
    <div class="card-header"><i class="bi bi-clock-history me-1"></i> Riwayat Perubahan Data</div>
    <ul class="list-group list-group-flush">
        <?php foreach ($riwayat as $l): ?>
            <li class="list-group-item">
                <div class="d-flex flex-wrap gap-2 align-items-center small mb-1">
                    <span class="fw-semibold"><?= e(tgl($l['created_at'], true)) ?></span>
                    <span class="text-muted">oleh <?= e($l['user_nama'] ?? 'pengguna terhapus') ?></span>
                    <span class="badge <?= $l['sumber'] === 'mandiri' ? 'text-bg-info' : 'text-bg-light border' ?>"><?= e(PegawaiLog::SUMBER[$l['sumber']] ?? $l['sumber']) ?></span>
                </div>
                <ul class="small mb-0 ps-3">
                    <?php foreach ($l['perubahan'] as $k => [$lama, $baru]): ?>
                        <li><?= e(PegawaiLog::label($k)) ?>:
                            <?php if ($k === 'foto'): ?><?= $baru ? 'foto diganti' : 'foto dihapus' ?>
                            <?php else: ?><span class="text-muted<?= ($lama === null || $lama === '') ? '' : ' text-decoration-line-through' ?>"><?= e(PegawaiLog::nilai($k, $lama)) ?></span> &rarr; <?= e(PegawaiLog::nilai($k, $baru)) ?><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
