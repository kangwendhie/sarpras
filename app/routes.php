<?php
declare(strict_types=1);

/** Peta rute: 'nama' => [Controller, method, publik?] */
return [
    'login'  => ['AuthController', 'login', true],
    'logout' => ['AuthController', 'logout'],
    'profil' => ['AuthController', 'profil'],

    'dashboard' => ['DashboardController', 'index'],

    'inventaris'         => ['InventarisController', 'index'],
    'inventaris/form'    => ['InventarisController', 'form'],
    'inventaris/lihat'   => ['InventarisController', 'lihat'],
    'inventaris/hapus'   => ['InventarisController', 'hapus'],
    'inventaris/label'   => ['InventarisController', 'label'],
    'inventaris/kondisi' => ['InventarisController', 'kondisi'],
    'scan'               => ['InventarisController', 'scan', true],
    'scan/masuk'         => ['InventarisController', 'scanMasuk', true],

    'master'       => ['MasterController', 'index'],
    'master/simpan' => ['MasterController', 'simpan'],
    'master/hapus' => ['MasterController', 'hapus'],

    'pengguna'       => ['PenggunaController', 'index'],
    'pengguna/form'  => ['PenggunaController', 'form'],
    'pengguna/hapus' => ['PenggunaController', 'hapus'],
    'pengguna/reset' => ['PenggunaController', 'reset'],
    'pengguna/dari-pegawai' => ['AkunPegawaiController', 'index'],
    'pengguna/cetak-akun'   => ['AkunPegawaiController', 'cetak'],

    'periode'        => ['PeriodeController', 'index'],
    'periode/form'   => ['PeriodeController', 'form'],
    'periode/status' => ['PeriodeController', 'status'],
    'periode/hapus'  => ['PeriodeController', 'hapus'],

    'pengajuan'          => ['PengajuanController', 'index'],
    'pengajuan/semua'    => ['PengajuanController', 'semua'],
    'pengajuan/form'     => ['PengajuanController', 'form'],
    'pengajuan/lihat'    => ['PengajuanController', 'lihat'],
    'pengajuan/ajukan'   => ['PengajuanController', 'ajukan'],
    'pengajuan/batal'    => ['PengajuanController', 'batal'],
    'pengajuan/hapus'    => ['PengajuanController', 'hapus'],
    'pengajuan/verifikasi' => ['PengajuanController', 'verifikasi'],
    'pengajuan/realisasi'  => ['PengajuanController', 'realisasi'],
    'verifikasi'         => ['PengajuanController', 'antrean'],

    'laporan'            => ['LaporanController', 'index'],
    'laporan/rekap'      => ['LaporanController', 'rekap'],
    'laporan/barang'     => ['LaporanController', 'barang'],
    'laporan/unit'       => ['LaporanController', 'unit'],
    'laporan/detail'     => ['LaporanController', 'detail'],
    'laporan/inventaris' => ['LaporanController', 'inventaris'],

    'pegawai'          => ['PegawaiController', 'index'],
    'pegawai/lihat'    => ['PegawaiController', 'lihat'],
    'pegawai/form'     => ['PegawaiController', 'form'],
    'pegawai/hapus'    => ['PegawaiController', 'hapus'],
    'pegawai/foto'     => ['PegawaiController', 'foto'],
    'pegawai/cetak'    => ['PegawaiController', 'cetak'],
    'pegawai/biodata'  => ['PegawaiController', 'biodata'],
    'pegawai/impor'         => ['PegawaiImporController', 'impor'],
    'pegawai/impor/simpan'  => ['PegawaiImporController', 'simpan'],
    'pegawai/template'      => ['PegawaiImporController', 'template'],
    'sk/pengangkatan'      => ['SkController', 'pengangkatan'],
    'sk/pengangkatan/form' => ['SkController', 'pengangkatanForm'],
    'sk/mengajar'          => ['SkController', 'mengajar'],
    'sk/mengajar/form'     => ['SkController', 'mengajarForm'],
    'sk/hapus'             => ['SkController', 'hapus'],
    'sk/periksa'           => ['SkController', 'periksa'],
    'sk/berkas'            => ['SkController', 'berkas'],
    'kepegawaian/laporan'  => ['PegawaiController', 'laporan'],
    'data-saya'            => ['DataSayaController', 'index'],
    'data-saya/ubah'       => ['DataSayaController', 'ubah'],

    'pengaturan' => ['PengaturanController', 'index'],
    'penomoran'  => ['PenomoranController', 'index'],
];
