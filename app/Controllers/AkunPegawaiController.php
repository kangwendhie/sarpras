<?php
declare(strict_types=1);

/**
 * Pembuatan akun pengguna sekaligus dari data guru & karyawan.
 * Akun baru memakai kata sandi awal PASSWORD_AWAL dan wajib menggantinya saat pertama masuk.
 */
final class AkunPegawaiController
{
    private const FORMAT = ['nama' => 'Dari nama (siti.aminah)', 'nip' => 'NIP/NUPTK, atau dari nama'];

    public static function index(): void
    {
        require_role('admin');
        $opsi = self::opsi(is_post() ? $_POST : $_GET);

        if (is_post()) {
            self::buat($opsi);
        }

        $hasil = self::rencana($opsi);
        view('pengguna/dari_pegawai', [
            'title'   => 'Buat Akun dari Data Guru & Karyawan',
            'opsi'    => $opsi,
            'format'  => self::FORMAT,
            'calon'   => $hasil['calon'],
            'ada'     => $hasil['ada'],
            'jmlAwal' => (int)DB::val('SELECT COUNT(*) FROM users WHERE wajib_ganti_password = 1 AND aktif = 1'),
        ]);
    }

    /** Cetak daftar akun yang masih memakai kata sandi awal (untuk dibagikan). */
    public static function cetak(): void
    {
        require_role('admin');
        $jenis = (string)query('jenis');
        $where = 'u.wajib_ganti_password = 1 AND u.aktif = 1';
        $params = [];
        if (isset(JENIS_PEGAWAI[$jenis])) {
            $where .= ' AND p.jenis = ?';
            $params[] = $jenis;
        }
        $rows = DB::all("SELECT u.*, p.jenis AS pegawai_jenis FROM users u LEFT JOIN pegawai p ON p.id = u.pegawai_id
                          WHERE $where ORDER BY p.jenis IS NULL, p.jenis, u.nama", $params);
        view('pengguna/cetak_akun', [
            'title' => 'Daftar Akun Pengguna',
            'rows'  => $rows,
            'jenis' => $jenis,
        ], 'print');
    }

    /** Opsi dari formulir: format nama pengguna, peran per jenis, saringan jenis. */
    private static function opsi(array $src): array
    {
        $ambil = static fn(string $k, array $boleh, string $awal) => in_array($src[$k] ?? '', $boleh, true) ? $src[$k] : $awal;
        return [
            'format'         => $ambil('format', array_keys(self::FORMAT), 'nama'),
            'peran_guru'     => $ambil('peran_guru', ROLES_AKUN_MASSAL, 'guru'),
            'peran_karyawan' => $ambil('peran_karyawan', ROLES_AKUN_MASSAL, 'guru'),
            'jenis'          => $ambil('jenis', array_keys(JENIS_PEGAWAI), ''),
        ];
    }

    /**
     * Susun rencana: guru/karyawan aktif yang belum punya akun (calon) beserta nama pengguna usulan,
     * dan yang sudah punya akun (terhubung, atau NIP/NUPTK sama dengan akun yang ada).
     */
    private static function rencana(array $opsi): array
    {
        $sql = 'SELECT p.*, j.kode AS jurusan_kode FROM pegawai p LEFT JOIN jurusan j ON j.id = p.jurusan_id WHERE p.aktif = 1';
        $params = [];
        if ($opsi['jenis'] !== '') {
            $sql .= ' AND p.jenis = ?';
            $params[] = $opsi['jenis'];
        }
        $pegawai = DB::all($sql . ' ORDER BY p.jenis, p.nama', $params);
        $users = DB::all('SELECT id, nama, nip, username, role, aktif, pegawai_id, wajib_ganti_password FROM users');

        $perPegawai = $perNip = $perNama = [];
        $terpakai = [];
        foreach ($users as $u) {
            $terpakai[strtolower($u['username'])] = true;
            if ($u['pegawai_id']) {
                $perPegawai[(int)$u['pegawai_id']] = $u;
                continue;
            }
            $nip = preg_replace('/\D+/', '', (string)$u['nip']);
            if ($nip !== '') {
                $perNip[$nip] ??= $u;
            }
            $perNama[self::kunciNama($u['nama'])][] = $u;
        }

        $calon = $ada = [];
        foreach ($pegawai as $p) {
            $id = (int)$p['id'];
            if (isset($perPegawai[$id])) {
                $ada[] = ['p' => $p, 'u' => $perPegawai[$id], 'tautkan' => false];
                continue;
            }
            // Akun lama (belum terhubung) dengan NIP/NUPTK yang sama: cukup ditautkan, tidak dibuat baru.
            $cocok = null;
            foreach (['nip', 'nuptk'] as $k) {
                if ($p[$k] && isset($perNip[$p[$k]])) {
                    $cocok = $perNip[$p[$k]];
                    unset($perNip[$p[$k]]);
                    break;
                }
            }
            if ($cocok) {
                $ada[] = ['p' => $p, 'u' => $cocok, 'tautkan' => true];
                continue;
            }
            $mirip = $perNama[self::kunciNama($p['nama'])] ?? $perNama[self::kunciNama(nama_gelar($p))] ?? [];
            $calon[] = [
                'p'        => $p,
                'username' => self::username($p, $opsi['format'], $terpakai),
                'role'     => $p['jenis'] === 'guru' ? $opsi['peran_guru'] : $opsi['peran_karyawan'],
                'mirip'    => $mirip ? $mirip[0] : null,
            ];
        }
        return ['calon' => $calon, 'ada' => $ada];
    }

    private static function buat(array $opsi): void
    {
        $pilih = array_flip(array_map('intval', (array)($_POST['pilih'] ?? [])));
        $kembali = (string)input('kembali');
        $hasil = self::rencana($opsi);
        $dibuat = 0;
        $ditautkan = 0;
        DB::tx(static function () use ($hasil, $pilih, &$dibuat, &$ditautkan) {
            // Satu hash untuk semua akun baru: kata sandinya sama dan wajib diganti; hashing ratusan kali terlalu lambat.
            $hash = password_hash(PASSWORD_AWAL, PASSWORD_DEFAULT);
            foreach ($hasil['ada'] as $a) {
                if ($a['tautkan'] && isset($pilih[(int)$a['p']['id']])) {
                    DB::update('users', ['pegawai_id' => (int)$a['p']['id'], 'updated_at' => now()], 'id = ?', [$a['u']['id']]);
                    $ditautkan++;
                }
            }
            foreach ($hasil['calon'] as $c) {
                $p = $c['p'];
                if (!isset($pilih[(int)$p['id']])) {
                    continue;
                }
                $unit = $p['jabatan'] ?: ($p['mapel'] ? 'Guru ' . $p['mapel'] : ($p['jenis'] === 'karyawan' ? 'Tata Usaha' : null));
                DB::insert('users', [
                    'nama'       => mb_substr(nama_gelar($p), 0, 150),
                    'nip'        => $p['nip'] ?: $p['nuptk'] ?: null,
                    'username'   => $c['username'],
                    'password'   => $hash,
                    'role'       => $c['role'],
                    'jurusan_id' => $c['role'] === 'guru' ? $p['jurusan_id'] : null,
                    'unit'       => $unit !== null ? mb_substr($unit, 0, 150) : null,
                    'email'      => $p['email'] ?: null,
                    'telepon'    => $p['telepon'] ?: null,
                    'aktif'      => 1,
                    'pegawai_id' => (int)$p['id'],
                    'wajib_ganti_password' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $dibuat++;
            }
        });

        if ($dibuat === 0 && $ditautkan === 0) {
            flash('warning', 'Tidak ada akun yang dibuat. Centang guru/karyawan yang akan dibuatkan akun.');
        } else {
            $pesan = [];
            if ($dibuat) {
                $pesan[] = angka($dibuat) . ' akun baru dibuat dengan kata sandi awal "' . PASSWORD_AWAL
                    . '". Pengguna wajib mengganti kata sandi saat pertama masuk.';
            }
            if ($ditautkan) {
                $pesan[] = angka($ditautkan) . ' akun lama ditautkan ke data guru/karyawan (NIP sama).';
            }
            flash('success', implode(' ', $pesan));
        }
        if ($kembali === 'pegawai' && count($pilih) === 1) {
            redirect('pegawai/lihat', ['id' => (int)array_key_first($pilih)]);
        }
        redirect('pengguna/dari-pegawai', $opsi);
    }

    /** Akun yang terhubung ke satu guru/karyawan (untuk halaman detail pegawai). */
    public static function akunPegawai(array $p): array
    {
        $u = DB::one('SELECT id, username, role, aktif, wajib_ganti_password FROM users WHERE pegawai_id = ?', [$p['id']]);
        if ($u) {
            return ['u' => $u, 'tautkan' => false];
        }
        foreach (['nip', 'nuptk'] as $k) {
            if ($p[$k]) {
                $u = DB::one('SELECT id, username, role, aktif, wajib_ganti_password FROM users WHERE nip = ? AND pegawai_id IS NULL', [$p[$k]]);
                if ($u) {
                    return ['u' => $u, 'tautkan' => true];
                }
            }
        }
        return ['u' => null, 'tautkan' => false];
    }

    /** Usulan nama pengguna yang belum dipakai; $terpakai diperbarui agar unik dalam satu kali proses. */
    private static function username(array $p, string $format, array &$terpakai): string
    {
        $dasar = '';
        if ($format === 'nip') {
            $dasar = (string)($p['nip'] ?: $p['nuptk'] ?: '');
        }
        if ($dasar === '') {
            $kata = preg_split('/\s+/', trim(preg_replace('/[^a-z0-9 ]+/', '', strtolower(self::ascii($p['nama'])))), -1, PREG_SPLIT_NO_EMPTY);
            $panjang = array_values(array_filter($kata, static fn($k) => strlen($k) > 1));
            $kata = count($panjang) ? $panjang : $kata;
            $dasar = implode('.', array_slice($kata, 0, 2));
        }
        $dasar = substr($dasar, 0, 45);
        if (strlen($dasar) < 3) {
            $dasar = ($p['jenis'] === 'guru' ? 'guru' : 'staf') . ($dasar !== '' ? '.' . $dasar : '');
        }
        $u = $dasar;
        for ($i = 2; isset($terpakai[$u]); $i++) {
            $u = $dasar . $i;
        }
        $terpakai[$u] = true;
        return $u;
    }

    private static function ascii(string $s): string
    {
        $peta = ['à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ñ' => 'n', 'ç' => 'c', 'ý' => 'y'];
        return strtr(mb_strtolower($s), $peta);
    }

    /** Kunci pembanding nama: huruf kecil, hanya huruf & angka, spasi tunggal. */
    private static function kunciNama(string $nama): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]+/', ' ', self::ascii($nama))));
    }
}
