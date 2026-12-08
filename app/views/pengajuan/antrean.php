<div class="page-header">
    <div>
        <h1>Verifikasi Pengajuan</h1>
        <p class="subtitle">
            <?= has_role('kajur')
                ? 'Pengajuan jurusan ' . e(user()['jurusan_nama']) . ' dari guru jurusan yang menunggu verifikasi Anda sebelum diteruskan ke Wakasek Sarpras.'
                : 'Pengajuan yang menunggu verifikasi akhir Wakasek Bidang Sarpras.' ?>
        </p>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link<?= $tab === 'menunggu' ? ' active' : '' ?>" href="<?= e(url('verifikasi')) ?>"<?= $tab === 'menunggu' ? ' aria-current="page"' : '' ?>>
            Menunggu Verifikasi <span class="badge rounded-pill text-bg-warning"><?= (int)$menunggu ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link<?= $tab === 'riwayat' ? ' active' : '' ?>" href="<?= e(url('verifikasi', ['tab' => 'riwayat'])) ?>"<?= $tab === 'riwayat' ? ' aria-current="page"' : '' ?>>Riwayat Verifikasi Saya</a>
    </li>
</ul>

<div class="card">
    <?php if (!$pg['rows']): ?>
        <div class="empty-state">
            <i class="bi bi-<?= $tab === 'menunggu' ? 'check2-circle' : 'clock-history' ?>"></i>
            <?= $tab === 'menunggu' ? 'Semua pengajuan sudah diverifikasi. Tidak ada antrean.' : 'Belum ada pengajuan yang Anda verifikasi.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nomor</th><th>Judul</th><th>Pengaju</th><th>Jenis</th><th><?= $tab === 'menunggu' ? 'Diajukan' : 'Diverifikasi' ?></th><th>Prioritas</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pg['rows'] as $r): ?>
                    <tr>
                        <td class="text-nowrap"><?= e($r['nomor']) ?></td>
                        <td><?= e($r['judul']) ?><div class="small text-muted"><?= (int)$r['jumlah_item'] ?> item</div></td>
                        <td><?= e($r['pengaju_nama']) ?><div class="small text-muted"><?= e($r['unit']) ?></div></td>
                        <td class="text-nowrap"><?= $r['jenis'] === 'jurusan' ? 'Jurusan <span class="badge text-bg-light border">' . e($r['jurusan_kode']) . '</span>' : 'Umum' ?></td>
                        <td class="text-nowrap small">
                            <?= e(tgl($tab === 'menunggu' ? $r['tanggal_diajukan'] : (has_role('kajur') ? $r['tanggal_verifikasi_kajur'] : $r['tanggal_verifikasi_sarpras']), true)) ?>
                        </td>
                        <td><?= prioritas_badge($r['prioritas']) ?></td>
                        <td class="num"><?= rupiah($r['total_diajukan']) ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm <?= $tab === 'menunggu' ? 'btn-primary' : 'btn-light' ?>" href="<?= e(url('pengajuan/lihat', ['id' => $r['id']])) ?>">
                                <?= $tab === 'menunggu' ? 'Periksa' : 'Lihat' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <div class="card-footer bg-white"><?= pager($pg) ?></div>
</div>
