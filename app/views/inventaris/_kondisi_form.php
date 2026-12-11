<?php
/**
 * Formulir ubah jumlah per kondisi (Admin/Wakasek Sarpras).
 * @var array $row  @var string $kembali 'scan' | 'lihat'
 */
$fid = 'kondisi-' . (int)$row['id'];
$totalLama = (int)$row['jumlah_baik'] + (int)$row['jumlah_rusak_ringan'] + (int)$row['jumlah_rusak_berat'];
$kolom = [
    'jumlah_baik'         => ['Baik', 'success'],
    'jumlah_rusak_ringan' => ['Rusak ringan', 'warning'],
    'jumlah_rusak_berat'  => ['Rusak berat', 'danger'],
];
?>
<form method="post" action="<?= e(url('inventaris/kondisi')) ?>" data-kondisi-form data-total-lama="<?= $totalLama ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
    <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
    <div class="row g-2">
        <?php foreach ($kolom as $name => [$label, $warna]): ?>
            <div class="col-4">
                <label class="form-label small mb-1" for="<?= $fid . '-' . $name ?>"><i class="bi bi-circle-fill text-<?= $warna ?>"></i> <?= $label ?></label>
                <input class="form-control text-center fw-semibold" type="number" min="0" step="1" inputmode="numeric" required
                       id="<?= $fid . '-' . $name ?>" name="<?= $name ?>" value="<?= (int)$row[$name] ?>" data-kondisi-input>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="small mt-2" data-kondisi-total aria-live="polite">
        Jumlah total: <strong><?= angka($totalLama) ?></strong> <?= e($row['satuan']) ?>
    </div>
    <div class="mt-2">
        <label class="form-label small mb-1" for="<?= $fid ?>-catatan">Catatan <span class="text-muted">(opsional)</span></label>
        <textarea class="form-control" id="<?= $fid ?>-catatan" name="catatan" rows="2" maxlength="500"
                  placeholder="Mis. 2 unit monitor mati, dilaporkan wali kelas"></textarea>
    </div>
    <button class="btn btn-primary w-100 mt-3"><i class="bi bi-check2-circle"></i> Simpan Kondisi</button>
</form>
