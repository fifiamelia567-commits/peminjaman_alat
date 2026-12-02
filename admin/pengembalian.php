
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$pesan = '';
$warna = 'success';
$idStrukPengembalian = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("
            CALL sp_proses_pengembalian(?,?,?,?)
        ");

        $stmt->execute([
            (int)$_POST['id_peminjaman'],
            (int)$_SESSION['id_user'],
            $_POST['tgl_kembali'],
            $_POST['kondisi_kembali']
        ]);

        $hasil = $stmt->fetch();

        while ($stmt->nextRowset()) {}

        $pesan = 'Pengembalian berhasil diproses. Hari terlambat: ' .
                 ($hasil['hari_terlambat'] ?? 0) .
                 '. Denda: Rp ' .
                 number_format((float)($hasil['denda'] ?? 0), 0, ',', '.');
        $idStrukPengembalian = (int)$_POST['id_peminjaman'];

    } catch (PDOException $ex) {
        $pesan = 'Pengembalian gagal. ' . $ex->getMessage();
        $warna = 'danger';
    }
}

$data = $pdo->query("
    SELECT p.*, u.nama_lengkap AS peminjam,
           a.nama_alat, a.kode_alat
    FROM peminjaman p
    JOIN users u ON p.id_user = u.id_user
    JOIN alat a ON p.id_alat = a.id_alat
    WHERE p.status = 'disetujui'
    ORDER BY p.tgl_kembali_rencana ASC
")->fetchAll();

$riwayat = $pdo->query("
    SELECT pg.*, p.id_peminjaman, u.nama_lengkap AS peminjam,
           a.nama_alat
    FROM pengembalian pg
    JOIN peminjaman p ON pg.id_peminjaman = p.id_peminjaman
    JOIN users u ON p.id_user = u.id_user
    JOIN alat a ON p.id_alat = a.id_alat
    ORDER BY pg.id_pengembalian DESC
")->fetchAll();

adminHeader('Pengembalian');
?>

<?php if ($pesan): ?>
<div class="alert alert-<?= e($warna) ?>"><?= e($pesan) ?></div>
<?php if ($idStrukPengembalian > 0): ?>
    <a class="btn btn-sm btn-outline-primary mb-3"
       href="../struk.php?jenis=pengembalian&amp;id=<?= $idStrukPengembalian ?>"
       target="_blank" rel="noopener">Buka Struk Pengembalian</a>
<?php endif; ?>
<?php endif; ?>

<div class="card-custom mb-4">
    <h5 class="fw-bold mb-3">Daftar Pengembalian Aktif</h5>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Rencana Kembali</th>
                    <th>Proses</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($data as $d): ?>
                <tr>
                    <td>#<?= e($d['id_peminjaman']) ?></td>
                    <td><?= e($d['peminjam']) ?></td>
                    <td><?= e($d['nama_alat']) ?></td>
                    <td><?= e($d['jumlah']) ?></td>
                    <td><?= e($d['tgl_kembali_rencana']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-purple"
                                data-bs-toggle="modal"
                                data-bs-target="#kembali<?= $d['id_peminjaman'] ?>">
                            <i class="bi bi-arrow-return-left me-1"></i>Proses
                        </button>
                    </td>
                </tr>

                <div class="modal fade" id="kembali<?= $d['id_peminjaman'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4">
                            <form method="POST">
                                <div class="modal-header">
                                    <h5 class="fw-bold">Proses Pengembalian</h5>
                                    <button class="btn-close" data-bs-dismiss="modal"></button>
                                </div>

                                <div class="modal-body">
                                    <input type="hidden" name="id_peminjaman"
                                           value="<?= e($d['id_peminjaman']) ?>">

                                    <label class="form-label">Tanggal Kembali</label>
                                    <input type="date" name="tgl_kembali"
                                           class="form-control mb-3" required
                                           value="<?= date('Y-m-d') ?>">

                                    <label class="form-label">Kondisi Alat</label>
                                    <select name="kondisi_kembali" class="form-select mb-3" required>
                                        <option value="baik">Baik</option>
                                        <option value="rusak ringan">Rusak Ringan</option>
                                        <option value="rusak berat">Rusak Berat</option>
                                    </select>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light"
                                            data-bs-dismiss="modal">Batal</button>
                                    <button class="btn btn-purple">Simpan Pengembalian</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-custom">
    <h5 class="fw-bold mb-3">Riwayat Pengembalian</h5>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Tanggal</th>
                    <th>Kondisi</th>
                    <th>Terlambat</th>
                    <th>Denda</th>
                    <th>Struk</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td>#<?= e($r['id_peminjaman']) ?></td>
                    <td><?= e($r['peminjam']) ?></td>
                    <td><?= e($r['nama_alat']) ?></td>
                    <td><?= e($r['tgl_kembali']) ?></td>
                    <td><?= e(ucwords($r['kondisi_kembali'])) ?></td>
                    <td><?= e($r['hari_terlambat']) ?> hari</td>
                    <td>Rp <?= number_format((float)$r['denda'], 0, ',', '.') ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary"
                           href="../struk.php?jenis=pengembalian&amp;id=<?= (int)$r['id_peminjaman'] ?>"
                           target="_blank" rel="noopener">Cetak Struk</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php adminFooter(); ?>
