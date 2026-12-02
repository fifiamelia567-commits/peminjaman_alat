
<?php
require_once __DIR__ . '/layout.php';

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'disetujui') AS disetujui,
        SUM(status = 'dikembalikan') AS dikembalikan
    FROM peminjaman
    WHERE id_user = ?
");
$stmt->execute([$idUser]);
$stat = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT p.*, a.nama_alat, a.kode_alat
    FROM peminjaman p
    JOIN alat a ON a.id_alat = p.id_alat
    WHERE p.id_user = ?
    ORDER BY p.id_peminjaman DESC
    LIMIT 5
");
$stmt->execute([$idUser]);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

peminjamHeader('Dashboard', 'Selamat datang di InventarisKu');
?>

<div class="row g-3 mb-4">

    <?php
    $cards = [
        ['Total Pengajuan', $stat['total'] ?? 0, 'bi-clipboard-data'],
        ['Menunggu', $stat['menunggu'] ?? 0, 'bi-hourglass-split'],
        ['Disetujui', $stat['disetujui'] ?? 0, 'bi-check-circle'],
        ['Dikembalikan', $stat['dikembalikan'] ?? 0, 'bi-arrow-return-left']
    ];

    foreach ($cards as $card):
    ?>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi <?= h($card[2]) ?>"></i>
            </div>
            <div class="stat-number"><?= (int)$card[1] ?></div>
            <div class="stat-label"><?= h($card[0]) ?></div>
        </div>
    </div>
    <?php endforeach; ?>

</div>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="card-heading mb-0">Peminjaman Terbaru</h5>
        <a href="riwayat.php" class="btn-light-custom">Lihat Semua</a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Alat</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($riwayat): ?>
                <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td>#<?= (int)$r['id_peminjaman'] ?></td>
                    <td><?= h($r['nama_alat']) ?></td>
                    <td><?= (int)$r['jumlah'] ?></td>
                    <td><?= h($r['tgl_pinjam']) ?></td>
                    <td><?= h($r['tgl_kembali_rencana']) ?></td>
                    <td>
                        <span class="badge-status status-<?= h($r['status']) ?>">
                            <?= ucfirst(h($r['status'])) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="text-center text-muted">Belum ada peminjaman.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="content-card">
    <h5 class="card-heading">Mulai Peminjaman</h5>
    <p class="text-secondary">Temukan alat yang tersedia dan ajukan peminjaman sesuai kebutuhan.</p>
    <a href="alat.php" class="btn-primary-custom">
        <i class="bi bi-box"></i> Lihat Data Alat
    </a>
</div>

<?php peminjamFooter(); ?>
