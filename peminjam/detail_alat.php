
<?php
require_once __DIR__ . '/layout.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT a.*, k.nama_kategori
    FROM alat a
    JOIN kategori k ON k.id_kategori = a.id_kategori
    WHERE a.id_alat = ?
");
$stmt->execute([$id]);
$a = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$a) {
    header('Location: alat.php');
    exit;
}

peminjamHeader('Detail Alat', 'Informasi lengkap inventaris');
?>

<div class="content-card">

    <h5 class="card-heading">Informasi Alat</h5>

    <div class="row g-4">

        <div class="col-md-3">
            <div class="stat-icon" style="width:90px;height:90px;font-size:40px;">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>

        <div class="col-md-9">

            <h4 class="fw-bold"><?= h($a['nama_alat']) ?></h4>

            <p class="text-secondary"><?= h($a['keterangan'] ?: 'Tidak ada keterangan.') ?></p>

            <table class="table">
                <tr>
                    <th width="180">Kode Alat</th>
                    <td><?= h($a['kode_alat']) ?></td>
                </tr>
                <tr>
                    <th>Barcode</th>
                    <td><?= h($a['barcode'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th>Kategori</th>
                    <td><?= h($a['nama_kategori']) ?></td>
                </tr>
                <tr>
                    <th>Stok Tersedia</th>
                    <td><?= (int)$a['stok'] ?></td>
                </tr>
                <tr>
                    <th>Kondisi</th>
                    <td><?= h(ucwords($a['kondisi'])) ?></td>
                </tr>
            </table>

            <div class="d-flex gap-2 flex-wrap">
                <a href="alat.php" class="btn-light-custom">Kembali</a>

                <?php if ($a['stok'] > 0 && $a['kondisi'] === 'baik'): ?>
                <a href="pinjam.php?id_alat=<?= (int)$a['id_alat'] ?>"
                   class="btn-primary-custom">
                    <i class="bi bi-clipboard-check"></i> Ajukan Peminjaman
                </a>
                <?php else: ?>
                <button class="btn btn-secondary" disabled>Alat Tidak Tersedia</button>
                <?php endif; ?>
            </div>
            <div class="form-text mt-2">Maksimal 3 unit barang dalam satu pengajuan.</div>

        </div>
    </div>
</div>

<?php peminjamFooter(); ?>
