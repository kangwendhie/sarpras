<?php $saya = $mode === 'saya'; ?>
<div class="page-header">
    <div>
        <h1><?= e($title) ?></h1>
        <p class="subtitle"><?= $saya ? 'Pengajuan belanja barang dan alat yang Anda buat.' : 'Pantau seluruh pengajuan belanja beserta status verifikasinya.' ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!$saya && has_role('kajur', ...ROLES_PIMPINAN)): ?>
            <a class="btn btn-outline-secondary" href="<?= e(url('laporan/rekap', array_diff_key($_GET, ['r' => 1, 'page' => 1, 'q' => 1]))) ?>"><i class="bi bi-file-earmark-bar-graph"></i> Lihat Laporan</a>
        <?php endif; ?>
        <?php if ($saya && $state === 'terbuka'): ?>
            <a class="btn btn-primary" href="<?= e(url('pengajuan/form')) ?>"><i class="bi bi-plus-lg"></i> Buat Pengajuan</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($saya) { require BASE_PATH . '/app/views/partials/cutoff.php'; } ?>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="r" value="<?= e($saya ? 'pengajuan' : 'pengajuan/semua') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4 col-lg-3">
            <label class="form-label small" for="q">Cari</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nomor, judul<?= $saya ? '' : ', pengaju, unit' ?>">
        </div>
        <div class="col-6 col-md-4 col-lg-3">
            <label class="form-label small" for="periode_id">Periode</label>
            <select class="form-select" id="periode_id" name="periode_id">
                <option value="">Semua periode</option>
                <?php foreach ($periodes as $pr): ?><option value="<?= (int)$pr['id'] ?>"<?= selected($f['periode_id'], $pr['id']) ?>><?= e($pr['nama']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label small" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua status</option>
                <option value="proses"<?= selected($f['status'], 'proses') ?>>Sedang diverifikasi</option>
                <?php foreach (STATUS_PENGAJUAN as $k => [$l]): ?>
                    <?php if ($k === 'draft' && !$saya && !has_role('admin')) continue; ?>
                    <option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (!$saya && !has_role('kajur')): ?>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small" for="jenis">Jenis</label>
                <select class="form-select" id="jenis" name="jenis">
                    <option value="">Semua</option>
                    <?php foreach (JENIS_PENGAJUAN as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['jenis'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small" for="jurusan_id">Jurusan</label>
                <select class="form-select" id="jurusan_id" name="jurusan_id">
                    <option value="">Semua</option>
                    <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($f['jurusan_id'], $j['id']) ?>><?= e($j['kode']) ?></option><?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-link" href="<?= e(url($saya ? 'pengajuan' : 'pengajuan/semua')) ?>">Atur ulang</a>
        </div>
    </div>
</form>

<?php if (!$saya && !empty($sum)): ?>
    <div class="d-flex flex-wrap gap-4 small mb-2">
        <span>Jumlah: <strong><?= angka($sum['n']) ?></strong> pengajuan</span>
        <span>Total diajukan: <strong><?= rupiah($sum['diajukan']) ?></strong></span>
        <span>Total disetujui: <strong class="text-success"><?= rupiah($sum['disetujui']) ?></strong></span>
    </div>
<?php endif; ?>

<div class="card">
    <?php if (!$pg['rows']): ?>
        <div class="empty-state">
            <i class="bi bi-cart"></i>
            <?php if (array_filter($f)): ?>
                Tidak ada pengajuan yang cocok dengan filter.
            <?php elseif ($saya): ?>
                Anda belum memiliki pengajuan.
                <?php if ($state === 'terbuka'): ?><div class="mt-2"><a href="<?= e(url('pengajuan/form')) ?>" class="btn btn-primary btn-sm">Buat pengajuan pertama</a></div><?php endif; ?>
            <?php else: ?>
                Belum ada pengajuan yang masuk.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Nomor</th><th>Judul</th>
                    <?php if (!$saya): ?><th>Pengaju</th><?php endif; ?>
                    <th>Jenis</th><th>Diajukan</th><th class="num">Total Diajukan</th><th class="num">Disetujui</th><th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pg['rows'] as $r): ?>
                    <tr>
                        <td class="text-nowrap"><a href="<?= e(url('pengajuan/lihat', ['id' => $r['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($r['nomor']) ?></a></td>
                        <td>
                            <?= e($r['judul']) ?>
                            <div class="small text-muted"><?= (int)$r['jumlah_item'] ?> item · <?= e($r['periode_nama']) ?></div>
                        </td>
                        <?php if (!$saya): ?><td><?= e($r['pengaju_nama']) ?><div class="small text-muted"><?= e($r['unit']) ?></div></td><?php endif; ?>
                        <td class="text-nowrap"><?= $r['jenis'] === 'jurusan' ? 'Jurusan <span class="badge text-bg-light border">' . e($r['jurusan_kode']) . '</span>' : 'Umum' ?></td>
                        <td class="text-nowrap small"><?= e(tgl($r['tanggal_diajukan'])) ?></td>
                        <td class="num"><?= rupiah($r['total_diajukan']) ?></td>
                        <td class="num"><?= in_array($r['status'], ['disetujui', 'direalisasi'], true) ? rupiah($r['total_disetujui']) : '<span class="text-muted">-</span>' ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <div class="card-footer bg-white"><?= pager($pg) ?></div>
</div>
