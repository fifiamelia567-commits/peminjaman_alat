
<?php
require_once __DIR__ . '/layout.php';

$cari = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "
    SELECT p.*, a.nama_alat, a.kode_alat
    FROM peminjaman p
    JOIN alat a ON a.id_alat = p.id_alat
    WHERE p.id_user = ?
";

$params = [$idUser];

if ($cari !== '') {
    $sql .= " AND (
        a.nama_alat LIKE ?
        OR a.kode_alat LIKE ?
        OR a.barcode LIKE ?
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
    )";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}

if (in_array($status, ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

peminjamHeader('Riwayat Peminjaman', 'Daftar seluruh pengajuan peminjaman kamu');
?>

<div class="content-card">

    <h5 class="card-heading">Riwayat Peminjaman</h5>

    <form method="GET" class="row g-2 mb-4">

        <div class="col-md-6">
            <input type="text" name="cari" class="form-control"
                   placeholder="Scan barcode atau cari nama, kode alat/aset..."
                   autocomplete="off"
                   value="<?= h($cari) ?>">
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <?php foreach (['menunggu', 'disetujui', 'ditolak', 'dikembalikan'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                        <?= ucfirst($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button class="btn-primary-custom flex-fill">Filter</button>
            <a href="riwayat.php" class="btn-light-custom">Reset</a>
        </div>

    </form>

    <div class="table-responsive">
        <table class="table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Alat</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                    <th>Proses</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($data): ?>

                    <?php foreach ($data as $r): ?>
                    <tr>
                        <td>#<?= (int)$r['id_peminjaman'] ?></td>

                        <td>
                            <strong><?= h($r['nama_alat']) ?></strong><br>
                            <small class="text-secondary"><?= h($r['kode_alat']) ?></small>
                        </td>

                        <td><?= (int)$r['jumlah'] ?></td>

                        <td><?= h($r['tgl_pinjam']) ?></td>

                        <td><?= h($r['tgl_kembali_rencana']) ?></td>

                        <td>
                            <span class="badge-status status-<?= h($r['status']) ?>">
                                <?= ucfirst(h($r['status'])) ?>
                            </span>
                        </td>

                        <td>
                            <a href="detail_peminjaman.php?id=<?= (int)$r['id_peminjaman'] ?>"
                               class="btn btn-sm btn-outline-primary">
                                Detail
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            Belum ada riwayat peminjaman.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>

        </table>
    </div>

</div>

<?php peminjamFooter(); ?>
