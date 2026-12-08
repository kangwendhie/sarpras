<?php
$owner = PengajuanService::isOwner($p, $u);
$canEdit = PengajuanService::canEdit($p, $u);
$submitErr = $owner && in_array($p['status'], PengajuanService::EDITABLE, true) ? PengajuanService::submitError($p, $u) : null;
$canSubmit = $owner && in_array($p['status'], PengajuanService::EDITABLE, true) && $submitErr === null;
$verKajur = PengajuanService::canVerifyKajur($p, $u);
$verSarpras = PengajuanService::canVerifySarpras($p, $u);
$canRealize = PengajuanService::canRealize($p, $u);
$sudahDiverifikasi = in_array($p['status'], ['disetujui', 'direalisasi'], true);

// Langkah alur
$viaKajur = $p['jenis'] === 'jurusan' && $p['pengaju_role'] !== 'kajur';
$st = $p['status'];
$kembaliOleh = in_array($st, ['revisi', 'ditolak'], true) ? ($p['sarpras_id'] ? 'sarpras' : 'kajur') : null;
$steps = [];
$steps[] = ['Diajukan', match (true) {
    $st === 'draft' => 'current', $st === 'revisi' => 'current', default => 'done' }, $st === 'revisi' ? 'Perlu revisi pengaju' : tgl($p['tanggal_diajukan'])];
if ($viaKajur) {
    $steps[] = ['Verifikasi Kajur', match (true) {
        $st === 'menunggu_kajur' => 'current',
        $kembaliOleh === 'kajur' => 'failed',
        in_array($st, ['menunggu_sarpras', 'disetujui', 'direalisasi'], true) || $kembaliOleh === 'sarpras' => 'done',
        default => '' }, $p['tanggal_verifikasi_kajur'] && $st !== 'menunggu_kajur' ? tgl($p['tanggal_verifikasi_kajur']) : ''];
}
$steps[] = ['Verifikasi Sarpras', match (true) {
    $st === 'menunggu_sarpras' => 'current',
    $kembaliOleh === 'sarpras' => 'failed',
    $sudahDiverifikasi => 'done',
    default => '' }, $p['tanggal_verifikasi_sarpras'] ? tgl($p['tanggal_verifikasi_sarpras']) : ''];
$steps[] = ['Realisasi', $st === 'direalisasi' ? 'done' : ($st === 'disetujui' ? 'current' : ''), $p['tanggal_realisasi'] ? tgl($p['tanggal_realisasi']) : ''];
$icons = ['done' => 'check-circle-fill', 'current' => 'circle-half', 'failed' => 'x-circle-fill', '' => 'circle'];
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <?php if ($owner): ?><li class="breadcrumb-item"><a href="<?= e(url('pengajuan')) ?>">Pengajuan Saya</a></li>
            <?php elseif ($verKajur || $verSarpras): ?><li class="breadcrumb-item"><a href="<?= e(url('verifikasi')) ?>">Verifikasi</a></li>
            <?php else: ?><li class="breadcrumb-item"><a href="<?= e(url('pengajuan/semua')) ?>">Pengajuan</a></li><?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?= e($p['nomor']) ?></li>
        </ol></nav>
        <h1><?= e($p['judul']) ?></h1>
        <p class="subtitle"><?= e($p['nomor']) ?> · <?= e(JENIS_PENGAJUAN[$p['jenis']]) ?><?= $p['jurusan_kode'] ? ' ' . e($p['jurusan_kode']) : '' ?> · <?= status_badge($st) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('laporan/detail', ['id' => $p['id']])) ?>"><i class="bi bi-printer"></i> Cetak</a>
        <?php if ($canEdit): ?>
            <a class="btn btn-outline-primary" href="<?= e(url('pengajuan/form', ['id' => $p['id']])) ?>"><i class="bi bi-pencil"></i> <?= $st === 'revisi' ? 'Perbaiki' : 'Ubah' ?></a>
        <?php endif; ?>
        <?php if ($canSubmit): ?>
            <form method="post" action="<?= e(url('pengajuan/ajukan')) ?>" data-confirm="Kirim pengajuan <?= e($p['nomor']) ?>? Setelah dikirim, pengajuan tidak dapat diubah kecuali dikembalikan untuk revisi.">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-primary"><i class="bi bi-send"></i> <?= $st === 'revisi' ? 'Kirim Ulang' : 'Kirim Pengajuan' ?></button>
            </form>
        <?php endif; ?>
        <?php if (PengajuanService::canDelete($p, $u)): ?>
            <form method="post" action="<?= e(url('pengajuan/hapus')) ?>" data-confirm="Hapus draft <?= e($p['nomor']) ?>? Tindakan ini tidak dapat dibatalkan.">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Hapus Draft</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($submitErr): ?>
    <div class="alert alert-danger"><i class="bi bi-calendar-x"></i> Pengajuan tidak dapat dikirim: <?= e($submitErr) ?></div>
<?php elseif ($st === 'draft' && $owner): ?>
    <div class="alert alert-info"><i class="bi bi-info-circle"></i> Pengajuan masih berupa draft dan belum diterima verifikator. Kirim sebelum cut off <strong><?= e(tgl($p['batas_pengajuan'], true)) ?></strong> (<?= e(sisa_waktu($p['batas_pengajuan'])) ?>).</div>
<?php elseif ($st === 'revisi' && $owner): ?>
    <div class="alert alert-warning"><i class="bi bi-arrow-counterclockwise"></i> Pengajuan dikembalikan untuk revisi. Perbaiki sesuai catatan verifikator lalu kirim ulang.</div>
<?php elseif ($st === 'dibatalkan'): ?>
    <div class="alert alert-secondary"><i class="bi bi-slash-circle"></i> Pengajuan ini telah dibatalkan oleh pengaju.</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <div class="flow-steps" aria-label="Alur verifikasi">
            <?php foreach ($steps as $i => [$label, $state, $info]): ?>
                <?php if ($i > 0): ?><i class="bi bi-chevron-right flow-arrow" aria-hidden="true"></i><?php endif; ?>
                <span class="flow-step <?= e($state) ?>">
                    <i class="bi bi-<?= $icons[$state] ?>" aria-hidden="true"></i>
                    <span><?= e($label) ?><?= $info ? ' <span class="opacity-75">· ' . e($info) . '</span>' : '' ?></span>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xxl-8">
        <div class="card mb-4">
            <div class="card-header">Rincian Pengajuan</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <dl class="dl-grid">
                            <dt>Pengaju</dt><dd><?= e($p['pengaju_nama']) ?><?= $p['pengaju_nip'] ? '<div class="small text-muted">NIP ' . e($p['pengaju_nip']) . '</div>' : '' ?></dd>
                            <dt>Unit</dt><dd><?= e($p['unit'] ?: '-') ?></dd>
                            <?php if ($p['jenis'] === 'jurusan'): ?><dt>Jurusan</dt><dd><?= e($p['jurusan_nama']) ?></dd><?php endif; ?>
                            <dt>Prioritas</dt><dd><?= prioritas_badge($p['prioritas']) ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="dl-grid">
                            <dt>Periode</dt><dd><?= e($p['periode_nama']) ?></dd>
                            <dt>Cut off</dt><dd><?= e(tgl($p['batas_pengajuan'], true)) ?></dd>
                            <dt>Dibuat</dt><dd><?= e(tgl($p['created_at'], true)) ?></dd>
                            <dt>Dikirim</dt><dd><?= e(tgl($p['tanggal_diajukan'], true)) ?></dd>
                        </dl>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small fw-semibold mb-1">Alasan / kebutuhan</div>
                        <div><?= nl2br(e($p['alasan'] ?: '-')) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($verSarpras): ?><form method="post" action="<?= e(url('pengajuan/verifikasi')) ?>" novalidate><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><?php endif; ?>

        <div class="card mb-4">
            <div class="card-header d-flex">
                <span>Barang / Alat yang Diajukan (<?= count($items) ?> item)</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0"<?= $verSarpras ? ' data-approve-table' : '' ?>>
                    <thead>
                    <tr>
                        <th>#</th><th>Barang / Alat</th><th class="num">Jumlah × Harga</th><th class="num">Subtotal</th>
                        <?php if ($verSarpras): ?><th style="width: 120px">Disetujui</th><th class="num">Subtotal Disetujui</th>
                        <?php elseif ($sudahDiverifikasi): ?><th class="num">Disetujui</th><th class="num">Subtotal Disetujui</th><?php endif; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $i => $it): ?>
                        <?php $sub = (int)$it['jumlah'] * (float)$it['harga_satuan']; ?>
                        <tr>
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($it['nama_barang']) ?> <span class="badge text-bg-light border fw-normal"><?= e(JENIS_BARANG[$it['jenis']] ?? $it['jenis']) ?></span></div>
                                <?php if ($it['spesifikasi']): ?><div class="small text-muted"><?= nl2br(e($it['spesifikasi'])) ?></div><?php endif; ?>
                                <?php if ($it['keterangan']): ?><div class="small fst-italic"><?= e($it['keterangan']) ?></div><?php endif; ?>
                            </td>
                            <td class="num"><?= angka($it['jumlah']) ?> <?= e($it['satuan']) ?> × <?= rupiah($it['harga_satuan']) ?></td>
                            <td class="num"><?= rupiah($sub) ?></td>
                            <?php if ($verSarpras): ?>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" class="form-control" name="disetujui[<?= (int)$it['id'] ?>]" min="0" max="<?= (int)$it['jumlah'] ?>"
                                               value="<?= (int)$it['jumlah'] ?>" data-approve-qty data-price="<?= e((string)(float)$it['harga_satuan']) ?>"
                                               aria-label="Jumlah disetujui untuk <?= e($it['nama_barang']) ?>">
                                    </div>
                                </td>
                                <td class="num" data-approve-sub><?= rupiah($sub) ?></td>
                            <?php elseif ($sudahDiverifikasi): ?>
                                <?php $ok = (int)$it['jumlah_disetujui']; ?>
                                <td class="num<?= $ok < (int)$it['jumlah'] ? ' text-warning-emphasis fw-semibold' : '' ?>"><?= angka($ok) ?> <?= e($it['satuan']) ?></td>
                                <td class="num"><?= rupiah($ok * (float)$it['harga_satuan']) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">Total</td>
                        <td class="num"><?= rupiah($p['total_diajukan']) ?></td>
                        <?php if ($verSarpras): ?><td></td><td class="num text-success" data-approve-total><?= rupiah($p['total_diajukan']) ?></td>
                        <?php elseif ($sudahDiverifikasi): ?><td></td><td class="num text-success"><?= rupiah($p['total_disetujui']) ?></td><?php endif; ?>
                    </tr>
                    </tfoot>
                </table>
            </div>
            <?php if ($verSarpras): ?>
                <div class="card-footer bg-white small text-muted">Ubah kolom <strong>Disetujui</strong> untuk menyetujui sebagian. Isi 0 untuk item yang tidak disetujui.</div>
            <?php endif; ?>
        </div>

        <?php if ($verKajur || $verSarpras): ?>
            <?php if ($verKajur): ?><form method="post" action="<?= e(url('pengajuan/verifikasi')) ?>" novalidate><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><?php endif; ?>
            <div class="card mb-4 border-primary">
                <div class="card-header text-bg-primary"><i class="bi bi-patch-check"></i> Verifikasi <?= $verKajur ? 'Ketua Jurusan' : 'Wakasek Bidang Sarpras' ?></div>
                <div class="card-body">
                    <?php if ($verKajur): ?>
                        <p class="small text-muted">Bila disetujui, pengajuan diteruskan ke Wakasek Sarpras untuk verifikasi akhir.</p>
                    <?php else: ?>
                        <p class="small text-muted">Keputusan Anda merupakan verifikasi akhir pengajuan ini.</p>
                    <?php endif; ?>
                    <label class="form-label" for="catatan">Catatan verifikasi</label>
                    <textarea class="form-control mb-1" id="catatan" name="catatan" rows="3" placeholder="Wajib diisi bila dikembalikan atau ditolak."></textarea>
                    <div class="form-text mb-3">Catatan akan terlihat oleh pengaju dan tercantum di laporan.</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-success" name="aksi" value="setujui" data-confirm="<?= $verKajur ? 'Setujui dan teruskan ke Wakasek Sarpras?' : 'Setujui pengajuan ini?' ?>">
                            <i class="bi bi-check2-circle"></i> <?= $verKajur ? 'Setujui & Teruskan' : 'Setujui' ?>
                        </button>
                        <button class="btn btn-outline-warning text-dark" name="aksi" value="revisi" data-confirm="Kembalikan ke pengaju untuk revisi?"><i class="bi bi-arrow-counterclockwise"></i> Kembalikan untuk Revisi</button>
                        <button class="btn btn-outline-danger" name="aksi" value="tolak" data-confirm="Tolak pengajuan ini? Pengaju tidak dapat mengirim ulang pengajuan yang ditolak."><i class="bi bi-x-circle"></i> Tolak</button>
                    </div>
                </div>
            </div>
            </form>
        <?php endif; ?>

        <?php if ($canRealize): ?>
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-truck"></i> Catat Realisasi Pengadaan</div>
                <div class="card-body">
                    <form method="post" action="<?= e(url('pengajuan/realisasi')) ?>" novalidate>
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="tanggal_realisasi">Tanggal diterima</label>
                                <input type="date" class="form-control" id="tanggal_realisasi" name="tanggal_realisasi" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="catatan_r">Catatan</label>
                                <input class="form-control" id="catatan_r" name="catatan" placeholder="mis. Barang diterima lengkap, no. faktur …">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="tambah_inventaris" name="tambah_inventaris" value="1" checked data-toggle-target="#opsi-inventaris">
                                    <label class="form-check-label" for="tambah_inventaris">Catat item yang disetujui ke Data Inventaris</label>
                                </div>
                            </div>
                            <div class="col-12" id="opsi-inventaris">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="lokasi_id">Lokasi penempatan</label>
                                        <select class="form-select" id="lokasi_id" name="lokasi_id">
                                            <option value="">— Pilih —</option>
                                            <?php foreach ($lokasi as $l): ?><option value="<?= (int)$l['id'] ?>"><?= e($l['nama']) ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="kategori_id">Kategori</label>
                                        <select class="form-select" id="kategori_id" name="kategori_id">
                                            <option value="">— Pilih —</option>
                                            <?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"><?= e($k['nama']) ?></option><?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="sumber_dana">Sumber dana</label>
                                        <input class="form-control" id="sumber_dana" name="sumber_dana" list="dana-list" placeholder="BOS, APBD, …">
                                        <datalist id="dana-list"><?php foreach (['BOS', 'BOP', 'APBN', 'APBD', 'Komite', 'Hibah'] as $s): ?><option value="<?= $s ?>"><?php endforeach; ?></datalist>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button class="btn btn-primary mt-3" data-confirm="Tandai pengajuan ini sudah direalisasikan?"><i class="bi bi-check2-all"></i> Tandai Direalisasi</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-xxl-4">
        <?php if ($p['catatan_kajur'] || $p['catatan_sarpras'] || $p['catatan_realisasi']): ?>
            <div class="card mb-4">
                <div class="card-header">Catatan Verifikator</div>
                <div class="list-group list-group-flush">
                    <?php if ($p['catatan_kajur']): ?>
                        <div class="list-group-item">
                            <div class="small text-muted">Ketua Jurusan · <?= e($p['kajur_nama']) ?> · <?= e(tgl($p['tanggal_verifikasi_kajur'], true)) ?></div>
                            <?= nl2br(e($p['catatan_kajur'])) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($p['catatan_sarpras']): ?>
                        <div class="list-group-item">
                            <div class="small text-muted">Wakasek Sarpras · <?= e($p['sarpras_nama']) ?> · <?= e(tgl($p['tanggal_verifikasi_sarpras'], true)) ?></div>
                            <?= nl2br(e($p['catatan_sarpras'])) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($p['catatan_realisasi']): ?>
                        <div class="list-group-item">
                            <div class="small text-muted">Realisasi · <?= e(tgl($p['tanggal_realisasi'])) ?></div>
                            <?= nl2br(e($p['catatan_realisasi'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">Riwayat</div>
            <div class="card-body">
                <ul class="timeline">
                    <?php foreach (array_reverse($logs) as $l): ?>
                        <li>
                            <span class="dot" aria-hidden="true"></span>
                            <div class="fw-semibold small"><?= e(LOG_AKSI[$l['aksi']] ?? $l['aksi']) ?></div>
                            <div class="small text-muted"><?= e($l['user_nama'] ?? 'Sistem') ?><?= $l['user_role'] ? ' (' . e(role_label($l['user_role'])) . ')' : '' ?> · <?= e(tgl($l['created_at'], true)) ?></div>
                            <?php if ($l['catatan']): ?><div class="small mt-1 p-2 bg-light rounded"><?= nl2br(e($l['catatan'])) ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <?php if (PengajuanService::canCancel($p, $u)): ?>
            <div class="card border-danger-subtle">
                <div class="card-body">
                    <form method="post" action="<?= e(url('pengajuan/batal')) ?>" data-confirm="Batalkan pengajuan <?= e($p['nomor']) ?>? Pengajuan yang dibatalkan tidak dapat dikirim lagi.">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <label class="form-label small" for="alasan_batal">Batalkan pengajuan</label>
                        <input class="form-control form-control-sm mb-2" id="alasan_batal" name="catatan" placeholder="Alasan pembatalan (opsional)">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-slash-circle"></i> Batalkan Pengajuan</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
