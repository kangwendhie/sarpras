<?php
declare(strict_types=1);

/** Data awal wajib: pengaturan (kosong, diisi admin) & akun administrator. Tidak ada data contoh. */
function seed_default(string $adminPassword): void
{
    $settings = [
        'nama_sekolah'  => '',
        'alamat'        => '',
        'kota'          => '',
        'telepon'       => '',
        'email'         => '',
        'website'       => '',
        'kepsek_nama'   => '',
        'kepsek_nip'    => '',
        'logo'          => '',
    ];
    foreach ($settings as $k => $v) {
        DB::insert('pengaturan', ['kunci' => $k, 'nilai' => $v]);
    }
    DB::insert('users', [
        'nama'       => 'Administrator',
        'username'   => 'admin',
        'password'   => password_hash($adminPassword, PASSWORD_DEFAULT),
        'role'       => 'admin',
        'unit'       => 'Administrator Sistem',
        'aktif'      => 1,
        'created_at' => now(),
    ]);
}
