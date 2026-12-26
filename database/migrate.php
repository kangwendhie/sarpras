<?php
declare(strict_types=1);

/**
 * Pembaruan struktur database untuk instalasi yang sudah berjalan.
 * Dijalankan otomatis saat aplikasi dibuka bila versi database lebih lama dari DB_VERSI,
 * dan saat instalasi baru. Aman dijalankan berulang kali; data lama tidak diubah.
 */
function migrate_db(): void
{
    $versi = (int)(DB::val("SELECT nilai FROM pengaturan WHERE kunci = 'db_versi'") ?: 1);
    if ($versi >= DB_VERSI) {
        return;
    }
    $my  = DB::driver() === 'mysql';
    $pk  = $my ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk  = $my ? 'INT UNSIGNED' : 'INTEGER';
    $end = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $pdo = DB::pdo();

    if ($versi < 2) {
        // v2: riwayat perubahan kondisi barang (dari pindai QR atau formulir ubah).
        $pdo->exec("CREATE TABLE IF NOT EXISTS inventaris_log (
            id $pk,
            inventaris_id $fk NOT NULL,
            user_id $fk NULL,
            sumber VARCHAR(20) NOT NULL DEFAULT 'form',
            baik_lama INT NOT NULL DEFAULT 0,
            rusak_ringan_lama INT NOT NULL DEFAULT 0,
            rusak_berat_lama INT NOT NULL DEFAULT 0,
            baik_baru INT NOT NULL DEFAULT 0,
            rusak_ringan_baru INT NOT NULL DEFAULT 0,
            rusak_berat_baru INT NOT NULL DEFAULT 0,
            catatan TEXT NULL,
            created_at DATETIME NULL,
            " . ($my ? 'INDEX idx_invlog_inventaris (inventaris_id),' : '') . "
            FOREIGN KEY (inventaris_id) REFERENCES inventaris(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )$end");
        if (!$my) {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_invlog_inventaris ON inventaris_log(inventaris_id)');
        }
    }

    if ($versi < 3) {
        // v3: kepegawaian (data guru & karyawan, arsip SK pengangkatan & SK mengajar).
        $pdo->exec("CREATE TABLE IF NOT EXISTS pegawai (
            id $pk,
            jenis VARCHAR(20) NOT NULL DEFAULT 'guru',
            nama VARCHAR(150) NOT NULL,
            gelar_depan VARCHAR(30) NULL,
            gelar_belakang VARCHAR(60) NULL,
            nip VARCHAR(30) NULL,
            nuptk VARCHAR(30) NULL,
            nik VARCHAR(20) NULL,
            jenis_kelamin CHAR(1) NOT NULL DEFAULT 'L',
            tempat_lahir VARCHAR(100) NULL,
            tanggal_lahir DATE NULL,
            agama VARCHAR(20) NULL,
            status_kawin VARCHAR(20) NULL,
            alamat TEXT NULL,
            telepon VARCHAR(30) NULL,
            email VARCHAR(150) NULL,
            pendidikan VARCHAR(10) NULL,
            prodi VARCHAR(150) NULL,
            perguruan_tinggi VARCHAR(150) NULL,
            tahun_lulus INT NULL,
            status_kepegawaian VARCHAR(20) NOT NULL DEFAULT 'honorer',
            pangkat_golongan VARCHAR(60) NULL,
            jabatan VARCHAR(100) NULL,
            mapel VARCHAR(150) NULL,
            jurusan_id $fk NULL,
            tmt_kerja DATE NULL,
            aktif INT NOT NULL DEFAULT 1,
            foto VARCHAR(255) NULL,
            keterangan TEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            FOREIGN KEY (jurusan_id) REFERENCES jurusan(id) ON DELETE SET NULL
        )$end");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sk_pengangkatan (
            id $pk,
            pegawai_id $fk NOT NULL,
            jenis_sk VARCHAR(20) NOT NULL,
            nomor_sk VARCHAR(100) NOT NULL,
            tanggal_sk DATE NULL,
            tmt DATE NULL,
            pejabat VARCHAR(150) NULL,
            pangkat_golongan VARCHAR(60) NULL,
            jabatan VARCHAR(100) NULL,
            keterangan TEXT NULL,
            berkas VARCHAR(255) NULL,
            berkas_nama VARCHAR(255) NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            " . ($my ? 'INDEX idx_skp_pegawai (pegawai_id),' : '') . "
            FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
        )$end");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sk_mengajar (
            id $pk,
            pegawai_id $fk NOT NULL,
            tahun_ajaran VARCHAR(9) NOT NULL,
            semester VARCHAR(10) NOT NULL,
            nomor_sk VARCHAR(100) NOT NULL,
            tanggal_sk DATE NULL,
            mapel VARCHAR(255) NOT NULL,
            kelas VARCHAR(255) NULL,
            jjm INT NOT NULL DEFAULT 0,
            tugas_tambahan VARCHAR(150) NULL,
            keterangan TEXT NULL,
            berkas VARCHAR(255) NULL,
            berkas_nama VARCHAR(255) NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            " . ($my ? 'INDEX idx_skm_pegawai (pegawai_id), INDEX idx_skm_ta (tahun_ajaran, semester),' : '') . "
            FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
        )$end");
        if (!$my) {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_skp_pegawai ON sk_pengangkatan(pegawai_id)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_skm_pegawai ON sk_mengajar(pegawai_id)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_skm_ta ON sk_mengajar(tahun_ajaran, semester)');
        }
    }

    if ($versi < 4) {
        // v4: akun pengguna terhubung ke data guru/karyawan & kewajiban ganti kata sandi awal.
        $ada = $my
            ? array_column(DB::all('SHOW COLUMNS FROM users'), 'Field')
            : array_column(DB::all('PRAGMA table_info(users)'), 'name');
        if (!in_array('pegawai_id', $ada, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN pegawai_id $fk NULL");
        }
        if (!in_array('wajib_ganti_password', $ada, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN wajib_ganti_password INT NOT NULL DEFAULT 0');
        }
        if ($my) {
            $idx = array_column(DB::all('SHOW INDEX FROM users'), 'Key_name');
            if (!in_array('idx_users_pegawai', $idx, true)) {
                $pdo->exec('CREATE INDEX idx_users_pegawai ON users(pegawai_id)');
            }
        } else {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_users_pegawai ON users(pegawai_id)');
        }
    }

    if ($versi < 5) {
        // v5: riwayat perubahan data guru/karyawan (termasuk yang diperbarui sendiri oleh pegawai).
        $pdo->exec("CREATE TABLE IF NOT EXISTS pegawai_log (
            id $pk,
            pegawai_id $fk NOT NULL,
            user_id $fk NULL,
            sumber VARCHAR(20) NOT NULL DEFAULT 'form',
            perubahan TEXT NOT NULL,
            created_at DATETIME NULL,
            " . ($my ? 'INDEX idx_pegawai_log (pegawai_id), INDEX idx_pegawai_log_waktu (sumber, created_at),' : '') . "
            FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )$end");
        if (!$my) {
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_pegawai_log ON pegawai_log(pegawai_id)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_pegawai_log_waktu ON pegawai_log(sumber, created_at)');
        }
    }

    if ($versi < 6) {
        // v6: SK dapat dimasukkan sendiri oleh guru/karyawan, lalu diverifikasi Kepala TU.
        foreach (['sk_pengangkatan', 'sk_mengajar'] as $tabel) {
            $ada = $my
                ? array_column(DB::all("SHOW COLUMNS FROM $tabel"), 'Field')
                : array_column(DB::all("PRAGMA table_info($tabel)"), 'name');
            $kolom = [
                'status'             => "VARCHAR(20) NOT NULL DEFAULT 'terverifikasi'",
                'diinput_oleh'       => "$fk NULL",
                'diverifikasi_oleh'  => "$fk NULL",
                'diverifikasi_at'    => 'DATETIME NULL',
                'catatan_verifikasi' => 'TEXT NULL',
            ];
            foreach ($kolom as $k => $def) {
                if (!in_array($k, $ada, true)) {
                    $pdo->exec("ALTER TABLE $tabel ADD COLUMN $k $def");
                }
            }
        }
    }

    if ($versi < 7) {
        // v7: penghitung penomoran otomatis (kode inventaris, nomor pengajuan) yang formatnya dapat diatur.
        $pdo->exec("CREATE TABLE IF NOT EXISTS penomoran (
            jenis VARCHAR(30) NOT NULL,
            lingkup VARCHAR(60) NOT NULL,
            terakhir INT NOT NULL DEFAULT 0,
            updated_at DATETIME NULL,
            PRIMARY KEY (jenis, lingkup)
        )$end");
    }

    if (DB::val("SELECT 1 FROM pengaturan WHERE kunci = 'db_versi'")) {
        DB::update('pengaturan', ['nilai' => (string)DB_VERSI], 'kunci = ?', ['db_versi']);
    } else {
        DB::insert('pengaturan', ['kunci' => 'db_versi', 'nilai' => (string)DB_VERSI]);
    }
}
