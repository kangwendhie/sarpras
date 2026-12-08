<?php
$stateBadge = [
    'terbuka'      => ['Menerima pengajuan', 'success'],
    'belum_dibuka' => ['Belum dibuka', 'secondary'],
    'lewat_cutoff' => ['Lewat cut off', 'warning'],
    'ditutup'      => ['Ditutup', 'dark'],
];
?>
<div class="page-header">
    <div>
        <h1>Periode &amp; Cut Off Pengajuan</h1>
        <p class="subtitle">Tentukan kapan pengajuan belanja dibuka dan batas akhir (cut off) pengirimannya.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('periode/form')) ?>"><i class="bi bi-calendar-plus"></i> Buka Periode Baru</a>
</div>

<div class="alert alert-light border small">
    <i class="bi bi-info-circle"></i>
    <strong>Aturan cut off:</strong> pengajuan baru hanya dapat dikirim di antara tanggal buka dan cut off.
    Setelah cut off, pengajuan yang sudah masuk tetap dapat diverifikasi, dan pengajuan yang dikembalikan untuk revisi
    masih dapat dikirim ulang selama periode belum <em>ditutup</em>. Ubah periode untuk memperpanjang cut off.
</div>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state"><i class="bi bi-calendar"></i>Belum ada periode. Buka periode agar guru dan unit dapat mengajukan belanja.</div></div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($rows as $r): ?>
        <?php [$sl, $sc] = $stateBadge[PengajuanService::periodeState($r)]; ?>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex gap-2 align-items-start mb-2">
                        <div class="flex-grow-1">
                            <h2 class="h6 mb-1"><?= e($r['nama']) ?></h2>
                            <div class="small text-muted">Tahun anggaran <?= e($r['tahun_anggaran']) ?></div>
                        </div>
                        <span class="badge text-bg-<?= $sc ?>"><?= e($sl) ?></span>
                    </div>
                    <dl class="dl-grid small mb-3">
                        <dt>Dibuka</dt><dd><?= e(tgl($r['tanggal_buka'], true)) ?></dd>
                        <dt>Cut off</dt><dd class="fw-semibold"><?= e(tgl($r['batas_pengajuan'], true)) ?>
                            <?php if (PengajuanService::periodeState($r) === 'terbuka'): ?><span class="text-success">(<?= e(sisa_waktu($r['batas_pengajuan'])) ?>)</span><?php endif; ?></dd>
                        <?php if ((float)$r['pagu_anggaran'] > 0): ?><dt>Pagu anggaran</dt><dd><?= rupiah($r['pagu_anggaran']) ?></dd><?php endif; ?>
                        <?php if ($r['keterangan']): ?><dt>Keterangan</dt><dd><?= e($r['keterangan']) ?></dd><?php endif; ?>
                    </dl>
                    <div class="row g-2 text-center small mb-3">
                        <div class="col-3"><div class="fw-bold fs-6"><?= (int)$r['jumlah'] ?></div><div class="text-muted">Masuk</div></div>
                        <div class="col-3"><div class="fw-bold fs-6"><?= (int)$r['menunggu'] ?></div><div class="text-muted">Menunggu</div></div>
                        <div class="col-3"><div class="fw-bold"><?= rupiah($r['diajukan']) ?></div><div class="text-muted">Diajukan</div></div>
                        <div class="col-3"><div class="fw-bold text-success"><?= rupiah($r['disetujui']) ?></div><div class="text-muted">Disetujui</div></div>
                    </div>
                    <?php if ((float)$r['pagu_anggaran'] > 0): ?>
                        <?php $pct = min(100, round((float)$r['disetujui'] / (float)$r['pagu_anggaran'] * 100, 1)); ?>
                        <div class="small text-muted mb-1">Serapan pagu oleh pengajuan disetujui: <?= angka($pct, 1) ?>%</div>
                        <div class="progress mb-3" style="height: 6px" role="progressbar" aria-label="Serapan pagu" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-success" style="width: <?= $pct ?>%"></div>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('periode/form', ['id' => $r['id']])) ?>"><i class="bi bi-pencil"></i> Ubah / Perpanjang</a>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('pengajuan/semua', ['periode_id' => $r['id']])) ?>"><i class="bi bi-list-ul"></i> Pengajuan</a>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('laporan/rekap', ['periode_id' => $r['id']])) ?>"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a>
                        <form method="post" action="<?= e(url('periode/status')) ?>" class="ms-auto"
                              data-confirm="<?= $r['status'] === 'aktif' ? 'Tutup periode ini? Pengajuan baru maupun kiriman ulang revisi tidak akan diterima.' : 'Buka kembali periode ini?' ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm <?= $r['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                <i class="bi bi-<?= $r['status'] === 'aktif' ? 'lock' : 'unlock' ?>"></i> <?= $r['status'] === 'aktif' ? 'Tutup Periode' : 'Buka Kembali' ?>
                            </button>
                        </form>
                        <?php if ((int)$r['semua'] === 0): ?>
                            <form method="post" action="<?= e(url('periode/hapus')) ?>" data-confirm="Hapus periode &quot;<?= e($r['nama']) ?>&quot;?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-sm btn-light text-danger" aria-label="Hapus periode"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
