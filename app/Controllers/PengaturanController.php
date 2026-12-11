<?php
declare(strict_types=1);

final class PengaturanController
{
    private const KEYS = ['nama_sekolah', 'alamat', 'kota', 'telepon', 'email', 'website', 'kepsek_nama', 'kepsek_nip'];

    public static function index(): void
    {
        require_role('admin');
        $errors = [];
        if (is_post()) {
            $vals = [];
            foreach (self::KEYS as $k) {
                $vals[$k] = (string)input($k);
            }
            $vals['demo'] = input('demo') ? '1' : '0';
            $vals['qr_publik'] = input('qr_publik') ? '1' : '0';
            $vals['base_url'] = rtrim((string)input('base_url'), '/');
            if ($vals['base_url'] !== '' && (!preg_match('~^https?://~i', $vals['base_url']) || !filter_var($vals['base_url'], FILTER_VALIDATE_URL))) {
                $errors['base_url'] = 'URL harus diawali http:// atau https://, mis. http://192.168.1.10/sarpras';
            }
            if ($vals['nama_sekolah'] === '') {
                $errors['nama_sekolah'] = 'Nama sekolah wajib diisi.';
            }
            if ($vals['email'] !== '' && !filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Format email tidak valid.';
            }

            $file = $_FILES['logo'] ?? null;
            if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
                $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
                if (!$info || !$ext) {
                    $errors['logo'] = 'Logo harus berupa gambar PNG, JPG, GIF atau WEBP.';
                } elseif ($file['size'] > 1024 * 1024) {
                    $errors['logo'] = 'Ukuran logo maksimal 1 MB.';
                } else {
                    $name = 'logo-' . bin2hex(random_bytes(6)) . '.' . $ext;
                    $dir = BASE_PATH . '/assets/uploads';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
                        self::hapusLogoLama();
                        $vals['logo'] = 'assets/uploads/' . $name;
                    } else {
                        $errors['logo'] = 'Logo gagal diunggah. Periksa izin folder assets/uploads.';
                    }
                }
            } elseif (input('hapus_logo')) {
                self::hapusLogoLama();
                $vals['logo'] = '';
            }

            if (!$errors) {
                DB::tx(static function () use ($vals) {
                    foreach ($vals as $k => $v) {
                        if (DB::val('SELECT 1 FROM pengaturan WHERE kunci = ?', [$k])) {
                            DB::update('pengaturan', ['nilai' => $v], 'kunci = ?', [$k]);
                        } else {
                            DB::insert('pengaturan', ['kunci' => $k, 'nilai' => $v]);
                        }
                    }
                });
                flash('success', 'Pengaturan sekolah disimpan.');
                redirect('pengaturan');
            }
        }
        $data = [];
        foreach ([...self::KEYS, 'logo', 'demo', 'qr_publik', 'base_url'] as $k) {
            $data[$k] = is_post() && $k !== 'logo' ? (string)input($k) : setting($k);
        }
        view('pengaturan/index', ['title' => 'Pengaturan Sekolah', 'data' => $data, 'errors' => $errors]);
    }

    private static function hapusLogoLama(): void
    {
        $old = setting('logo');
        if ($old !== '' && str_starts_with($old, 'assets/uploads/') && !str_contains($old, '..')) {
            @unlink(BASE_PATH . '/' . $old);
        }
    }
}
