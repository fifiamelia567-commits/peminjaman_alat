
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['aksi'] === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
            $stmt->execute([trim($_POST['nama_kategori']), trim($_POST['deskripsi'])]);
            $pesan = 'Kategori berhasil ditambahkan.';
        } elseif ($_POST['aksi'] === 'edit') {
            $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id_kategori=?");
            $stmt->execute([trim($_POST['nama_kategori']), trim($_POST['deskripsi']), (int)$_POST['id_kategori']]);
            $pesan = 'Kategori berhasil diperbarui.';
        } elseif ($_POST['aksi'] === 'hapus') {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori=?");
            $stmt->execute([(int)$_POST['id_kategori']]);
            $pesan = 'Kategori berhasil dihapus.';
        }
    } catch (PDOException $ex) {
        $pesan = 'Gagal. Kategori mungkin masih digunakan oleh data alat atau nama sudah terdaftar.';
    }
}

$cari = trim($_GET['cari'] ?? '');

if ($cari) {
    $stmt = $pdo->prepare("SELECT * FROM kategori WHERE nama_kategori LIKE ? OR deskripsi LIKE ? ORDER BY id_kategori DESC");
    $stmt->execute(["%$cari%", "%$cari%"]);
    $data = $stmt->fetchAll();
} else {
    $data = $pdo->query("SELECT * FROM kategori ORDER BY id_kategori DESC")->fetchAll();
}

adminHeader('Kategori');
?>

<?php if ($pesan): ?>
<div class="alert alert-info"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card-custom">
    <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <h5 class="fw-bold">Data Kategori</h5>
            <div class="small text-secondary">Kelola kelompok alat inventaris.</div>
        </div>
        <button class="btn btn-purple" data-bs-toggle="modal" data-bs-target="#tambah">
            <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
        </button>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-9">
            <input name="cari" class="form-control" placeholder="Cari kategori..." value="<?= e($cari) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-purple w-100">Cari</button>
            <a href="kategori.php" class="btn btn-light border w-100">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($data as $i => $k): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td class="fw-semibold"><?= e($k['nama_kategori']) ?></td>
                    <td><?= e($k['deskripsi'] ?? '-') ?></td>
                    <td>
                        <button class="btn btn-sm btn-light border text-primary"
                                data-bs-toggle="modal" data-bs-target="#edit<?= $k['id_kategori'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-light border text-danger"
                                data-bs-toggle="modal" data-bs-target="#hapus<?= $k['id_kategori'] ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>

                <div class="modal fade" id="edit<?= $k['id_kategori'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4">
                            <form method="POST">
                                <div class="modal-header">
                                    <h5 class="fw-bold">Edit Kategori</h5>
                                    <button class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="aksi" value="edit">
                                    <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                    <label class="form-label">Nama Kategori</label>
                                    <input name="nama_kategori" class="form-control mb-3" required value="<?= e($k['nama_kategori']) ?>">
                                    <label class="form-label">Deskripsi</label>
                                    <textarea name="deskripsi" class="form-control"><?= e($k['deskripsi'] ?? '') ?></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                    <button class="btn btn-purple">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="hapus<?= $k['id_kategori'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4">
                            <form method="POST">
                                <div class="modal-body text-center p-4">
                                    <h5 class="fw-bold">Hapus Kategori?</h5>
                                    <p><?= e($k['nama_kategori']) ?></p>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                    <button class="btn btn-danger">Hapus</button>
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

<div class="modal fade" id="tambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="fw-bold">Tambah Kategori</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi" value="tambah">
                    <label class="form-label">Nama Kategori</label>
                    <input name="nama_kategori" class="form-control mb-3" required>
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-purple">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php adminFooter(); ?>
