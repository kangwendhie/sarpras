<?php
/** @var array $pegawai @var array $tahunAjaran */
?>
<div class="page-header">
    <div>
        <h1>Laporan Kepegawaian</h1>
        <p class="subtitle">Setiap laporan dibuka di tab baru, siap dicetak atau disimpan sebagai PDF, lengkap dengan kop sekolah dan tanda tangan.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <form class="card stat-card h-100" method="get" action="index.php" target="_blank">
            <input type="hidden" name="r" value="pegawai/cetak">
            <div class="card-body">
                <div class="d-flex gap-3 mb-3">
                    <div class="stat-icon bg-soft-primary flex-shrink-0"><i class="bi bi-people"></i></div>
                    <div>
                        <h2 class="h6 mb-1">Daftar Guru &amp; Karyawan</h2>
                        <p class="small text-muted mb-0">Data pribadi ringkas: NIP/NUPTK, tempat & tanggal lahir, pendidikan, status, pangkat, jabatan, TMT, beserta rekapitulasinya.</p>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-sm-4">
                        <label class="form-label small" for="l1-jenis">Jenis</label>
                        <select class="form-select form-select-sm" id="l1-jenis" name="jenis">
                            <option value="">Semua</option><option value="guru">Guru</option><option value="karyawan">Karyawan</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small" for="l1-status">Status</label>
                        <select class="form-select form-select-sm" id="l1-status" name="status">
                            <option value="">Semua</option>
                            <?php foreach (STATUS_PEGAWAI as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label small" for="l1-aktif">Keadaan</label>
                        <select class="form-select form-select-sm" id="l1-aktif" name="aktif">
                            <option value="1">Aktif</option><option value="0">Tidak aktif</option><option value="semua">Semua</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button data-no-lock class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Cetak</button>
                <button data-no-lock class="btn btn-outline-secondary btn-sm" formtarget="_self" name="export" value="csv"><i class="bi bi-filetype-csv"></i> CSV (data lengkap)</button>
            </div>
        </form>
    </div>

    <div class="col-lg-6">
        <form class="card stat-card h-100" method="get" action="index.php" target="_blank">
            <input type="hidden" name="r" value="pegawai/biodata">
            <div class="card-body">
                <div class="d-flex gap-3 mb-3">
                    <div class="stat-icon bg-soft-success flex-shrink-0"><i class="bi bi-person-vcard"></i></div>
                    <div>
                        <h2 class="h6 mb-1">Biodata Perorangan</h2>
                        <p class="small text-muted mb-0">Data pribadi lengkap satu guru/karyawan dengan pas foto, riwayat SK pengangkatan, dan riwayat SK mengajar.</p>
                    </div>
                </div>
                <label class="form-label small" for="l2-id">Guru / karyawan</label>
                <select class="form-select form-select-sm" id="l2-id" name="id" required>
                    <option value="">— Pilih —</option>
                    <?php foreach ($pegawai as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e(nama_gelar($p)) ?><?= $p['nip'] ? ' — ' . e($p['nip']) : '' ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="card-footer bg-white">
                <button data-no-lock class="btn btn-primary btn-sm"<?= $pegawai ? '' : ' disabled' ?>><i class="bi bi-printer"></i> Cetak Biodata</button>
            </div>
        </form>
    </div>

    <div class="col-lg-6">
        <form class="card stat-card h-100" method="get" action="index.php" target="_blank">
            <input type="hidden" name="r" value="sk/pengangkatan">
            <input type="hidden" name="cetak" value="1">
            <div class="card-body">
                <div class="d-flex gap-3 mb-3">
                    <div class="stat-icon bg-soft-warning flex-shrink-0"><i class="bi bi-file-earmark-text"></i></div>
                    <div>
                        <h2 class="h6 mb-1">Rekap Arsip SK Pengangkatan</h2>
                        <p class="small text-muted mb-0">Semua SK pengangkatan per pegawai: jenis, nomor, tanggal, TMT, pejabat penetap, dan keterangan ada/tidaknya berkas scan.</p>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label small" for="l3-jenis_sk">Jenis SK</label>
                        <select class="form-select form-select-sm" id="l3-jenis_sk" name="jenis_sk">
                            <option value="">Semua</option>
                            <?php foreach (JENIS_SK_PENGANGKATAN as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small" for="l3-jenis">Pegawai</label>
                        <select class="form-select form-select-sm" id="l3-jenis" name="jenis">
                            <option value="">Semua</option><option value="guru">Guru</option><option value="karyawan">Karyawan</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button data-no-lock class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Cetak</button>
                <button data-no-lock class="btn btn-outline-secondary btn-sm" formtarget="_self" name="export" value="csv"><i class="bi bi-filetype-csv"></i> CSV</button>
            </div>
        </form>
    </div>

    <div class="col-lg-6">
        <form class="card stat-card h-100" method="get" action="index.php" target="_blank">
            <input type="hidden" name="r" value="sk/mengajar">
            <input type="hidden" name="cetak" value="1">
            <div class="card-body">
                <div class="d-flex gap-3 mb-3">
                    <div class="stat-icon bg-soft-info flex-shrink-0"><i class="bi bi-journal-bookmark"></i></div>
                    <div>
                        <h2 class="h6 mb-1">Rekap SK Mengajar</h2>
                        <p class="small text-muted mb-0">Pembagian tugas mengajar per tahun ajaran dan semester: mata pelajaran, kelas, jam per minggu (JJM), tugas tambahan, dan nomor SK.</p>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label small" for="l4-ta">Tahun ajaran</label>
                        <select class="form-select form-select-sm" id="l4-ta" name="tahun_ajaran">
                            <?php foreach ($tahunAjaran as $t): ?><option<?= selected(tahun_ajaran_sekarang(), $t) ?>><?= e($t) ?></option><?php endforeach; ?>
                            <option value="semua">Semua</option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small" for="l4-smt">Semester</label>
                        <select class="form-select form-select-sm" id="l4-smt" name="semester">
                            <option value="">Ganjil &amp; genap</option>
                            <?php foreach (SEMESTER as $k => $v): ?><option value="<?= e($k) ?>"<?= selected(semester_sekarang(), $k) ?>><?= e($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2">
                <button data-no-lock class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Cetak</button>
                <button data-no-lock class="btn btn-outline-secondary btn-sm" formtarget="_self" name="export" value="csv"><i class="bi bi-filetype-csv"></i> CSV</button>
            </div>
        </form>
    </div>
</div>
