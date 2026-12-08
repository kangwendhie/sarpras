<?php
declare(strict_types=1);

final class DashboardController
{
    public static function index(): void
    {
        $u = user();
        $periode = PengajuanService::periodeAktif();
        $state = PengajuanService::periodeState($periode);

        $inv = DB::one('SELECT COUNT(*) AS jenis, COALESCE(SUM(jumlah_baik + jumlah_rusak_ringan + jumlah_rusak_berat), 0) AS unit,
                               COALESCE(SUM(jumlah_baik), 0) AS baik, COALESCE(SUM(jumlah_rusak_ringan), 0) AS rr,
                               COALESCE(SUM(jumlah_rusak_berat), 0) AS rb,
                               COALESCE(SUM((jumlah_baik + jumlah_rusak_ringan + jumlah_rusak_berat) * harga_satuan), 0) AS nilai
                          FROM inventaris');

        $saya = [];
        $terbaru = [];
        if (has_role(...ROLES_PENGAJU)) {
            foreach (DB::all('SELECT status, COUNT(*) AS n FROM pengajuan WHERE pengaju_id = ? GROUP BY status', [$u['id']]) as $r) {
                $saya[$r['status']] = (int)$r['n'];
            }
            $terbaru = DB::all('SELECT p.*, pr.nama AS periode_nama FROM pengajuan p JOIN periode pr ON pr.id = p.periode_id
                                 WHERE p.pengaju_id = ? ORDER BY p.updated_at DESC, p.id DESC LIMIT 5', [$u['id']]);
        }

        $antrean = [];
        if (has_role('kajur')) {
            $antrean = DB::all("SELECT p.*, u.nama AS pengaju_nama FROM pengajuan p JOIN users u ON u.id = p.pengaju_id
                                 WHERE p.status = 'menunggu_kajur' AND p.jurusan_id = ? ORDER BY p.tanggal_diajukan LIMIT 6", [$u['jurusan_id']]);
        } elseif (has_role('sarpras')) {
            $antrean = DB::all("SELECT p.*, u.nama AS pengaju_nama, j.kode AS jurusan_kode FROM pengajuan p
                                  JOIN users u ON u.id = p.pengaju_id LEFT JOIN jurusan j ON j.id = p.jurusan_id
                                 WHERE p.status = 'menunggu_sarpras' ORDER BY p.tanggal_diajukan LIMIT 6");
        }

        $ringkas = null;
        $perUnit = [];
        if ($periode && has_role('kajur', ...ROLES_PIMPINAN)) {
            $where = "p.periode_id = ? AND p.status <> 'draft'";
            $params = [$periode['id']];
            if (has_role('kajur')) {
                $where .= " AND p.jenis = 'jurusan' AND p.jurusan_id = ?";
                $params[] = $u['jurusan_id'];
            }
            $ringkas = ['status' => [], 'jumlah' => 0, 'diajukan' => 0.0, 'disetujui' => 0.0];
            foreach (DB::all("SELECT p.status, COUNT(*) AS n, SUM(p.total_diajukan) AS diajukan, SUM(p.total_disetujui) AS disetujui
                                FROM pengajuan p WHERE $where GROUP BY p.status", $params) as $r) {
                $ringkas['status'][$r['status']] = (int)$r['n'];
                $ringkas['jumlah'] += (int)$r['n'];
                if (!in_array($r['status'], ['dibatalkan'], true)) {
                    $ringkas['diajukan'] += (float)$r['diajukan'];
                }
                if (in_array($r['status'], ['disetujui', 'direalisasi'], true)) {
                    $ringkas['disetujui'] += (float)$r['disetujui'];
                }
            }
            if (!has_role('kajur')) {
                $perUnit = DB::all("SELECT CASE WHEN p.jenis = 'jurusan' THEN j.nama ELSE COALESCE(p.unit, 'Umum') END AS nama,
                                           COUNT(*) AS n, SUM(p.total_diajukan) AS diajukan
                                      FROM pengajuan p LEFT JOIN jurusan j ON j.id = p.jurusan_id
                                     WHERE $where AND p.status <> 'dibatalkan'
                                     GROUP BY CASE WHEN p.jenis = 'jurusan' THEN j.nama ELSE COALESCE(p.unit, 'Umum') END
                                     ORDER BY diajukan DESC LIMIT 8", $params);
            }
        }

        view('dashboard/index', compact('u', 'periode', 'state', 'inv', 'saya', 'terbaru', 'antrean', 'ringkas', 'perUnit') + ['title' => 'Dashboard']);
    }
}
