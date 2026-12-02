
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        a.id_alat,
        a.kode_alat,
        a.barcode,
        a.nama_alat,
        a.stok,
        a.kondisi,
        k.nama_kategori,
        COUNT(u.id_unit) AS jumlah_unit
    FROM alat a
    JOIN kategori k ON k.id_kategori = a.id_kategori
    LEFT JOIN unit_alat u ON u.id_alat = a.id_alat
";

$params = [];

if ($cari !== '') {
    $sql .= " WHERE a.nama_alat LIKE ? OR a.kode_alat LIKE ? OR a.barcode LIKE ? OR u.kode_aset LIKE ? OR u.barcode_pabrik LIKE ? OR u.serial_number LIKE ?";
    $kata = "%{$cari}%";
    $params = [$kata, $kata, $kata, $kata, $kata, $kata];
}

$sql .= "
    GROUP BY a.id_alat, a.kode_alat, a.barcode, a.nama_alat,
             a.stok, a.kondisi, k.nama_kategori
    ORDER BY a.nama_alat ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dataAlat = $stmt->fetchAll(PDO::FETCH_ASSOC);

headerPetugas('Data Inventaris');
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="page-title">Data Inventaris</h4>
        <p class="text-secondary small mb-0">Daftar alat dan identitas aset sekolah.</p>
    </div>
</div>

<div class="content-card">
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="text" name="cari" id="barcodeInput" class="form-control"
                   placeholder="Scan barcode atau cari kode aset, kode alat, serial..."
                   autocomplete="off"
                   value="<?= e($cari) ?>" autofocus>
        </div>
        <div class="col-md-3 d-grid">
            <button class="btn btn-purple">
                <i class="bi bi-search"></i> Cari / Scan Barcode
            </button>
        </div>
    </form>

    <div class="alert alert-info small">
        Scan kode aset, barcode pabrik, barcode/kode alat, atau serial number pada kolom pencarian.
        Scanner keyboard akan mencari saat mengirim Enter.
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Alat</th>
                    <th>Barcode Pabrik</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Unit Terdata</th>
                    <th>Kondisi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$dataAlat): ?>
                <tr><td colspan="8" class="text-center py-4 text-secondary">Data alat tidak ditemukan.</td></tr>
            <?php else: ?>
                <?php foreach ($dataAlat as $i => $alat): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($alat['kode_alat']) ?></td>
                        <td><?= e($alat['barcode']) ?></td>
                        <td class="fw-semibold"><?= e($alat['nama_alat']) ?></td>
                        <td><?= e($alat['nama_kategori']) ?></td>
                        <td><?= (int)$alat['stok'] ?></td>
                        <td><?= (int)$alat['jumlah_unit'] ?></td>
                        <td><?= e(ucfirst($alat['kondisi'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="content-card">
    <h6 class="fw-bold mb-3">Informasi Identitas Barang</h6>
    <p class="small text-secondary mb-2">
        Barcode pabrik digunakan untuk mengenali jenis atau model alat.
        Kode aset digunakan untuk membedakan setiap unit fisik yang dimiliki sekolah.
    </p>
    <p class="small text-secondary mb-0">
        Petugas dapat memindai kedua jenis kode melalui kolom pencarian di atas.
    </p>
</div>

<?php footerPetugas(); ?>
