<?php
declare(strict_types=1);

/**
 * Penomoran otomatis yang dapat diatur Wakasek Sarpras/admin: kode inventaris dan nomor pengajuan.
 *
 * Format berupa teks dengan penanda, mis. "{NO}/SARPRAS/{ROMAWI}/{TAHUN}". Nomor urut disimpan per jenis dan
 * per lingkup (periode reset + jurusan bila formatnya memuat {JURUSAN}) di tabel `penomoran`, lalu dicek
 * agar tidak bentrok dengan nomor yang sudah dipakai.
 */
final class Penomoran
{
    /** jenis => [label, tabel, kolom, format bawaan, digit bawaan, reset bawaan, contoh konteks] */
    public const JENIS = [
        'inventaris' => [
            'label'  => 'Kode Inventaris',
            'ket'    => 'Dipakai saat barang ditambahkan tanpa kode dan saat realisasi pengajuan dicatat ke inventaris.',
            'tabel'  => 'inventaris',
            'kolom'  => 'kode',
            'format' => 'INV/{TAHUN}/{NO}',
            'digit'  => 5,
            'reset'  => 'tahunan',
        ],
        'pengajuan_umum' => [
            'label'  => 'Nomor Pengajuan Umum',
            'ket'    => 'Pengajuan dari guru, Kepala TU, dan wakasek (diverifikasi langsung oleh Wakasek Sarpras).',
            'tabel'  => 'pengajuan',
            'kolom'  => 'nomor',
            'format' => 'PGU/{TAHUN}/{NO}',
            'digit'  => 4,
            'reset'  => 'tahunan',
        ],
        'pengajuan_jurusan' => [
            'label'  => 'Nomor Pengajuan Jurusan',
            'ket'    => 'Pengajuan guru jurusan (diverifikasi Ketua Jurusan, lalu Wakasek Sarpras).',
            'tabel'  => 'pengajuan',
            'kolom'  => 'nomor',
            'format' => 'PGJ/{JURUSAN}/{TAHUN}/{NO}',
            'digit'  => 4,
            'reset'  => 'tahunan',
        ],
    ];

    public const RESET = [
        'tahunan' => 'Setiap tahun',
        'bulanan' => 'Setiap bulan',
        'tidak'   => 'Tidak pernah',
    ];

    /** Penanda yang dapat dipakai dalam format. */
    public const PENANDA = [
        '{NO}'      => 'Nomor urut (diisi nol di depan sesuai jumlah digit)',
        '{TAHUN}'   => 'Tahun 4 digit, mis. 2026',
        '{TH}'      => 'Tahun 2 digit, mis. 26',
        '{BULAN}'   => 'Bulan 2 digit, mis. 07',
        '{ROMAWI}'  => 'Bulan angka Romawi, mis. VII',
        '{JURUSAN}' => 'Kode jurusan, mis. TKJ ("UMUM" bila bukan barang/pengajuan jurusan)',
    ];

    private const ROMAWI = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    public const MAKS_PANJANG = 60;

    /** Pengaturan aktif satu jenis: format, digit, reset. */
    public static function cfg(string $jenis): array
    {
        $d = self::JENIS[$jenis];
        $digit = (int)setting("nomor_{$jenis}_digit", (string)$d['digit']);
        $reset = setting("nomor_{$jenis}_reset", $d['reset']);
        return [
            'format' => setting("nomor_{$jenis}_format", $d['format']),
            'digit'  => $digit >= 1 && $digit <= 8 ? $digit : $d['digit'],
            'reset'  => isset(self::RESET[$reset]) ? $reset : $d['reset'],
        ];
    }

    /** Susun nomor dari format. */
    public static function susun(array $cfg, int $no, ?string $jurusan, int $waktu): string
    {
        $bulan = (int)date('n', $waktu);
        return strtr($cfg['format'], [
            '{NO}'      => str_pad((string)$no, $cfg['digit'], '0', STR_PAD_LEFT),
            '{TAHUN}'   => date('Y', $waktu),
            '{TH}'      => date('y', $waktu),
            '{BULAN}'   => date('m', $waktu),
            '{ROMAWI}'  => self::ROMAWI[$bulan],
            '{JURUSAN}' => self::kodeJurusan($jurusan),
        ]);
    }

    /** Lingkup penghitung: periode reset, ditambah jurusan bila format memuat {JURUSAN}. */
    public static function lingkup(array $cfg, ?string $jurusan, int $waktu): string
    {
        $periode = match ($cfg['reset']) {
            'tahunan' => date('Y', $waktu),
            'bulanan' => date('Y-m', $waktu),
            default   => 'semua',
        };
        return $periode . (str_contains($cfg['format'], '{JURUSAN}') ? '|' . self::kodeJurusan($jurusan) : '');
    }

    /**
     * Ambil nomor baru (menaikkan penghitung). Aman dipanggil di dalam transaksi lain.
     * @param ?string $jurusan kode jurusan (null = umum)
     */
    public static function ambil(string $jenis, ?string $jurusan = null, ?int $waktu = null): string
    {
        $waktu ??= time();
        $cfg = self::cfg($jenis);
        $lingkup = self::lingkup($cfg, $jurusan, $waktu);
        $d = self::JENIS[$jenis];
        return DB::tx(static function () use ($jenis, $lingkup, $cfg, $jurusan, $waktu, $d) {
            // Satu perintah atomik (upsert): membuat penghitung atau menaikkannya sambil mengunci barisnya.
            DB::exec('INSERT INTO penomoran (jenis, lingkup, terakhir, updated_at) VALUES (?, ?, 1, ?) '
                . (DB::driver() === 'mysql'
                    ? 'ON DUPLICATE KEY UPDATE terakhir = terakhir + 1, updated_at = VALUES(updated_at)'
                    : 'ON CONFLICT (jenis, lingkup) DO UPDATE SET terakhir = terakhir + 1, updated_at = excluded.updated_at'),
                [$jenis, $lingkup, now()]);
            $no = (int)DB::val('SELECT terakhir FROM penomoran WHERE jenis = ? AND lingkup = ?', [$jenis, $lingkup]);
            // Lewati nomor yang sudah terpakai (data lama, input manual, atau nomor berikutnya diatur lebih kecil).
            while (DB::val("SELECT 1 FROM {$d['tabel']} WHERE {$d['kolom']} = ?", [$nomor = self::susun($cfg, $no, $jurusan, $waktu)])) {
                $no++;
            }
            DB::exec('UPDATE penomoran SET terakhir = ? WHERE jenis = ? AND lingkup = ?', [$no, $jenis, $lingkup]);
            return $nomor;
        });
    }

    /** Nomor urut berikutnya untuk lingkup saat ini (tanpa menaikkan penghitung). */
    public static function berikutnya(string $jenis, ?string $jurusan = null, ?array $cfg = null): int
    {
        $cfg ??= self::cfg($jenis);
        $lingkup = self::lingkup($cfg, $jurusan, time());
        return (int)DB::val('SELECT terakhir FROM penomoran WHERE jenis = ? AND lingkup = ?', [$jenis, $lingkup]) + 1;
    }

    /** Pratinjau nomor berikutnya (tanpa menaikkan penghitung; nomor terpakai dilewati seperti saat diambil). */
    public static function pratinjau(string $jenis, ?string $jurusan = null): string
    {
        $cfg = self::cfg($jenis);
        $d = self::JENIS[$jenis];
        $no = self::berikutnya($jenis, $jurusan, $cfg);
        while (DB::val("SELECT 1 FROM {$d['tabel']} WHERE {$d['kolom']} = ?", [$nomor = self::susun($cfg, $no, $jurusan, time())])) {
            $no++;
        }
        return $nomor;
    }

    /** Atur nomor urut berikutnya pada lingkup saat ini. */
    public static function aturBerikutnya(string $jenis, ?string $jurusan, int $berikutnya, ?array $cfg = null): void
    {
        $cfg ??= self::cfg($jenis);
        $lingkup = self::lingkup($cfg, $jurusan, time());
        $nilai = max(0, $berikutnya - 1);
        if (DB::val('SELECT 1 FROM penomoran WHERE jenis = ? AND lingkup = ?', [$jenis, $lingkup])) {
            DB::exec('UPDATE penomoran SET terakhir = ?, updated_at = ? WHERE jenis = ? AND lingkup = ?', [$nilai, now(), $jenis, $lingkup]);
        } else {
            DB::insert('penomoran', ['jenis' => $jenis, 'lingkup' => $lingkup, 'terakhir' => $nilai, 'updated_at' => now()]);
        }
    }

    /** Pesan kesalahan format, atau null bila benar. */
    public static function cekFormat(string $format, string $reset, int $digit): ?string
    {
        if ($format === '') {
            return 'Format wajib diisi.';
        }
        if (substr_count($format, '{NO}') !== 1) {
            return 'Format harus memuat penanda {NO} tepat satu kali.';
        }
        $sisa = str_replace(array_keys(self::PENANDA), '', $format);
        if (preg_match('/[{}]/', $sisa)) {
            return 'Ada penanda yang tidak dikenal. Gunakan: ' . implode(' ', array_keys(self::PENANDA)) . '.';
        }
        if (!preg_match('~^[A-Za-z0-9 ./_\-]*$~', $sisa)) {
            return 'Selain penanda, gunakan huruf, angka, spasi, dan tanda / - . _ saja.';
        }
        $punyaTahun = str_contains($format, '{TAHUN}') || str_contains($format, '{TH}');
        $punyaBulan = str_contains($format, '{BULAN}') || str_contains($format, '{ROMAWI}');
        if ($reset === 'tahunan' && !$punyaTahun) {
            return 'Nomor kembali ke 1 setiap tahun, jadi format harus memuat {TAHUN} atau {TH} agar nomor tidak dobel.';
        }
        if ($reset === 'bulanan' && (!$punyaTahun || !$punyaBulan)) {
            return 'Nomor kembali ke 1 setiap bulan, jadi format harus memuat tahun ({TAHUN}/{TH}) dan bulan ({BULAN}/{ROMAWI}).';
        }
        $contoh = self::susun(['format' => $format, 'digit' => $digit], 1, 'AKL', mktime(0, 0, 0, 12, 1, 2026));
        if (mb_strlen($contoh) > self::MAKS_PANJANG) {
            return 'Nomor yang dihasilkan terlalu panjang (maksimal ' . self::MAKS_PANJANG . ' karakter).';
        }
        return null;
    }

    private static function kodeJurusan(?string $kode): string
    {
        $kode = strtoupper(trim((string)$kode));
        return $kode !== '' ? $kode : 'UMUM';
    }
}
