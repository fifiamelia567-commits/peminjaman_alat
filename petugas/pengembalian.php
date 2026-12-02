
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

$pesan = '';
$jenisPesan = 'success';
$idStrukPengembalian = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPeminjaman = (int)($_POST['id_peminjaman'] ?? 0);
    $tanggalKembali = $_POST['tgl_kembali'] ?? date('Y-m-d');
    $kondisi = $_POST['kondisi_kembali'] ?? 'baik';
    $catatan = trim($_POST['catatan'] ?? '');

    try {
        if ($idPeminjaman <= 0) {
            throw new Exception('Data peminjaman tidak valid.');
        }

        if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
            throw new Exception('Kondisi alat tidak valid.');
        }

        $tanggal = DateTime::createFromFormat('Y-m-d', $tanggalKembali);

        if (!$tanggal || $tanggal->format('Y-m-d') !== $tanggalKembali) {
            throw new Exception('Tanggal pengembalian tidak valid.');
        }

        $stmt = $pdo->prepare("
            CALL sp_proses_pengembalian(?, ?, ?, ?)
        ");

        $stmt->execute([
            $idPeminjaman,
            (int)$_SESSION['id_user'],
            $tanggalKembali,
            $kondisi
        ]);

        $hasil = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        $pesan = 'Pengembalian berhasil diproses. Denda: ' .
            rupiah($hasil['denda'] ?? 0);
        $idStrukPengembalian = $idPeminjaman;

    } catch (Throwable $e) {
        $pesan = $e->getMessage();
        $jenisPesan = 'danger';
    }
}

$stmt = $pdo->query("
    SELECT
        p.id_peminjaman,
        p.jumlah,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        u.nama_lengkap,
        a.nama_alat,
        a.kode_alat
    FROM peminjaman p
    JOIN users u ON u.id_user = p.id_user
    JOIN alat a ON a.id_alat = p.id_alat
    WHERE p.status = 'disetujui'
    ORDER BY p.tgl_kembali_rencana ASC
");

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

headerPetugas('Pengembalian Alat');
?>

<div class="mb-4">
    <h4 class="page-title">Pengembalian Alat</h4>
    <p class="text-secondary small">Proses pengembalian alat yang masih berstatus dipinjam.</p>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php if ($idStrukPengembalian > 0): ?>
        <a class="btn btn-sm btn-outline-primary mb-3"
           href="../struk.php?jenis=pengembalian&amp;id=<?= $idStrukPengembalian ?>"
           target="_blank" rel="noopener">Buka Struk Pengembalian</a>
    <?php endif; ?>
<?php endif; ?>

<div class="content-card">
    <h6 class="fw-bold mb-3">Daftar Alat yang Belum Dikembalikan</h6>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Peminjam</th>
                    <th>Nama Alat</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$data): ?>
                <tr>
                    <td colspan="7" class="text-center text-secondary py-4">
                        Tidak ada alat yang menunggu pengembalian.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($data as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($row['nama_lengkap']) ?></td>
                        <td>
                            <strong><?= e($row['nama_alat']) ?></strong><br>
                            <small class="text-secondary"><?= e($row['kode_alat']) ?></small>
                        </td>
                        <td><?= (int)$row['jumlah'] ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tgl_pinjam'])) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tgl_kembali_rencana'])) ?></td>
                        <td>
                            <button class="btn btn-purple btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#kembali<?= (int)$row['id_peminjaman'] ?>">
                                <i class="bi bi-arrow-return-left"></i> Proses
                            </button>

                            <div class="modal fade" id="kembali<?= (int)$row['id_peminjaman'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Proses Pengembalian</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="id_peminjaman"
                                                       value="<?= (int)$row['id_peminjaman'] ?>">

                                                <div class="mb-3">
                                                    <label class="form-label">Nama Peminjam</label>
                                                    <input class="form-control" value="<?= e($row['nama_lengkap']) ?>" readonly>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Alat</label>
                                                    <input class="form-control" value="<?= e($row['nama_alat']) ?>" readonly>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Tanggal Pengembalian</label>
                                                    <input type="date" name="tgl_kembali"
                                                           class="form-control"
                                                           value="<?= date('Y-m-d') ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Kondisi Alat</label>
                                                    <select name="kondisi_kembali" class="form-select" required>
                                                        <option value="baik">Baik</option>
                                                        <option value="rusak ringan">Rusak Ringan</option>
                                                        <option value="rusak berat">Rusak Berat</option>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Catatan</label>
                                                    <textarea name="catatan" class="form-control"
                                                              placeholder="Catatan kondisi alat (opsional)"></textarea>
                                                </div>

                                                <div class="alert alert-info small mb-0">
                                                    Denda keterlambatan dihitung otomatis oleh database.
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button class="btn btn-purple">Simpan Pengembalian</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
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
