
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$pesan = '';
$warnaPesan = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = (int)$_POST['id_peminjaman'];
        $petugas = (int)$_SESSION['id_user'];

        if ($_POST['aksi'] === 'setujui') {
            $stmt = $pdo->prepare("CALL sp_setujui_peminjaman(?,?)");
            $stmt->execute([$id, $petugas]);

            while ($stmt->nextRowset()) {}

            $pesan = 'Peminjaman berhasil disetujui.';
        }

        if ($_POST['aksi'] === 'tolak') {
            $stmt = $pdo->prepare("CALL sp_tolak_peminjaman(?,?,?)");
            $stmt->execute([$id, $petugas, trim($_POST['catatan'])]);

            while ($stmt->nextRowset()) {}

            $pesan = 'Peminjaman berhasil ditolak.';
        }
    } catch (PDOException $ex) {
        $pesan = 'Proses gagal. ' . $ex->getMessage();
        $warnaPesan = 'danger';
    }
}

$cari = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "
    SELECT p.*, u.nama_lengkap AS peminjam,
           a.nama_alat, a.kode_alat,
           pet.nama_lengkap AS nama_petugas
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN alat a ON p.id_alat = a.id_alat
    LEFT JOIN users pet ON p.id_petugas = pet.id_user
    WHERE 1=1
";

$params = [];

if ($cari !== '') {
    $sql .= " AND (u.nama_lengkap LIKE ? OR a.nama_alat LIKE ? OR a.kode_alat LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}

if ($status !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

adminHeader('Peminjaman');
?>

<?php if ($pesan): ?>
<div class="alert alert-<?= e($warnaPesan) ?>"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card-custom">
    <h5 class="fw-bold mb-3">Data Peminjaman</h5>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <input name="cari" class="form-control" placeholder="Cari peminjam atau alat..."
                   value="<?= e($cari) ?>">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <option value="menunggu" <?= $status === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="disetujui" <?= $status === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="ditolak" <?= $status === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                <option value="dikembalikan" <?= $status === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-purple w-100">Filter</button>
            <a href="peminjaman.php" class="btn btn-light border w-100">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Proses</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($data as $d): ?>
                <tr>
                    <td>#<?= e($d['id_peminjaman']) ?></td>
                    <td><?= e($d['peminjam']) ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($d['nama_alat']) ?></div>
                        <small class="text-secondary"><?= e($d['kode_alat']) ?></small>
                    </td>
                    <td><?= e($d['jumlah']) ?></td>
                    <td><?= e($d['tgl_pinjam']) ?></td>
                    <td><?= e($d['tgl_kembali_rencana']) ?></td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            <?= e(ucwords($d['status'])) ?>
                        </span>
                    </td>
                    <td><?= e($d['catatan'] ?? '-') ?></td>
                    <td>
                        <?php if ($d['status'] === 'menunggu'): ?>
                            <div class="d-flex gap-1">
                                <form method="POST">
                                    <input type="hidden" name="aksi" value="setujui">
                                    <input type="hidden" name="id_peminjaman" value="<?= $d['id_peminjaman'] ?>">
                                    <button class="btn btn-sm btn-success"
                                            onclick="return confirm('Setujui peminjaman ini?')">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>

                                <button class="btn btn-sm btn-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#tolak<?= $d['id_peminjaman'] ?>">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>

                            <div class="modal fade" id="tolak<?= $d['id_peminjaman'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content rounded-4">
                                        <form method="POST">
                                            <div class="modal-header">
                                                <h5 class="fw-bold">Tolak Peminjaman</h5>
                                                <button class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="aksi" value="tolak">
                                                <input type="hidden" name="id_peminjaman" value="<?= $d['id_peminjaman'] ?>">
                                                <label class="form-label">Catatan Penolakan</label>
                                                <textarea name="catatan" class="form-control" required></textarea>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button class="btn btn-danger">Tolak</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="text-secondary small">Selesai diproses</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php adminFooter(); ?>
