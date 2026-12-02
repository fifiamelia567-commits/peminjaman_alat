
<?php
require_once __DIR__ . '/layout.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
        p.*,
        a.nama_alat,
        a.kode_alat,
        a.barcode,
        k.nama_kategori,
        u.nama_lengkap,
        pt.nama_lengkap AS nama_petugas,
        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        pg.denda,
        pg.catatan AS catatan_pengembalian
    FROM peminjaman p
    JOIN alat a ON a.id_alat = p.id_alat
    JOIN kategori k ON k.id_kategori = a.id_kategori
    JOIN users u ON u.id_user = p.id_user
    LEFT JOIN users pt ON pt.id_user = p.id_petugas
    LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
    WHERE p.id_peminjaman = ?
    AND p.id_user = ?
");

$stmt->execute([$id, $idUser]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    header('Location: riwayat.php');
    exit;
}

peminjamHeader('Detail Peminjaman', 'Informasi lengkap pengajuan peminjaman');
?>

<div class="content-card">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h5 class="card-heading mb-0">Detail Pengajuan #<?= (int)$data['id_peminjaman'] ?></h5>

        <span class="badge-status status-<?= h($data['status']) ?>">
            <?= ucfirst(h($data['status'])) ?>
        </span>
    </div>

    <h6 class="fw-bold mb-3">Informasi Peminjam</h6>

    <table class="table">
        <tr>
            <th width="200">Nama Peminjam</th>
            <td><?= h($data['nama_lengkap']) ?></td>
        </tr>
        <tr>
            <th>Tanggal Pengajuan</th>
            <td><?= h($data['tgl_pengajuan']) ?></td>
        </tr>
    </table>

    <hr>

    <h6 class="fw-bold mb-3">Informasi Alat</h6>

    <table class="table">
        <tr>
            <th width="200">Nama Alat</th>
            <td><?= h($data['nama_alat']) ?></td>
        </tr>
        <tr>
            <th>Kode Alat</th>
            <td><?= h($data['kode_alat']) ?></td>
        </tr>
        <tr>
            <th>Barcode</th>
            <td><?= h($data['barcode'] ?? '-') ?></td>
        </tr>
        <tr>
            <th>Kategori</th>
            <td><?= h($data['nama_kategori']) ?></td>
        </tr>
        <tr>
            <th>Jumlah</th>
            <td><?= (int)$data['jumlah'] ?></td>
        </tr>
    </table>

    <hr>

    <h6 class="fw-bold mb-3">Informasi Peminjaman</h6>

    <table class="table">
        <tr>
            <th width="200">Tanggal Pinjam</th>
            <td><?= h($data['tgl_pinjam']) ?></td>
        </tr>
        <tr>
            <th>Rencana Kembali</th>
            <td><?= h($data['tgl_kembali_rencana']) ?></td>
        </tr>
        <tr>
            <th>Petugas</th>
            <td><?= h($data['nama_petugas'] ?? 'Belum diproses') ?></td>
        </tr>
        <tr>
            <th>Catatan Petugas</th>
            <td><?= h($data['catatan'] ?: '-') ?></td>
        </tr>
    </table>

    <?php if ($data['tgl_kembali']): ?>

        <hr>

        <h6 class="fw-bold mb-3">Informasi Pengembalian</h6>

        <table class="table">
            <tr>
                <th width="200">Tanggal Kembali</th>
                <td><?= h($data['tgl_kembali']) ?></td>
            </tr>
            <tr>
                <th>Kondisi Kembali</th>
                <td><?= h(ucwords($data['kondisi_kembali'])) ?></td>
            </tr>
            <tr>
                <th>Hari Terlambat</th>
                <td><?= (int)$data['hari_terlambat'] ?> hari</td>
            </tr>
            <tr>
                <th>Denda</th>
                <td>Rp <?= number_format((float)$data['denda'], 0, ',', '.') ?></td>
            </tr>
        </table>

    <?php endif; ?>

    <a href="riwayat.php" class="btn-light-custom mt-3">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>

</div>

<?php peminjamFooter(); ?>
