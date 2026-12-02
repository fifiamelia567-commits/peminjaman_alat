
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

$idUser = (int)$_SESSION['id_user'];
$pesan = '';
$jenisPesan = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $noTelp = trim($_POST['no_telp'] ?? '');
    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';

    try {
        if ($nama === '' || $username === '') {
            throw new Exception('Nama dan username wajib diisi.');
        }

        $stmt = $pdo->prepare("
            SELECT password FROM users WHERE id_user = ?
        ");
        $stmt->execute([$idUser]);
        $akun = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$akun) {
            throw new Exception('Data pengguna tidak ditemukan.');
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM users
            WHERE username = ? AND id_user <> ?
        ");
        $stmt->execute([$username, $idUser]);

        if ((int)$stmt->fetchColumn() > 0) {
            throw new Exception('Username sudah digunakan.');
        }

        if ($passwordBaru !== '') {
            if (!hash_equals($akun['password'], hash('sha256', $passwordLama))) {
                throw new Exception('Password lama tidak sesuai.');
            }

            if (strlen($passwordBaru) < 6) {
                throw new Exception('Password baru minimal 6 karakter.');
            }

            $hashPassword = hash('sha256', $passwordBaru);

            $stmt = $pdo->prepare("
                UPDATE users
                SET nama_lengkap = ?, username = ?, no_telp = ?, password = ?
                WHERE id_user = ?
            ");

            $stmt->execute([
                $nama,
                $username,
                $noTelp,
                $hashPassword,
                $idUser
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE users
                SET nama_lengkap = ?, username = ?, no_telp = ?
                WHERE id_user = ?
            ");

            $stmt->execute([
                $nama,
                $username,
                $noTelp,
                $idUser
            ]);
        }

        $_SESSION['nama_lengkap'] = $nama;
        $_SESSION['username'] = $username;

        $pesan = 'Profil berhasil diperbarui.';

    } catch (Throwable $e) {
        $pesan = $e->getMessage();
        $jenisPesan = 'danger';
    }
}

$stmt = $pdo->prepare("
    SELECT id_user, nama_lengkap, username, no_telp, role, created_at
    FROM users
    WHERE id_user = ?
");
$stmt->execute([$idUser]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

headerPetugas('Profil Saya');
?>

<div class="mb-4">
    <h4 class="page-title">Profil Saya</h4>
    <p class="text-secondary small">Kelola informasi akun Petugas.</p>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="content-card text-center">
            <div class="avatar mx-auto mb-3" style="width:80px;height:80px;font-size:30px;">
                <?= e(strtoupper(substr($user['nama_lengkap'], 0, 1))) ?>
            </div>

            <h5 class="fw-bold"><?= e($user['nama_lengkap']) ?></h5>
            <p class="text-secondary small mb-2">@<?= e($user['username']) ?></p>
            <span class="badge text-bg-primary">Petugas</span>

            <hr>

            <div class="text-start small">
                <div class="d-flex justify-content-between py-2">
                    <span class="text-secondary">ID Pengguna</span>
                    <strong><?= (int)$user['id_user'] ?></strong>
                </div>

                <div class="d-flex justify-content-between py-2">
                    <span class="text-secondary">Tanggal Bergabung</span>
                    <strong><?= date('d-m-Y', strtotime($user['created_at'])) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="content-card">
            <h6 class="fw-bold mb-4">Edit Informasi Profil</h6>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control"
                           value="<?= e($user['nama_lengkap']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control"
                           value="<?= e($user['username']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="text" name="no_telp" class="form-control"
                           value="<?= e($user['no_telp'] ?? '') ?>">
                </div>

                <hr>

                <h6 class="fw-bold mb-3">Ubah Password</h6>

                <div class="mb-3">
                    <label class="form-label">Password Lama</label>
                    <input type="password" name="password_lama" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password_baru" class="form-control">
                    <small class="text-secondary">
                        Kosongkan jika tidak ingin mengubah password.
                    </small>
                </div>

                <button class="btn btn-purple">
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>
</div>

<?php footerPetugas(); ?>
