<?php
declare(strict_types=1);

/** Peran pengguna. */
const ROLES = [
    'admin'     => 'Administrator',
    'kepsek'    => 'Kepala Sekolah',
    'sarpras'   => 'Wakasek Bidang Sarpras',
    'wakasek'   => 'Wakil Kepala Sekolah',
    'kepala_tu' => 'Kepala Tata Usaha',
    'kajur'     => 'Ketua Jurusan',
    'guru'      => 'Guru',
];

/** Kata sandi awal akun yang dibuat dari data guru & karyawan (wajib diganti saat pertama masuk). */
const PASSWORD_AWAL = 'guru123';

/** Peran yang boleh diberikan sekaligus saat membuat akun dari data guru & karyawan. */
const ROLES_AKUN_MASSAL = ['guru', 'kepala_tu', 'wakasek'];

/** Peran yang boleh membuat pengajuan belanja. */
const ROLES_PENGAJU = ['guru', 'kepala_tu', 'wakasek', 'kajur'];

/** Peran yang boleh melihat seluruh pengajuan & laporan. */
const ROLES_PIMPINAN = ['admin', 'kepsek', 'sarpras'];

/** Status pengajuan: [label, kelas warna]. */
const STATUS_PENGAJUAN = [
    'draft'            => ['Draft', 'secondary'],
    'menunggu_kajur'   => ['Menunggu Verifikasi Kajur', 'warning'],
    'menunggu_sarpras' => ['Menunggu Verifikasi Sarpras', 'info'],
    'revisi'           => ['Perlu Revisi', 'orange'],
    'disetujui'        => ['Disetujui', 'success'],
    'ditolak'          => ['Ditolak', 'danger'],
    'direalisasi'      => ['Direalisasi', 'primary'],
    'dibatalkan'       => ['Dibatalkan', 'dark'],
];

const JENIS_PENGAJUAN = [
    'umum'    => 'Pengajuan Umum',
    'jurusan' => 'Pengajuan Jurusan',
];

const JENIS_BARANG = [
    'barang' => 'Barang',
    'alat'   => 'Alat',
];

const PRIORITAS = [
    'tinggi' => ['Tinggi', 'danger'],
    'sedang' => ['Sedang', 'warning'],
    'rendah' => ['Rendah', 'secondary'],
];

const KONDISI = [
    'jumlah_baik'         => 'Baik',
    'jumlah_rusak_ringan' => 'Rusak Ringan',
    'jumlah_rusak_berat'  => 'Rusak Berat',
];

/** Label riwayat (log) pengajuan. */
const LOG_AKSI = [
    'buat'            => 'Membuat draft pengajuan',
    'ubah'            => 'Mengubah pengajuan',
    'ajukan'          => 'Mengirim pengajuan',
    'ajukan_ulang'    => 'Mengirim ulang pengajuan setelah revisi',
    'setujui_kajur'   => 'Diverifikasi & disetujui Ketua Jurusan',
    'tolak_kajur'     => 'Ditolak Ketua Jurusan',
    'revisi_kajur'    => 'Dikembalikan Ketua Jurusan untuk revisi',
    'setujui_sarpras' => 'Diverifikasi & disetujui Wakasek Sarpras',
    'tolak_sarpras'   => 'Ditolak Wakasek Sarpras',
    'revisi_sarpras'  => 'Dikembalikan Wakasek Sarpras untuk revisi',
    'realisasi'       => 'Pengadaan direalisasikan',
    'batal'           => 'Dibatalkan oleh pengaju',
];

const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
    'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** Versi struktur database; dinaikkan bila ada tabel/kolom baru (lihat database/migrate.php). */
const DB_VERSI = 7;

/* ---------- Kepegawaian ---------- */

/** Peran yang mengelola data guru & karyawan, dan yang boleh melihatnya. */
const ROLES_KEPEGAWAIAN_KELOLA = ['admin', 'kepala_tu'];
const ROLES_KEPEGAWAIAN_LIHAT = ['admin', 'kepala_tu', 'kepsek'];

const JENIS_PEGAWAI = [
    'guru'     => 'Guru',
    'karyawan' => 'Tenaga Kependidikan / Karyawan',
];

const STATUS_PEGAWAI = [
    'pns'     => 'PNS',
    'pppk'    => 'PPPK',
    'gty'     => 'GTY / PTY (Tetap Yayasan)',
    'gtt'     => 'GTT / PTT (Tidak Tetap)',
    'honorer' => 'Honorer',
];

const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

const STATUS_KAWIN = ['Belum kawin', 'Kawin', 'Cerai hidup', 'Cerai mati'];

const PENDIDIKAN = ['SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];

const JENIS_SK_PENGANGKATAN = [
    'cpns'            => 'CPNS',
    'pns'             => 'PNS',
    'pppk'            => 'PPPK',
    'yayasan'         => 'Pengangkatan Tetap Yayasan (GTY/PTY)',
    'honorer'         => 'Honorer / GTT / PTT',
    'pangkat'         => 'Kenaikan Pangkat / Golongan',
    'mutasi'          => 'Mutasi / Penempatan',
    'jabatan'         => 'Pengangkatan Jabatan',
    'pembagian_tugas' => 'Pembagian Tugas',
    'lainnya'         => 'Lainnya',
];

const SEMESTER = ['ganjil' => 'Ganjil', 'genap' => 'Genap'];

/** Status arsip SK. SK yang dimasukkan sendiri oleh guru/karyawan diverifikasi Kepala TU. [label, warna] */
const STATUS_SK = [
    'menunggu'      => ['Menunggu verifikasi', 'warning'],
    'perbaikan'     => ['Perlu perbaikan', 'danger'],
    'terverifikasi' => ['Terverifikasi', 'success'],
];

/**
 * Isian yang boleh diperbarui sendiri oleh guru/karyawan (menu Data Pribadi Saya): seluruh data pribadi,
 * termasuk nama, NIP, NUPTK, dan data kepegawaian. Hanya status aktif dan catatan internal (keterangan)
 * yang tetap dikelola Kepala TU. Setiap perubahan tercatat di riwayat perubahan data.
 */
const KOLOM_PEGAWAI_MANDIRI = [
    'jenis', 'nama', 'gelar_depan', 'gelar_belakang', 'nip', 'nuptk', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
    'agama', 'status_kawin', 'alamat', 'telepon', 'email', 'pendidikan', 'prodi', 'perguruan_tinggi', 'tahun_lulus',
    'status_kepegawaian', 'pangkat_golongan', 'jabatan', 'mapel', 'jurusan_id', 'tmt_kerja',
];
