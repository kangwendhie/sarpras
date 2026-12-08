<?php
declare(strict_types=1);

/** Data awal wajib: pengaturan & akun administrator. */
function seed_default(string $adminPassword): void
{
    $settings = [
        'nama_sekolah'  => 'SMK Negeri Contoh',
        'alamat'        => 'Jl. Pendidikan No. 1',
        'kota'          => 'Kota Contoh',
        'telepon'       => '(021) 000000',
        'email'         => 'info@sekolah.sch.id',
        'website'       => '',
        'kepsek_nama'   => '',
        'kepsek_nip'    => '',
        'logo'          => '',
        'demo'          => '0',
    ];
    foreach ($settings as $k => $v) {
        DB::insert('pengaturan', ['kunci' => $k, 'nilai' => $v]);
    }
    DB::insert('users', [
        'nama'       => 'Administrator',
        'username'   => 'admin',
        'password'   => password_hash($adminPassword, PASSWORD_DEFAULT),
        'role'       => 'admin',
        'unit'       => 'Administrator Sistem',
        'aktif'      => 1,
        'created_at' => now(),
    ]);
}

/** Data contoh untuk mencoba aplikasi. Semua akun contoh berkata sandi "password". */
function seed_demo(): void
{
    $t = now();
    $d = static fn(string $rel) => date('Y-m-d H:i:s', strtotime($rel));

    DB::update('pengaturan', ['nilai' => 'SMK Negeri 1 Nusantara'], 'kunci = ?', ['nama_sekolah']);
    DB::update('pengaturan', ['nilai' => 'Jl. Merdeka No. 45, Kel. Sukamaju'], 'kunci = ?', ['alamat']);
    DB::update('pengaturan', ['nilai' => 'Bandung'], 'kunci = ?', ['kota']);
    DB::update('pengaturan', ['nilai' => 'Drs. H. Ahmad Fauzi, M.Pd.'], 'kunci = ?', ['kepsek_nama']);
    DB::update('pengaturan', ['nilai' => '196805121994031005'], 'kunci = ?', ['kepsek_nip']);
    DB::update('pengaturan', ['nilai' => '1'], 'kunci = ?', ['demo']);

    $jur = [];
    foreach ([['TKJ', 'Teknik Komputer dan Jaringan'], ['TKR', 'Teknik Kendaraan Ringan'], ['AKL', 'Akuntansi dan Keuangan Lembaga']] as [$k, $n]) {
        $jur[$k] = DB::insert('jurusan', ['kode' => $k, 'nama' => $n, 'created_at' => $t]);
    }

    $pass = password_hash('password', PASSWORD_DEFAULT);
    $users = [
        ['kepsek', 'Drs. H. Ahmad Fauzi, M.Pd.', '196805121994031005', 'kepsek', null, 'Kepala Sekolah'],
        ['sarpras', 'Budi Santoso, S.T.', '197503142000121002', 'sarpras', null, 'Wakasek Bidang Sarana Prasarana'],
        ['wakakur', 'Dra. Siti Rahmawati', '197201082003122001', 'wakasek', null, 'Wakasek Bidang Kurikulum'],
        ['ktu', 'Hendra Gunawan, S.E.', '198001022005011003', 'kepala_tu', null, 'Tata Usaha'],
        ['kajur_tkj', 'Rina Marlina, S.Kom.', '198304112009022004', 'kajur', 'TKJ', 'Ketua Jurusan TKJ'],
        ['kajur_tkr', 'Agus Setiawan, S.Pd.', '198107252008011006', 'kajur', 'TKR', 'Ketua Jurusan TKR'],
        ['kajur_akl', 'Dewi Lestari, S.E.', '198509192010012007', 'kajur', 'AKL', 'Ketua Jurusan AKL'],
        ['guru_tkj', 'Fajar Nugraha, S.Kom.', '199002142019031008', 'guru', 'TKJ', 'Guru Produktif TKJ'],
        ['guru_tkr', 'Yusuf Maulana, S.Pd.', '199107302020121009', 'guru', 'TKR', 'Guru Produktif TKR'],
        ['guru_mtk', 'Lina Kartika, S.Pd.', '198812052014022010', 'guru', null, 'Guru Matematika'],
        ['guru_or', 'Dimas Pratama, S.Pd.', '199305172022031011', 'guru', null, 'Guru PJOK'],
    ];
    $uid = [];
    foreach ($users as [$username, $nama, $nip, $role, $jk, $unit]) {
        $uid[$username] = DB::insert('users', [
            'nama' => $nama, 'nip' => $nip, 'username' => $username, 'password' => $pass,
            'role' => $role, 'jurusan_id' => $jk ? $jur[$jk] : null, 'unit' => $unit,
            'aktif' => 1, 'created_at' => $t,
        ]);
    }

    $kat = [];
    foreach (['Elektronik & TIK', 'Mebeler', 'Alat Praktik', 'Alat Tulis Kantor', 'Alat Olahraga', 'Buku & Media Pembelajaran'] as $n) {
        $kat[$n] = DB::insert('kategori', ['nama' => $n, 'created_at' => $t]);
    }
    $lok = [];
    foreach ([['R-X1', 'Ruang Kelas X-1', 'Wali Kelas X-1'], ['LAB-KOM1', 'Lab Komputer 1', 'Kajur TKJ'], ['BKL-TKR', 'Bengkel Otomotif', 'Kajur TKR'],
              ['R-TU', 'Ruang Tata Usaha', 'Kepala TU'], ['R-GURU', 'Ruang Guru', 'Wakasek Sarpras'], ['PERPUS', 'Perpustakaan', 'Kepala Perpustakaan'],
              ['LAB-AKL', 'Lab Akuntansi', 'Kajur AKL'], ['GOR', 'Lapangan & Gudang Olahraga', 'Guru PJOK']] as [$k, $n, $pj]) {
        $lok[$k] = DB::insert('lokasi', ['kode' => $k, 'nama' => $n, 'penanggung_jawab' => $pj, 'created_at' => $t]);
    }

    $inv = [
        ['Komputer PC Core i5', 'alat', 'Elektronik & TIK', 'LAB-KOM1', 'TKJ', 'Lenovo', 'Core i5, RAM 8GB, SSD 256GB, Monitor 19"', 'unit', 30, 4, 2, 7500000, 2022, 'BOS'],
        ['Switch Manageable 24 Port', 'alat', 'Elektronik & TIK', 'LAB-KOM1', 'TKJ', 'Cisco', 'Catalyst 2960 24 port', 'unit', 3, 1, 0, 6500000, 2021, 'APBD'],
        ['Proyektor LCD', 'alat', 'Elektronik & TIK', 'R-X1', null, 'Epson', '3500 lumens', 'unit', 12, 2, 1, 5200000, 2020, 'BOS'],
        ['Meja Siswa', 'barang', 'Mebeler', 'R-X1', null, 'Lokal', 'Kayu jati, 1 orang', 'buah', 34, 2, 0, 450000, 2019, 'BOS'],
        ['Kursi Siswa', 'barang', 'Mebeler', 'R-X1', null, 'Lokal', 'Kayu jati', 'buah', 33, 3, 0, 300000, 2019, 'BOS'],
        ['Kunci Momen (Torque Wrench)', 'alat', 'Alat Praktik', 'BKL-TKR', 'TKR', 'Tekiro', '1/2", 28–210 Nm', 'set', 6, 1, 1, 1250000, 2021, 'APBN'],
        ['Engine Stand Trainer', 'alat', 'Alat Praktik', 'BKL-TKR', 'TKR', 'Toyota', 'Mesin bensin 4 silinder', 'unit', 2, 0, 0, 45000000, 2018, 'APBN'],
        ['Printer Laser', 'alat', 'Elektronik & TIK', 'R-TU', null, 'HP', 'LaserJet Pro M404', 'unit', 3, 1, 0, 3800000, 2022, 'BOS'],
        ['Lemari Arsip Besi', 'barang', 'Mebeler', 'R-TU', null, 'Brother', '4 laci', 'unit', 5, 0, 0, 2300000, 2020, 'BOS'],
        ['Bola Voli', 'barang', 'Alat Olahraga', 'GOR', null, 'Mikasa', 'MVA 200', 'buah', 8, 2, 3, 650000, 2023, 'BOS'],
        ['Buku Paket Matematika Kelas X', 'barang', 'Buku & Media Pembelajaran', 'PERPUS', null, 'Erlangga', 'Kurikulum Merdeka', 'eksemplar', 120, 10, 5, 85000, 2023, 'BOS'],
        ['Kalkulator Akuntansi', 'alat', 'Alat Praktik', 'LAB-AKL', 'AKL', 'Casio', 'DJ-120D', 'buah', 36, 4, 0, 210000, 2022, 'BOS'],
    ];
    $i = 1;
    foreach ($inv as [$nama, $jenis, $k, $l, $j, $merk, $spek, $sat, $b, $rr, $rb, $harga, $th, $dana]) {
        DB::insert('inventaris', [
            'kode' => sprintf('INV/%d/%05d', $th, $i++), 'nama' => $nama, 'jenis' => $jenis,
            'kategori_id' => $kat[$k], 'lokasi_id' => $lok[$l], 'jurusan_id' => $j ? $jur[$j] : null,
            'merk' => $merk, 'spesifikasi' => $spek, 'satuan' => $sat, 'jumlah_baik' => $b,
            'jumlah_rusak_ringan' => $rr, 'jumlah_rusak_berat' => $rb, 'harga_satuan' => $harga,
            'tahun_perolehan' => $th, 'sumber_dana' => $dana, 'created_at' => $t, 'updated_at' => $t,
        ]);
    }

    // Periode lalu (ditutup) & periode berjalan (aktif).
    $tahun = (int)date('Y');
    $pLalu = DB::insert('periode', [
        'nama' => 'Pengajuan Belanja Semester Ganjil ' . $tahun . '/' . ($tahun + 1), 'tahun_anggaran' => (string)$tahun,
        'tanggal_buka' => $d('-120 days 07:00'), 'batas_pengajuan' => $d('-90 days 23:59'),
        'pagu_anggaran' => 150000000, 'status' => 'ditutup', 'keterangan' => 'Periode semester ganjil.',
        'created_by' => $uid['sarpras'], 'created_at' => $d('-121 days'),
    ]);
    $pAktif = DB::insert('periode', [
        'nama' => 'Pengajuan Belanja Semester Genap ' . $tahun . '/' . ($tahun + 1), 'tahun_anggaran' => (string)($tahun + 1),
        'tanggal_buka' => $d('-10 days 07:00'), 'batas_pengajuan' => $d('+14 days 23:59'),
        'pagu_anggaran' => 200000000, 'status' => 'aktif',
        'keterangan' => 'Ajukan kebutuhan barang dan alat untuk semester genap. Pengajuan setelah cut off tidak diproses.',
        'created_by' => $uid['sarpras'], 'created_at' => $d('-11 days'),
    ]);

    $buat = static function (array $o) use ($uid, $jur): int {
        $pengaju = DB::one('SELECT * FROM users WHERE id = ?', [$uid[$o['pengaju']]]);
        $jenis = $o['jenis'] ?? 'umum';
        $jk = $jenis === 'jurusan' ? DB::val('SELECT kode FROM jurusan WHERE id = ?', [$pengaju['jurusan_id']]) : null;
        $nomor = PengajuanService::nomorBaru([], $jenis, $jk);
        $id = DB::insert('pengajuan', [
            'nomor' => $nomor, 'periode_id' => $o['periode'], 'jenis' => $jenis,
            'jurusan_id' => $jenis === 'jurusan' ? $pengaju['jurusan_id'] : null, 'unit' => $pengaju['unit'],
            'pengaju_id' => $pengaju['id'], 'judul' => $o['judul'], 'alasan' => $o['alasan'],
            'prioritas' => $o['prioritas'] ?? 'sedang', 'status' => 'draft',
            'created_at' => $o['waktu'][0], 'updated_at' => $o['waktu'][0],
        ]);
        foreach ($o['items'] as [$nama, $jb, $spek, $jml, $sat, $harga, $setuju]) {
            DB::insert('pengajuan_item', [
                'pengajuan_id' => $id, 'nama_barang' => $nama, 'jenis' => $jb, 'spesifikasi' => $spek,
                'jumlah' => $jml, 'satuan' => $sat, 'harga_satuan' => $harga,
                'jumlah_disetujui' => in_array($o['status'], ['disetujui', 'direalisasi'], true) ? $setuju : null,
            ]);
        }
        DB::insert('pengajuan_log', ['pengajuan_id' => $id, 'user_id' => $pengaju['id'], 'aksi' => 'buat',
            'status_dari' => null, 'status_ke' => 'draft', 'created_at' => $o['waktu'][0]]);
        $status = $o['status'];
        $data = ['status' => $status];
        $w = $o['waktu'];
        if ($status !== 'draft') {
            $data['tanggal_diajukan'] = $w[1];
            $langsung = $jenis !== 'jurusan' || $pengaju['role'] === 'kajur';
            $ke = $langsung ? 'menunggu_sarpras' : 'menunggu_kajur';
            DB::insert('pengajuan_log', ['pengajuan_id' => $id, 'user_id' => $pengaju['id'], 'aksi' => 'ajukan',
                'status_dari' => 'draft', 'status_ke' => $ke, 'created_at' => $w[1]]);
            if ($jenis === 'jurusan') {
                $kajurId = (int)DB::val("SELECT id FROM users WHERE role = 'kajur' AND jurusan_id = ?", [$pengaju['jurusan_id']]);
                if ($langsung) {
                    $data += ['kajur_id' => $kajurId, 'tanggal_verifikasi_kajur' => $w[1], 'catatan_kajur' => 'Diajukan langsung oleh Ketua Jurusan.'];
                } elseif ($status !== 'menunggu_kajur') {
                    $aksiK = $status === 'revisi' && ($o['oleh'] ?? '') === 'kajur' ? 'revisi' : ($status === 'ditolak' && ($o['oleh'] ?? '') === 'kajur' ? 'tolak' : 'setujui');
                    $keK = ['setujui' => 'menunggu_sarpras', 'revisi' => 'revisi', 'tolak' => 'ditolak'][$aksiK];
                    $data += ['kajur_id' => $kajurId, 'tanggal_verifikasi_kajur' => $w[2], 'catatan_kajur' => $o['catatan_kajur'] ?? 'Sesuai kebutuhan praktik jurusan.'];
                    DB::insert('pengajuan_log', ['pengajuan_id' => $id, 'user_id' => $kajurId, 'aksi' => $aksiK . '_kajur',
                        'status_dari' => 'menunggu_kajur', 'status_ke' => $keK, 'catatan' => $data['catatan_kajur'], 'created_at' => $w[2]]);
                }
            }
            if (in_array($status, ['disetujui', 'direalisasi', 'ditolak', 'revisi'], true) && ($o['oleh'] ?? 'sarpras') === 'sarpras') {
                $aksiS = ['disetujui' => 'setujui', 'direalisasi' => 'setujui', 'ditolak' => 'tolak', 'revisi' => 'revisi'][$status];
                $keS = $status === 'direalisasi' ? 'disetujui' : $status;
                $data += ['sarpras_id' => $uid['sarpras'], 'tanggal_verifikasi_sarpras' => $w[3], 'catatan_sarpras' => $o['catatan_sarpras'] ?? null];
                DB::insert('pengajuan_log', ['pengajuan_id' => $id, 'user_id' => $uid['sarpras'], 'aksi' => $aksiS . '_sarpras',
                    'status_dari' => 'menunggu_sarpras', 'status_ke' => $keS, 'catatan' => $o['catatan_sarpras'] ?? null, 'created_at' => $w[3]]);
            }
            if ($status === 'direalisasi') {
                $data += ['tanggal_realisasi' => $w[4], 'catatan_realisasi' => 'Barang telah diterima dan diperiksa.'];
                DB::insert('pengajuan_log', ['pengajuan_id' => $id, 'user_id' => $uid['sarpras'], 'aksi' => 'realisasi',
                    'status_dari' => 'disetujui', 'status_ke' => 'direalisasi', 'catatan' => 'Barang telah diterima dan diperiksa.', 'created_at' => $w[4]]);
            }
        }
        DB::update('pengajuan', $data, 'id = ?', [$id]);
        PengajuanService::hitungTotal($id);
        return $id;
    };

    // --- Periode lalu ---
    $buat(['periode' => $pLalu, 'pengaju' => 'guru_tkj', 'jenis' => 'jurusan', 'status' => 'direalisasi', 'prioritas' => 'tinggi',
        'judul' => 'Penambahan perangkat jaringan Lab Komputer 1',
        'alasan' => 'Switch lama sering mati dan jumlah port tidak mencukupi untuk praktik siswa kelas XI.',
        'waktu' => [$d('-110 days'), $d('-109 days'), $d('-107 days'), $d('-100 days'), $d('-80 days')],
        'catatan_sarpras' => 'Disetujui, router disesuaikan dengan anggaran.',
        'items' => [['Switch Manageable 24 Port', 'alat', 'Cisco Catalyst 2960', 2, 'unit', 6500000, 2],
                    ['Router MikroTik RB951', 'alat', 'RB951Ui-2HnD', 6, 'unit', 850000, 4],
                    ['Kabel UTP Cat6', 'barang', '1 roll 305 m', 3, 'roll', 1750000, 3]]]);
    $buat(['periode' => $pLalu, 'pengaju' => 'ktu', 'status' => 'direalisasi',
        'judul' => 'ATK Tata Usaha semester ganjil', 'alasan' => 'Kebutuhan administrasi persuratan dan arsip.',
        'waktu' => [$d('-105 days'), $d('-104 days'), null, $d('-99 days'), $d('-85 days')],
        'items' => [['Kertas HVS A4 80 gsm', 'barang', 'Sinar Dunia', 40, 'rim', 55000, 40],
                    ['Tinta Printer Laser', 'barang', 'HP 76A', 6, 'buah', 1200000, 4]]]);
    $buat(['periode' => $pLalu, 'pengaju' => 'guru_or', 'status' => 'ditolak',
        'judul' => 'Pengadaan meja tenis meja', 'alasan' => 'Ekstrakurikuler tenis meja belum memiliki meja.',
        'waktu' => [$d('-100 days'), $d('-98 days'), null, $d('-95 days')],
        'catatan_sarpras' => 'Anggaran periode ini sudah terserap. Silakan ajukan kembali periode berikutnya.',
        'items' => [['Meja Tenis Meja', 'alat', 'Standar turnamen', 2, 'unit', 4500000, 0]]]);

    // --- Periode aktif ---
    $buat(['periode' => $pAktif, 'pengaju' => 'guru_tkj', 'jenis' => 'jurusan', 'status' => 'menunggu_kajur', 'prioritas' => 'tinggi',
        'judul' => 'Penggantian komputer rusak Lab Komputer 1',
        'alasan' => 'Terdapat 6 unit komputer rusak sehingga 1 komputer dipakai 2–3 siswa saat praktik.',
        'waktu' => [$d('-4 days'), $d('-3 days')],
        'items' => [['Komputer PC Core i5', 'alat', 'Core i5 Gen 12, RAM 16GB, SSD 512GB', 6, 'unit', 8500000, 0],
                    ['UPS 1200VA', 'alat', 'APC BX1200', 6, 'unit', 1650000, 0]]]);
    $buat(['periode' => $pAktif, 'pengaju' => 'guru_tkr', 'jenis' => 'jurusan', 'status' => 'menunggu_sarpras',
        'judul' => 'Alat praktik servis berkala', 'alasan' => 'Menunjang praktik kelas XI TKR pada materi servis berkala.',
        'waktu' => [$d('-8 days'), $d('-7 days'), $d('-6 days')],
        'items' => [['Kunci Momen (Torque Wrench)', 'alat', '1/2", 28–210 Nm', 4, 'set', 1250000, 0],
                    ['Oli Mesin SAE 10W-40', 'barang', 'Kemasan 4 liter', 12, 'galon', 220000, 0],
                    ['Kompresor Udara', 'alat', '1 HP, tangki 50 L', 1, 'unit', 3750000, 0]]]);
    $buat(['periode' => $pAktif, 'pengaju' => 'wakakur', 'status' => 'disetujui', 'prioritas' => 'tinggi',
        'judul' => 'Perangkat pendukung ANBK', 'alasan' => 'Persiapan Asesmen Nasional Berbasis Komputer.',
        'waktu' => [$d('-9 days'), $d('-9 days'), null, $d('-5 days')],
        'catatan_sarpras' => 'Disetujui sebagian, headset menyesuaikan stok yang ada.',
        'items' => [['Laptop Proktor', 'alat', 'Core i5, RAM 8GB', 2, 'unit', 9000000, 2],
                    ['Headset', 'barang', 'Stereo dengan mic', 40, 'buah', 75000, 25]]]);
    $buat(['periode' => $pAktif, 'pengaju' => 'guru_mtk', 'status' => 'revisi',
        'judul' => 'Alat peraga matematika', 'alasan' => 'Media pembelajaran geometri ruang kelas X.',
        'waktu' => [$d('-7 days'), $d('-6 days'), null, $d('-2 days')],
        'catatan_sarpras' => 'Mohon lengkapi spesifikasi dan sertakan perbandingan harga dari 2 toko.',
        'items' => [['Alat Peraga Bangun Ruang', 'alat', 'Set akrilik', 5, 'set', 350000, 0]]]);
    $buat(['periode' => $pAktif, 'pengaju' => 'kajur_akl', 'jenis' => 'jurusan', 'status' => 'menunggu_sarpras',
        'judul' => 'Lisensi aplikasi akuntansi', 'alasan' => 'Praktik komputer akuntansi kelas XII.',
        'waktu' => [$d('-2 days'), $d('-2 days')],
        'items' => [['Lisensi Aplikasi Akuntansi (Edukasi)', 'barang', 'Lisensi lab 36 PC, 1 tahun', 1, 'paket', 7500000, 0]]]);
    $buat(['periode' => $pAktif, 'pengaju' => 'ktu', 'status' => 'draft',
        'judul' => 'ATK Tata Usaha semester genap', 'alasan' => 'Kebutuhan administrasi semester genap.',
        'waktu' => [$d('-1 days')],
        'items' => [['Kertas HVS A4 80 gsm', 'barang', 'Sinar Dunia', 35, 'rim', 57000, 0],
                    ['Map Ordner', 'barang', 'Bantex', 24, 'buah', 32000, 0]]]);
}
