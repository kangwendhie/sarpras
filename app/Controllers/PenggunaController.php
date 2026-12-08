<?php
declare(strict_types=1);

final class PenggunaController
{
    public static function index(): void
    {
        require_role('admin');
        $where = ['1 = 1'];
        $params = [];
        $f = ['q' => (string)query('q'), 'role' => (string)query('role'), 'jurusan_id' => (string)query('jurusan_id')];
        if ($f['q'] !== '') {
            $where[] = '(u.nama LIKE ? OR u.username LIKE ? OR u.nip LIKE ? OR u.unit LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (isset(ROLES[$f['role']])) {
            $where[] = 'u.role = ?';
            $params[] = $f['role'];
        }
        if ($f['jurusan_id'] !== '') {
            $where[] = 'u.jurusan_id = ?';
            $params[] = (int)$f['jurusan_id'];
        }
        $w = implode(' AND ', $where);
        $pg = paginate("SELECT COUNT(*) FROM users u WHERE $w",
            "SELECT u.*, j.kode AS jurusan_kode FROM users u LEFT JOIN jurusan j ON j.id = u.jurusan_id WHERE $w ORDER BY u.aktif DESC, u.role, u.nama",
            $params, 25);
        view('pengguna/index', ['title' => 'Pengguna', 'pg' => $pg, 'f' => $f, 'jurusan' => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode')]);
    }

    public static function form(): void
    {
        require_role('admin');
        $id = (int)query('id');
        $row = $id ? DB::one('SELECT * FROM users WHERE id = ?', [$id]) : null;
        if ($id && !$row) {
            abort(404, 'Pengguna tidak ditemukan.');
        }
        $errors = [];
        $data = $row ?? ['role' => 'guru', 'aktif' => 1];

        if (is_post()) {
            $data = [
                'nama'       => (string)input('nama'),
                'nip'        => input('nip') ?: null,
                'username'   => strtolower((string)input('username')),
                'role'       => (string)input('role'),
                'jurusan_id' => int_or_null(input('jurusan_id')),
                'unit'       => input('unit') ?: null,
                'email'      => input('email') ?: null,
                'telepon'    => input('telepon') ?: null,
                'aktif'      => input('aktif') ? 1 : 0,
            ];
            $password = (string)($_POST['password'] ?? '');
            if ($data['nama'] === '') {
                $errors['nama'] = 'Nama wajib diisi.';
            }
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $data['username'])) {
                $errors['username'] = 'Nama pengguna 3–50 karakter: huruf kecil, angka, titik, garis bawah atau minus.';
            } elseif (DB::val('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$data['username'], $id])) {
                $errors['username'] = 'Nama pengguna sudah dipakai.';
            }
            if (!isset(ROLES[$data['role']])) {
                $errors['role'] = 'Pilih peran pengguna.';
            }
            if (!in_array($data['role'], ['guru', 'kajur'], true)) {
                $data['jurusan_id'] = null;
            } elseif ($data['role'] === 'kajur' && !$data['jurusan_id']) {
                $errors['jurusan_id'] = 'Ketua jurusan wajib memiliki jurusan.';
            }
            if ($data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Format email tidak valid.';
            }
            if (!$row && strlen($password) < 6) {
                $errors['password'] = 'Kata sandi minimal 6 karakter.';
            } elseif ($row && $password !== '' && strlen($password) < 6) {
                $errors['password'] = 'Kata sandi minimal 6 karakter.';
            }
            if ($row && (int)$row['id'] === uid() && ($data['role'] !== 'admin' || !$data['aktif'])) {
                $errors['role'] = 'Anda tidak dapat menurunkan peran atau menonaktifkan akun sendiri.';
            }
            if (!$errors) {
                if ($password !== '') {
                    $data['password'] = password_hash($password, PASSWORD_DEFAULT);
                }
                $data['updated_at'] = now();
                if ($row) {
                    DB::update('users', $data, 'id = ?', [$id]);
                    flash('success', 'Pengguna "' . $data['nama'] . '" diperbarui.');
                } else {
                    $data['created_at'] = now();
                    DB::insert('users', $data);
                    flash('success', 'Pengguna "' . $data['nama'] . '" ditambahkan.');
                }
                redirect('pengguna');
            }
        }
        view('pengguna/form', ['title' => $row ? 'Ubah Pengguna' : 'Tambah Pengguna', 'row' => $row, 'data' => $data,
            'errors' => $errors, 'jurusan' => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode')]);
    }

    public static function hapus(): void
    {
        require_role('admin');
        $id = (int)input('id');
        $row = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$row) {
            redirect('pengguna');
        }
        if ($id === uid()) {
            flash('danger', 'Anda tidak dapat menghapus akun sendiri.');
        } elseif ((int)DB::val('SELECT COUNT(*) FROM pengajuan WHERE pengaju_id = ?', [$id]) > 0) {
            flash('warning', 'Pengguna "' . $row['nama'] . '" memiliki riwayat pengajuan sehingga tidak dapat dihapus. Nonaktifkan akunnya melalui menu Ubah.');
        } else {
            DB::exec('DELETE FROM users WHERE id = ?', [$id]);
            flash('success', 'Pengguna "' . $row['nama'] . '" dihapus.');
        }
        redirect('pengguna');
    }
}
