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

    if (DB::val("SELECT 1 FROM pengaturan WHERE kunci = 'db_versi'")) {
        DB::update('pengaturan', ['nilai' => (string)DB_VERSI], 'kunci = ?', ['db_versi']);
    } else {
        DB::insert('pengaturan', ['kunci' => 'db_versi', 'nilai' => (string)DB_VERSI]);
    }
}
