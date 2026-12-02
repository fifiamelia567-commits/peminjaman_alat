
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$pesan = '';
$jenisPesan = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah') {
            $password = hash('sha256', $_POST['password']);

            $stmt = $pdo->prepare("
                INSERT INTO users
                (nama_lengkap, username, password, role, no_telp, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                trim($_POST['nama_lengkap']),
                trim($_POST['username']),
                $password,
                $_POST['role'],
                trim($_POST['no_telp']),
                $_POST['status']
            ]);

            $pesan = 'Pengguna berhasil ditambahkan.';
        }

        elseif ($aksi === 'edit') {
            $stmt = $pdo->prepare("
                UPDATE users SET
                    nama_lengkap = ?,
                    username = ?,
                    role = ?,
                    no_telp = ?,
                    status = ?
                WHERE id_user = ?
            ");

            $stmt->execute([
                trim($_POST['nama_lengkap']),
                trim($_POST['username']),
                $_POST['role'],
                trim($_POST['no_telp']),
                $_POST['status'],
                (int)$_POST['id_user']
            ]);

            if (!empty($_POST['password'])) {
                $password = hash('sha256', $_POST['password']);

                $stmt = $pdo->prepare("
                    UPDATE users SET password = ?
                    WHERE id_user = ?
                ");

                $stmt->execute([$password, (int)$_POST['id_user']]);
            }

            $pesan = 'Pengguna berhasil diperbarui.';
        }

        elseif ($aksi === 'status') {
            $stmt = $pdo->prepare("
                UPDATE users SET status = ?
                WHERE id_user = ?
            ");

            $stmt->execute([
                $_POST['status'],
                (int)$_POST['id_user']
            ]);

            $pesan = 'Status pengguna berhasil diubah.';
        } elseif ($aksi === 'hapus') {
            $idUser = (int)($_POST['id_user'] ?? 0);
            if ($idUser <= 0) {
                throw new RuntimeException('Pengguna yang akan dihapus tidak valid.');
            }
            if ($idUser === (int)($_SESSION['id_user'] ?? 0)) {
                throw new RuntimeException('Akun yang sedang digunakan tidak dapat dihapus.');
            }

            $stmt = $pdo->prepare("SELECT role, status FROM users WHERE id_user = ?");
            $stmt->execute([$idUser]);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$target) {
                throw new RuntimeException('Pengguna tidak ditemukan.');
            }

            if ($target['role'] === 'admin' && $target['status'] === 'aktif') {
                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM users
                    WHERE role = 'admin' AND status = 'aktif' AND id_user <> ?
                ");
                $stmt->execute([$idUser]);
                if ((int)$stmt->fetchColumn() === 0) {
                    throw new RuntimeException('Admin aktif terakhir tidak dapat dihapus.');
                }
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user = ?");
            $stmt->execute([$idUser]);
            $jumlahPeminjaman = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengembalian WHERE id_petugas = ?");
            $stmt->execute([$idUser]);
            $jumlahPengembalian = (int)$stmt->fetchColumn();

            if ($jumlahPeminjaman > 0 || $jumlahPengembalian > 0) {
                throw new RuntimeException('Pengguna memiliki riwayat transaksi. Nonaktifkan akun agar riwayat tetap tersimpan.');
            }

            $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
            $stmt->execute([$idUser]);
            $pesan = 'Pengguna berhasil dihapus.';
            $jenisPesan = 'success';
        } else {
            throw new RuntimeException('Aksi pengguna tidak dikenali.');
        }

    } catch (RuntimeException $ex) {
        $pesan = $ex->getMessage();
        $jenisPesan = 'warning';
    } catch (PDOException $ex) {
        $pesan = 'Gagal. Username mungkin sudah digunakan.';
        $jenisPesan = 'danger';
    }
}

$data = $pdo->query("
    SELECT
        u.*,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_user = u.id_user) AS jumlah_peminjaman,
        (SELECT COUNT(*) FROM pengembalian pg WHERE pg.id_petugas = u.id_user) AS jumlah_pengembalian
    FROM users u
    ORDER BY u.id_user DESC
")->fetchAll();
$jumlahAdminAktif = (int)$pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'aktif'
")->fetchColumn();

adminHeader('Data Pengguna');
?>

<?php if ($pesan): ?>
<div class="alert alert-<?= e($jenisPesan) ?>"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="card-custom">
    <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <h5 class="fw-bold">Data Pengguna</h5>
            <div class="text-secondary small">Kelola akun admin, petugas, dan peminjam.</div>
        </div>

        <button class="btn btn-purple" data-bs-toggle="modal" data-bs-target="#tambah">
            <i class="bi bi-person-plus me-2"></i>Tambah Pengguna
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>No Telepon</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($data as $i => $u): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td class="fw-semibold"><?= e($u['nama_lengkap']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e(ucfirst($u['role'])) ?></td>
                    <td><?= e($u['no_telp'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= $u['status'] === 'aktif' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                            <?= e(ucfirst($u['status'])) ?>
                        </span>
                    </td>
                    <td><?= e($u['created_at']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-light border text-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#edit<?= $u['id_user'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>

                        <form method="POST" class="d-inline">
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                            <input type="hidden" name="status"
                                   value="<?= $u['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">

                            <button class="btn btn-sm btn-light border"
                                    title="Ubah status"
                                    onclick="return confirm('Ubah status akun ini?')">
                                <i class="bi bi-toggle2-on"></i>
                            </button>
                        </form>
                        <?php
                        $alasanTidakBisaHapus = '';
                        if ((int)$u['id_user'] === (int)($_SESSION['id_user'] ?? 0)) {
                            $alasanTidakBisaHapus = 'Akun yang sedang digunakan tidak dapat dihapus.';
                        } elseif ((int)$u['jumlah_peminjaman'] > 0 || (int)$u['jumlah_pengembalian'] > 0) {
                            $alasanTidakBisaHapus = 'Akun memiliki riwayat transaksi; nonaktifkan akun.';
                        } elseif ($u['role'] === 'admin' && $u['status'] === 'aktif' && $jumlahAdminAktif <= 1) {
                            $alasanTidakBisaHapus = 'Admin aktif terakhir tidak dapat dihapus.';
                        }
                        ?>
                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus pengguna ini?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                            <button class="btn btn-sm btn-light border text-danger"
                                    title="<?= e($alasanTidakBisaHapus ?: 'Hapus pengguna') ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>

                <!-- EDIT -->
                <div class="modal fade" id="edit<?= $u['id_user'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4">
                            <form method="POST">
                                <div class="modal-header">
                                    <h5 class="fw-bold">Edit Pengguna</h5>
                                    <button class="btn-close" data-bs-dismiss="modal"></button>
                                </div>

                                <div class="modal-body">
                                    <input type="hidden" name="aksi" value="edit">
                                    <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">

                                    <label class="form-label">Nama Lengkap</label>
                                    <input name="nama_lengkap" class="form-control mb-3"
                                           required value="<?= e($u['nama_lengkap']) ?>">

                                    <label class="form-label">Username</label>
                                    <input name="username" class="form-control mb-3"
                                           required value="<?= e($u['username']) ?>">

                                    <label class="form-label">Password Baru</label>
                                    <input type="password" name="password" class="form-control mb-3"
                                           placeholder="Kosongkan jika tidak diubah">

                                    <label class="form-label">Role</label>
                                    <select name="role" class="form-select mb-3">
                                        <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                                        <option value="petugas" <?= $u['role']=='petugas'?'selected':'' ?>>Petugas</option>
                                        <option value="peminjam" <?= $u['role']=='peminjam'?'selected':'' ?>>Peminjam</option>
                                    </select>

                                    <label class="form-label">No Telepon</label>
                                    <input name="no_telp" class="form-control mb-3"
                                           value="<?= e($u['no_telp'] ?? '') ?>">

                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="aktif" <?= $u['status']=='aktif'?'selected':'' ?>>Aktif</option>
                                        <option value="nonaktif" <?= $u['status']=='nonaktif'?'selected':'' ?>>Nonaktif</option>
                                    </select>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                    <button class="btn btn-purple">Simpan</button>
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

<!-- TAMBAH -->
<div class="modal fade" id="tambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="fw-bold">Tambah Pengguna</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="aksi" value="tambah">

                    <label class="form-label">Nama Lengkap</label>
                    <input name="nama_lengkap" class="form-control mb-3" required>

                    <label class="form-label">Username</label>
                    <input name="username" class="form-control mb-3" required>

                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control mb-3" required>

                    <label class="form-label">Role</label>
                    <select name="role" class="form-select mb-3">
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="peminjam">Peminjam</option>
                    </select>

                    <label class="form-label">No Telepon</label>
                    <input name="no_telp" class="form-control mb-3">

                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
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
