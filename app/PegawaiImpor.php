<?php
declare(strict_types=1);

/** Impor data guru & karyawan dari Excel (.xlsx) atau CSV, beserta templatenya. */
final class PegawaiImpor
{
    public const MAKS_BARIS = 1000;
    public const MAKS_MB = 5;
    private const BARIS_TEMPLATE = 1000; // jumlah baris yang diberi format teks & pilihan pada template

    /**
     * Kolom template, berurutan. key => [judul, wajib, lebar, keterangan, contoh, pilihan, alias judul lain]
     */
    public static function kolom(): array
    {
        return [
            'nama'               => ['Nama Lengkap', true, 28, 'Tanpa gelar.', 'Siti Aminah', null, ['namalengkap', 'nama', 'namatanpagelar', 'namapegawai', 'namaguru']],
            'gelar_depan'        => ['Gelar Depan', false, 11, 'Mis. Dra., Drs., Ir., H.', 'Dra.', null, ['gelardepan']],
            'gelar_belakang'     => ['Gelar Belakang', false, 15, 'Mis. S.Pd., M.Pd.', 'M.Pd.', null, ['gelarbelakang']],
            'jenis'              => ['Jenis', true, 11, 'Guru atau Karyawan (tenaga kependidikan).', 'Guru', ['Guru', 'Karyawan'], ['jenis', 'jenispegawai', 'jenisptk', 'guru/karyawan']],
            'jenis_kelamin'      => ['Jenis Kelamin (L/P)', true, 10, 'L = laki-laki, P = perempuan.', 'P', ['L', 'P'], ['jeniskelamin', 'jk', 'lp', 'l/p', 'kelamin']],
            'status_kepegawaian' => ['Status Kepegawaian', true, 15, 'PNS, PPPK, GTY/PTY (tetap yayasan), GTT/PTT (tidak tetap), atau Honorer.', 'PNS', ['PNS', 'PPPK', 'GTY/PTY', 'GTT/PTT', 'Honorer'], ['statuskepegawaian', 'status', 'statuspegawai']],
            'nip'                => ['NIP', false, 21, '18 digit. Boleh dengan spasi.', '198705122010012003', null, ['nip']],
            'nuptk'              => ['NUPTK', false, 19, '16 digit.', '1234567890123456', null, ['nuptk']],
            'nik'                => ['NIK', false, 19, '16 digit sesuai KTP.', '3273015205870003', null, ['nik', 'noktp', 'nomorktp']],
            'tempat_lahir'       => ['Tempat Lahir', false, 14, '', 'Bandung', null, ['tempatlahir']],
            'tanggal_lahir'      => ['Tanggal Lahir (DD-MM-YYYY)', false, 14, 'Tanggal-bulan-tahun, mis. 12-05-1987.', '12-05-1987', null, ['tanggallahir', 'tgllahir']],
            'agama'              => ['Agama', false, 11, implode(', ', AGAMA) . '.', 'Islam', AGAMA, ['agama']],
            'status_kawin'       => ['Status Perkawinan', false, 13, implode(', ', STATUS_KAWIN) . '.', 'Kawin', STATUS_KAWIN, ['statusperkawinan', 'statuskawin', 'statusnikah']],
            'pangkat_golongan'   => ['Pangkat/Golongan', false, 18, 'Mis. Penata / III-c.', 'Penata / III-c', null, ['pangkatgolongan', 'pangkat', 'golongan', 'pangkatgol']],
            'jabatan'            => ['Jabatan', false, 20, 'Mis. Guru Mata Pelajaran, Staf TU, Laboran.', 'Guru Mata Pelajaran', null, ['jabatan', 'tugas', 'jabatantugas']],
            'mapel'              => ['Mata Pelajaran', false, 18, 'Khusus guru.', 'Matematika', null, ['matapelajaran', 'mapel', 'matapelajaranyangdiampu']],
            'jurusan'            => ['Jurusan (kode)', false, 12, 'Kode jurusan sesuai Data Master; kosongkan bila bukan guru jurusan.', '', null, ['jurusan', 'kodejurusan']],
            'tmt_kerja'          => ['TMT Bertugas (DD-MM-YYYY)', false, 14, 'Mulai bertugas di sekolah ini.', '13-07-2015', null, ['tmtbertugas', 'tmt', 'tmtkerja', 'tmtsekolah']],
            'pendidikan'         => ['Pendidikan Terakhir', false, 12, implode(', ', PENDIDIKAN) . '.', 'S2', PENDIDIKAN, ['pendidikanterakhir', 'pendidikan', 'jenjang', 'jenjangpendidikan']],
            'prodi'              => ['Program Studi', false, 22, '', 'Pendidikan Matematika', null, ['programstudi', 'prodi', 'jurusankuliah']],
            'perguruan_tinggi'   => ['Perguruan Tinggi', false, 22, 'Perguruan tinggi / sekolah asal.', 'Universitas Pendidikan Indonesia', null, ['perguruantinggi', 'perguruantinggisekolah', 'kampus', 'asalsekolah']],
            'tahun_lulus'        => ['Tahun Lulus', false, 9, '4 digit.', '2012', null, ['tahunlulus']],
            'telepon'            => ['Telepon/HP', false, 15, '', '081234567890', null, ['teleponhp', 'telepon', 'telp', 'hp', 'nohp', 'nomorhp', 'notelp']],
            'email'              => ['Email', false, 24, '', 'siti.aminah@example.com', null, ['email', 'surel']],
            'alamat'             => ['Alamat', false, 34, '', 'Jl. Melati No. 5, Bandung', null, ['alamat', 'alamatrumah']],
            'keterangan'         => ['Keterangan', false, 20, '', '', null, ['keterangan', 'catatan']],
            'aktif'              => ['Aktif (Ya/Tidak)', false, 9, 'Kosongkan = Ya. Isi Tidak untuk yang sudah pindah/pensiun.', 'Ya', ['Ya', 'Tidak'], ['aktif', 'keadaan', 'statusaktif']],
        ];
    }

    /** Kolom yang dipaksa berformat teks di Excel agar angka panjang & nol di depan tidak rusak. */
    private const KOLOM_TEKS = ['nip', 'nuptk', 'nik', 'tanggal_lahir', 'tmt_kerja', 'telepon', 'tahun_lulus', 'gelar_depan', 'gelar_belakang', 'pangkat_golongan'];

    /** Normalisasi teks untuk pencocokan judul kolom & pilihan: huruf kecil, tanpa isi kurung, tanda baca, dan spasi. */
    public static function kunci(string $s): string
    {
        $s = mb_strtolower(preg_replace('/\([^)]*\)/u', '', $s) ?? $s);
        return preg_replace('/[^a-z0-9\/]+/', '', $s) ?? '';
    }

    /* ===================================================== TEMPLATE */

    public static function template(): string
    {
        $kolom = self::kolom();
        $keys = array_keys($kolom);
        $jurusan = DB::all('SELECT kode, nama FROM jurusan ORDER BY kode');
        $kodeJurusan = array_column($jurusan, 'kode');

        $judul = [];
        $lebar = [];
        $gaya = [];
        $validasi = [];
        foreach ($keys as $i => $k) {
            [$lbl, $wajib, $w, , , $pilihan] = $kolom[$k];
            $judul[] = ['v' => $lbl . ($wajib ? ' *' : ''), 's' => $wajib ? Xlsx::GAYA_JUDUL_WAJIB : Xlsx::GAYA_JUDUL_KOLOM];
            $lebar[] = $w;
            if (in_array($k, self::KOLOM_TEKS, true)) {
                $gaya[$i] = Xlsx::GAYA_TEKS;
            }
            if ($k === 'jurusan' && $kodeJurusan) {
                $pilihan = $kodeJurusan;
            }
            if ($pilihan) {
                $validasi[] = [$i, $pilihan, 2, self::BARIS_TEMPLATE + 1];
            }
        }

        // Lembar petunjuk.
        $p = [];
        $p[] = [['v' => 'Petunjuk Pengisian Data Guru & Karyawan', 's' => Xlsx::GAYA_JUDUL]];
        $p[] = [setting('nama_sekolah') ?: ''];
        $p[] = [];
        $tinggi = [0 => 22];
        foreach ([
            '1. Isi data pada lembar "Data Guru Karyawan", satu orang per baris, mulai baris ke-2. Jangan mengubah judul kolom di baris pertama.',
            '2. Kolom bertanda * (berwarna jingga) wajib diisi. Kolom lain boleh dikosongkan dan dilengkapi kemudian di aplikasi.',
            '3. Kolom NIP, NUPTK, NIK, telepon, dan tanggal sudah berformat Teks agar angka panjang dan angka 0 di depan tidak berubah. '
                . 'Bila menyalin dari file lain, gunakan Tempel Khusus > Nilai (Paste Special > Values) agar format Teks tetap.',
            '4. Tulis tanggal dengan format tanggal-bulan-tahun, mis. 12-05-1987 atau 12/05/1987.',
            '5. Untuk kolom berpilihan (Jenis, Jenis Kelamin, Status, Agama, dll.), klik sel lalu pilih dari daftar.',
            '6. Simpan sebagai .xlsx, lalu unggah di menu Kepegawaian > Guru & Karyawan > Impor. Aplikasi menampilkan pratinjau dan '
                . 'kesalahan per baris sebelum data disimpan.',
            '7. Data yang sudah ada dicocokkan berdasarkan NIP, NUPTK, atau NIK (bila kosong: nama). Saat mengunggah Anda bisa memilih '
                . 'melewati data yang sudah ada atau memperbaruinya.',
        ] as $t) {
            $tinggi[count($p)] = 16 * (int)ceil(mb_strlen($t) / 140);
            $p[] = [['v' => $t, 's' => Xlsx::GAYA_BUNGKUS_POLOS]];
        }
        $p[] = [];
        $awalTabel = count($p);
        $p[] = [['v' => 'Kolom', 's' => Xlsx::GAYA_TEBAL], ['v' => 'Wajib', 's' => Xlsx::GAYA_TEBAL], ['v' => 'Keterangan / isian yang diterima', 's' => Xlsx::GAYA_TEBAL], ['v' => 'Contoh', 's' => Xlsx::GAYA_TEBAL]];
        foreach ($kolom as $k => [$lbl, $wajib, , $ket, $contoh]) {
            if ($k === 'jurusan' && $jurusan) {
                $ket .= ' Kode yang tersedia: ' . implode(', ', array_map(static fn($j) => $j['kode'] . ' (' . $j['nama'] . ')', $jurusan)) . '.';
                $contoh = $jurusan[0]['kode'];
            }
            $s = Xlsx::GAYA_BUNGKUS;
            $tinggi[count($p)] = 16 * max(1, (int)ceil(mb_strlen($ket) / 78), (int)ceil(mb_strlen($contoh) / 32));
            $p[] = [['v' => $lbl, 's' => $s], ['v' => $wajib ? 'Ya' : '-', 's' => $s], ['v' => $ket, 's' => $s], ['v' => $contoh, 's' => $s]];
        }

        return Xlsx::tulis([
            [
                'nama'      => 'Data Guru Karyawan',
                'baris'     => [$judul],
                'lebar'     => $lebar,
                'gayaKolom' => $gaya,
                'beku'      => 1,
                'tinggi'    => [0 => 32],
                'muatLebar' => true,
                'validasi'  => $validasi,
            ],
            [
                'nama'   => 'Petunjuk',
                'baris'  => $p,
                'lebar'  => [28, 7, 70, 30],
                'tinggi' => $tinggi,
                'muatLebar' => true,
                'gabung' => array_map(static fn($r) => 'A' . $r . ':D' . $r, range(1, $awalTabel - 1)),
            ],
        ]);
    }

    /* ===================================================== BACA BERKAS */

    /**
     * Baca berkas unggahan dan petakan kolomnya.
     * @return array{nama:string, baris:list<array{0:int,1:array<string,string|float>}>, abaikan:list<string>}
     * @throws RuntimeException dengan pesan untuk pengguna
     */
    public static function bacaUnggahan(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.');
        }
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new RuntimeException('Ukuran berkas melebihi batas unggah server.');
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new RuntimeException('Berkas gagal diunggah. Silakan coba lagi.');
        }
        if ($f['size'] > self::MAKS_MB * 1024 * 1024) {
            throw new RuntimeException('Ukuran berkas maksimal ' . self::MAKS_MB . ' MB.');
        }
        $nama = basename((string)$f['name']);
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        if ($ext === 'xls') {
            throw new RuntimeException('Format .xls (Excel 97-2003) belum didukung. Buka berkasnya di Excel, lalu Simpan Sebagai (Save As) "Excel Workbook (.xlsx)".');
        }
        if ($ext === 'xlsx') {
            $sheets = Xlsx::baca($f['tmp_name'], self::MAKS_BARIS + 20);
        } elseif (in_array($ext, ['csv', 'txt'], true)) {
            $sheets = [['nama' => 'CSV', 'baris' => self::bacaCsv($f['tmp_name'])]];
        } else {
            throw new RuntimeException('Jenis berkas harus .xlsx (Excel) atau .csv.');
        }

        foreach ($sheets as $sh) {
            $peta = self::cariJudul($sh['baris']);
            if ($peta === null) {
                continue;
            }
            [$barisJudul, $kolomKe, $abaikan] = $peta;
            $data = [];
            foreach ($sh['baris'] as $no => $sel) {
                if ($no <= $barisJudul) {
                    continue;
                }
                $isi = [];
                foreach ($kolomKe as $c => $key) {
                    $v = $sel[$c] ?? '';
                    if (is_string($v)) {
                        $v = trim(preg_replace('/\s+/u', ' ', $v) ?? $v);
                        $v = preg_match("/^'[=+\\-@]/", $v) ? substr($v, 1) : $v; // tanda kutip dari ekspor CSV
                    }
                    if ($v !== '') {
                        $isi[$key] = $v;
                    }
                }
                if ($isi) {
                    $data[] = [(int)$no, $isi];
                }
            }
            if (!$data) {
                throw new RuntimeException('Tidak ada data di bawah baris judul kolom. Isi data mulai baris ke-' . ($barisJudul + 1) . '.');
            }
            if (count($data) > self::MAKS_BARIS) {
                throw new RuntimeException('Maksimal ' . self::MAKS_BARIS . ' baris sekali impor. Bagi berkas menjadi beberapa bagian.');
            }
            return ['nama' => $nama, 'baris' => $data, 'abaikan' => $abaikan];
        }
        throw new RuntimeException('Kolom "Nama Lengkap" tidak ditemukan. Gunakan template dari aplikasi dan jangan mengubah judul kolom di baris pertama.');
    }

    /** Cari baris judul (dalam 10 baris pertama) yang memuat kolom nama. */
    private static function cariJudul(array $baris): ?array
    {
        $alias = [];
        foreach (self::kolom() as $key => $k) {
            $alias[self::kunci($k[0])] = $key;
            foreach ($k[6] as $a) {
                $alias[self::kunci($a)] ??= $key;
            }
        }
        $cek = 0;
        foreach ($baris as $no => $sel) {
            if (++$cek > 10) {
                break;
            }
            $peta = [];
            $abaikan = [];
            foreach ($sel as $c => $v) {
                $key = $alias[self::kunci((string)$v)] ?? null;
                if ($key !== null && !in_array($key, $peta, true)) {
                    $peta[$c] = $key;
                } elseif (trim((string)$v) !== '' && !in_array(self::kunci((string)$v), ['no', 'nomor', 'nourut'], true)) {
                    $abaikan[] = (string)$v;
                }
            }
            if (in_array('nama', $peta, true)) {
                return [$no, $peta, $abaikan];
            }
        }
        return null;
    }

    /** Baca CSV (pemisah ; , atau tab dikenali otomatis; UTF-8 atau Windows-1252). */
    private static function bacaCsv(string $path): array
    {
        $isi = (string)file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi) ?? $isi;
        if (!mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
        $baris1 = strtok($isi, "\r\n") ?: '';
        $pemisah = ';';
        $terbanyak = -1;
        foreach ([';', ',', "\t"] as $d) {
            if (($n = substr_count($baris1, $d)) > $terbanyak) {
                $terbanyak = $n;
                $pemisah = $d;
            }
        }
        $h = fopen('php://temp', 'r+');
        fwrite($h, $isi);
        rewind($h);
        $hasil = [];
        $no = 0;
        while (($r = fgetcsv($h, null, $pemisah, '"', '')) !== false) {
            $no++;
            if ($r === [null] || count($hasil) > self::MAKS_BARIS + 20) {
                continue;
            }
            // ="0812..." (cara ekspor CSV aplikasi ini menjaga angka panjang tetap teks) dibaca sebagai isinya.
            $hasil[$no] = array_map(static fn($v) => preg_match('/^="(.*)"$/s', (string)$v, $m) ? $m[1] : (string)$v, $r);
        }
        fclose($h);
        return $hasil;
    }

    /* ===================================================== ANALISIS */

    /**
     * Periksa setiap baris. Hasil per baris:
     *  aksi : baru | perbarui | lewati | galat
     *  data : kolom tabel pegawai yang akan disimpan; id: data lama (untuk perbarui/lewati)
     */
    public static function analisis(array $baris, string $mode): array
    {
        $jurusan = [];
        foreach (DB::all('SELECT id, kode, nama FROM jurusan') as $j) {
            $jurusan[self::kunci($j['kode'])] = (int)$j['id'];
            $jurusan[self::kunci($j['nama'])] ??= (int)$j['id'];
        }
        $kolom = self::kolom();
        $dilihat = [];
        $hasil = [];
        foreach ($baris as [$no, $sel]) {
            [$data, $pesan] = self::normalisasi($sel, $jurusan);
            $diisi = array_keys($data);

            // Duplikat di dalam berkas yang sama.
            foreach (['nip' => 'NIP', 'nuptk' => 'NUPTK', 'nik' => 'NIK'] as $k => $lbl) {
                if (isset($data[$k])) {
                    $kunci = $k . ':' . $data[$k];
                    if (isset($dilihat[$kunci])) {
                        $pesan[] = "$lbl sama dengan baris {$dilihat[$kunci]}.";
                    } else {
                        $dilihat[$kunci] = $no;
                    }
                }
            }
            if (!isset($data['nip']) && !isset($data['nuptk']) && !isset($data['nik']) && isset($data['nama'])) {
                $kunci = 'nama:' . mb_strtolower($data['nama']);
                if (isset($dilihat[$kunci])) {
                    $pesan[] = "Nama sama dengan baris {$dilihat[$kunci]} dan tidak ada NIP/NUPTK/NIK untuk membedakan.";
                } else {
                    $dilihat[$kunci] = $no;
                }
            }

            $lama = self::cariAda($data, $pesan);
            $r = ['baris' => $no, 'aksi' => 'galat', 'pesan' => [], 'data' => [], 'id' => $lama['id'] ?? null, 'cocok' => $lama['oleh'] ?? null];

            if ($lama && $mode !== 'perbarui') {
                $simpan = $lama;
                $r['aksi'] = 'lewati';
                $pesan = ['Sudah ada: ' . nama_gelar($lama) . ' (cocok ' . $lama['oleh'] . '); dilewati.'];
            } elseif ($lama) {
                $simpan = array_intersect_key($lama, $kolom + ['jurusan_id' => 1]);
                unset($simpan['jurusan']);
                foreach ($data as $k => $v) {
                    $simpan[$k] = $v;
                }
                foreach (PegawaiController::validasi($simpan, (int)$lama['id']) as $k => $m) {
                    $pesan[] = self::labelGalat($k, $m, $data);
                }
                $berubah = array_filter($diisi, static fn($k) => (string)($lama[$k] ?? '') !== (string)($simpan[$k] ?? ''));
                if (!$pesan) {
                    $r['aksi'] = $berubah ? 'perbarui' : 'lewati';
                    $r['data'] = array_intersect_key($simpan, array_flip($berubah));
                    $pesan[] = $berubah
                        ? 'Memperbarui data ' . nama_gelar($lama) . ' (cocok ' . $lama['oleh'] . '): ' . implode(', ', array_map(static fn($k) => mb_strtolower(rtrim(preg_replace('/\s*\(.*\)/', '', $kolom[$k === 'jurusan_id' ? 'jurusan' : $k][0]))), $berubah)) . '.'
                        : 'Sudah ada: ' . nama_gelar($lama) . ' (cocok ' . $lama['oleh'] . '), tidak ada perubahan.';
                }
            } else {
                foreach (['jenis' => 'Jenis', 'jenis_kelamin' => 'Jenis kelamin', 'status_kepegawaian' => 'Status kepegawaian'] as $k => $lbl) {
                    if (!isset($data[$k]) && !isset($sel[$k])) {
                        $pesan[] = "$lbl wajib diisi.";
                    }
                }
                $simpan = $data + ['aktif' => 1];
                foreach (PegawaiController::validasi($simpan) as $k => $m) {
                    $pesan[] = self::labelGalat($k, $m, $data);
                }
                if (!$pesan) {
                    $r['aksi'] = 'baru';
                    $r['data'] = $simpan;
                }
            }
            $r['pesan'] = $pesan;
            $r['tampil'] = [
                'nama'   => nama_gelar(['nama' => $simpan['nama'] ?? (string)($sel['nama'] ?? ''), 'gelar_depan' => $simpan['gelar_depan'] ?? null, 'gelar_belakang' => $simpan['gelar_belakang'] ?? null]),
                'nomor'  => isset($simpan['nip']) ? 'NIP ' . $simpan['nip'] : (isset($simpan['nuptk']) ? 'NUPTK ' . $simpan['nuptk'] : (isset($simpan['nik']) ? 'NIK ' . $simpan['nik'] : '')),
                'jenis'  => isset($simpan['jenis']) ? (JENIS_PEGAWAI[$simpan['jenis']] ?? '') : '',
                'status' => isset($simpan['status_kepegawaian']) ? (STATUS_PEGAWAI[$simpan['status_kepegawaian']] ?? '') : '',
            ];
            $hasil[] = $r;
        }
        return $hasil;
    }

    private static function labelGalat(string $k, string $pesan, array $data): string
    {
        return isset($data[$k]) && in_array($k, ['nip', 'nuptk', 'nik', 'email'], true) ? rtrim($pesan, '.') . ' (' . $data[$k] . ').' : $pesan;
    }

    /**
     * Cocokkan dengan data yang sudah ada: NIP, NUPTK, atau NIK; bila tidak ada yang cocok,
     * nama yang sama pada data yang nomor identitasnya masih kosong.
     */
    private static function cariAda(array $data, array &$pesan): ?array
    {
        $temu = [];
        foreach (['nip' => 'NIP', 'nuptk' => 'NUPTK', 'nik' => 'NIK'] as $k => $lbl) {
            if (isset($data[$k]) && ($row = DB::one("SELECT * FROM pegawai WHERE $k = ?", [$data[$k]]))) {
                $temu[$row['id']] ??= $row + ['oleh' => $lbl];
            }
        }
        if (count($temu) > 1) {
            $pesan[] = 'NIP/NUPTK/NIK cocok dengan beberapa data berbeda (' . implode(', ', array_map(static fn($r) => $r['nama'], $temu)) . ').';
            return null;
        }
        if ($temu) {
            return reset($temu);
        }
        if (!isset($data['nama'])) {
            return null;
        }
        $calon = array_filter(
            DB::all('SELECT * FROM pegawai WHERE LOWER(TRIM(nama)) = ?', [mb_strtolower($data['nama'])]),
            static function ($r) use ($data) {
                foreach (['nip', 'nuptk', 'nik'] as $k) {
                    if (isset($data[$k]) && $r[$k] !== null) {
                        return false;
                    }
                }
                return true;
            }
        );
        if (count($calon) > 1) {
            $pesan[] = 'Ada beberapa data bernama ' . $data['nama'] . '. Isi NIP/NUPTK/NIK untuk membedakan.';
            return null;
        }
        return $calon ? reset($calon) + ['oleh' => 'nama'] : null;
    }

    /**
     * Ubah isian sel menjadi nilai kolom tabel. Hanya kolom yang diisi yang dikembalikan.
     * @return array{0: array<string,mixed>, 1: list<string>}
     */
    private static function normalisasi(array $sel, array $jurusan): array
    {
        $d = [];
        $pesan = [];
        $teks = static function ($v, int $max): string {
            $v = is_float($v) ? self::angkaKeTeks($v) : (string)$v;
            return mb_substr($v, 0, $max);
        };
        foreach ($sel as $k => $v) {
            switch ($k) {
                case 'nama':
                    $d['nama'] = $teks($v, 150);
                    break;
                case 'gelar_depan':
                case 'gelar_belakang':
                    $d[$k] = $teks($v, $k === 'gelar_depan' ? 30 : 60);
                    break;
                case 'tempat_lahir':
                    $d[$k] = $teks($v, 100);
                    break;
                case 'pangkat_golongan':
                    $d[$k] = $teks($v, 60);
                    break;
                case 'jabatan':
                    $d[$k] = $teks($v, 100);
                    break;
                case 'telepon':
                    $d[$k] = $teks($v, 30);
                    if (preg_match('/^8\d{8,12}$/', $d[$k])) {
                        $d[$k] = '0' . $d[$k]; // angka 0 di depan hilang karena sel berformat angka
                    }
                    break;
                case 'alamat':
                    $d[$k] = $teks($v, 500);
                    break;
                case 'keterangan':
                    $d[$k] = $teks($v, 1000);
                    break;
                case 'email':
                    $d[$k] = mb_strtolower($teks($v, 150));
                    break;
                case 'mapel':
                case 'prodi':
                case 'perguruan_tinggi':
                    $d[$k] = $teks($v, 150);
                    break;
                case 'nip':
                case 'nuptk':
                case 'nik':
                    $lbl = strtoupper($k);
                    if (is_float($v) && $v >= 1e15) {
                        $pesan[] = "$lbl terbaca sebagai angka sehingga digit terakhirnya berubah. Ubah format kolom $lbl menjadi Teks lalu ketik ulang.";
                    } elseif (is_string($v) && preg_match('/\d[.,]?\d*e\+?\d+/i', $v)) {
                        $pesan[] = "$lbl tertulis dalam bentuk angka ilmiah ($v). Ubah format kolom $lbl menjadi Teks lalu ketik ulang.";
                    } else {
                        $angka = preg_replace('/\D+/', '', is_float($v) ? self::angkaKeTeks($v) : $v) ?? '';
                        if ($angka !== '') {
                            $d[$k] = $angka;
                        }
                    }
                    break;
                case 'tanggal_lahir':
                case 'tmt_kerja':
                    $tgl = self::tanggal($v);
                    if ($tgl === null) {
                        $pesan[] = ($k === 'tanggal_lahir' ? 'Tanggal lahir' : 'TMT') . ' "' . (is_float($v) ? self::angkaKeTeks($v) : $v) . '" tidak dikenali. Tulis dengan format DD-MM-YYYY.';
                    } else {
                        $d[$k] = $tgl;
                    }
                    break;
                case 'tahun_lulus':
                    $t = is_float($v) ? (int)$v : (preg_match('/^\d{4}$/', $v) ? (int)$v : null);
                    if ($t === null) {
                        $pesan[] = 'Tahun lulus harus 4 digit angka.';
                    } else {
                        $d[$k] = $t;
                    }
                    break;
                case 'jurusan':
                    $id = $jurusan[self::kunci($teks($v, 100))] ?? null;
                    if ($id === null) {
                        $pesan[] = 'Jurusan "' . $teks($v, 100) . '" tidak ada di Data Master.';
                    } else {
                        $d['jurusan_id'] = $id;
                    }
                    break;
                default:
                    $nilai = self::pilihan($k, $teks($v, 100));
                    if ($nilai === null) {
                        $pesan[] = self::kolom()[$k][0] . ' "' . $teks($v, 100) . '" tidak dikenali. Isian yang diterima: '
                            . implode(', ', self::kolom()[$k][5]) . '.';
                    } else {
                        $d[$k] = $nilai;
                    }
            }
        }
        $d = array_filter($d, static fn($v) => $v !== '');
        if (isset($d['nama'])) {
            // Gelar yang ikut tertulis di kolom nama: "Drs. H. Ahmad, M.Pd." -> gelar depan / nama / gelar belakang.
            if (!isset($d['gelar_belakang']) && preg_match('/^(.+?),\s*(\S.*)$/u', $d['nama'], $m)) {
                $d['nama'] = trim($m[1]);
                $d['gelar_belakang'] = mb_substr(trim($m[2]), 0, 60);
            }
            if (!isset($d['gelar_depan']) && preg_match('/^((?:(?:Prof|Dr|Drs|Dra|Ir|Hj|H)\.\s*)+)(\S.*)$/u', $d['nama'], $m)) {
                $d['gelar_depan'] = mb_substr(trim(preg_replace('/\.\s*/', '. ', $m[1]) ?? $m[1]), 0, 30);
                $d['nama'] = trim($m[2]);
            }
        }
        return [$d, $pesan];
    }

    /** Satu baris data pegawai dalam urutan kolom template (untuk ekspor yang bisa diimpor ulang). */
    public static function barisEkspor(array $p): array
    {
        $tgl = static fn(?string $v) => $v ? date('d-m-Y', strtotime($v)) : '';
        $status = ['pns' => 'PNS', 'pppk' => 'PPPK', 'gty' => 'GTY/PTY', 'gtt' => 'GTT/PTT', 'honorer' => 'Honorer'];
        $nilai = [
            'jenis'              => $p['jenis'] === 'guru' ? 'Guru' : 'Karyawan',
            'status_kepegawaian' => $status[$p['status_kepegawaian']] ?? $p['status_kepegawaian'],
            'tanggal_lahir'      => $tgl($p['tanggal_lahir']),
            'tmt_kerja'          => $tgl($p['tmt_kerja']),
            'jurusan'            => $p['jurusan_kode'] ?? '',
            'aktif'              => $p['aktif'] ? 'Ya' : 'Tidak',
        ];
        $baris = [];
        foreach (array_keys(self::kolom()) as $k) {
            $baris[] = $nilai[$k] ?? ($p[$k] ?? '');
        }
        return $baris;
    }

    /** Judul kolom template (tanpa tanda wajib). */
    public static function judulKolom(): array
    {
        return array_column(self::kolom(), 0);
    }

    /** Terjemahkan isian kolom berpilihan, termasuk sebutan lain yang umum dipakai. */
    public static function pilihan(string $k, string $v): string|int|null
    {
        $x = self::kunci($v);
        $peta = match ($k) {
            'jenis' => ['guru' => 'guru', 'pendidik' => 'guru', 'karyawan' => 'karyawan', 'tendik' => 'karyawan', 'tenagakependidikan' => 'karyawan',
                'tenagakependidikan/karyawan' => 'karyawan', 'staf' => 'karyawan', 'staff' => 'karyawan', 'pegawai' => 'karyawan', 'tu' => 'karyawan'],
            'jenis_kelamin' => ['l' => 'L', 'lakilaki' => 'L', 'laki' => 'L', 'pria' => 'L', 'p' => 'P', 'perempuan' => 'P', 'wanita' => 'P'],
            'status_kepegawaian' => ['pns' => 'pns', 'cpns' => 'pns', 'asn' => 'pns', 'pppk' => 'pppk', 'p3k' => 'pppk', 'gty' => 'gty', 'pty' => 'gty',
                'gty/pty' => 'gty', 'tetapyayasan' => 'gty', 'gtt' => 'gtt', 'ptt' => 'gtt', 'gtt/ptt' => 'gtt', 'tidaktetap' => 'gtt',
                'honorer' => 'honorer', 'honor' => 'honorer', 'honorsekolah' => 'honorer', 'honorerdaerah' => 'honorer'],
            'agama' => array_combine(array_map([self::class, 'kunci'], AGAMA), AGAMA) + ['protestan' => 'Kristen', 'kristenprotestan' => 'Kristen',
                'katholik' => 'Katolik', 'budha' => 'Buddha', 'khonghucu' => 'Konghucu', 'konghuchu' => 'Konghucu'],
            'status_kawin' => array_combine(array_map([self::class, 'kunci'], STATUS_KAWIN), STATUS_KAWIN) + ['lajang' => 'Belum kawin',
                'belummenikah' => 'Belum kawin', 'menikah' => 'Kawin', 'janda' => 'Cerai hidup', 'duda' => 'Cerai hidup'],
            'pendidikan' => array_combine(array_map([self::class, 'kunci'], PENDIDIKAN), PENDIDIKAN) + ['sma' => 'SMA/SMK', 'smk' => 'SMA/SMK',
                'slta' => 'SMA/SMK', 'ma' => 'SMA/SMK', 'sltp' => 'SMP', 'mts' => 'SMP', 'mi' => 'SD', 'di' => 'D1', 'dii' => 'D2', 'diii' => 'D3',
                'div' => 'D4', 'sarjana' => 'S1', 'magister' => 'S2', 'doktor' => 'S3'],
            'aktif' => ['ya' => 1, 'y' => 1, 'aktif' => 1, '1' => 1, 'true' => 1, 'tidak' => 0, 't' => 0, 'n' => 0, 'tidakaktif' => 0, '0' => 0,
                'false' => 0, 'nonaktif' => 0, 'pindah' => 0, 'pensiun' => 0],
            default => [],
        };
        return $peta[$x] ?? null;
    }

    /** Tanggal dari Excel (nomor seri) atau teks DD-MM-YYYY, DD/MM/YYYY, YYYY-MM-DD, "12 Mei 1987". */
    public static function tanggal(string|float $v): ?string
    {
        if (is_float($v)) {
            if ($v < 1 || $v > 80000) {
                return null;
            }
            return (new DateTimeImmutable('1899-12-30'))->modify('+' . (int)floor($v) . ' days')->format('Y-m-d');
        }
        $v = trim($v);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m)) {
            [$y, $b, $t] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $v, $m)) {
            [$t, $b, $y] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        } elseif (preg_match('/^(\d{1,2})[\s\-]+([A-Za-z]+)[\s\-]+(\d{4})$/', $v, $m)) {
            $bulan = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7, 'agu' => 8, 'agt' => 8,
                'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'nop' => 11, 'des' => 12, 'dec' => 12];
            $b = $bulan[substr(strtolower($m[2]), 0, 3)] ?? 0;
            [$t, $y] = [(int)$m[1], (int)$m[3]];
        } else {
            return null;
        }
        return ($y >= 1900 && $y <= 2100 && checkdate($b, $t, $y)) ? sprintf('%04d-%02d-%02d', $y, $b, $t) : null;
    }

    private static function angkaKeTeks(float $v): string
    {
        return (floor($v) === $v && abs($v) < 1e15) ? sprintf('%.0f', $v) : (string)$v;
    }

    /* ===================================================== SIMPAN */

    /** Simpan baris berstatus baru & perbarui dalam satu transaksi. */
    public static function simpan(array $hasil): array
    {
        return DB::tx(static function () use ($hasil) {
            $n = ['baru' => 0, 'perbarui' => 0];
            foreach ($hasil as $r) {
                if ($r['aksi'] === 'baru') {
                    DB::insert('pegawai', $r['data'] + ['created_at' => now(), 'updated_at' => now()]);
                    $n['baru']++;
                } elseif ($r['aksi'] === 'perbarui' && $r['data']) {
                    $lama = DB::one('SELECT * FROM pegawai WHERE id = ?', [$r['id']]) ?? [];
                    DB::update('pegawai', $r['data'] + ['updated_at' => now()], 'id = ?', [$r['id']]);
                    PegawaiLog::catat((int)$r['id'], $lama, $r['data'], 'impor');
                    PegawaiController::samakanAkun(array_merge($lama, $r['data']));
                    $n['perbarui']++;
                }
            }
            return $n;
        });
    }
}
