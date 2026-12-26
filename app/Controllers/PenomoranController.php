<?php
declare(strict_types=1);

/** Pengaturan format penomoran otomatis (kode inventaris & nomor pengajuan) oleh Wakasek Sarpras/admin. */
final class PenomoranController
{
    public static function index(): void
    {
        require_role('sarpras', 'admin');
        $jurusan = array_column(DB::all('SELECT kode FROM jurusan ORDER BY kode'), 'kode');
        $errors = [];
        $isian = [];
        foreach (Penomoran::JENIS as $jenis => $d) {
            $isian[$jenis] = Penomoran::cfg($jenis);
        }

        if (is_post()) {
            foreach (Penomoran::JENIS as $jenis => $d) {
                $digit = (int)input("{$jenis}_digit");
                $cfg = [
                    'format' => preg_replace('/\s+/', ' ', strtoupper((string)input("{$jenis}_format"))),
                    'digit'  => $digit >= 1 && $digit <= 8 ? $digit : $d['digit'],
                    'reset'  => isset(Penomoran::RESET[input("{$jenis}_reset")]) ? input("{$jenis}_reset") : $d['reset'],
                ];
                // Penanda ditulis huruf besar; teks lain juga dijadikan huruf besar agar seragam.
                $isian[$jenis] = $cfg;
                if ($pesan = Penomoran::cekFormat($cfg['format'], $cfg['reset'], $cfg['digit'])) {
                    $errors["{$jenis}_format"] = $pesan;
                }
                foreach (self::lingkupJurusan($jenis, $cfg, $jurusan) as $kode) {
                    $k = self::namaBerikutnya($jenis, $kode);
                    $v = trim((string)input($k));
                    if ($v !== '' && (!ctype_digit($v) || (int)$v < 1 || (int)$v > 99999999)) {
                        $errors[$k] = 'Isi angka 1 atau lebih.';
                    }
                }
            }
            if (!$errors) {
                DB::tx(static function () use ($isian, $jurusan) {
                    foreach ($isian as $jenis => $cfg) {
                        $lama = Penomoran::cfg($jenis);
                        foreach (['format', 'digit', 'reset'] as $k) {
                            self::simpanSetting("nomor_{$jenis}_{$k}", (string)$cfg[$k]);
                        }
                        // Nomor berikutnya: hanya disimpan bila diubah dari nilai yang ditampilkan.
                        foreach (self::lingkupJurusan($jenis, $cfg, $jurusan) as $kode) {
                            $v = trim((string)input(self::namaBerikutnya($jenis, $kode)));
                            $tampil = (int)input(self::namaBerikutnya($jenis, $kode) . '_awal');
                            $formatSama = $lama['format'] === $cfg['format'] && $lama['reset'] === $cfg['reset'];
                            if ($v !== '' && ((int)$v !== $tampil || !$formatSama)) {
                                Penomoran::aturBerikutnya($jenis, $kode, (int)$v, $cfg);
                            }
                        }
                    }
                });
                flash('success', 'Pengaturan penomoran disimpan. Nomor baru akan memakai format ini.');
                redirect('penomoran');
            }
        }

        $baris = [];
        foreach (Penomoran::JENIS as $jenis => $d) {
            $cfg = Penomoran::cfg($jenis);
            $baris[$jenis] = [];
            foreach (self::lingkupJurusan($jenis, $cfg, $jurusan) as $kode) {
                $baris[$jenis][] = [
                    'kode'       => $kode,
                    'nama'       => self::namaBerikutnya($jenis, $kode),
                    'berikutnya' => Penomoran::berikutnya($jenis, $kode, $cfg),
                    'contoh'     => Penomoran::pratinjau($jenis, $kode),
                ];
            }
        }
        view('penomoran/index', [
            'title'   => 'Pengaturan Penomoran',
            'isian'   => $isian,
            'baris'   => $baris,
            'errors'  => $errors,
            'jurusan' => $jurusan,
        ]);
    }

    /**
     * Daftar jurusan yang punya penghitung sendiri: bila format memuat {JURUSAN}, tiap jurusan dihitung terpisah
     * (inventaris juga "UMUM"); bila tidak, satu penghitung bersama (null).
     */
    private static function lingkupJurusan(string $jenis, array $cfg, array $jurusan): array
    {
        if (!str_contains($cfg['format'], '{JURUSAN}')) {
            return [null];
        }
        return match ($jenis) {
            'pengajuan_jurusan' => $jurusan ?: [null],
            'pengajuan_umum'    => [null],
            default             => [null, ...$jurusan],
        };
    }

    private static function namaBerikutnya(string $jenis, ?string $kode): string
    {
        return $jenis . '_berikutnya_' . strtolower($kode ?? 'umum');
    }

    private static function simpanSetting(string $kunci, string $nilai): void
    {
        if (DB::val('SELECT 1 FROM pengaturan WHERE kunci = ?', [$kunci])) {
            DB::update('pengaturan', ['nilai' => $nilai], 'kunci = ?', [$kunci]);
        } else {
            DB::insert('pengaturan', ['kunci' => $kunci, 'nilai' => $nilai]);
        }
    }
}
