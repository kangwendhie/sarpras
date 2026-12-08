<?php
/**
 * Konfigurasi aplikasi SIM Sarpras.
 *
 * Salin file ini menjadi `config.php` lalu sesuaikan. Bila `config.php`
 * tidak ada, aplikasi memakai file ini (SQLite, tanpa pengaturan tambahan).
 */
return [
    'app_name' => 'SIM Sarpras Sekolah',
    'timezone' => 'Asia/Jakarta',
    'debug'    => false,

    'db' => [
        // 'sqlite' (tanpa server database) atau 'mysql' (MySQL / MariaDB)
        'driver'      => 'sqlite',
        'sqlite_path' => __DIR__ . '/storage/sarpras.sqlite',

        // Dipakai bila driver = 'mysql'. Buat database-nya terlebih dahulu.
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'sarpras',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
];
