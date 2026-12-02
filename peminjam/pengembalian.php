
<?php
require_once __DIR__ . '/layout.php';

$stmt = $pdo->prepare("
    SELECT
        p.id_peminjaman,
        p.jumlah,
        p.status,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        a.nama_alat,
        a.kode_alat,
        pg.tgl_kembali,
        pg.kondisi_kembali,
        pg.hari_terlambat,
        pg.denda,
        pg.catatan
    FROM peminjaman p
    JOIN alat a ON a.id_alat = p.id_alat
    LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
    WHERE p.id_user = ?
    AND p.status IN ('disetujui', 'dikembalikan')
    ORDER BY p.id_peminjaman DESC
");

$stmt->execute([$idUser]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

peminjamHeader('Pengembalian', 'Informasi status pengembalian alat');
?>

<div class="content-card">

    <h5 class="card-heading">Data Pengembalian Alat</h5>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Alat</th>
                    <th>Jumlah</th>
                    <th>Rencana Kembali</th>
                    <th>Tanggal Kembali</th>
                    <th>Kondisi</th>
                    <th>Denda</th>
                    <th>Status</th>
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

                        <td><?= h($r['tgl_kembali_rencana']) ?></td>

                        <td><?= h($r['tgl_kembali'] ?? '-') ?></td>

                        <td>
                            <?= $r['kondisi_kembali']
                                ? h(ucwords($r['kondisi_kembali']))
                                : '-' ?>
                        </td>

                        <td>
                            Rp <?= number_format((float)($r['denda'] ?? 0), 0, ',', '.') ?>
                        </td>

                        <td>
                            <span class="badge-status status-<?= h($r['status']) ?>">
                                <?= ucfirst(h($r['status'])) ?>
                            </span>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center text-secondary py-4">
                            Belum ada data pengembalian.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="alert alert-info mt-3">
        <i class="bi bi-info-circle"></i>
        Proses pencatatan pengembalian dilakukan oleh petugas.
        Halaman ini hanya digunakan untuk melihat informasinya.
    </div>

</div>

<?php peminjamFooter(); ?>
