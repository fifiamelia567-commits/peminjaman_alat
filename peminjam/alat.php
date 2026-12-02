
<?php
require_once __DIR__ . '/layout.php';

$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT a.*, k.nama_kategori
    FROM alat a
    JOIN kategori k ON k.id_kategori = a.id_kategori
    WHERE a.nama_alat LIKE ?
       OR a.kode_alat LIKE ?
       OR a.barcode LIKE ?
       OR k.nama_kategori LIKE ?
       OR EXISTS (
            SELECT 1
            FROM unit_alat unit
            WHERE unit.id_alat = a.id_alat
              AND (
                  unit.kode_aset LIKE ?
                  OR unit.barcode_pabrik LIKE ?
                  OR unit.serial_number LIKE ?
              )
       )
    ORDER BY a.id_alat DESC
";

$stmt = $pdo->prepare($sql);
$keyword = "%$cari%";
$stmt->execute([$keyword, $keyword, $keyword, $keyword, $keyword, $keyword, $keyword]);
$alat = $stmt->fetchAll(PDO::FETCH_ASSOC);

peminjamHeader('Data Alat', 'Lihat daftar inventaris yang tersedia');
?>

<div class="content-card">

    <h5 class="card-heading">Daftar Alat</h5>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-9">
            <input type="text" name="cari" class="form-control"
                   placeholder="Scan barcode atau cari nama, kode alat/aset, serial..."
                   autocomplete="off"
                   value="<?= h($cari) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn-primary-custom flex-fill">Cari</button>
            <a href="alat.php" class="btn-light-custom">Reset</a>
        </div>
    </form>

    <div class="row g-3">
        <?php foreach ($alat as $a): ?>
        <div class="col-md-6 col-xl-4">
            <div class="border rounded-4 p-3 h-100">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="stat-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>

                    <span class="badge bg-light text-dark border">
                        <?= h($a['kode_alat']) ?>
                    </span>
                </div>

                <h6 class="fw-bold"><?= h($a['nama_alat']) ?></h6>

                <div class="text-secondary mb-2">
                    <?= h($a['nama_kategori']) ?>
                </div>

                <div class="mb-2">
                    Kondisi: <strong><?= h(ucwords($a['kondisi'])) ?></strong>
                </div>

                <div class="mb-3">
                    Stok tersedia:
                    <strong><?= (int)$a['stok'] ?></strong>
                </div>

                <a href="detail_alat.php?id=<?= (int)$a['id_alat'] ?>"
                   class="btn-primary-custom w-100 text-center">
                    Lihat Detail
                </a>

            </div>
        </div>
        <?php endforeach; ?>

        <?php if (!$alat): ?>
        <div class="col-12 text-center text-secondary py-5">
            Data alat tidak ditemukan.
        </div>
        <?php endif; ?>
    </div>

</div>

<?php peminjamFooter(); ?>
