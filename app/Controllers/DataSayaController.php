<?php
declare(strict_types=1);

/**
 * Data Pribadi Saya: guru/karyawan melihat dan memperbarui data pribadinya sendiri
 * (akun harus terhubung ke data guru & karyawan). Status aktif dan catatan internal tetap dikelola Kepala TU.
 */
final class DataSayaController
{
    public static function index(): void
    {
        $p = self::milikSaya();
        view('pegawai/lihat', [
            'title'   => 'Data Pribadi Saya',
            'p'       => $p,
            'skp'     => SkController::daftarPengangkatan((int)$p['id']),
            'skm'     => SkController::daftarMengajar((int)$p['id']),
            'kelola'  => false,
            'akun'    => null,
            'riwayat' => [],
            'mandiri' => true,
            'kosong'  => self::belumDiisi($p),
        ]);
    }

    public static function ubah(): void
    {
        $row = self::milikSaya();
        $id = (int)$row['id'];
        $data = $row;
        $errors = [];

        if (is_post()) {
            [$baru, $errors] = PegawaiController::bacaInput($id, KOLOM_PEGAWAI_MANDIRI, $row);
            if (!$errors) {
                $errors = PegawaiController::simpanFoto($baru, $row);
            }
            if (!$errors) {
                $baru['updated_at'] = now();
                DB::tx(static function () use ($id, $row, $baru) {
                    DB::update('pegawai', $baru, 'id = ?', [$id]);
                    PegawaiLog::catat($id, $row, $baru, 'mandiri');
                    // Samakan nama bergelar, email, dan telepon di akun pengguna.
                    $p = array_merge($row, $baru);
                    DB::update('users', ['nama' => mb_substr(nama_gelar($p), 0, 150), 'email' => $p['email'], 'telepon' => $p['telepon'],
                        'updated_at' => now()], 'id = ?', [uid()]);
                });
                PegawaiController::hapusFotoLama($baru, $row);
                flash('success', 'Data pribadi Anda berhasil diperbarui.');
                redirect('data-saya');
            }
            $data = array_merge($row, $baru);
        }

        view('pegawai/form', [
            'title'   => 'Perbarui Data Pribadi',
            'row'     => $row,
            'data'    => $data,
            'errors'  => $errors,
            'jurusan' => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode'),
            'mandiri' => true,
        ]);
    }

    /** Data guru/karyawan milik pengguna yang sedang masuk; 404 bila akunnya tidak terhubung. */
    private static function milikSaya(): array
    {
        $id = pegawai_saya_id();
        $p = $id ? DB::one('SELECT p.*, j.kode AS jurusan_kode, j.nama AS jurusan_nama FROM pegawai p
                             LEFT JOIN jurusan j ON j.id = p.jurusan_id WHERE p.id = ?', [$id]) : null;
        if (!$p) {
            abort(404, 'Akun Anda belum terhubung ke data guru & karyawan. Hubungi Kepala Tata Usaha atau Administrator.');
        }
        return $p;
    }

    /** Isian penting yang masih kosong (untuk pengingat). @return string[] label */
    public static function belumDiisi(array $p): array
    {
        $penting = ['nik', 'tempat_lahir', 'tanggal_lahir', 'agama', 'pendidikan', 'telepon', 'alamat'];
        $kosong = [];
        foreach ($penting as $k) {
            if (($p[$k] ?? null) === null || $p[$k] === '') {
                $kosong[] = PegawaiLog::label($k);
            }
        }
        return $kosong;
    }

    /** Pengingat di dasbor: isian penting yang belum diisi (kosong bila akun tidak terhubung). */
    public static function pengingat(): array
    {
        $id = pegawai_saya_id();
        $p = $id ? DB::one('SELECT * FROM pegawai WHERE id = ?', [$id]) : null;
        return $p ? self::belumDiisi($p) : [];
    }
}
