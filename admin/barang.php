<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$pesan = '';
$jenisPesan = 'success';
$bukaModalTambah = ($_GET['tambah'] ?? '') === '1';
$bukaModalEdit = (int)($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah' || $aksi === 'edit') {
            $idAlat = (int)($_POST['id_alat'] ?? 0);
            $idKategori = (int)($_POST['id_kategori'] ?? 0);
            $kodeAlat = trim((string)($_POST['kode_alat'] ?? ''));
            $barcode = trim((string)($_POST['barcode'] ?? ''));
            $namaAlat = trim((string)($_POST['nama_alat'] ?? ''));
            $keterangan = trim((string)($_POST['keterangan'] ?? ''));

            if ($aksi === 'edit' && $idAlat <= 0) {
                throw new RuntimeException('Barang yang akan diedit tidak valid.');
            }
            if ($idKategori <= 0 || $kodeAlat === '' || $namaAlat === '') {
                throw new RuntimeException('Kategori, kode barang, dan nama barang wajib diisi.');
            }
            if (strlen($kodeAlat) > 20 || strlen($namaAlat) > 100 || strlen($keterangan) > 255) {
                throw new RuntimeException('Panjang kode, nama, atau keterangan melebihi batas.');
            }

            $barcode = $barcode !== '' ? $barcode : $kodeAlat;
            if (strlen($barcode) > 30) {
                throw new RuntimeException('Barcode maksimal 30 karakter.');
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM kategori WHERE id_kategori = ?");
            $stmt->execute([$idKategori]);
            if ((int)$stmt->fetchColumn() === 0) {
                throw new RuntimeException('Kategori barang tidak ditemukan.');
            }

            if ($aksi === 'tambah') {
                $stmt = $pdo->prepare("
                    INSERT INTO alat
                        (id_kategori, kode_alat, barcode, nama_alat, stok, kondisi, keterangan)
                    VALUES (?, ?, ?, ?, 0, 'baik', ?)
                ");
                $stmt->execute([$idKategori, $kodeAlat, $barcode, $namaAlat, $keterangan !== '' ? $keterangan : null]);
                $pesan = 'Barang berhasil ditambahkan. Tambahkan unit fisiknya melalui Inventaris Unit.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE alat
                    SET id_kategori = ?, kode_alat = ?, barcode = ?, nama_alat = ?, keterangan = ?
                    WHERE id_alat = ?
                ");
                $stmt->execute([
                    $idKategori,
                    $kodeAlat,
                    $barcode,
                    $namaAlat,
                    $keterangan !== '' ? $keterangan : null,
                    $idAlat
                ]);
                $pesan = 'Data barang berhasil diperbarui.';
            }
        } elseif ($aksi === 'hapus') {
            $idAlat = (int)($_POST['id_alat'] ?? 0);
            if ($idAlat <= 0) {
                throw new RuntimeException('Barang yang akan dihapus tidak valid.');
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT stok FROM alat WHERE id_alat = ? FOR UPDATE");
            $stmt->execute([$idAlat]);
            $stok = $stmt->fetchColumn();

            if ($stok === false) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM unit_alat WHERE id_alat = ?");
            $stmt->execute([$idAlat]);
            $jumlahUnit = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_alat = ?");
            $stmt->execute([$idAlat]);
            $jumlahPeminjaman = (int)$stmt->fetchColumn();

            if ((int)$stok > 0 || $jumlahUnit > 0 || $jumlahPeminjaman > 0) {
                throw new RuntimeException('Barang masih memiliki stok, unit, atau riwayat peminjaman. Data tidak dihapus.');
            }

            $stmt = $pdo->prepare("DELETE FROM alat WHERE id_alat = ?");
            $stmt->execute([$idAlat]);
            $pdo->commit();
            $pesan = 'Barang berhasil dihapus.';
        } else {
            throw new RuntimeException('Aksi barang tidak dikenali.');
        }
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan = $ex->getMessage();
        $jenisPesan = 'warning';
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pesan = 'Gagal menyimpan barang. Pastikan kode dan barcode belum digunakan.';
        $jenisPesan = 'danger';
    }
}

$kategori = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori")->fetchAll();
$cari = trim((string)($_GET['cari'] ?? ''));
$sql = "
    SELECT
        a.*,
        k.nama_kategori,
        (SELECT COUNT(*) FROM unit_alat u WHERE u.id_alat = a.id_alat) AS jumlah_unit,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_alat = a.id_alat) AS jumlah_peminjaman
    FROM alat a
    LEFT JOIN kategori k ON k.id_kategori = a.id_kategori
";
$params = [];

if ($cari !== '') {
    $sql .= " WHERE a.kode_alat LIKE ? OR a.barcode LIKE ? OR a.nama_alat LIKE ? OR k.nama_kategori LIKE ?";
    $kata = '%' . $cari . '%';
    $params = [$kata, $kata, $kata, $kata];
}

$sql .= " ORDER BY a.id_alat DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

adminHeader('Kelola Barang');
?>

<?php if ($pesan): ?>
    <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card-custom">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h5 class="fw-bold mb-1">Kelola Data Barang</h5>
            <div class="text-secondary small">Tambah, ubah, dan hapus jenis barang. Stok dikelola melalui unit inventaris.</div>
        </div>
        <div class="d-flex gap-2">
            <a href="alat.php" class="btn btn-light border">Inventaris Unit</a>
            <button type="button" class="btn btn-purple" data-bs-toggle="modal" data-bs-target="#tambahBarang">
                <i class="bi bi-plus-lg me-1"></i>Tambah Barang
            </button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-9">
            <input name="cari" class="form-control" placeholder="Cari nama, kode, barcode, atau kategori..."
                   value="<?= e($cari) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-purple w-100">Cari</button>
            <a href="barang.php" class="btn btn-light border w-100">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Barcode</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$data): ?>
                <tr><td colspan="7" class="text-center text-secondary py-4">Barang tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($data as $i => $barang): ?>
                <?php
                $bolehHapus = (int)$barang['stok'] === 0
                    && (int)$barang['jumlah_unit'] === 0
                    && (int)$barang['jumlah_peminjaman'] === 0;
                ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($barang['kode_alat']) ?></td>
                    <td class="fw-semibold"><?= e($barang['nama_alat']) ?></td>
                    <td><?= e($barang['nama_kategori'] ?? '-') ?></td>
                    <td><?= e($barang['barcode'] ?? '-') ?></td>
                    <td><?= (int)$barang['stok'] ?></td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-light border text-primary"
                                data-bs-toggle="modal" data-bs-target="#editBarang<?= (int)$barang['id_alat'] ?>">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus barang ini?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_alat" value="<?= (int)$barang['id_alat'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    title="<?= e($bolehHapus ? 'Hapus barang' : 'Masih memiliki stok, unit, atau riwayat; klik untuk melihat alasannya.') ?>">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($data as $barang): ?>
<div class="modal fade" id="editBarang<?= (int)$barang['id_alat'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <form method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_alat" value="<?= (int)$barang['id_alat'] ?>">
                <div class="modal-header">
                    <h5 class="fw-bold">Edit Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Kategori</label>
                    <select name="id_kategori" class="form-select mb-3" required>
                        <?php foreach ($kategori as $itemKategori): ?>
                            <option value="<?= (int)$itemKategori['id_kategori'] ?>"
                                <?= (int)$barang['id_kategori'] === (int)$itemKategori['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($itemKategori['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label">Kode Barang</label>
                    <input name="kode_alat" class="form-control mb-3" maxlength="20" required
                           value="<?= e($barang['kode_alat']) ?>">
                    <label class="form-label">Nama Barang</label>
                    <input name="nama_alat" class="form-control mb-3" maxlength="100" required
                           value="<?= e($barang['nama_alat']) ?>">
                    <label class="form-label">Barcode Master</label>
                    <input name="barcode" class="form-control mb-3" maxlength="30"
                           value="<?= e($barang['barcode'] ?? '') ?>">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" maxlength="255"><?= e($barang['keterangan'] ?? '') ?></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-purple">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<div class="modal fade" id="tambahBarang" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-header">
                    <h5 class="fw-bold">Tambah Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Kategori</label>
                    <select name="id_kategori" class="form-select mb-3" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($kategori as $itemKategori): ?>
                            <option value="<?= (int)$itemKategori['id_kategori'] ?>"><?= e($itemKategori['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label">Kode Barang</label>
                    <input name="kode_alat" class="form-control mb-3" maxlength="20" required>
                    <label class="form-label">Nama Barang</label>
                    <input name="nama_alat" class="form-control mb-3" maxlength="100" required>
                    <label class="form-label">Barcode Master</label>
                    <input name="barcode" class="form-control mb-3" maxlength="30"
                           placeholder="Kosongkan untuk memakai kode barang">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" maxlength="255"></textarea>
                    <div class="form-text">Setelah menyimpan jenis barang, tambahkan unit fisiknya melalui Inventaris Unit.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-purple">Simpan Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tambah = <?= $bukaModalTambah ? 'true' : 'false' ?>;
    const editId = <?= $bukaModalEdit ?>;
    const modal = tambah
        ? document.getElementById('tambahBarang')
        : (editId > 0 ? document.getElementById('editBarang' + editId) : null);

    if (modal) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
});
</script>
<?php adminFooter(); ?>
