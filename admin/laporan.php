
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$data = $pdo->query("
    SELECT * FROM v_laporan_peminjaman
    ORDER BY id_peminjaman DESC
")->fetchAll();

$totalTransaksi = count($data);
$totalDenda = 0;
$totalSelesai = 0;

foreach ($data as $d) {
    $totalDenda += $d['denda'];
    if ($d['status'] === 'dikembalikan') {
        $totalSelesai++;
    }
}

adminHeader('Laporan');
?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card-custom">
            <div class="text-secondary small">Total Transaksi</div>
            <h3 class="fw-bold"><?= $totalTransaksi ?></h3>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-custom">
            <div class="text-secondary small">Transaksi Dikembalikan</div>
            <h3 class="fw-bold"><?= $totalSelesai ?></h3>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-custom">
            <div class="text-secondary small">Total Denda</div>
            <h3 class="fw-bold">Rp <?= number_format($totalDenda, 0, ',', '.') ?></h3>
        </div>
    </div>
</div>

<div class="card-custom">
    <div class="d-flex justify-content-between flex-wrap gap-3 mb-3">
        <h5 class="fw-bold">Laporan Peminjaman</h5>
        <button class="btn btn-outline-primary" onclick="window.print()">
            <i class="bi bi-printer me-2"></i>Cetak
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Kategori</th>
                    <th>Jumlah</th>
                    <th>Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Kembali</th>
                    <th>Denda</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($data as $d): ?>
                <tr>
                    <td>#<?= e($d['id_peminjaman']) ?></td>
                    <td><?= e($d['peminjam']) ?></td>
                    <td><?= e($d['nama_alat']) ?></td>
                    <td><?= e($d['nama_kategori']) ?></td>
                    <td><?= e($d['jumlah']) ?></td>
                    <td><?= e($d['tgl_pinjam']) ?></td>
                    <td><?= e($d['tgl_kembali_rencana']) ?></td>
                    <td><?= e($d['tgl_kembali'] ?? '-') ?></td>
                    <td>Rp <?= number_format((float)$d['denda'], 0, ',', '.') ?></td>
                    <td><?= e(ucwords($d['status'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, button, .btn {
        display: none !important;
    }
    .main {
        margin: 0 !important;
        padding: 0 !important;
    }
    body {
        background: white !important;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php adminFooter(); ?>
