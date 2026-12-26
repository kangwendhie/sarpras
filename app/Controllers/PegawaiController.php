<?php
declare(strict_types=1);

/** Data guru & karyawan (data pribadi), biodata, dan laporannya. */
final class PegawaiController
{
    public static function bolehKelola(): bool
    {
        return has_role(...ROLES_KEPEGAWAIAN_KELOLA);
    }

    private static function guardLihat(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_LIHAT);
    }

    private static function guardKelola(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_KELOLA);
    }

    /** Filter daftar pegawai dari GET. Status aktif: bawaan hanya yang aktif. */
    public static function filter(): array
    {
        $f = [
            'q'      => (string)query('q'),
            'jenis'  => (string)query('jenis'),
            'status' => (string)query('status'),
            'aktif'  => array_key_exists('aktif', $_GET) ? (string)query('aktif') : '1',
        ];
        $where = ['1 = 1'];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(p.nama LIKE ? OR p.nip LIKE ? OR p.nuptk LIKE ? OR p.jabatan LIKE ? OR p.mapel LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (isset(JENIS_PEGAWAI[$f['jenis']])) {
            $where[] = 'p.jenis = ?';
            $params[] = $f['jenis'];
        }
        if (isset(STATUS_PEGAWAI[$f['status']])) {
            $where[] = 'p.status_kepegawaian = ?';
            $params[] = $f['status'];
        }
        if ($f['aktif'] === '1' || $f['aktif'] === '0') {
            $where[] = 'p.aktif = ?';
            $params[] = (int)$f['aktif'];
        }
        return [implode(' AND ', $where), $params, $f];
    }

    public static function uraianFilter(array $f): array
    {
        $u = [];
        if (isset(JENIS_PEGAWAI[$f['jenis']])) {
            $u['Jenis'] = JENIS_PEGAWAI[$f['jenis']];
        }
        if (isset(STATUS_PEGAWAI[$f['status']])) {
            $u['Status kepegawaian'] = STATUS_PEGAWAI[$f['status']];
        }
        $u['Keadaan'] = ['1' => 'Aktif', '0' => 'Tidak aktif'][$f['aktif']] ?? 'Aktif & tidak aktif';
        if ($f['q'] !== '') {
            $u['Pencarian'] = $f['q'];
        }
        return $u;
    }

    private static function baseSql(string $where): string
    {
        return "SELECT p.*, j.kode AS jurusan_kode, j.nama AS jurusan_nama,
                       (SELECT COUNT(*) FROM sk_pengangkatan s WHERE s.pegawai_id = p.id) AS jml_skp,
                       (SELECT COUNT(*) FROM sk_mengajar m WHERE m.pegawai_id = p.id) AS jml_skm
                  FROM pegawai p LEFT JOIN jurusan j ON j.id = p.jurusan_id
                 WHERE $where ORDER BY p.jenis, p.nama";
    }

    public static function index(): void
    {
        self::guardLihat();
        [$where, $params, $f] = self::filter();
        $sql = self::baseSql($where);

        if (query('export') === 'csv') {
            $rows = [];
            foreach (DB::all($sql, $params) as $i => $p) {
                $rows[] = array_merge([$i + 1], PegawaiImpor::barisEkspor($p), [$p['jml_skp'], $p['jml_skm']]);
            }
            // Kolom sama dengan template impor, sehingga hasil ekspor bisa diubah lalu diimpor ulang.
            csv_download('data-guru-karyawan-' . date('Ymd') . '.csv',
                array_merge(['No'], PegawaiImpor::judulKolom(), ['Jumlah SK Pengangkatan', 'Jumlah SK Mengajar']), $rows);
        }

        $pg = paginate("SELECT COUNT(*) FROM pegawai p WHERE $where", $sql, $params, 25);
        $ringkas = DB::one("SELECT COUNT(*) AS total,
                                   COALESCE(SUM(CASE WHEN p.jenis = 'guru' THEN 1 ELSE 0 END), 0) AS guru,
                                   COALESCE(SUM(CASE WHEN p.jenis = 'karyawan' THEN 1 ELSE 0 END), 0) AS karyawan
                              FROM pegawai p WHERE $where", $params);
        view('pegawai/index', [
            'title'   => 'Data Guru & Karyawan',
            'pg'      => $pg,
            'f'       => $f,
            'ringkas' => $ringkas,
            'kelola'  => self::bolehKelola(),
            'mandiriBaru' => PegawaiLog::terbaruMandiri(),
        ]);
    }

    public static function lihat(): void
    {
        self::guardLihat();
        $p = self::ambil((int)query('id'));
        view('pegawai/lihat', [
            'title'  => nama_gelar($p),
            'p'      => $p,
            'skp'    => SkController::daftarPengangkatan((int)$p['id']),
            'skm'    => SkController::daftarMengajar((int)$p['id']),
            'kelola' => self::bolehKelola(),
            'akun'   => has_role('admin') ? AkunPegawaiController::akunPegawai($p) : null,
            'riwayat' => PegawaiLog::daftar((int)$p['id']),
            'mandiri' => false,
        ]);
    }

    public static function ambil(int $id): array
    {
        $p = DB::one('SELECT p.*, j.kode AS jurusan_kode, j.nama AS jurusan_nama FROM pegawai p LEFT JOIN jurusan j ON j.id = p.jurusan_id WHERE p.id = ?', [$id]);
        if (!$p) {
            abort(404, 'Data guru/karyawan tidak ditemukan.');
        }
        return $p;
    }

    public static function form(): void
    {
        self::guardKelola();
        $id = (int)query('id');
        $row = $id ? self::ambil($id) : null;
        $errors = [];
        $data = $row ?? ['jenis' => query('jenis') === 'karyawan' ? 'karyawan' : 'guru', 'jenis_kelamin' => 'L', 'status_kepegawaian' => 'honorer', 'aktif' => 1];

        if (is_post()) {
            [$data, $errors] = self::bacaInput($id);
            if (!$errors) {
                $errors = self::simpanFoto($data, $row);
            }
            if (!$errors) {
                $data['updated_at'] = now();
                if ($row) {
                    DB::update('pegawai', $data, 'id = ?', [$id]);
                    PegawaiLog::catat($id, $row, $data, 'form');
                    self::samakanAkun(array_merge($row, $data));
                    flash('success', 'Data ' . $data['nama'] . ' diperbarui.');
                } else {
                    $data['created_at'] = now();
                    $id = DB::insert('pegawai', $data);
                    flash('success', 'Data ' . $data['nama'] . ' ditambahkan. Lengkapi arsip SK di bawah ini.');
                }
                self::hapusFotoLama($data, $row);
                redirect('pegawai/lihat', ['id' => $id]);
            }
        }

        view('pegawai/form', [
            'title'   => $row ? 'Ubah Data ' . nama_gelar($row) : 'Tambah Guru / Karyawan',
            'row'     => $row,
            'data'    => $data,
            'errors'  => $errors,
            'jurusan' => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode'),
        ]);
    }

    /**
     * Baca isian formulir data pegawai. $kolom membatasi isian yang diambil (mis. untuk pembaruan mandiri).
     * @return array{0: array, 1: array<string,string>} [data, kesalahan]
     */
    public static function bacaInput(int $id, ?array $kolom = null, array $lama = []): array
    {
        $digit = static fn(string $k): ?string => ($v = preg_replace('/\D+/', '', (string)input($k))) !== '' ? $v : null;
        $teks = static fn(string $k, int $max = 150): ?string => ($v = mb_substr((string)input($k), 0, $max)) !== '' ? $v : null;
        $data = [
            'jenis'              => isset(JENIS_PEGAWAI[input('jenis')]) ? input('jenis') : 'guru',
            'nama'               => mb_substr((string)input('nama'), 0, 150),
            'gelar_depan'        => $teks('gelar_depan', 30),
            'gelar_belakang'     => $teks('gelar_belakang', 60),
            'nip'                => $digit('nip'),
            'nuptk'              => $digit('nuptk'),
            'nik'                => $digit('nik'),
            'jenis_kelamin'      => input('jenis_kelamin') === 'P' ? 'P' : 'L',
            'tempat_lahir'       => $teks('tempat_lahir', 100),
            'tanggal_lahir'      => tanggal_db(input('tanggal_lahir')),
            'agama'              => in_array(input('agama'), AGAMA, true) ? input('agama') : null,
            'status_kawin'       => in_array(input('status_kawin'), STATUS_KAWIN, true) ? input('status_kawin') : null,
            'alamat'             => $teks('alamat', 500),
            'telepon'            => $teks('telepon', 30),
            'email'              => $teks('email'),
            'pendidikan'         => in_array(input('pendidikan'), PENDIDIKAN, true) ? input('pendidikan') : null,
            'prodi'              => $teks('prodi'),
            'perguruan_tinggi'   => $teks('perguruan_tinggi'),
            'tahun_lulus'        => int_or_null(input('tahun_lulus')),
            'status_kepegawaian' => isset(STATUS_PEGAWAI[input('status_kepegawaian')]) ? input('status_kepegawaian') : 'honorer',
            'pangkat_golongan'   => $teks('pangkat_golongan', 60),
            'jabatan'            => $teks('jabatan', 100),
            'mapel'              => $teks('mapel'),
            'jurusan_id'         => int_or_null(input('jurusan_id')),
            'tmt_kerja'          => tanggal_db(input('tmt_kerja')),
            'aktif'              => input('aktif') ? 1 : 0,
            'keterangan'         => $teks('keterangan', 1000),
        ];
        if ($kolom !== null) {
            $data = array_intersect_key($data, array_flip($kolom));
        }
        // Validasi atas data lengkap (data lama + isian baru), agar aturan bersama tetap berlaku.
        $errors = self::validasi(array_merge($lama, $data), $id);
        foreach (['tanggal_lahir' => 'Tanggal lahir tidak valid.', 'tmt_kerja' => 'Tanggal tidak valid.'] as $k => $pesan) {
            if (array_key_exists($k, $data) && trim((string)input($k)) !== '' && $data[$k] === null) {
                $errors[$k] = $pesan;
            }
        }
        if (($data['jurusan_id'] ?? null) !== null && !DB::val('SELECT 1 FROM jurusan WHERE id = ?', [$data['jurusan_id']])) {
            $data['jurusan_id'] = null;
        }
        return [$data, $errors];
    }

    /**
     * Samakan nama bergelar, NIP, email, dan telepon pada akun pengguna yang terhubung ke data guru/karyawan ini
     * (tanda tangan laporan memakai nama & NIP akun). NIP akun dipertahankan bila NIP pegawai kosong.
     */
    public static function samakanAkun(array $p): void
    {
        DB::exec('UPDATE users SET nama = ?, nip = COALESCE(?, nip), email = ?, telepon = ?, updated_at = ? WHERE pegawai_id = ?',
            [mb_substr(nama_gelar($p), 0, 150), $p['nip'] ?? null, $p['email'] ?? null, $p['telepon'] ?? null, now(), (int)$p['id']]);
    }

    /** Simpan unggahan pas foto ke $data (atau tandai dihapus). Mengembalikan kesalahan bila ada. */
    public static function simpanFoto(array &$data, ?array $row): array
    {
        $foto = Arsip::simpan('foto', 'foto', ['jpg', 'png'], Arsip::MAKS_FOTO_MB);
        if (is_string($foto)) {
            return ['foto' => $foto];
        }
        if (is_array($foto)) {
            $data['foto'] = $foto[0];
        } elseif (input('hapus_foto') && !empty($row['foto'])) {
            $data['foto'] = null;
        }
        return [];
    }

    /** Hapus berkas foto lama dari disk setelah foto diganti/dihapus. */
    public static function hapusFotoLama(array $data, ?array $row): void
    {
        $lama = $row['foto'] ?? null;
        if (array_key_exists('foto', $data) && $lama && $lama !== $data['foto']) {
            Arsip::hapus($lama);
        }
    }

    /** Boleh melihat data pegawai ini: pengelola/pimpinan, atau pegawai itu sendiri. */
    private static function bolehLihat(int $id): bool
    {
        return has_role(...ROLES_KEPEGAWAIAN_LIHAT) || ($id > 0 && pegawai_saya_id() === $id);
    }

    /**
     * Aturan isian data pegawai yang dipakai bersama oleh formulir dan impor.
     * @return array<string,string> pesan kesalahan per kolom
     */
    public static function validasi(array $data, int $id = 0): array
    {
        $errors = [];
        if (trim((string)($data['nama'] ?? '')) === '') {
            $errors['nama'] = 'Nama wajib diisi.';
        }
        foreach (['nip' => [18, 'NIP'], 'nuptk' => [16, 'NUPTK'], 'nik' => [16, 'NIK']] as $k => [$len, $lbl]) {
            if (($data[$k] ?? null) === null) {
                continue;
            }
            if (strlen($data[$k]) !== $len) {
                $errors[$k] = "$lbl harus $len digit angka.";
            } elseif (DB::val("SELECT 1 FROM pegawai WHERE $k = ? AND id <> ?", [$data[$k], $id])) {
                $errors[$k] = "$lbl sudah dipakai oleh data lain.";
            }
        }
        if (($data['tanggal_lahir'] ?? null) !== null && $data['tanggal_lahir'] > date('Y-m-d')) {
            $errors['tanggal_lahir'] = 'Tanggal lahir tidak boleh di masa depan.';
        }
        if (($data['email'] ?? null) !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if (($data['tahun_lulus'] ?? null) !== null && ($data['tahun_lulus'] < 1950 || $data['tahun_lulus'] > (int)date('Y'))) {
            $errors['tahun_lulus'] = 'Tahun lulus tidak valid.';
        }
        return $errors;
    }

    public static function hapus(): void
    {
        self::guardKelola();
        if (!is_post()) {
            redirect('pegawai');
        }
        $p = self::ambil((int)input('id'));
        $berkas = array_merge(
            DB::all('SELECT berkas FROM sk_pengangkatan WHERE pegawai_id = ?', [$p['id']]),
            DB::all('SELECT berkas FROM sk_mengajar WHERE pegawai_id = ?', [$p['id']])
        );
        DB::tx(static function () use ($p) {
            DB::exec('DELETE FROM sk_pengangkatan WHERE pegawai_id = ?', [$p['id']]);
            DB::exec('DELETE FROM sk_mengajar WHERE pegawai_id = ?', [$p['id']]);
            DB::exec('UPDATE users SET pegawai_id = NULL WHERE pegawai_id = ?', [$p['id']]);
            DB::exec('DELETE FROM pegawai_log WHERE pegawai_id = ?', [$p['id']]);
            DB::exec('DELETE FROM pegawai WHERE id = ?', [$p['id']]);
        });
        Arsip::hapus($p['foto']);
        foreach ($berkas as $b) {
            Arsip::hapus($b['berkas']);
        }
        flash('success', 'Data ' . nama_gelar($p) . ' beserta arsip SK-nya telah dihapus.');
        redirect('pegawai');
    }

    /** Foto pegawai (hanya untuk pengguna yang berhak). */
    public static function foto(): void
    {
        if (!self::bolehLihat((int)query('id'))) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        $p = self::ambil((int)query('id'));
        Arsip::kirim($p['foto'], 'foto-' . $p['nama']);
    }

    /** Laporan: daftar guru & karyawan (cetak). */
    public static function cetak(): void
    {
        self::guardLihat();
        if (query('export') === 'csv') {
            self::index(); // ekspor CSV dengan filter yang sama (berhenti di dalam index)
        }
        [$where, $params, $f] = self::filter();
        $rows = DB::all(self::baseSql($where), $params);
        view('pegawai/cetak_daftar', [
            'title'       => 'Daftar Guru dan Karyawan',
            'rows'        => $rows,
            'uraian'      => self::uraianFilter($f),
            'orientation' => 'landscape',
            'kepsek'      => LaporanController::pejabat('kepsek'),
            'ktu'         => LaporanController::pejabat('kepala_tu'),
        ], 'print');
    }

    /** Laporan: biodata lengkap satu guru/karyawan beserta riwayat SK (cetak). */
    public static function biodata(): void
    {
        if (!self::bolehLihat((int)query('id'))) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        $p = self::ambil((int)query('id'));
        view('pegawai/cetak_biodata', [
            'title'  => 'Biodata ' . nama_gelar($p),
            'p'      => $p,
            'skp'    => SkController::daftarPengangkatan((int)$p['id']),
            'skm'    => SkController::daftarMengajar((int)$p['id']),
            'kepsek' => LaporanController::pejabat('kepsek'),
        ], 'print');
    }

    /** Halaman pusat laporan kepegawaian. */
    public static function laporan(): void
    {
        self::guardLihat();
        $ta = DB::all('SELECT DISTINCT tahun_ajaran FROM sk_mengajar');
        view('pegawai/laporan', [
            'title'    => 'Laporan Kepegawaian',
            'pegawai'  => DB::all('SELECT id, nama, gelar_depan, gelar_belakang, nip, jenis FROM pegawai ORDER BY jenis, nama'),
            'tahunAjaran' => pilihan_tahun_ajaran(array_column($ta, 'tahun_ajaran')),
        ]);
    }
}
