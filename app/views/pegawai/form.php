<?php
/** @var ?array $row @var array $data @var array $errors @var array $jurusan @var bool $mandiri */
$mandiri = !empty($mandiri);
// Mode mandiri (guru/karyawan memperbarui datanya sendiri): isian di luar KOLOM_PEGAWAI_MANDIRI dikunci.
// Placeholder contoh ditimpa "-" (atribut pertama yang berlaku) agar isian kosong tidak terlihat seperti data.
$kunci = static fn(string $k): string => $mandiri && !in_array($k, KOLOM_PEGAWAI_MANDIRI, true) ? ' disabled placeholder="-"' : '';
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$v = static fn($k) => e($data[$k] ?? '');
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <?php if ($mandiri): ?>
                <li class="breadcrumb-item"><a href="<?= e(url('data-saya')) ?>">Data Pribadi Saya</a></li>
            <?php else: ?>
                <li class="breadcrumb-item"><a href="<?= e(url('pegawai')) ?>">Guru &amp; Karyawan</a></li>
                <?php if ($row): ?><li class="breadcrumb-item"><a href="<?= e(url('pegawai/lihat', ['id' => $row['id']])) ?>"><?= e($row['nama']) ?></a></li><?php endif; ?>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?= $mandiri ? 'Perbarui' : ($row ? 'Ubah' : 'Tambah') ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
    </div>
</div>

<?php if ($mandiri): ?>
    <div class="alert alert-info d-flex gap-2" style="max-width: 980px">
        <i class="bi bi-info-circle-fill"></i>
        <div>Perbarui seluruh data pribadi Anda: identitas, kepegawaian, pendidikan, kontak, dan pas foto.
            Pastikan nama, NIP, dan NUPTK sesuai dokumen resmi. Setiap perubahan tercatat dan dapat dilihat Kepala Tata Usaha.</div>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">Periksa kembali isian yang ditandai.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card" style="max-width: 980px" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <h2 class="form-section">Identitas</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <span class="form-label d-block">Jenis <span class="text-danger">*</span></span>
                <?php foreach (JENIS_PEGAWAI as $k => $lbl): ?>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="jenis" id="jenis-<?= e($k) ?>" value="<?= e($k) ?>"<?= checked(($data['jenis'] ?? 'guru') === $k) ?><?= $kunci('jenis') ?>>
                        <label class="form-check-label" for="jenis-<?= e($k) ?>"><?= $k === 'guru' ? 'Guru' : 'Karyawan / Tendik' ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!$mandiri): ?>
            <div class="col-md-8">
                <div class="form-check form-switch mt-md-4">
                    <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1"<?= checked((int)($data['aktif'] ?? 1) === 1) ?>>
                    <label class="form-check-label" for="aktif">Masih aktif bertugas</label>
                </div>
            </div>
            <?php endif; ?>
            <div class="col-sm-3 col-md-2">
                <label class="form-label" for="gelar_depan">Gelar depan</label>
                <input class="form-control" id="gelar_depan" name="gelar_depan" value="<?= $v('gelar_depan') ?>" placeholder="Dra.">
            </div>
            <div class="col-sm-9 col-md-6">
                <label class="form-label" for="nama">Nama lengkap (tanpa gelar) <span class="text-danger">*</span></label>
                <input class="form-control<?= $inv('nama') ?>" id="nama"<?= $kunci('nama') ?> name="nama" value="<?= $v('nama') ?>" required autocomplete="off">
                <?= $err('nama') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="gelar_belakang">Gelar belakang</label>
                <input class="form-control" id="gelar_belakang" name="gelar_belakang" value="<?= $v('gelar_belakang') ?>" placeholder="S.Pd., M.Pd.">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="nip">NIP</label>
                <input class="form-control<?= $inv('nip') ?>" id="nip"<?= $kunci('nip') ?> name="nip" value="<?= $v('nip') ?>" inputmode="numeric" maxlength="21" placeholder="18 digit">
                <?= $err('nip') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="nuptk">NUPTK</label>
                <input class="form-control<?= $inv('nuptk') ?>" id="nuptk"<?= $kunci('nuptk') ?> name="nuptk" value="<?= $v('nuptk') ?>" inputmode="numeric" maxlength="19" placeholder="16 digit">
                <?= $err('nuptk') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="nik">NIK</label>
                <input class="form-control<?= $inv('nik') ?>" id="nik" name="nik" value="<?= $v('nik') ?>" inputmode="numeric" maxlength="19" placeholder="16 digit sesuai KTP">
                <?= $err('nik') ?>
            </div>
            <div class="col-md-4">
                <span class="form-label d-block">Jenis kelamin</span>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk-l" value="L"<?= checked(($data['jenis_kelamin'] ?? 'L') === 'L') ?>>
                    <label class="form-check-label" for="jk-l">Laki-laki</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk-p" value="P"<?= checked(($data['jenis_kelamin'] ?? '') === 'P') ?>>
                    <label class="form-check-label" for="jk-p">Perempuan</label>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tempat_lahir">Tempat lahir</label>
                <input class="form-control" id="tempat_lahir" name="tempat_lahir" value="<?= $v('tempat_lahir') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tanggal_lahir">Tanggal lahir</label>
                <input type="date" class="form-control<?= $inv('tanggal_lahir') ?>" id="tanggal_lahir" name="tanggal_lahir" value="<?= $v('tanggal_lahir') ?>" max="<?= date('Y-m-d') ?>">
                <?= $err('tanggal_lahir') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="agama">Agama</label>
                <select class="form-select" id="agama" name="agama">
                    <option value="">— Pilih —</option>
                    <?php foreach (AGAMA as $a): ?><option<?= selected($data['agama'] ?? '', $a) ?>><?= e($a) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="status_kawin">Status perkawinan</label>
                <select class="form-select" id="status_kawin" name="status_kawin">
                    <option value="">— Pilih —</option>
                    <?php foreach (STATUS_KAWIN as $a): ?><option<?= selected($data['status_kawin'] ?? '', $a) ?>><?= e($a) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>

        <h2 class="form-section">Kepegawaian</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="status_kepegawaian">Status kepegawaian <span class="text-danger">*</span></label>
                <select class="form-select" id="status_kepegawaian"<?= $kunci('status_kepegawaian') ?> name="status_kepegawaian">
                    <?php foreach (STATUS_PEGAWAI as $k => $lbl): ?><option value="<?= e($k) ?>"<?= selected($data['status_kepegawaian'] ?? 'honorer', $k) ?>><?= e($lbl) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pangkat_golongan">Pangkat / golongan</label>
                <input class="form-control" id="pangkat_golongan"<?= $kunci('pangkat_golongan') ?> name="pangkat_golongan" value="<?= $v('pangkat_golongan') ?>" placeholder="Penata Muda Tk. I / III-b">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tmt_kerja">TMT bertugas di sekolah ini</label>
                <input type="date" class="form-control<?= $inv('tmt_kerja') ?>" id="tmt_kerja"<?= $kunci('tmt_kerja') ?> name="tmt_kerja" value="<?= $v('tmt_kerja') ?>">
                <?= $err('tmt_kerja') ?>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="jabatan">Jabatan / tugas</label>
                <input class="form-control" id="jabatan"<?= $kunci('jabatan') ?> name="jabatan" value="<?= $v('jabatan') ?>" placeholder="Guru Mata Pelajaran, Staf TU, Laboran">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="mapel">Mata pelajaran yang diampu</label>
                <input class="form-control" id="mapel"<?= $kunci('mapel') ?> name="mapel" value="<?= $v('mapel') ?>" placeholder="Khusus guru">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="jurusan_id">Jurusan</label>
                <select class="form-select" id="jurusan_id"<?= $kunci('jurusan_id') ?> name="jurusan_id">
                    <option value="">Umum / bukan guru jurusan</option>
                    <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($data['jurusan_id'] ?? '', $j['id']) ?>><?= e($j['kode'] . ' – ' . $j['nama']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>

        <h2 class="form-section">Pendidikan Terakhir</h2>
        <div class="row g-3">
            <div class="col-sm-4 col-md-2">
                <label class="form-label" for="pendidikan">Jenjang</label>
                <select class="form-select" id="pendidikan" name="pendidikan">
                    <option value="">—</option>
                    <?php foreach (PENDIDIKAN as $a): ?><option<?= selected($data['pendidikan'] ?? '', $a) ?>><?= e($a) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-8 col-md-4">
                <label class="form-label" for="prodi">Program studi / jurusan</label>
                <input class="form-control" id="prodi" name="prodi" value="<?= $v('prodi') ?>">
            </div>
            <div class="col-sm-8 col-md-4">
                <label class="form-label" for="perguruan_tinggi">Perguruan tinggi / sekolah</label>
                <input class="form-control" id="perguruan_tinggi" name="perguruan_tinggi" value="<?= $v('perguruan_tinggi') ?>">
            </div>
            <div class="col-sm-4 col-md-2">
                <label class="form-label" for="tahun_lulus">Tahun lulus</label>
                <input type="number" class="form-control<?= $inv('tahun_lulus') ?>" id="tahun_lulus" name="tahun_lulus" value="<?= $v('tahun_lulus') ?>" min="1950" max="<?= date('Y') ?>">
                <?= $err('tahun_lulus') ?>
            </div>
        </div>

        <h2 class="form-section">Kontak &amp; Alamat</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="telepon">Telepon / HP</label>
                <input class="form-control" id="telepon" name="telepon" value="<?= $v('telepon') ?>" inputmode="tel">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control<?= $inv('email') ?>" id="email" name="email" value="<?= $v('email') ?>">
                <?= $err('email') ?>
            </div>
            <div class="col-12">
                <label class="form-label" for="alamat">Alamat rumah</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= $v('alamat') ?></textarea>
            </div>
        </div>

        <h2 class="form-section"><?= $mandiri ? 'Pas Foto' : 'Foto &amp; Keterangan' ?></h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="foto">Pas foto</label>
                <div class="d-flex gap-3 align-items-start">
                    <?php if (!empty($row['foto'])): ?>
                        <img class="foto-pegawai foto-kecil" src="<?= e(url('pegawai/foto', ['id' => $row['id']])) ?>" alt="Foto saat ini">
                    <?php endif; ?>
                    <div class="flex-grow-1">
                        <input type="file" class="form-control<?= $inv('foto') ?>" id="foto" name="foto" accept="image/jpeg,image/png" data-max-mb="<?= Arsip::MAKS_FOTO_MB ?>">
                        <div class="form-text">JPG atau PNG, maksimal <?= Arsip::MAKS_FOTO_MB ?> MB. Ukuran 3×4 dianjurkan.</div>
                        <?= $err('foto') ?>
                        <?php if (!empty($row['foto'])): ?>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="hapus_foto" name="hapus_foto" value="1">
                                <label class="form-check-label" for="hapus_foto">Hapus foto</label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (!$mandiri): ?>
            <div class="col-md-6">
                <label class="form-label" for="keterangan">Keterangan</label>
                <textarea class="form-control" id="keterangan" name="keterangan" rows="3"><?= $v('keterangan') ?></textarea>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a class="btn btn-outline-secondary" href="<?= e($mandiri ? url('data-saya') : ($row ? url('pegawai/lihat', ['id' => $row['id']]) : url('pegawai'))) ?>">Batal</a>
    </div>
</form>
