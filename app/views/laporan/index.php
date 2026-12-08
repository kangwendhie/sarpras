<?php
$cards = [
    ['laporan/rekap', 'table', 'Rekapitulasi Pengajuan', 'Daftar seluruh pengajuan beserta pengaju, nilai diajukan & disetujui, status dan verifikator. Ringkasan per status.'],
    ['laporan/barang', 'boxes', 'Rekap Kebutuhan Barang & Alat', 'Gabungan item dari semua pengajuan: total jumlah diajukan/disetujui, kisaran harga, dan unit pengguna. Acuan pengadaan.'],
    ['laporan/unit', 'diagram-3', 'Rekap per Jurusan & Unit', 'Jumlah dan nilai pengajuan setiap jurusan dan unit, termasuk yang disetujui, ditolak, dan masih diproses.'],
];
if (!has_role('kajur')) {
    $cards[] = ['laporan/inventaris', 'box-seam', 'Laporan Data Inventaris', 'Cetak daftar inventaris beserta kondisi dan nilai aset. Filter dapat diatur dari halaman Data Inventaris.'];
}
?>
<div class="page-header">
    <div>
        <h1>Laporan</h1>
        <p class="subtitle">
            Laporan pengajuan belanja barang dan alat<?= has_role('kajur') ? ' jurusan ' . e(user()['jurusan_nama']) : '' ?>.
            Setiap laporan dapat dicetak / disimpan sebagai PDF dan diekspor ke Excel (CSV).
            Laporan lengkap per pengajuan tersedia melalui tombol <strong>Cetak</strong> di halaman detail pengajuan.
        </p>
    </div>
</div>
<div class="row g-3">
    <?php foreach ($cards as [$route, $icon, $judul, $desc]): ?>
        <div class="col-md-6 col-xl-3">
            <a class="card stat-card h-100" href="<?= e(url($route)) ?>"<?= $route === 'laporan/inventaris' ? ' target="_blank"' : '' ?>>
                <div class="card-body">
                    <div class="stat-icon bg-soft-primary mb-3"><i class="bi bi-<?= e($icon) ?>"></i></div>
                    <h2 class="h6"><?= e($judul) ?></h2>
                    <p class="small text-muted mb-0"><?= e($desc) ?></p>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
