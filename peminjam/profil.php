
<?php
require_once __DIR__ . '/layout.php';

$pesan = '';
$jenis = 'success';

$stmt = $pdo->prepare("
    SELECT id_user, nama_lengkap, username, no_telp, status, created_at
    FROM users
    WHERE id_user = ?
");
$stmt->execute([$idUser]);
$profil = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profil) {
    die('Data pengguna tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $telp = trim($_POST['no_telp'] ?? '');

    try {
        if ($nama === '' || $username === '') {
            throw new Exception('Nama dan username wajib diisi.');
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            throw new Exception('Username minimal 3 karakter dan hanya boleh menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.');
        }

        $stmt = $pdo->prepare("
            SELECT id_user FROM users
            WHERE username = ? AND id_user != ?
        ");
        $stmt->execute([$username, $idUser]);

        if ($stmt->fetch()) {
            throw new Exception('Username sudah digunakan.');
        }

        $stmt = $pdo->prepare("
            UPDATE users
            SET nama_lengkap = ?, username = ?, no_telp = ?
            WHERE id_user = ?
        ");

        $stmt->execute([
            $nama,
            $username,
            $telp ?: null,
            $idUser
        ]);

        $_SESSION['nama_lengkap'] = $nama;
        $_SESSION['username'] = $username;

        if (isset($_SESSION['user'])) {
            $_SESSION['user']['nama_lengkap'] = $nama;
            $_SESSION['user']['username'] = $username;
        }

        if (isset($_SESSION['pengguna'])) {
            $_SESSION['pengguna']['nama_lengkap'] = $nama;
            $_SESSION['pengguna']['username'] = $username;
        }

        $pesan = 'Profil berhasil diperbarui.';

        $stmt = $pdo->prepare("
            SELECT id_user, nama_lengkap, username, no_telp, status, created_at
            FROM users WHERE id_user = ?
        ");
        $stmt->execute([$idUser]);
        $profil = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Throwable $e) {
        $pesan = $e->getMessage();
        $jenis = 'danger';
    }
}

peminjamHeader('Profil Saya', 'Informasi akun peminjam');
?>

<div class="row g-3">

    <div class="col-lg-4">

        <div class="content-card text-center">

            <div class="stat-icon mx-auto"
                 style="width:85px;height:85px;font-size:35px;">
                <i class="bi bi-person"></i>
            </div>

            <h5 class="fw-bold mt-3">
                <?= h($profil['nama_lengkap']) ?>
            </h5>

            <p class="text-secondary">
                <?= h($profil['username']) ?>
            </p>

            <span class="badge bg-success">
                <?= h(ucfirst($profil['status'])) ?>
            </span>

            <hr>

            <div class="text-start">
                <small class="text-secondary">Role Pengguna</small>
                <div class="fw-semibold">Peminjam</div>
            </div>

        </div>

    </div>

    <div class="col-lg-8">

        <div class="content-card">

            <h5 class="card-heading">Edit Profil</h5>

            <?php if ($pesan): ?>
                <div class="alert alert-<?= h($jenis) ?>">
                    <?= h($pesan) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Lengkap</label>
                    <input type="text"
                           name="nama_lengkap"
                           class="form-control"
                           value="<?= h($profil['nama_lengkap']) ?>"
                           maxlength="100"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text"
                           name="username"
                           class="form-control"
                           value="<?= h($profil['username']) ?>"
                           maxlength="50"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nomor Telepon</label>
                    <input type="text"
                           name="no_telp"
                           class="form-control"
                           value="<?= h($profil['no_telp']) ?>"
                           maxlength="15">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Tanggal Bergabung</label>
                    <input type="text"
                           class="form-control"
                           value="<?= h($profil['created_at']) ?>"
                           readonly>
                </div>

                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>

            </form>

        </div>

    </div>

</div>

<?php peminjamFooter(); ?>
