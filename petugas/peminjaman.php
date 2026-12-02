
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

$pesan = '';
$jenisPesan = 'success';
$idStrukPeminjaman = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPeminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $idPetugas = (int)$_SESSION['id_user'];

    try {
        if ($idPeminjaman <= 0) {
            throw new Exception('ID peminjaman tidak valid.');
        }

        if ($aksi === 'hapus') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE");
            $stmt->execute([$idPeminjaman]);
            $statusHapus = $stmt->fetchColumn();

            if ($statusHapus === false) {
                throw new Exception('Data peminjaman tidak ditemukan.');
            }
            if (!in_array($statusHapus, ['dikembalikan', 'ditolak'], true)) {
                throw new Exception('Hanya peminjaman yang sudah selesai atau ditolak yang dapat dihapus.');
            }

            $stmt = $pdo->prepare("DELETE FROM pengembalian WHERE id_peminjaman = ?");
            $stmt->execute([$idPeminjaman]);
            $stmt = $pdo->prepare("DELETE FROM peminjaman_unit WHERE id_peminjaman = ?");
            $stmt->execute([$idPeminjaman]);
            $stmt = $pdo->prepare("DELETE FROM peminjaman WHERE id_peminjaman = ?");
            $stmt->execute([$idPeminjaman]);
            $pdo->commit();

            $pesan = 'Data peminjaman yang sudah selesai berhasil dihapus.';
        } elseif ($aksi === 'setujui') {
            $stmt = $pdo->prepare("CALL sp_setujui_peminjaman(?, ?)");
            $stmt->execute([$idPeminjaman, $idPetugas]);
            $stmt->closeCursor();

            $pesan = 'Pengajuan peminjaman berhasil disetujui.';
            $idStrukPeminjaman = $idPeminjaman;
        } elseif ($aksi === 'tolak') {
            $catatan = trim($_POST['catatan'] ?? '');

            if ($catatan === '') {
                throw new Exception('Alasan penolakan wajib diisi.');
            }

            $stmt = $pdo->prepare("CALL sp_tolak_peminjaman(?, ?, ?)");
            $stmt->execute([$idPeminjaman, $idPetugas, $catatan]);
            $stmt->closeCursor();

            $pesan = 'Pengajuan peminjaman berhasil ditolak.';
        } else {
            throw new Exception('Aksi tidak dikenal.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan = $e->getMessage();
        $jenisPesan = 'danger';
    }
}

$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT
        p.*,
        u.nama_lengkap,
        u.no_telp,
        a.nama_alat,
        a.kode_alat,
        a.stok,
        petugas.nama_lengkap AS nama_petugas
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    JOIN alat a ON a.id_alat = p.id_alat
    LEFT JOIN users petugas ON petugas.id_user = p.id_petugas
";

$params = [];

if (in_array($statusFilter, ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'], true)) {
    $sql .= " WHERE p.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY p.tgl_pengajuan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

headerPetugas('Persetujuan Peminjaman');
?>

<div class="mb-4">
    <h4 class="page-title">Persetujuan Peminjaman</h4>
    <p class="text-secondary small">Periksa pengajuan dan proses persetujuan peminjaman alat.</p>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php if ($idStrukPeminjaman > 0): ?>
        <a class="btn btn-sm btn-outline-primary mb-3"
           href="../struk.php?jenis=peminjaman&amp;id=<?= $idStrukPeminjaman ?>"
           target="_blank" rel="noopener">Buka Struk Peminjaman</a>
    <?php endif; ?>
<?php endif; ?>

<div class="content-card">
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <?php foreach (['menunggu','disetujui','ditolak','dikembalikan'] as $s): ?>
                    <option value="<?= e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>>
                        <?= e(ucfirst($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-purple w-100">Filter</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$data): ?>
                <tr><td colspan="9" class="text-center text-secondary py-4">Belum ada pengajuan peminjaman.</td></tr>
            <?php else: ?>
                <?php foreach ($data as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <strong><?= e($row['nama_lengkap']) ?></strong><br>
                            <small class="text-secondary"><?= e($row['no_telp'] ?? '-') ?></small>
                        </td>
                        <td>
                            <?= e($row['nama_alat']) ?><br>
                            <small class="text-secondary"><?= e($row['kode_alat']) ?></small>
                        </td>
                        <td><?= (int)$row['jumlah'] ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tgl_pinjam'])) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tgl_kembali_rencana'])) ?></td>
                        <td><?= badgeStatus($row['status']) ?></td>
                        <td><?= e($row['catatan'] ?? '-') ?></td>
                        <td>
                            <?php if ($row['status'] === 'menunggu'): ?>
                                <form method="POST" class="mb-2"
                                      onsubmit="return confirm('Setujui pengajuan ini?')">
                                    <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                                    <input type="hidden" name="aksi" value="setujui">
                                    <button class="btn btn-success btn-sm w-100">Setujui</button>
                                </form>

                                <button class="btn btn-danger btn-sm w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#tolak<?= (int)$row['id_peminjaman'] ?>">
                                    Tolak
                                </button>

                                <div class="modal fade" id="tolak<?= (int)$row['id_peminjaman'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Tolak Peminjaman</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                                                    <input type="hidden" name="aksi" value="tolak">
                                                    <label class="form-label">Alasan Penolakan</label>
                                                    <textarea name="catatan" class="form-control" required></textarea>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button class="btn btn-danger">Tolak Pengajuan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($row['status'] === 'disetujui'): ?>
                                <a class="btn btn-outline-primary btn-sm"
                                   href="../struk.php?jenis=peminjaman&amp;id=<?= (int)$row['id_peminjaman'] ?>"
                                   target="_blank" rel="noopener">Struk Pinjam</a>
                                <div class="small text-secondary mt-1">Masih dipinjam; tidak dapat dihapus.</div>
                            <?php else: ?>
                                <div class="d-flex gap-1 flex-wrap">
                                    <?php if ($row['status'] === 'dikembalikan'): ?>
                                        <a class="btn btn-outline-primary btn-sm"
                                           href="../struk.php?jenis=peminjaman&amp;id=<?= (int)$row['id_peminjaman'] ?>"
                                           target="_blank" rel="noopener">Struk Pinjam</a>
                                    <?php endif; ?>
                                    <form method="POST" onsubmit="return confirm('Hapus data peminjaman yang sudah selesai?')">
                                        <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <button class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php footerPetugas(); ?>
