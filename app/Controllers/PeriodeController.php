<?php
declare(strict_types=1);

/** Periode pengajuan & batas waktu (cut off) — dikelola Wakasek Sarpras. */
final class PeriodeController
{
    public static function index(): void
    {
        require_role('sarpras', 'admin');
        $rows = DB::all("SELECT pr.*,
                            (SELECT COUNT(*) FROM pengajuan p WHERE p.periode_id = pr.id AND p.status <> 'draft') AS jumlah,
                            (SELECT COUNT(*) FROM pengajuan p WHERE p.periode_id = pr.id AND p.status IN ('menunggu_kajur', 'menunggu_sarpras')) AS menunggu,
                            (SELECT COALESCE(SUM(p.total_diajukan), 0) FROM pengajuan p WHERE p.periode_id = pr.id AND p.status NOT IN ('draft', 'dibatalkan')) AS diajukan,
                            (SELECT COALESCE(SUM(p.total_disetujui), 0) FROM pengajuan p WHERE p.periode_id = pr.id AND p.status IN ('disetujui', 'direalisasi')) AS disetujui,
                            (SELECT COUNT(*) FROM pengajuan p WHERE p.periode_id = pr.id) AS semua
                           FROM periode pr ORDER BY pr.batas_pengajuan DESC");
        view('periode/index', ['title' => 'Periode & Cut Off', 'rows' => $rows]);
    }

    public static function form(): void
    {
        require_role('sarpras', 'admin');
        $id = (int)query('id');
        $row = $id ? DB::one('SELECT * FROM periode WHERE id = ?', [$id]) : null;
        if ($id && !$row) {
            abort(404, 'Periode tidak ditemukan.');
        }
        $errors = [];
        $th = (int)date('Y');
        $data = $row ?? [
            'tahun_anggaran'  => (string)$th,
            'tanggal_buka'    => date('Y-m-d 07:00:00'),
            'batas_pengajuan' => date('Y-m-d 23:59:00', strtotime('+14 days')),
            'pagu_anggaran'   => 0,
            'status'          => 'aktif',
        ];
        if (is_post()) {
            $data = [
                'nama'            => (string)input('nama'),
                'tahun_anggaran'  => (string)input('tahun_anggaran'),
                'tanggal_buka'    => dt_db((string)input('tanggal_buka')),
                'batas_pengajuan' => dt_db((string)input('batas_pengajuan'), '23:59:00'),
                'pagu_anggaran'   => max(0, to_number(input('pagu_anggaran'))),
                'status'          => input('status') === 'ditutup' ? 'ditutup' : 'aktif',
                'keterangan'      => input('keterangan') ?: null,
            ];
            if ($data['nama'] === '') {
                $errors['nama'] = 'Nama periode wajib diisi.';
            }
            if ($data['tahun_anggaran'] === '') {
                $errors['tahun_anggaran'] = 'Tahun anggaran wajib diisi.';
            }
            if (!$data['tanggal_buka']) {
                $errors['tanggal_buka'] = 'Tanggal pembukaan wajib diisi.';
            }
            if (!$data['batas_pengajuan']) {
                $errors['batas_pengajuan'] = 'Batas pengajuan (cut off) wajib diisi.';
            } elseif ($data['tanggal_buka'] && $data['batas_pengajuan'] <= $data['tanggal_buka']) {
                $errors['batas_pengajuan'] = 'Cut off harus setelah tanggal pembukaan.';
            }
            if (!$errors) {
                // Cut off berlaku sampai akhir menit yang dipilih.
                $data['batas_pengajuan'] = substr($data['batas_pengajuan'], 0, 16) . ':59';
                $data['updated_at'] = now();
                if ($row) {
                    DB::update('periode', $data, 'id = ?', [$id]);
                    flash('success', 'Periode "' . $data['nama'] . '" diperbarui. Cut off: ' . tgl($data['batas_pengajuan'], true) . '.');
                } else {
                    $data['created_by'] = uid();
                    $data['created_at'] = now();
                    DB::insert('periode', $data);
                    flash('success', 'Periode "' . $data['nama'] . '" dibuat. Cut off: ' . tgl($data['batas_pengajuan'], true) . '.');
                }
                redirect('periode');
            }
        }
        view('periode/form', ['title' => $row ? 'Ubah Periode' : 'Buka Periode Baru', 'row' => $row, 'data' => $data, 'errors' => $errors]);
    }

    public static function status(): void
    {
        require_role('sarpras', 'admin');
        $id = (int)input('id');
        $row = DB::one('SELECT * FROM periode WHERE id = ?', [$id]);
        if ($row) {
            $baru = $row['status'] === 'aktif' ? 'ditutup' : 'aktif';
            DB::update('periode', ['status' => $baru, 'updated_at' => now()], 'id = ?', [$id]);
            flash('success', 'Periode "' . $row['nama'] . '" ' . ($baru === 'aktif' ? 'dibuka kembali.' : 'ditutup. Pengajuan yang masih revisi tidak dapat dikirim ulang.'));
        }
        redirect('periode');
    }

    public static function hapus(): void
    {
        require_role('sarpras', 'admin');
        $id = (int)input('id');
        $row = DB::one('SELECT * FROM periode WHERE id = ?', [$id]);
        if ($row) {
            if ((int)DB::val('SELECT COUNT(*) FROM pengajuan WHERE periode_id = ?', [$id]) > 0) {
                flash('danger', 'Periode "' . $row['nama'] . '" sudah memiliki pengajuan sehingga tidak dapat dihapus. Tutup periodenya saja.');
            } else {
                DB::exec('DELETE FROM periode WHERE id = ?', [$id]);
                flash('success', 'Periode "' . $row['nama'] . '" dihapus.');
            }
        }
        redirect('periode');
    }
}
