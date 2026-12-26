<?php
/** Isian unggah berkas scan SK. @var ?array $row @var string $jenisSk 'pengangkatan'|'mengajar' @var callable $err @var callable $inv */
?>
<div class="col-12">
    <label class="form-label" for="berkas">Berkas scan SK<?= !empty($mandiri) ? ' <span class="text-danger">*</span>' : '' ?></label>
    <?php if (!empty($row['berkas'])): ?>
        <div class="mb-2 small">
            Berkas saat ini:
            <a target="_blank" href="<?= e(url('sk/berkas', ['jenis' => $jenisSk, 'id' => $row['id']])) ?>"><i class="bi bi-paperclip"></i> <?= e($row['berkas_nama'] ?: 'Lihat berkas') ?></a>
        </div>
    <?php endif; ?>
    <input type="file" class="form-control<?= $inv('berkas') ?>" id="berkas" name="berkas" accept="application/pdf,image/jpeg,image/png" data-max-mb="<?= Arsip::MAKS_SK_MB ?>" aria-describedby="berkas-help">
    <div class="form-text" id="berkas-help">
        PDF, JPG, atau PNG, maksimal <?= Arsip::MAKS_SK_MB ?> MB.<?= !empty($row['berkas']) ? ' Pilih berkas baru untuk mengganti berkas saat ini.' : (!empty($mandiri) ? ' Wajib untuk verifikasi.' : ' Boleh menyusul.') ?>
    </div>
    <?= $err('berkas') ?>
    <?php if (!empty($row['berkas']) && empty($mandiri)): ?>
        <div class="form-check mt-1">
            <input class="form-check-input" type="checkbox" id="hapus_berkas" name="hapus_berkas" value="1">
            <label class="form-check-label" for="hapus_berkas">Hapus berkas saat ini</label>
        </div>
    <?php endif; ?>
</div>
