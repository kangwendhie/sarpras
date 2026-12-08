<?php
declare(strict_types=1);

/**
 * Struktur tabel. Mengembalikan daftar perintah SQL sesuai driver (sqlite/mysql).
 */
return static function (string $driver): array {
    $my  = $driver === 'mysql';
    $pk  = $my ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk  = $my ? 'INT UNSIGNED' : 'INTEGER';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    return [
        "CREATE TABLE pengaturan (
            kunci VARCHAR(60) NOT NULL PRIMARY KEY,
            nilai TEXT NULL
        )$end",

        "CREATE TABLE jurusan (
            id $pk,
            kode VARCHAR(20) NOT NULL UNIQUE,
            nama VARCHAR(150) NOT NULL,
            created_at DATETIME NULL
        )$end",

        "CREATE TABLE users (
            id $pk,
            nama VARCHAR(150) NOT NULL,
            nip VARCHAR(40) NULL,
            username VARCHAR(60) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL,
            jurusan_id $fk NULL,
            unit VARCHAR(150) NULL,
            email VARCHAR(150) NULL,
            telepon VARCHAR(30) NULL,
            aktif TINYINT NOT NULL DEFAULT 1,
            last_login DATETIME NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (jurusan_id) REFERENCES jurusan(id) ON DELETE SET NULL
        )$end",

        "CREATE TABLE kategori (
            id $pk,
            nama VARCHAR(150) NOT NULL,
            keterangan TEXT NULL,
            created_at DATETIME NULL
        )$end",

        "CREATE TABLE lokasi (
            id $pk,
            kode VARCHAR(30) NULL,
            nama VARCHAR(150) NOT NULL,
            penanggung_jawab VARCHAR(150) NULL,
            keterangan TEXT NULL,
            created_at DATETIME NULL
        )$end",

        "CREATE TABLE periode (
            id $pk,
            nama VARCHAR(200) NOT NULL,
            tahun_anggaran VARCHAR(20) NOT NULL,
            tanggal_buka DATETIME NOT NULL,
            batas_pengajuan DATETIME NOT NULL,
            pagu_anggaran DECIMAL(18,2) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'aktif',
            keterangan TEXT NULL,
            created_by $fk NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        )$end",

        "CREATE TABLE pengajuan (
            id $pk,
            nomor VARCHAR(60) NOT NULL UNIQUE,
            periode_id $fk NOT NULL,
            jenis VARCHAR(20) NOT NULL DEFAULT 'umum',
            jurusan_id $fk NULL,
            unit VARCHAR(150) NULL,
            pengaju_id $fk NOT NULL,
            judul VARCHAR(255) NOT NULL,
            alasan TEXT NULL,
            prioritas VARCHAR(20) NOT NULL DEFAULT 'sedang',
            status VARCHAR(30) NOT NULL DEFAULT 'draft',
            total_diajukan DECIMAL(18,2) NOT NULL DEFAULT 0,
            total_disetujui DECIMAL(18,2) NOT NULL DEFAULT 0,
            tanggal_diajukan DATETIME NULL,
            kajur_id $fk NULL,
            tanggal_verifikasi_kajur DATETIME NULL,
            catatan_kajur TEXT NULL,
            sarpras_id $fk NULL,
            tanggal_verifikasi_sarpras DATETIME NULL,
            catatan_sarpras TEXT NULL,
            tanggal_realisasi DATETIME NULL,
            catatan_realisasi TEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (periode_id) REFERENCES periode(id),
            FOREIGN KEY (jurusan_id) REFERENCES jurusan(id),
            FOREIGN KEY (pengaju_id) REFERENCES users(id),
            FOREIGN KEY (kajur_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (sarpras_id) REFERENCES users(id) ON DELETE SET NULL
        )$end",

        "CREATE TABLE pengajuan_item (
            id $pk,
            pengajuan_id $fk NOT NULL,
            nama_barang VARCHAR(255) NOT NULL,
            jenis VARCHAR(20) NOT NULL DEFAULT 'barang',
            spesifikasi TEXT NULL,
            jumlah INT NOT NULL DEFAULT 1,
            satuan VARCHAR(30) NOT NULL DEFAULT 'unit',
            harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0,
            jumlah_disetujui INT NULL,
            keterangan TEXT NULL,
            FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE
        )$end",

        "CREATE TABLE pengajuan_log (
            id $pk,
            pengajuan_id $fk NOT NULL,
            user_id $fk NULL,
            aksi VARCHAR(40) NOT NULL,
            status_dari VARCHAR(30) NULL,
            status_ke VARCHAR(30) NULL,
            catatan TEXT NULL,
            created_at DATETIME NULL,
            FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )$end",

        "CREATE TABLE inventaris (
            id $pk,
            kode VARCHAR(60) NOT NULL UNIQUE,
            nama VARCHAR(255) NOT NULL,
            jenis VARCHAR(20) NOT NULL DEFAULT 'barang',
            kategori_id $fk NULL,
            lokasi_id $fk NULL,
            jurusan_id $fk NULL,
            merk VARCHAR(150) NULL,
            spesifikasi TEXT NULL,
            satuan VARCHAR(30) NOT NULL DEFAULT 'unit',
            jumlah_baik INT NOT NULL DEFAULT 0,
            jumlah_rusak_ringan INT NOT NULL DEFAULT 0,
            jumlah_rusak_berat INT NOT NULL DEFAULT 0,
            harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0,
            tahun_perolehan INT NULL,
            sumber_dana VARCHAR(100) NULL,
            keterangan TEXT NULL,
            pengajuan_item_id $fk NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
            FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE SET NULL,
            FOREIGN KEY (jurusan_id) REFERENCES jurusan(id) ON DELETE SET NULL,
            FOREIGN KEY (pengajuan_item_id) REFERENCES pengajuan_item(id) ON DELETE SET NULL
        )$end",

        'CREATE INDEX idx_pengajuan_status ON pengajuan(status)',
        'CREATE INDEX idx_pengajuan_periode ON pengajuan(periode_id)',
        'CREATE INDEX idx_pengajuan_pengaju ON pengajuan(pengaju_id)',
        'CREATE INDEX idx_pengajuan_jurusan ON pengajuan(jurusan_id)',
        'CREATE INDEX idx_item_pengajuan ON pengajuan_item(pengajuan_id)',
        'CREATE INDEX idx_log_pengajuan ON pengajuan_log(pengajuan_id)',
        'CREATE INDEX idx_inventaris_lokasi ON inventaris(lokasi_id)',
        'CREATE INDEX idx_inventaris_kategori ON inventaris(kategori_id)',
    ];
};
