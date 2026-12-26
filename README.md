# SIM Sarpras Sekolah

Aplikasi web untuk **pendataan barang & alat (inventaris)** sekolah dan **pengajuan belanja barang & alat**
lengkap dengan alur verifikasi, batas waktu (cut off), dan laporan.

Dibuat dengan PHP 8 native (tanpa framework, tanpa Composer), database **SQLite** (bawaan, tanpa server)
atau **MySQL/MariaDB**, dan Bootstrap 5 (sudah disertakan, bisa dipakai tanpa internet).

---

## Fitur

### 1. Data Inventaris
- Data barang/alat: kode, nama, jenis (barang/alat), kategori, merk, spesifikasi, lokasi/ruangan, jurusan pemilik,
  jumlah per kondisi (**baik / rusak ringan / rusak berat**), harga, tahun perolehan, sumber dana.
- Pencarian & filter (kategori, lokasi, jurusan, jenis, kondisi), ekspor CSV (Excel) dan cetak laporan.
- Data master: kategori, lokasi/ruangan, jurusan.
- **Pengaturan Penomoran** (Wakasek Sarpras & admin, menu *Pengelolaan → Pengaturan Penomoran*): format kode inventaris,
  nomor pengajuan umum, dan nomor pengajuan jurusan, mis. `{NO}/SARPRAS/{ROMAWI}/{TAHUN}` → `001/SARPRAS/VII/2026`.
  - Penanda: `{NO}` (nomor urut), `{TAHUN}`, `{TH}`, `{BULAN}`, `{ROMAWI}` (bulan Romawi), `{JURUSAN}` (kode jurusan/UMUM).
  - Jumlah digit nomor urut, nomor kembali ke 1 setiap tahun/bulan/tidak pernah, dan **nomor urut berikutnya**
    (mis. melanjutkan penomoran manual sebelumnya). Bila format memuat `{JURUSAN}`, tiap jurusan punya nomor urut sendiri.
  - Pratinjau langsung saat mengetik. Nomor lama tidak berubah; nomor yang sudah terpakai selalu dilewati, juga saat
    banyak pengguna menyimpan bersamaan.

#### QR Code inventaris
- Setiap barang punya **QR code** di halaman detailnya, bisa **diunduh sebagai PNG** (berisi QR, kode, dan nama barang).
- **Cetak label QR** dari menu Data Inventaris: pilih barang lewat kotak centang atau cetak semua hasil filter.
  - Tiga ukuran label: kecil (±27 mm), sedang (±36 mm), besar (±62 mm).
  - Mode "satu label per unit" mencetak label sebanyak jumlah barang, bernomor `#1/36`, `#2/36`, dst. (maks. 1.000 label sekali cetak).
- QR berisi alamat `index.php?r=scan&id=…`. Bila dipindai:
  - **siapa pun, tanpa login**, melihat nama barang, kode, lokasi, tahun pengadaan, jumlah, dan **kondisi barang**
    (baik / rusak ringan / rusak berat, beserta waktu terakhir diperbarui) — tanpa harga;
  - **Admin / Wakasek Sarpras** menekan *Masuk untuk ubah kondisi*, login, lalu kembali ke barang tersebut dan langsung
    dapat **mengubah jumlah per kondisi** (baik / rusak ringan / rusak berat) dari HP, dengan catatan opsional;
  - pengguna lain yang sudah login hanya melihat data dan tautan ke detail lengkap (tidak bisa mengubah kondisi).
- Setiap perubahan kondisi — dari pindai QR, tombol *Ubah Kondisi* di halaman detail, atau formulir ubah data —
  tercatat di **Riwayat Kondisi** (kapan, oleh siapa, angka sebelum → sesudah, catatan).
- **Penting:** agar QR bisa dibuka dari HP, isi **URL aplikasi** di *Pengaturan Sekolah* dengan alamat yang bisa
  diakses HP, mis. `http://192.168.1.10/sarpras` (IP server di jaringan sekolah) atau nama domain.
  Bila dibiarkan kosong, alamat dideteksi otomatis dari browser yang dipakai — `localhost` tidak bisa dibuka dari HP,
  dan aplikasi akan menampilkan peringatan. Cetak ulang label bila URL aplikasi diubah.
- QR dibuat di browser dengan pustaka [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator)
  (Kazuhiko Arase, lisensi MIT) yang sudah disertakan di `assets/vendor/qrcode` — tidak perlu internet.

### 2. Pengajuan Belanja Barang & Alat
Dapat dibuat oleh **Guru, Kepala Tata Usaha, Wakil Kepala Sekolah, dan Ketua Jurusan**.

| Jenis pengajuan | Alur |
|---|---|
| **Umum** (guru, KTU, wakasek, kajur) | Pengaju → **Wakasek Bidang Sarpras** (verifikasi) |
| **Jurusan** (guru yang terdaftar di jurusan) | Guru jurusan → **Ketua Jurusan** (verifikasi) → **Wakasek Bidang Sarpras** (verifikasi) |
| Jurusan yang dibuat Ketua Jurusan sendiri | Kajur → **Wakasek Bidang Sarpras** |

- Satu pengajuan berisi banyak item (nama, spesifikasi, jenis, jumlah, satuan, perkiraan harga); total dihitung otomatis.
- Simpan sebagai **draft** atau langsung **kirim**.
- Verifikator dapat **Setujui**, **Kembalikan untuk Revisi**, atau **Tolak** (catatan wajib untuk revisi/tolak).
- Wakasek Sarpras dapat **menyetujui sebagian** (mengubah jumlah disetujui per item).
- Setelah disetujui, Wakasek Sarpras mencatat **realisasi** dan dapat langsung memasukkan item ke **Data Inventaris**.
- Pengaju dapat membatalkan pengajuan yang belum diputuskan.
- Riwayat lengkap setiap langkah (siapa, kapan, catatan) tersimpan.

### 3. Periode & Cut Off (diatur Wakasek Sarpras)
- Wakasek Sarpras membuka **periode pengajuan** dengan tanggal buka dan **batas akhir (cut off)**, opsional pagu anggaran.
- Pengajuan baru **hanya bisa dikirim antara tanggal buka dan cut off** (dicek di server, tidak bisa diakali).
- Setelah cut off: pengajuan yang sudah masuk tetap bisa diverifikasi; pengajuan yang dikembalikan untuk revisi
  masih bisa dikirim ulang selama periode belum **ditutup**.
- Cut off dapat diperpanjang dengan mengubah periode; periode dapat ditutup/dibuka kembali.
- Sisa waktu menuju cut off tampil di dashboard dan formulir pengajuan.

### 4. Laporan
Semua laporan dapat difilter (periode, jenis, jurusan, status, rentang tanggal), **dicetak / disimpan PDF** dengan kop sekolah
& kolom tanda tangan, dan **diekspor ke CSV (Excel)**:
- **Laporan lengkap per pengajuan** (formulir pengajuan): rincian item, nilai diajukan vs disetujui, hasil verifikasi
  Kajur & Sarpras, riwayat proses, tanda tangan pengaju, Kajur, Wakasek Sarpras, dan Kepala Sekolah.
- **Rekapitulasi pengajuan**: ringkasan per status + daftar semua pengajuan beserta verifikator dan catatannya.
- **Rekap kebutuhan barang & alat**: item sejenis digabung (total jumlah diajukan/disetujui, kisaran harga, unit pengguna) — acuan pengadaan.
- **Rekap per jurusan & unit**: jumlah, status, nilai diajukan & disetujui per jurusan/unit.
- **Laporan data inventaris**.

Ketua Jurusan hanya melihat laporan jurusannya.

### 5. Kepegawaian (Guru & Karyawan)
Dikelola **Kepala Tata Usaha** dan **Administrator**; **Kepala Sekolah** dapat melihat dan mencetak.
- **Data pribadi guru & tenaga kependidikan**: identitas (gelar, NIP, NUPTK, NIK, tempat/tanggal lahir, agama, status kawin),
  kepegawaian (PNS/PPPK/GTY/GTT/honorer, pangkat/golongan, jabatan, mata pelajaran, jurusan, TMT), pendidikan terakhir,
  kontak & alamat, serta **pas foto**. Pegawai yang pindah/pensiun cukup ditandai *tidak aktif* agar riwayatnya tetap tersimpan.
  NIP (18 digit), NUPTK dan NIK (16 digit) diperiksa formatnya dan tidak boleh ganda.
- **Arsip SK Pengangkatan**: SK CPNS/PNS, PPPK, yayasan, honorer, kenaikan pangkat, mutasi, jabatan, pembagian tugas — nomor, tanggal, TMT,
  pejabat penetap, beserta **berkas scan** (PDF/JPG/PNG, maks. 5 MB).
- **Arsip SK Mengajar** (pembagian tugas mengajar): tahun ajaran, semester, mata pelajaran, kelas, jam per minggu (JJM),
  tugas tambahan, beserta berkas scan.
- **Impor dari Excel**: unduh template `.xlsx` (menu *Guru & Karyawan → Impor Excel*), isi, lalu unggah. Template sudah
  memiliki daftar pilihan untuk kolom berpilihan, kolom NIP/NUPTK/NIK/telepon/tanggal berformat Teks (agar angka panjang
  dan angka 0 di depan tidak rusak), serta lembar *Petunjuk*. Aplikasi menampilkan **pratinjau** dan kesalahan per baris
  sebelum menyimpan; baris yang salah tidak ikut disimpan. Data yang sudah ada (dicocokkan lewat NIP, NUPTK, NIK, atau nama)
  dapat dilewati atau diperbarui. Juga menerima `.csv`; hasil *Ekspor CSV* memakai kolom yang sama sehingga bisa diubah
  lalu diimpor ulang.
- **Akun dari data guru & karyawan** (admin, menu *Pengguna → Buat dari Data Guru & Karyawan*): membuat akun sekaligus
  untuk guru/karyawan aktif yang belum punya akun. Nama pengguna dibuat dari nama (mis. `siti.aminah`) atau NIP/NUPTK,
  peran bisa dipilih untuk guru dan karyawan, dan kata sandi awal **`guru123`**. Pengguna **wajib mengganti kata sandi**
  saat pertama masuk sebelum dapat membuka menu lain. Akun lama dengan NIP yang sama cukup ditautkan, nama yang mirip
  dengan akun lama ditandai. *Cetak Daftar Akun* mencetak nama pengguna & kata sandi awal untuk dibagikan (hanya akun yang
  belum mengganti kata sandi). Admin bisa mengatur ulang kata sandi pengguna yang lupa ke `guru123`.
- **Data Pribadi Saya** (guru & karyawan yang akunnya terhubung ke data kepegawaian): melihat data, arsip SK, dan mencetak
  biodata sendiri, serta **memperbarui seluruh data pribadinya**: nama, gelar, NIP, NUPTK, NIK, jenis (guru/karyawan),
  identitas, data kepegawaian (status, pangkat, TMT, jabatan, mapel, jurusan), pendidikan, kontak, dan pas foto.
  Hanya status aktif dan catatan internal yang tetap dikelola Kepala TU. NIP/NUPTK/NIK tetap dicek agar tidak dobel,
  dan setiap perubahan tercatat di *Riwayat Perubahan Data*. Dasbor mengingatkan bila data penting belum diisi.
- **SK mandiri**: guru/karyawan dapat menambahkan SK pengangkatan (dan SK mengajar khusus guru) miliknya sendiri dari
  *Data Pribadi Saya*, wajib disertai scan SK. SK tersebut berstatus *Menunggu verifikasi*; Kepala TU memeriksanya
  (isian di samping pratinjau scan) lalu **memverifikasi** atau **mengembalikan untuk diperbaiki** dengan catatan.
  Selama belum diverifikasi, pemilik masih bisa mengubah/menghapus SK-nya; setelah terverifikasi hanya Kepala TU yang dapat
  mengubah. Jumlah SK yang menunggu tampil di menu dan dasbor KTU; daftar SK, rekap cetak, dan CSV memuat status. Setiap perubahan (oleh pegawai sendiri, formulir KTU, atau impor)
  tercatat di **Riwayat Perubahan Data** pada halaman detail, dan daftar Guru & Karyawan menampilkan siapa saja yang baru
  memperbarui datanya sendiri agar mudah diperiksa.
- Berkas dan foto disimpan di `storage/arsip/` dengan nama acak dan hanya bisa dibuka oleh pengguna yang berhak.
- **Laporan cetak** (menu *Laporan Kepegawaian*), semuanya dengan kop sekolah & tanda tangan, juga ekspor CSV:
  - Daftar guru & karyawan beserta rekapitulasi (jenis, L/P, status kepegawaian).
  - Biodata perorangan dengan pas foto, riwayat SK pengangkatan, dan riwayat SK mengajar.
  - Rekap arsip SK pengangkatan (termasuk penanda SK yang belum ada berkas scan-nya).
  - Rekap SK pembagian tugas mengajar per tahun ajaran/semester dengan jumlah JJM.

### Peran pengguna

| Peran | Hak akses |
|---|---|
| Administrator | Pengguna, jurusan, pengaturan sekolah, kepegawaian, semua data |
| Kepala Sekolah | Melihat semua pengajuan & laporan, melihat & mencetak data kepegawaian |
| Wakasek Bidang Sarpras | Verifikasi akhir, periode & cut off, inventaris, data master, realisasi, laporan |
| Wakil Kepala Sekolah | Membuat pengajuan umum |
| Kepala Tata Usaha | Membuat pengajuan umum; mengelola data guru & karyawan serta arsip SK |
| Ketua Jurusan | Verifikasi pengajuan jurusannya, membuat pengajuan, laporan jurusan |
| Guru | Membuat pengajuan umum; pengajuan jurusan bila terdaftar di jurusan |

---

## Instalasi

**Kebutuhan:** PHP 8.1+ dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`) dan `mbstring`. Contoh: XAMPP / Laragon.

### A. XAMPP / Laragon (Windows)
1. Salin folder aplikasi ke `htdocs` (XAMPP) atau `www` (Laragon), mis. `C:\xampp\htdocs\sarpras`.
2. Buka `http://localhost/sarpras/` — Anda akan diarahkan ke halaman instalasi.
3. Buat kata sandi administrator, lalu klik **Instal Sekarang**. Aplikasi dimulai dalam keadaan kosong (tanpa data contoh).
4. Masuk dengan nama pengguna `admin`.

### B. Baris perintah
```bash
php install.php --admin-password=RahasiaAnda
```
```bash
php -S localhost:8000
```
Lalu buka http://localhost:8000.

### Memakai MySQL / MariaDB
1. Buat database kosong, mis. `sarpras` (utf8mb4).
2. Salin `config.sample.php` menjadi `config.php`, ubah `'driver' => 'mysql'` dan isi host, nama database, user, password.
3. Jalankan instalasi seperti di atas.

### Langkah awal setelah instalasi
1. **Pengaturan Sekolah** (admin): nama sekolah, alamat, kota, kepala sekolah, logo — tampil di kop & tanda tangan laporan.
2. **Data Master → Jurusan** (admin), lalu **Pengguna**: buat akun Wakasek Sarpras, Kajur (wajib pilih jurusan), guru
   (isi jurusan untuk guru produktif), KTU, wakasek, kepala sekolah.
3. **Data Master → Kategori & Lokasi** (sarpras), lalu isi **Data Inventaris**.
4. **Periode & Cut Off** (sarpras): buka periode pengajuan dan tentukan batas akhirnya.
5. **Kepegawaian → Guru & Karyawan** (KTU): isi data pegawai satu per satu atau sekaligus lewat **Impor Excel**, lalu unggah
   SK pengangkatan dan SK mengajar dari halaman detailnya.
6. **Pengguna → Buat dari Data Guru & Karyawan** (admin): buat akun untuk semua guru & karyawan (kata sandi awal `guru123`),
   cetak daftar akunnya untuk dibagikan, lalu atur peran khusus (Kajur, Wakasek Sarpras, dll.) satu per satu.

---

## Struktur

```
index.php              front controller (rute: index.php?r=...)
install.php            instalasi database (web & CLI)
config.sample.php      contoh konfigurasi (salin ke config.php)
app/
  bootstrap.php        inisialisasi
  routes.php           daftar rute
  PengajuanService.php aturan alur pengajuan, cut off & verifikasi
  Arsip.php            unggah & pengiriman berkas SK / foto pegawai
  PegawaiImpor.php     template & impor data guru/karyawan
  Xlsx.php             baca/tulis Excel .xlsx tanpa pustaka tambahan
  Controllers/         pengendali halaman
  views/               tampilan
database/
  schema.php           struktur tabel (SQLite & MySQL)
  seed.php             data awal & data contoh
storage/               database SQLite & arsip/ (berkas SK, foto) — jangan dibuka publik
assets/                CSS, JS (qr.js: pembuat QR & PNG), Bootstrap, pustaka QR, unggahan logo
```

## Keamanan
- Kata sandi di-hash (`password_hash`), token CSRF di setiap formulir, query ber-parameter (PDO),
  semua keluaran di-escape, pembatasan percobaan login.
- Hak akses diperiksa di server untuk setiap aksi (bukan hanya disembunyikan di tampilan).
- `.htaccess` menolak akses langsung ke `app/`, `database/`, `storage/`, dan `config.php` (Apache).
- **Nginx (mis. aaPanel)** tidak membaca `.htaccess`. Tanpa aturan berikut, database dan arsip SK/foto pegawai di `storage/`
  bisa diunduh langsung dari internet. Tambahkan pada konfigurasi situs (aaPanel: *Website → situs → Conf*),
  di dalam blok `server { ... }`, lalu simpan:
  ```nginx
  location ~ ^/(app|database|storage)(/|$) { deny all; return 404; }
  location ~ ^/(config|config\.sample)\.php$ { deny all; return 404; }
  ```
  Bila aplikasi dipasang di subfolder (mis. `/sarpras/`), tambahkan nama subfolder di depan, mis. `^/sarpras/(app|database|storage)(/|$)`.
- Berkas SK dan foto diperiksa isinya (bukan hanya ekstensinya), disimpan dengan nama acak, dan dikirim lewat aplikasi
  setelah hak akses diperiksa.
- Hapus/ganti nama `install.php` setelah instalasi bila diinginkan (instalasi ulang sudah dikunci oleh `storage/installed.lock`).

## Pembaruan aplikasi
Ganti file aplikasi dengan versi baru (tanpa menimpa `config.php`, `storage/`, dan `assets/uploads/`), lalu buka aplikasi.
Folder `storage/` (termasuk `storage/arsip/`) harus dapat ditulisi oleh PHP; untuk unggah SK, `upload_max_filesize` dan
`post_max_size` PHP minimal 6M.
Bila versi baru menambah tabel, database diperbarui otomatis saat aplikasi pertama kali dibuka; data lama tetap utuh.
Jangan menjalankan `install.php` lagi.

## Instal ulang (mengosongkan semua data)
Aplikasi tidak lagi menyediakan data contoh; instalasi baru selalu kosong. Untuk membersihkan instalasi lama yang
masih berisi data contoh (atau mengulang dari awal), **semua data akan terhapus**:
1. Hapus `storage/installed.lock`.
2. Hapus database: file `storage/sarpras.sqlite` (beserta `sarpras.sqlite-wal` / `-shm` bila ada), atau untuk MySQL
   hapus semua tabel di database aplikasi (aaPanel: *Databases → phpMyAdmin*), atau hapus lalu buat ulang databasenya.
   Hapus juga folder `storage/arsip/` (berkas SK & foto pegawai).
3. Buka `install.php` di browser, buat kata sandi admin, lalu isi Pengaturan Sekolah.
