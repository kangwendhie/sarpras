<?php
declare(strict_types=1);

/** Data master: kategori, lokasi/ruangan, jurusan. */
final class MasterController
{
    private const TABS = [
        'kategori' => ['label' => 'Kategori', 'icon' => 'tags', 'roles' => ['sarpras', 'admin']],
        'lokasi'   => ['label' => 'Lokasi / Ruangan', 'icon' => 'geo-alt', 'roles' => ['sarpras', 'admin']],
        'jurusan'  => ['label' => 'Jurusan', 'icon' => 'mortarboard', 'roles' => ['admin']],
    ];

    private static function tab(string $tab): string
    {
        if (!isset(self::TABS[$tab])) {
            $tab = 'kategori';
        }
        require_role(...self::TABS[$tab]['roles']);
        return $tab;
    }

    public static function index(): void
    {
        $tab = self::tab((string)query('tab', 'kategori'));
        $rows = match ($tab) {
            'kategori' => DB::all('SELECT k.*, (SELECT COUNT(*) FROM inventaris i WHERE i.kategori_id = k.id) AS dipakai FROM kategori k ORDER BY k.nama'),
            'lokasi'   => DB::all('SELECT l.*, (SELECT COUNT(*) FROM inventaris i WHERE i.lokasi_id = l.id) AS dipakai FROM lokasi l ORDER BY l.nama'),
            'jurusan'  => DB::all('SELECT j.*, (SELECT COUNT(*) FROM users u WHERE u.jurusan_id = j.id) AS pengguna,
                                          (SELECT COUNT(*) FROM pegawai g WHERE g.jurusan_id = j.id) AS pegawai,
                                          (SELECT COUNT(*) FROM inventaris i WHERE i.jurusan_id = j.id) AS inventaris,
                                          (SELECT COUNT(*) FROM pengajuan p WHERE p.jurusan_id = j.id) AS dipakai FROM jurusan j ORDER BY j.kode'),
        };
        $edit = null;
        if ($id = (int)query('id')) {
            $edit = DB::one("SELECT * FROM $tab WHERE id = ?", [$id]);
        }
        $tabs = array_filter(self::TABS, static fn($t) => has_role(...$t['roles']));
        view('master/index', ['title' => 'Data Master', 'tab' => $tab, 'tabs' => $tabs, 'rows' => $rows, 'edit' => $edit,
            'errors' => $_SESSION['master_errors'] ?? [], 'old' => $_SESSION['master_old'] ?? []]);
        unset($_SESSION['master_errors'], $_SESSION['master_old']);
    }

    public static function simpan(): void
    {
        $tab = self::tab((string)input('tab'));
        $id = (int)input('id');
        $errors = [];
        $data = match ($tab) {
            'kategori' => ['nama' => (string)input('nama'), 'keterangan' => input('keterangan') ?: null],
            'lokasi'   => ['kode' => input('kode') ?: null, 'nama' => (string)input('nama'),
                           'penanggung_jawab' => input('penanggung_jawab') ?: null, 'keterangan' => input('keterangan') ?: null],
            'jurusan'  => ['kode' => strtoupper((string)input('kode')), 'nama' => (string)input('nama')],
        };
        if ($data['nama'] === '') {
            $errors['nama'] = 'Nama wajib diisi.';
        }
        if ($tab === 'jurusan') {
            if (!preg_match('/^[A-Z0-9]{2,10}$/', $data['kode'])) {
                $errors['kode'] = 'Kode jurusan 2–10 huruf/angka tanpa spasi, mis. TKJ.';
            } elseif (DB::val('SELECT 1 FROM jurusan WHERE kode = ? AND id <> ?', [$data['kode'], $id])) {
                $errors['kode'] = 'Kode jurusan sudah dipakai.';
            }
        }
        if ($errors) {
            $_SESSION['master_errors'] = $errors;
            $_SESSION['master_old'] = $data;
            redirect('master', ['tab' => $tab, 'id' => $id ?: null]);
        }
        if ($id) {
            DB::update($tab, $data, 'id = ?', [$id]);
            flash('success', self::TABS[$tab]['label'] . ' "' . $data['nama'] . '" diperbarui.');
        } else {
            DB::insert($tab, $data + ['created_at' => now()]);
            flash('success', self::TABS[$tab]['label'] . ' "' . $data['nama'] . '" ditambahkan.');
        }
        redirect('master', ['tab' => $tab]);
    }

    public static function hapus(): void
    {
        $tab = self::tab((string)input('tab'));
        $id = (int)input('id');
        $row = DB::one("SELECT * FROM $tab WHERE id = ?", [$id]);
        if (!$row) {
            redirect('master', ['tab' => $tab]);
        }
        if ($tab === 'jurusan') {
            // Jangan sampai inventaris/guru jurusan ini diam-diam berubah menjadi "Umum"/tanpa jurusan.
            $dipakai = 0;
            foreach (['pengajuan', 'users', 'pegawai', 'inventaris'] as $t) {
                $dipakai += (int)DB::val("SELECT COUNT(*) FROM $t WHERE jurusan_id = ?", [$id]);
            }
            if ($dipakai > 0) {
                flash('danger', 'Jurusan "' . $row['nama'] . '" tidak dapat dihapus karena masih dipakai oleh pengguna, guru/karyawan, inventaris, atau pengajuan.');
                redirect('master', ['tab' => $tab]);
            }
        }
        // Kategori/lokasi: inventaris terkait menjadi "tanpa kategori/lokasi" (ON DELETE SET NULL).
        DB::exec("DELETE FROM $tab WHERE id = ?", [$id]);
        flash('success', self::TABS[$tab]['label'] . ' "' . $row['nama'] . '" dihapus.');
        redirect('master', ['tab' => $tab]);
    }
}
