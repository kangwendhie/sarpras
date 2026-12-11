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

### Peran pengguna

| Peran | Hak akses |
|---|---|
| Administrator | Pengguna, jurusan, pengaturan sekolah, semua data |
| Kepala Sekolah | Melihat semua pengajuan & laporan |
| Wakasek Bidang Sarpras | Verifikasi akhir, periode & cut off, inventaris, data master, realisasi, laporan |
| Wakil Kepala Sekolah | Membuat pengajuan umum |
| Kepala Tata Usaha | Membuat pengajuan umum |
| Ketua Jurusan | Verifikasi pengajuan jurusannya, membuat pengajuan, laporan jurusan |
| Guru | Membuat pengajuan umum; pengajuan jurusan bila terdaftar di jurusan |

---

## Instalasi

**Kebutuhan:** PHP 8.1+ dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`) dan `mbstring`. Contoh: XAMPP / Laragon.

### A. XAMPP / Laragon (Windows)
1. Salin folder aplikasi ke `htdocs` (XAMPP) atau `www` (Laragon), mis. `C:\xampp\htdocs\sarpras`.
2. Buka `http://localhost/sarpras/` — Anda akan diarahkan ke halaman instalasi.
3. Buat kata sandi administrator, centang **Isi dengan data contoh** bila ingin mencoba, lalu klik **Instal Sekarang**.
4. Masuk dengan nama pengguna `admin`.

### B. Baris perintah
```bash
php install.php --demo --admin-password=RahasiaAnda
```
```bash
php -S localhost:8000
```
Lalu buka http://localhost:8000.

### Memakai MySQL / MariaDB
1. Buat database kosong, mis. `sarpras` (utf8mb4).
2. Salin `config.sample.php` menjadi `config.php`, ubah `'driver' => 'mysql'` dan isi host, nama database, user, password.
3. Jalankan instalasi seperti di atas.

### Akun contoh (bila memilih data contoh)
Kata sandi semua akun contoh: `password`

| Nama pengguna | Peran |
|---|---|
| `sarpras` | Wakasek Bidang Sarpras |
| `kepsek` | Kepala Sekolah |
| `wakakur` | Wakasek Kurikulum |
| `ktu` | Kepala Tata Usaha |
| `kajur_tkj`, `kajur_tkr`, `kajur_akl` | Ketua Jurusan |
| `guru_tkj`, `guru_tkr` | Guru jurusan |
| `guru_mtk`, `guru_or` | Guru mata pelajaran umum |

> Untuk pemakaian sungguhan: ganti kata sandi atau nonaktifkan akun contoh, dan matikan pilihan
> "Tampilkan daftar akun contoh" di **Pengaturan Sekolah**.

### Langkah awal setelah instalasi
1. **Pengaturan Sekolah** (admin): nama sekolah, alamat, kota, kepala sekolah, logo — tampil di kop & tanda tangan laporan.
2. **Data Master → Jurusan** (admin), lalu **Pengguna**: buat akun Wakasek Sarpras, Kajur (wajib pilih jurusan), guru
   (isi jurusan untuk guru produktif), KTU, wakasek, kepala sekolah.
3. **Data Master → Kategori & Lokasi** (sarpras), lalu isi **Data Inventaris**.
4. **Periode & Cut Off** (sarpras): buka periode pengajuan dan tentukan batas akhirnya.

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
  Controllers/         pengendali halaman
  views/               tampilan
database/
  schema.php           struktur tabel (SQLite & MySQL)
  seed.php             data awal & data contoh
storage/               database SQLite (jangan dibuka publik)
assets/                CSS, JS (qr.js: pembuat QR & PNG), Bootstrap, pustaka QR, unggahan logo
```

## Keamanan
- Kata sandi di-hash (`password_hash`), token CSRF di setiap formulir, query ber-parameter (PDO),
  semua keluaran di-escape, pembatasan percobaan login.
- Hak akses diperiksa di server untuk setiap aksi (bukan hanya disembunyikan di tampilan).
- `.htaccess` menolak akses langsung ke `app/`, `database/`, `storage/`, dan `config.php` (Apache).
  Pada Nginx, tolak lokasi tersebut di konfigurasi server.
- Hapus/ganti nama `install.php` setelah instalasi bila diinginkan (instalasi ulang sudah dikunci oleh `storage/installed.lock`).

## Pembaruan aplikasi
Ganti file aplikasi dengan versi baru (tanpa menimpa `config.php`, `storage/`, dan `assets/uploads/`), lalu buka aplikasi.
Bila versi baru menambah tabel, database diperbarui otomatis saat aplikasi pertama kali dibuka; data lama tetap utuh.
Jangan menjalankan `install.php` lagi.

## Instal ulang
Hapus `storage/installed.lock` dan database (`storage/sarpras.sqlite`, atau kosongkan database MySQL), lalu jalankan instalasi lagi.
