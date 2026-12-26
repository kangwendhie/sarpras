<?php
declare(strict_types=1);

/** Arsip SK pengangkatan dan SK mengajar (pembagian tugas mengajar) guru & karyawan. */
final class SkController
{
    private const JENIS = [
        'pengangkatan' => ['tabel' => 'sk_pengangkatan', 'label' => 'SK Pengangkatan'],
        'mengajar'     => ['tabel' => 'sk_mengajar', 'label' => 'SK Mengajar'],
    ];

    public static function daftarPengangkatan(int $pegawaiId): array
    {
        return DB::all('SELECT * FROM sk_pengangkatan WHERE pegawai_id = ? ORDER BY COALESCE(tmt, tanggal_sk) DESC, id DESC', [$pegawaiId]);
    }

    public static function daftarMengajar(int $pegawaiId): array
    {
        return DB::all("SELECT * FROM sk_mengajar WHERE pegawai_id = ? ORDER BY tahun_ajaran DESC, CASE semester WHEN 'genap' THEN 0 ELSE 1 END, id DESC", [$pegawaiId]);
    }

    private static function pilihanPegawai(bool $hanyaGuru = false): array
    {
        return DB::all('SELECT id, nama, gelar_depan, gelar_belakang, nip, jenis, aktif FROM pegawai'
            . ($hanyaGuru ? " WHERE jenis = 'guru'" : '') . ' ORDER BY aktif DESC, jenis, nama');
    }

    /** Arah kembali setelah simpan/hapus: halaman detail pegawai atau daftar SK. */
    private static function kembali(string $jenis, int $pegawaiId): never
    {
        if (input('kembali', query('kembali')) === 'pegawai' && $pegawaiId) {
            redirect('pegawai/lihat', ['id' => $pegawaiId]);
        }
        redirect('sk/' . $jenis);
    }

    /* ================= SK Pengangkatan ================= */

    private static function filterPengangkatan(): array
    {
        $f = [
            'q'          => (string)query('q'),
            'jenis_sk'   => (string)query('jenis_sk'),
            'jenis'      => (string)query('jenis'),
            'tahun'      => (string)query('tahun'),
            'status'     => (string)query('status'),
        ];
        $where = ['1 = 1'];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(p.nama LIKE ? OR p.nip LIKE ? OR s.nomor_sk LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (isset(JENIS_SK_PENGANGKATAN[$f['jenis_sk']])) {
            $where[] = 's.jenis_sk = ?';
            $params[] = $f['jenis_sk'];
        }
        if (isset(JENIS_PEGAWAI[$f['jenis']])) {
            $where[] = 'p.jenis = ?';
            $params[] = $f['jenis'];
        }
        if (preg_match('/^\d{4}$/', $f['tahun'])) {
            $where[] = 's.tanggal_sk >= ? AND s.tanggal_sk <= ?';
            array_push($params, $f['tahun'] . '-01-01', $f['tahun'] . '-12-31');
        }
        if (isset(STATUS_SK[$f['status']])) {
            $where[] = 's.status = ?';
            $params[] = $f['status'];
        }
        return [implode(' AND ', $where), $params, $f];
    }

    public static function pengangkatan(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_LIHAT);
        [$where, $params, $f] = self::filterPengangkatan();
        $sql = "SELECT s.*, p.nama, p.gelar_depan, p.gelar_belakang, p.nip, p.jenis AS jenis_pegawai
                  FROM sk_pengangkatan s JOIN pegawai p ON p.id = s.pegawai_id
                 WHERE $where ORDER BY p.nama, p.id, COALESCE(s.tmt, s.tanggal_sk) DESC, s.id DESC";

        if (query('export') === 'csv') {
            $rows = [];
            foreach (DB::all($sql, $params) as $i => $s) {
                $rows[] = [$i + 1, nama_gelar($s), $s['nip'], JENIS_PEGAWAI[$s['jenis_pegawai']] ?? '', JENIS_SK_PENGANGKATAN[$s['jenis_sk']] ?? $s['jenis_sk'],
                    $s['nomor_sk'], $s['tanggal_sk'], $s['tmt'], $s['pejabat'], $s['pangkat_golongan'], $s['jabatan'], $s['berkas'] ? 'Ada' : 'Belum', STATUS_SK[$s['status']][0] ?? '', $s['keterangan']];
            }
            csv_download('arsip-sk-pengangkatan-' . date('Ymd') . '.csv', ['No', 'Nama', 'NIP', 'Jenis Pegawai', 'Jenis SK', 'Nomor SK', 'Tanggal SK',
                'TMT', 'Pejabat Penetap', 'Pangkat/Golongan', 'Jabatan', 'Berkas', 'Status', 'Keterangan'], $rows);
        }
        $uraian = [];
        if (isset(JENIS_SK_PENGANGKATAN[$f['jenis_sk']])) {
            $uraian['Jenis SK'] = JENIS_SK_PENGANGKATAN[$f['jenis_sk']];
        }
        if (isset(JENIS_PEGAWAI[$f['jenis']])) {
            $uraian['Jenis pegawai'] = JENIS_PEGAWAI[$f['jenis']];
        }
        if ($f['tahun'] !== '') {
            $uraian['Tahun SK'] = $f['tahun'];
        }
        if (isset(STATUS_SK[$f['status']])) {
            $uraian['Status'] = STATUS_SK[$f['status']][0];
        }
        if ($f['q'] !== '') {
            $uraian['Pencarian'] = $f['q'];
        }
        if (query('cetak') === '1') {
            view('sk/cetak_pengangkatan', [
                'title' => 'Rekap Arsip SK Pengangkatan', 'rows' => DB::all($sql, $params), 'uraian' => $uraian, 'orientation' => 'landscape',
                'kepsek' => LaporanController::pejabat('kepsek'), 'ktu' => LaporanController::pejabat('kepala_tu'),
            ], 'print');
            return;
        }
        view('sk/pengangkatan', [
            'title'  => 'Arsip SK Pengangkatan',
            'pg'     => paginate("SELECT COUNT(*) FROM sk_pengangkatan s JOIN pegawai p ON p.id = s.pegawai_id WHERE $where", $sql, $params, 25),
            'f'      => $f,
            'tahun'  => array_column(DB::all("SELECT DISTINCT substr(tanggal_sk, 1, 4) AS t FROM sk_pengangkatan WHERE tanggal_sk IS NOT NULL ORDER BY t DESC"), 't'),
            'kelola' => PegawaiController::bolehKelola(),
        ]);
    }

    public static function pengangkatanForm(): void
    {
        $id = (int)query('id');
        $row = $id ? DB::one('SELECT * FROM sk_pengangkatan WHERE id = ?', [$id]) : null;
        $mandiri = self::aksesForm('pengangkatan', $row, $id);
        $errors = [];
        $data = $row ?? ['pegawai_id' => $mandiri ? pegawai_saya_id() : (int)query('pegawai_id'), 'jenis_sk' => ''];
        if (is_post()) {
            $teks = static fn(string $k, int $max = 150): ?string => ($v = mb_substr((string)input($k), 0, $max)) !== '' ? $v : null;
            $data = [
                'pegawai_id'       => (int)input('pegawai_id'),
                'jenis_sk'         => isset(JENIS_SK_PENGANGKATAN[input('jenis_sk')]) ? input('jenis_sk') : '',
                'nomor_sk'         => mb_substr((string)input('nomor_sk'), 0, 100),
                'tanggal_sk'       => tanggal_db(input('tanggal_sk')),
                'tmt'              => tanggal_db(input('tmt')),
                'pejabat'          => $teks('pejabat'),
                'pangkat_golongan' => $teks('pangkat_golongan', 60),
                'jabatan'          => $teks('jabatan', 100),
                'keterangan'       => $teks('keterangan', 1000),
            ];
            if ($mandiri) {
                $data['pegawai_id'] = pegawai_saya_id();
            }
            if (!DB::val('SELECT 1 FROM pegawai WHERE id = ?', [$data['pegawai_id']])) {
                $errors['pegawai_id'] = 'Pilih guru/karyawan.';
            }
            if ($data['jenis_sk'] === '') {
                $errors['jenis_sk'] = 'Pilih jenis SK.';
            }
            if ($data['nomor_sk'] === '') {
                $errors['nomor_sk'] = 'Nomor SK wajib diisi.';
            }
            if ($data['tanggal_sk'] === null) {
                $errors['tanggal_sk'] = 'Tanggal SK wajib diisi dengan benar.';
            }
            if (trim((string)input('tmt')) !== '' && $data['tmt'] === null) {
                $errors['tmt'] = 'Tanggal TMT tidak valid.';
            }
            self::simpanDenganBerkas('pengangkatan', $row, $data, $errors, $mandiri);
        }
        view('sk/pengangkatan_form', [
            'title'   => $row ? 'Ubah SK Pengangkatan' : 'Tambah SK Pengangkatan',
            'row'     => $row,
            'data'    => $data,
            'errors'  => $errors,
            'mandiri' => $mandiri,
            'pegawai' => $mandiri ? self::pegawaiSaya() : self::pilihanPegawai(),
            'kembaliKe' => (string)input('kembali', query('kembali')),
        ]);
    }

    /* ================= SK Mengajar ================= */

    private static function filterMengajar(): array
    {
        $f = [
            'q'            => (string)query('q'),
            'tahun_ajaran' => array_key_exists('tahun_ajaran', $_GET) ? (string)query('tahun_ajaran') : tahun_ajaran_sekarang(),
            'semester'     => (string)query('semester'),
            'status'       => (string)query('status'),
        ];
        $where = ['1 = 1'];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(p.nama LIKE ? OR p.nip LIKE ? OR m.nomor_sk LIKE ? OR m.mapel LIKE ? OR m.kelas LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (preg_match('~^\d{4}/\d{4}$~', $f['tahun_ajaran'])) {
            $where[] = 'm.tahun_ajaran = ?';
            $params[] = $f['tahun_ajaran'];
        }
        if (isset(SEMESTER[$f['semester']])) {
            $where[] = 'm.semester = ?';
            $params[] = $f['semester'];
        }
        if (isset(STATUS_SK[$f['status']])) {
            $where[] = 'm.status = ?';
            $params[] = $f['status'];
        }
        return [implode(' AND ', $where), $params, $f];
    }

    public static function mengajar(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_LIHAT);
        [$where, $params, $f] = self::filterMengajar();
        $sql = "SELECT m.*, p.nama, p.gelar_depan, p.gelar_belakang, p.nip, p.nuptk
                  FROM sk_mengajar m JOIN pegawai p ON p.id = m.pegawai_id
                 WHERE $where ORDER BY m.tahun_ajaran DESC, CASE m.semester WHEN 'genap' THEN 0 ELSE 1 END, p.nama, p.id, m.id";

        if (query('export') === 'csv') {
            $rows = [];
            foreach (DB::all($sql, $params) as $i => $m) {
                $rows[] = [$i + 1, nama_gelar($m), $m['nip'], $m['nuptk'], $m['tahun_ajaran'], SEMESTER[$m['semester']] ?? $m['semester'], $m['mapel'],
                    $m['kelas'], $m['jjm'], $m['tugas_tambahan'], $m['nomor_sk'], $m['tanggal_sk'], $m['berkas'] ? 'Ada' : 'Belum', STATUS_SK[$m['status']][0] ?? '', $m['keterangan']];
            }
            csv_download('sk-mengajar-' . date('Ymd') . '.csv', ['No', 'Nama Guru', 'NIP', 'NUPTK', 'Tahun Ajaran', 'Semester', 'Mata Pelajaran',
                'Kelas', 'Jam/Minggu', 'Tugas Tambahan', 'Nomor SK', 'Tanggal SK', 'Berkas', 'Status', 'Keterangan'], $rows);
        }
        $uraian = [];
        $uraian['Tahun ajaran'] = preg_match('~^\d{4}/\d{4}$~', $f['tahun_ajaran']) ? $f['tahun_ajaran'] : 'Semua';
        $uraian['Semester'] = SEMESTER[$f['semester']] ?? 'Ganjil & Genap';
        if (isset(STATUS_SK[$f['status']])) {
            $uraian['Status'] = STATUS_SK[$f['status']][0];
        }
        if ($f['q'] !== '') {
            $uraian['Pencarian'] = $f['q'];
        }
        if (query('cetak') === '1') {
            view('sk/cetak_mengajar', [
                'title' => 'Rekap SK Pembagian Tugas Mengajar', 'rows' => DB::all($sql, $params), 'uraian' => $uraian, 'orientation' => 'landscape',
                'kepsek' => LaporanController::pejabat('kepsek'), 'ktu' => LaporanController::pejabat('kepala_tu'),
            ], 'print');
            return;
        }
        $ta = DB::all('SELECT DISTINCT tahun_ajaran FROM sk_mengajar');
        view('sk/mengajar', [
            'title'  => 'Arsip SK Mengajar',
            'pg'     => paginate("SELECT COUNT(*) FROM sk_mengajar m JOIN pegawai p ON p.id = m.pegawai_id WHERE $where", $sql, $params, 25),
            'jjm'    => (int)DB::val("SELECT COALESCE(SUM(m.jjm), 0) FROM sk_mengajar m JOIN pegawai p ON p.id = m.pegawai_id WHERE $where", $params),
            'f'      => $f,
            'tahunAjaran' => pilihan_tahun_ajaran(array_column($ta, 'tahun_ajaran')),
            'kelola' => PegawaiController::bolehKelola(),
        ]);
    }

    public static function mengajarForm(): void
    {
        $id = (int)query('id');
        $row = $id ? DB::one('SELECT * FROM sk_mengajar WHERE id = ?', [$id]) : null;
        $mandiri = self::aksesForm('mengajar', $row, $id);
        $errors = [];
        $data = $row ?? ['pegawai_id' => $mandiri ? pegawai_saya_id() : (int)query('pegawai_id'), 'tahun_ajaran' => tahun_ajaran_sekarang(), 'semester' => semester_sekarang()];
        if (!$row && $data['pegawai_id']) {
            // Isi awal mata pelajaran dari data guru.
            $data['mapel'] = (string)DB::val('SELECT mapel FROM pegawai WHERE id = ?', [$data['pegawai_id']]);
        }
        if (is_post()) {
            $teks = static fn(string $k, int $max = 150): ?string => ($v = mb_substr((string)input($k), 0, $max)) !== '' ? $v : null;
            $data = [
                'pegawai_id'     => (int)input('pegawai_id'),
                'tahun_ajaran'   => (string)input('tahun_ajaran'),
                'semester'       => isset(SEMESTER[input('semester')]) ? input('semester') : '',
                'nomor_sk'       => mb_substr((string)input('nomor_sk'), 0, 100),
                'tanggal_sk'     => tanggal_db(input('tanggal_sk')),
                'mapel'          => mb_substr((string)input('mapel'), 0, 255),
                'kelas'          => $teks('kelas', 255),
                'jjm'            => (int)input('jjm', 0),
                'tugas_tambahan' => $teks('tugas_tambahan'),
                'keterangan'     => $teks('keterangan', 1000),
            ];
            if ($mandiri) {
                $data['pegawai_id'] = pegawai_saya_id();
            }
            if (!DB::val('SELECT 1 FROM pegawai WHERE id = ?', [$data['pegawai_id']])) {
                $errors['pegawai_id'] = 'Pilih guru.';
            }
            if (!preg_match('~^(\d{4})/(\d{4})$~', $data['tahun_ajaran'], $m) || (int)$m[2] !== (int)$m[1] + 1) {
                $errors['tahun_ajaran'] = 'Tahun ajaran tidak valid, mis. ' . tahun_ajaran_sekarang() . '.';
            }
            if ($data['semester'] === '') {
                $errors['semester'] = 'Pilih semester.';
            }
            if ($data['nomor_sk'] === '') {
                $errors['nomor_sk'] = 'Nomor SK wajib diisi.';
            }
            if (trim((string)input('tanggal_sk')) !== '' && $data['tanggal_sk'] === null) {
                $errors['tanggal_sk'] = 'Tanggal SK tidak valid.';
            }
            if ($data['mapel'] === '') {
                $errors['mapel'] = 'Mata pelajaran wajib diisi.';
            }
            if ($data['jjm'] < 0 || $data['jjm'] > 60) {
                $errors['jjm'] = 'Jam mengajar per minggu antara 0 dan 60.';
            }
            self::simpanDenganBerkas('mengajar', $row, $data, $errors, $mandiri);
        }
        $ta = DB::all('SELECT DISTINCT tahun_ajaran FROM sk_mengajar');
        view('sk/mengajar_form', [
            'title'   => $row ? 'Ubah SK Mengajar' : 'Tambah SK Mengajar',
            'row'     => $row,
            'data'    => $data,
            'errors'  => $errors,
            'mandiri' => $mandiri,
            'pegawai' => $mandiri ? self::pegawaiSaya() : self::pilihanPegawai(true),
            'tahunAjaran' => pilihan_tahun_ajaran(array_merge(array_column($ta, 'tahun_ajaran'), [(string)($data['tahun_ajaran'] ?? '')])),
            'kembaliKe' => (string)input('kembali', query('kembali')),
        ]);
    }

    /* ================= Bersama ================= */

    /** Simpan data SK beserta berkas unggahan (bila tidak ada kesalahan), lalu kembali. */
    private static function simpanDenganBerkas(string $jenis, ?array $row, array $data, array &$errors, bool $mandiri = false): void
    {
        if ($mandiri && !self::adaUnggahan() && (empty($row['berkas']) || input('hapus_berkas'))) {
            // SK yang dimasukkan sendiri harus disertai scan agar dapat dicocokkan Kepala TU.
            $errors['berkas'] = 'Unggah scan SK (PDF/JPG/PNG) agar dapat diverifikasi Kepala TU.';
        }
        if ($errors) {
            return;
        }
        $up = Arsip::simpan('berkas', 'sk', ['pdf', 'jpg', 'png'], Arsip::MAKS_SK_MB);
        if (is_string($up)) {
            $errors['berkas'] = $up;
            return;
        }
        if ($mandiri) {
            $data['status'] = 'menunggu';
            if (!$row) {
                $data['diinput_oleh'] = uid();
            }
        } elseif (!$row) {
            // SK yang dimasukkan Kepala TU/admin langsung dianggap terverifikasi.
            $data += ['status' => 'terverifikasi', 'diinput_oleh' => uid(), 'diverifikasi_oleh' => uid(), 'diverifikasi_at' => now()];
        }
        $tabel = self::JENIS[$jenis]['tabel'];
        $lama = $row['berkas'] ?? null;
        if (is_array($up)) {
            [$data['berkas'], $data['berkas_nama']] = $up;
        } elseif ($row && input('hapus_berkas')) {
            $data['berkas'] = null;
            $data['berkas_nama'] = null;
        }
        $data['updated_at'] = now();
        $label = self::JENIS[$jenis]['label'] . ' nomor ' . $data['nomor_sk'];
        if ($row) {
            DB::update($tabel, $data, 'id = ?', [$row['id']]);
            flash('success', $mandiri ? $label . ' diperbarui dan dikirim ulang untuk diverifikasi Kepala TU.' : $label . ' diperbarui.');
        } else {
            $data['created_at'] = now();
            DB::insert($tabel, $data);
            flash('success', $mandiri ? $label . ' terkirim dan menunggu verifikasi Kepala TU.' : $label . ' disimpan'
                . (array_key_exists('berkas', $data) ? '.' : ' (tanpa berkas; unggah scan SK kapan saja melalui tombol ubah).'));
        }
        if (array_key_exists('berkas', $data) && $lama && $lama !== $data['berkas']) {
            Arsip::hapus($lama);
        }
        if ($mandiri) {
            redirect('data-saya');
        }
        self::kembali($jenis, (int)$data['pegawai_id']);
    }

    private static function adaUnggahan(): bool
    {
        return isset($_FILES['berkas']) && is_array($_FILES['berkas']) && ($_FILES['berkas']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Hak akses formulir SK. Kepala TU/admin: semua SK. Guru/karyawan: menambah SK miliknya sendiri, dan mengubah
     * SK miliknya yang belum diverifikasi (mode mandiri). Mengembalikan true untuk mode mandiri.
     */
    private static function aksesForm(string $jenis, ?array $row, int $id): bool
    {
        if ($id && !$row) {
            abort(404, 'Arsip SK tidak ditemukan.');
        }
        if (PegawaiController::bolehKelola()) {
            return false;
        }
        $saya = self::pegawaiSaya();
        if (!$saya) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        if ($jenis === 'mengajar' && !$row && $saya[0]['jenis'] !== 'guru') {
            // SK mengajar baru hanya untuk guru; SK lama yang belum diverifikasi tetap bisa diubah/dihapus pemiliknya.
            abort(403, 'SK mengajar hanya untuk guru.');
        }
        if ($row && (int)$row['pegawai_id'] !== (int)$saya[0]['id']) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        if ($row && $row['status'] === 'terverifikasi') {
            abort(403, 'SK yang sudah diverifikasi hanya dapat diubah oleh Kepala Tata Usaha.');
        }
        return true;
    }

    /** Data guru/karyawan milik pengguna (daftar berisi satu, untuk isian pegawai pada formulir); kosong bila tidak terhubung. */
    private static function pegawaiSaya(): array
    {
        $id = pegawai_saya_id();
        return $id ? DB::all('SELECT id, nama, gelar_depan, gelar_belakang, nip, jenis, aktif FROM pegawai WHERE id = ?', [$id]) : [];
    }

    /** Jumlah SK yang menunggu verifikasi, per jenis. */
    public static function jumlahMenunggu(): array
    {
        static $n = null;
        return $n ??= [
            'pengangkatan' => (int)DB::val("SELECT COUNT(*) FROM sk_pengangkatan WHERE status = 'menunggu'"),
            'mengajar'     => (int)DB::val("SELECT COUNT(*) FROM sk_mengajar WHERE status = 'menunggu'"),
        ];
    }

    /** Jumlah SK milik pengguna yang dikembalikan untuk diperbaiki. */
    public static function jumlahPerbaikanSaya(): int
    {
        $id = pegawai_saya_id();
        return $id ? (int)DB::val("SELECT (SELECT COUNT(*) FROM sk_pengangkatan WHERE pegawai_id = ? AND status = 'perbaikan')
                                        + (SELECT COUNT(*) FROM sk_mengajar WHERE pegawai_id = ? AND status = 'perbaikan')", [$id, $id]) : 0;
    }

    /** Kepala TU memeriksa SK kiriman guru/karyawan: setujui, atau kembalikan untuk diperbaiki dengan catatan. */
    public static function periksa(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_KELOLA);
        $jenis = isset(self::JENIS[input('jenis', query('jenis'))]) ? input('jenis', query('jenis')) : 'pengangkatan';
        $tabel = self::JENIS[$jenis]['tabel'];
        $id = (int)input('id', query('id'));
        $row = DB::one("SELECT s.*, p.nama, p.gelar_depan, p.gelar_belakang, p.nip, p.jenis AS jenis_pegawai,
                               ui.nama AS penginput, uv.nama AS pemeriksa
                          FROM $tabel s JOIN pegawai p ON p.id = s.pegawai_id
                          LEFT JOIN users ui ON ui.id = s.diinput_oleh LEFT JOIN users uv ON uv.id = s.diverifikasi_oleh
                         WHERE s.id = ?", [$id]);
        if (!$row) {
            abort(404, 'Arsip SK tidak ditemukan.');
        }
        $errors = [];
        $kembali = input('kembali', query('kembali')) === 'pegawai' ? 'pegawai' : '';
        if (is_post()) {
            $aksi = (string)input('aksi');
            $catatan = trim(mb_substr((string)input('catatan'), 0, 1000));
            if ($aksi === 'perbaikan' && $catatan === '') {
                $errors['catatan'] = 'Tuliskan apa yang perlu diperbaiki agar pengirim dapat membetulkannya.';
            } elseif (in_array($aksi, ['setujui', 'perbaikan'], true)) {
                DB::update($tabel, [
                    'status'             => $aksi === 'setujui' ? 'terverifikasi' : 'perbaikan',
                    'catatan_verifikasi' => $catatan !== '' ? $catatan : null,
                    'diverifikasi_oleh'  => uid(),
                    'diverifikasi_at'    => now(),
                ], 'id = ?', [$id]);
                flash('success', self::JENIS[$jenis]['label'] . ' nomor ' . $row['nomor_sk'] . ' milik ' . nama_gelar($row)
                    . ($aksi === 'setujui' ? ' telah diverifikasi.' : ' dikembalikan untuk diperbaiki.'));
                if ($kembali === 'pegawai') {
                    redirect('pegawai/lihat', ['id' => $row['pegawai_id']]);
                }
                redirect('sk/' . $jenis, self::jumlahMenungguSetelah($jenis) ? ['status' => 'menunggu', 'tahun_ajaran' => 'semua'] : []);
            }
        }
        view('sk/periksa', [
            'title'   => 'Periksa ' . self::JENIS[$jenis]['label'],
            'jenis'   => $jenis,
            'row'     => $row,
            'errors'  => $errors,
            'kembali' => $kembali,
        ]);
    }

    private static function jumlahMenungguSetelah(string $jenis): int
    {
        return (int)DB::val('SELECT COUNT(*) FROM ' . self::JENIS[$jenis]['tabel'] . " WHERE status = 'menunggu'");
    }

    public static function hapus(): void
    {
        $jenis = isset(self::JENIS[input('jenis')]) ? input('jenis') : 'pengangkatan';
        $tabel = self::JENIS[$jenis]['tabel'];
        $row = is_post() ? DB::one("SELECT * FROM $tabel WHERE id = ?", [(int)input('id')]) : null;
        if (!PegawaiController::bolehKelola()) {
            // Guru/karyawan hanya boleh menghapus SK kirimannya sendiri yang belum diverifikasi.
            $saya = pegawai_saya_id();
            if (!$saya || !$row || (int)$row['pegawai_id'] !== $saya || $row['status'] === 'terverifikasi') {
                abort(403, 'Anda tidak memiliki akses ke halaman ini.');
            }
            DB::exec("DELETE FROM $tabel WHERE id = ?", [$row['id']]);
            Arsip::hapus($row['berkas']);
            flash('success', self::JENIS[$jenis]['label'] . ' nomor ' . $row['nomor_sk'] . ' dihapus.');
            redirect('data-saya');
        }
        if (!is_post()) {
            redirect('sk/' . $jenis);
        }
        if ($row) {
            DB::exec("DELETE FROM $tabel WHERE id = ?", [$row['id']]);
            Arsip::hapus($row['berkas']);
            flash('success', self::JENIS[$jenis]['label'] . ' nomor ' . $row['nomor_sk'] . ' dihapus.');
        }
        self::kembali($jenis, (int)($row['pegawai_id'] ?? 0));
    }

    /** Buka berkas scan SK (PDF/gambar). */
    public static function berkas(): void
    {
        $jenis = isset(self::JENIS[query('jenis')]) ? query('jenis') : 'pengangkatan';
        $tabel = self::JENIS[$jenis]['tabel'];
        $row = DB::one("SELECT pegawai_id, berkas, berkas_nama, nomor_sk FROM $tabel WHERE id = ?", [(int)query('id')]);
        // Pengelola/pimpinan, atau guru/karyawan pemilik SK itu sendiri.
        if (!has_role(...ROLES_KEPEGAWAIAN_LIHAT) && (!$row || pegawai_saya_id() !== (int)$row['pegawai_id'])) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }
        if (!$row) {
            abort(404, 'Arsip SK tidak ditemukan.');
        }
        Arsip::kirim($row['berkas'], $row['berkas_nama'] ?: 'SK-' . $row['nomor_sk'], query('unduh') === '1');
    }
}
