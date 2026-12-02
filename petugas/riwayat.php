
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

$cari = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "
    SELECT
        p.id_peminjaman,
        p.jumlah,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status,
        p.catatan,
        u.nama_lengkap,
        a.nama_alat,
        a.kode_alat,
        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        pg.denda
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    JOIN alat a ON a.id_alat = p.id_alat
    LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
    WHERE 1=1
";

$params = [];

if ($cari !== '') {
    $sql .= " AND (
        u.nama_lengkap LIKE ?
        OR a.nama_alat LIKE ?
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

    $kata = "%{$cari}%";
    $params = [$kata, $kata, $kata, $kata, $kata, $kata, $kata];
}

if (in_array($status, ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.tgl_pengajuan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

headerPetugas('Riwayat Transaksi');
?>

<div class="mb-4">
    <h4 class="page-title">Riwayat Transaksi</h4>
    <p class="text-secondary small">Seluruh catatan pengajuan, persetujuan, penolakan, dan pengembalian.</p>
</div>

<div class="content-card">
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="cari" class="form-control"
                   placeholder="Scan barcode atau cari peminjam, nama alat, kode..."
                   autocomplete="off"
                   value="<?= e($cari) ?>">
        </div>

        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <?php foreach (['menunggu', 'disetujui', 'ditolak', 'dikembalikan'] as $s): ?>
                    <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                        <?= e(ucfirst($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button class="btn btn-purple">
                <i class="bi bi-search"></i> Cari
            </button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Tanggal Kembali</th>
                    <th>Denda</th>
                    <th>Status</th>
                    <th>Struk</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$data): ?>
                <tr>
                    <td colspan="10" class="text-center text-secondary py-4">
                        Riwayat transaksi belum tersedia.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <td>#<?= (int)$row['id_peminjaman'] ?></td>
                        <td><?= e($row['nama_lengkap']) ?></td>
                        <td>
                            <?= e($row['nama_alat']) ?><br>
                            <small class="text-secondary"><?= e($row['kode_alat']) ?></small>
                        </td>
                        <td><?= (int)$row['jumlah'] ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tgl_pinjam'])) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tgl_kembali_rencana'])) ?></td>
                        <td>
                            <?= $row['tgl_kembali']
                                ? date('d-m-Y', strtotime($row['tgl_kembali']))
                                : '-' ?>
                        </td>
                        <td><?= rupiah($row['denda'] ?? 0) ?></td>
                        <td><?= badgeStatus($row['status']) ?></td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <?php if (in_array($row['status'], ['disetujui', 'dikembalikan'], true)): ?>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="../struk.php?jenis=peminjaman&amp;id=<?= (int)$row['id_peminjaman'] ?>"
                                       target="_blank" rel="noopener">Peminjaman</a>
                                <?php endif; ?>
                                <?php if ($row['tgl_kembali']): ?>
                                    <a class="btn btn-sm btn-outline-success"
                                       href="../struk.php?jenis=pengembalian&amp;id=<?= (int)$row['id_peminjaman'] ?>"
                                       target="_blank" rel="noopener">Pengembalian</a>
                                <?php endif; ?>
                                <?php if (!in_array($row['status'], ['disetujui', 'dikembalikan'], true) && !$row['tgl_kembali']): ?>
                                    <span class="text-secondary">-</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php footerPetugas(); ?>
