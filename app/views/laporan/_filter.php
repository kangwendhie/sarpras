<?php
/** Filter bersama laporan pengajuan. Butuh: $f, $periodes, $jurusan, $route, $statusOptions (opsional) */
$isKajur = has_role('kajur');
$params = array_diff_key($_GET, ['r' => 1, 'cetak' => 1, 'export' => 1]);
?>
<form class="filter-bar no-print" method="get">
    <input type="hidden" name="r" value="<?= e($route) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4 col-lg-3">
            <label class="form-label small" for="periode_id">Periode</label>
            <select class="form-select" id="periode_id" name="periode_id">
                <option value="">Semua periode</option>
                <?php foreach ($periodes as $pr): ?><option value="<?= (int)$pr['id'] ?>"<?= selected($f['periode_id'], $pr['id']) ?>><?= e($pr['nama']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php if (!$isKajur): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label small" for="jenis">Jenis</label>
                <select class="form-select" id="jenis" name="jenis">
                    <option value="">Semua</option>
                    <?php foreach (JENIS_PENGAJUAN as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['jenis'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label class="form-label small" for="jurusan_id">Jurusan</label>
                <select class="form-select" id="jurusan_id" name="jurusan_id">
                    <option value="">Semua</option>
                    <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($f['jurusan_id'], $j['id']) ?>><?= e($j['kode']) ?></option><?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label small" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <?php if (empty($noAllStatus)): ?><option value="">Semua (kecuali draft)</option><?php endif; ?>
                <option value="disetujui_semua"<?= selected($f['status'], 'disetujui_semua') ?>>Disetujui &amp; direalisasi</option>
                <option value="proses"<?= selected($f['status'], 'proses') ?>>Sedang diverifikasi</option>
                <?php foreach (STATUS_PENGAJUAN as $k => [$l]): ?>
                    <?php if ($k === 'draft') continue; ?>
                    <option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($l) ?></option>
                <?php endforeach; ?>
                <?php if (!empty($noAllStatus)): ?><option value="semua"<?= selected($f['status'], 'semua') ?>>Semua (kecuali draft)</option><?php endif; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-auto">
            <label class="form-label small" for="dari">Diajukan dari</label>
            <input type="date" class="form-control" id="dari" name="dari" value="<?= e($f['dari']) ?>">
        </div>
        <div class="col-6 col-md-4 col-lg-auto">
            <label class="form-label small" for="sampai">sampai</label>
            <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($f['sampai']) ?>">
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan</button>
            <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url($route, $params + ['cetak' => '1'])) ?>"><i class="bi bi-printer"></i> Cetak / PDF</a>
            <?php if (!empty($csv)): ?>
                <a class="btn btn-outline-secondary" href="<?= e(url($route, $params + ['export' => 'csv'])) ?>"><i class="bi bi-filetype-csv"></i> Ekspor CSV (Excel)</a>
            <?php endif; ?>
            <a class="btn btn-link" href="<?= e(url($route)) ?>">Atur ulang</a>
        </div>
    </div>
</form>
