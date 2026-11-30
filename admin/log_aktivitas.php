
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $stmt = $pdo->prepare("
        SELECT l.*, u.nama_lengkap
        FROM log_aktivitas l
        LEFT JOIN users u ON l.id_user = u.id_user
        WHERE l.aktivitas LIKE ?
        OR l.keterangan LIKE ?
        OR u.nama_lengkap LIKE ?
        ORDER BY l.id_log DESC
    ");

    $stmt->execute(["%$cari%", "%$cari%", "%$cari%"]);
    $data = $stmt->fetchAll();
} else {
    $data = $pdo->query("
        SELECT l.*, u.nama_lengkap
        FROM log_aktivitas l
        LEFT JOIN users u ON l.id_user = u.id_user
        ORDER BY l.id_log DESC
    ")->fetchAll();
}

adminHeader('Log Aktivitas');
?>

<div class="card-custom">
    <h5 class="fw-bold mb-3">Riwayat Aktivitas</h5>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-9">
            <input name="cari" class="form-control"
                   placeholder="Cari aktivitas, pengguna atau keterangan..."
                   value="<?= e($cari) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-purple w-100">Cari</button>
            <a href="log_aktivitas.php" class="btn btn-light border w-100">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Pengguna</th>
                    <th>Aktivitas</th>
                    <th>Keterangan</th>
                    <th>Waktu</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($data as $i => $l): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= e($l['nama_lengkap'] ?? 'Pengguna tidak tersedia') ?></td>
                    <td>
                        <span class="badge bg-primary-subtle text-primary">
                            <?= e($l['aktivitas']) ?>
                        </span>
                    </td>
                    <td><?= e($l['keterangan'] ?? '-') ?></td>
                    <td><?= e($l['waktu']) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$data): ?>
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">
                        Data aktivitas tidak ditemukan.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php adminFooter(); ?>
