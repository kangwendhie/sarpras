<?php
declare(strict_types=1);

final class AuthController
{
    public static function login(): void
    {
        if (user()) {
            redirect('dashboard');
        }
        $error = null;
        $username = '';
        if (is_post()) {
            $username = (string)input('username');
            $lock = (int)($_SESSION['login_lock'] ?? 0);
            if ($lock > time()) {
                $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ($lock - time()) . ' detik.';
            } elseif (Auth::attempt($username, (string)($_POST['password'] ?? ''))) {
                unset($_SESSION['login_fail'], $_SESSION['login_lock']);
                flash('success', 'Selamat datang, ' . rtrim(user()['nama'], '.') . '.');
                $intended = (string)($_SESSION['intended'] ?? '');
                unset($_SESSION['intended']);
                if (preg_match('/^r=[a-z\/]+(&[A-Za-z0-9_\[\]%=&.+-]*)?$/', $intended) && !str_starts_with($intended, 'r=login')) {
                    header('Location: index.php?' . $intended);
                    exit;
                }
                redirect('dashboard');
            } else {
                $_SESSION['login_fail'] = (int)($_SESSION['login_fail'] ?? 0) + 1;
                if ($_SESSION['login_fail'] >= 5) {
                    $_SESSION['login_lock'] = time() + 60;
                    $_SESSION['login_fail'] = 0;
                }
                $error = 'Nama pengguna atau kata sandi salah.';
            }
        }
        view('auth/login', ['title' => 'Masuk', 'error' => $error, 'username' => $username], 'blank');
    }

    public static function logout(): void
    {
        if (is_post()) {
            Auth::logout();
            session_start();
            flash('success', 'Anda telah keluar.');
        }
        redirect('login');
    }

    public static function profil(): void
    {
        $u = user();
        $errors = [];
        if (is_post()) {
            $aksi = input('aksi');
            if ($aksi === 'profil' && pegawai_saya_id()) {
                // Akun yang terhubung ke data guru/karyawan: data diri diperbarui lewat Data Pribadi Saya.
                redirect('data-saya/ubah');
            } elseif ($aksi === 'profil') {
                $nama = (string)input('nama');
                if ($nama === '') {
                    $errors['nama'] = 'Nama wajib diisi.';
                }
                $email = (string)input('email');
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors['email'] = 'Format email tidak valid.';
                }
                if (!$errors) {
                    DB::update('users', [
                        'nama' => $nama, 'nip' => input('nip') ?: null, 'email' => $email ?: null,
                        'telepon' => input('telepon') ?: null, 'updated_at' => now(),
                    ], 'id = ?', [$u['id']]);
                    flash('success', 'Profil berhasil diperbarui.');
                    redirect('profil');
                }
            } elseif ($aksi === 'password') {
                $lama = (string)($_POST['password_lama'] ?? '');
                $baru = (string)($_POST['password_baru'] ?? '');
                if (!password_verify($lama, $u['password'])) {
                    $errors['password_lama'] = 'Kata sandi lama tidak sesuai.';
                }
                if (strlen($baru) < 6) {
                    $errors['password_baru'] = 'Kata sandi baru minimal 6 karakter.';
                } elseif ($baru === PASSWORD_AWAL || $baru === $lama) {
                    $errors['password_baru'] = 'Gunakan kata sandi baru yang berbeda dari kata sandi lama.';
                } elseif ($baru !== (string)($_POST['password_konfirmasi'] ?? '')) {
                    $errors['password_konfirmasi'] = 'Konfirmasi kata sandi tidak sama.';
                }
                if (!$errors) {
                    DB::update('users', ['password' => password_hash($baru, PASSWORD_DEFAULT), 'wajib_ganti_password' => 0,
                        'updated_at' => now()], 'id = ?', [$u['id']]);
                    session_regenerate_id(true);
                    if (!empty($u['wajib_ganti_password'])) {
                        flash('success', 'Kata sandi berhasil diubah. Selamat menggunakan aplikasi.');
                        redirect('dashboard');
                    }
                    flash('success', 'Kata sandi berhasil diubah.');
                    redirect('profil');
                }
            }
        }
        view('auth/profil', ['title' => 'Profil Saya', 'u' => array_merge($u, is_post() && input('aksi') === 'profil'
            ? array_map('strval', array_intersect_key($_POST, array_flip(['nama', 'nip', 'email', 'telepon']))) : []), 'errors' => $errors]);
    }
}
