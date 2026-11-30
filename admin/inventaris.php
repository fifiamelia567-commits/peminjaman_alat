
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$data = $pdo->query("SELECT * FROM v_inventaris_alat ORDER BY nama_alat ASC")->fetchAll();

$total = count($data);
$stok = 0;
$dipinjam = 0;
$aset = 0;

foreach ($data as $d) {
    $stok += $d['stok_tersedia'];
    $dipinjam += $d['sedang_dipinjam'];
    $aset += $d['total_aset'];
}

adminHeader('Inventaris');
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card-custom">
            <div class="text-secondary small">Jenis Alat</div>
            <h3 class="fw-bold"><?= $total ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-custom">
            <div class="text-secondary small">Stok Tersedia</div>
            <h3 class="fw-bold"><?= $stok ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-custom">
            <div class="text-secondary small">Sedang Dipinjam</div>
            <h3 class="fw-bold"><?= $dipinjam ?></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-custom">
            <div class="text-secondary small">Total Aset</div>
            <h3 class="fw-bold"><?= $aset ?></h3>
        </div>
    </div>
</div>

<div class="card-custom">
    <h5 class="fw-bold mb-3">Ringkasan Inventaris</h5>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Barcode</th>
                    <th>Kondisi</th>
                    <th>Tersedia</th>
                    <th>Dipinjam</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($data as $i => $d): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= e($d['kode_alat']) ?></td>
                    <td class="fw-semibold"><?= e($d['nama_alat']) ?></td>
                    <td><?= e($d['nama_kategori']) ?></td>
                    <td><?= e($d['barcode'] ?? '-') ?></td>
                    <td><?= e(ucwords($d['kondisi'])) ?></td>
                    <td><?= e($d['stok_tersedia']) ?></td>
                    <td><?= e($d['sedang_dipinjam']) ?></td>
                    <td><?= e($d['total_aset']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php adminFooter(); ?>
