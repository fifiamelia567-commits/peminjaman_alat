
<?php
session_start();
require_once __DIR__ . '/config/database.php';

$dashboard = [
    'admin' => 'admin/dashboard.php',
    'petugas' => 'petugas/dashboard.php',
    'peminjam' => 'peminjam/dashboard.php'
];

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['id_user'], $_SESSION['role'])) {
    $roleLogin = $_SESSION['role'];

    if (isset($dashboard[$roleLogin])) {
        header('Location: ' . $dashboard[$roleLogin]);
        exit;
    }
}

$error = '';

$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $usernameValue = $username;

    if ($username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } else {

        try {
            $stmt = $pdo->prepare("
                SELECT
                    id_user,
                    nama_lengkap,
                    username,
                    password,
                    role,
                    status
                FROM users
                WHERE username = ?
                LIMIT 1
            ");

            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $error = 'Username atau password salah.';
            } elseif ($user['status'] !== 'aktif') {
                $error = 'Akun tidak aktif. Hubungi administrator.';
            } else {

                $passwordHash = hash('sha256', $password);

                if (hash_equals($user['password'], $passwordHash)) {

                    session_regenerate_id(true);

                    $_SESSION['id_user'] = $user['id_user'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];

                    $_SESSION['user'] = [
                        'id_user' => $user['id_user'],
                        'nama_lengkap' => $user['nama_lengkap'],
                        'username' => $user['username'],
                        'role' => $user['role']
                    ];

                    header('Location: ' . $dashboard[$user['role']]);
                    exit;

                } else {
                    $error = 'Username atau password salah.';
                }
            }

        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menghubungkan database.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | InventarisKu</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: 'Inter', sans-serif;
    background: #f5f7fb;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
}

.login-wrapper {
    width: 100%;
    max-width: 1050px;
    min-height: 650px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #fff;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 25px 80px rgba(29,41,70,.10);
}

.login-left {
    background: linear-gradient(145deg, #4338ca, #6366f1, #818cf8);
    padding: 45px;
    color: white;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.login-left:before {
    content: "";
    width: 350px;
    height: 350px;
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,.08);
    top: -150px;
    right: -100px;
}

.login-left:after {
    content: "";
    width: 250px;
    height: 250px;
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
    bottom: -100px;
    left: -70px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    position: relative;
    z-index: 2;
}

.brand-icon {
    width: 48px;
    height: 48px;
    border-radius: 15px;
    background: rgba(255,255,255,.18);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.brand h5 {
    font-weight: 800;
    margin: 0;
    font-size: 17px;
}

.brand small {
    font-size: 11px;
    color: #dfe3ff;
}

.hero-text {
    position: relative;
    z-index: 2;
}

.hero-text h1 {
    font-size: 34px;
    line-height: 1.4;
    font-weight: 800;
    margin-bottom: 18px;
}

.hero-text p {
    color: #e0e7ff;
    line-height: 1.8;
    font-size: 14px;
}

.illustration {
    position: relative;
    z-index: 2;
    display: flex;
    justify-content: center;
    margin: 25px 0;
}

.illustration-box {
    width: 230px;
    height: 210px;
    border-radius: 30px;
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.20);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 110px;
    color: #fff;
    position: relative;
}

.illustration-box .small-icon {
    position: absolute;
    font-size: 36px;
    width: 70px;
    height: 70px;
    border-radius: 20px;
    background: #fff;
    color: #4f46e5;
    display: flex;
    align-items: center;
    justify-content: center;
    bottom: -15px;
    right: -25px;
    box-shadow: 0 10px 30px rgba(0,0,0,.12);
}

.left-footer {
    color: #dfe3ff;
    font-size: 11px;
    position: relative;
    z-index: 2;
}

.login-right {
    padding: 45px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-title {
    margin-bottom: 28px;
}

.login-title h2 {
    font-weight: 800;
    font-size: 27px;
    margin-bottom: 10px;
    color: #172033;
}

.login-title p {
    color: #8791a5;
    font-size: 13px;
}

.form-label {
    font-size: 12px;
    font-weight: 700;
    color: #374151;
    margin-bottom: 9px;
}

.input-group {
    border: 1px solid #e5e8f0;
    border-radius: 13px;
    overflow: hidden;
    transition: .2s;
}

.input-group:focus-within {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99,102,241,.10);
}

.input-group-text {
    background: white;
    border: none;
    color: #9aa3b5;
    padding-left: 15px;
}

.form-control,
.form-select {
    border: none;
    padding: 14px 12px;
    font-size: 13px;
    box-shadow: none !important;
}

.form-control:focus,
.form-select:focus {
    border: none;
    box-shadow: none;
}

.password-toggle {
    border: none;
    background: white;
    color: #9aa3b5;
    padding: 0 15px;
    cursor: pointer;
}

.login-btn {
    width: 100%;
    background: #4f46e5;
    color: white;
    border: none;
    padding: 15px;
    border-radius: 13px;
    font-size: 13px;
    font-weight: 700;
    transition: .2s;
}

.login-btn:hover {
    background: #4338ca;
    transform: translateY(-1px);
    color: white;
    box-shadow: 0 8px 20px rgba(79,70,229,.20);
}

.login-btn i {
    margin-left: 7px;
}

.alert {
    font-size: 12px;
    border-radius: 12px;
}

.login-note {
    margin-top: 25px;
    text-align: center;
    font-size: 11px;
    color: #9ba3b5;
}

@media(max-width:800px) {
    .login-wrapper {
        grid-template-columns: 1fr;
        max-width: 480px;
    }

    .login-left {
        padding: 30px;
        min-height: 330px;
    }

    .hero-text h1 {
        font-size: 25px;
    }

    .illustration-box {
        width: 140px;
        height: 130px;
        font-size: 65px;
    }

    .illustration-box .small-icon {
        width: 48px;
        height: 48px;
        font-size: 24px;
    }

    .login-right {
        padding: 35px 30px;
    }
}

@media(max-width:480px) {
    body {
        padding: 12px;
    }

    .login-left {
        min-height: 290px;
    }

    .login-right {
        padding: 28px 22px;
    }
}
</style>
</head>

<body>

<div class="login-wrapper">

    <div class="login-left">

        <div class="brand">
            <div class="brand-icon">
                <i class="bi bi-box-seam"></i>
            </div>

            <div>
                <h5>InventarisKu</h5>
                <small>Sistem Peminjaman Alat</small>
            </div>
        </div>

        <div class="hero-text">

            <h1>
                Kelola alat.<br>
                Kelola peminjaman.
            </h1>

            <p>
                Sistem pengelolaan inventaris dan peminjaman alat
                yang praktis, terorganisir, dan mudah digunakan.
            </p>

            <div class="illustration">
                <div class="illustration-box">
                    <i class="bi bi-boxes"></i>

                    <div class="small-icon">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
            </div>

        </div>

        <div class="left-footer">
            Sistem Inventaris & Peminjaman Alat
        </div>

    </div>

    <div class="login-right">

        <div class="login-title">

            <h2>Selamat datang!</h2>

            <p>
                Masuk ke akun Anda untuk melanjutkan.
            </p>

        </div>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle me-2"></i>

                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="login.php">

            <!-- USERNAME -->

            <div class="mb-3">

                <label class="form-label">
                    Username
                </label>

                <div class="input-group">

                    <span class="input-group-text">
                        <i class="bi bi-person"></i>
                    </span>

                    <input type="text"
                           name="username"
                           class="form-control"
                           placeholder="Masukkan username"
                           value="<?= htmlspecialchars($usernameValue, ENT_QUOTES, 'UTF-8') ?>"
                           autocomplete="username"
                           required
                           autofocus>

                </div>

            </div>

            <!-- PASSWORD -->

            <div class="mb-4">

                <label class="form-label">
                    Password
                </label>

                <div class="input-group">

                    <span class="input-group-text">
                        <i class="bi bi-lock"></i>
                    </span>

                    <input type="password"
                           name="password"
                           id="password"
                           class="form-control"
                           placeholder="Masukkan password"
                           autocomplete="current-password"
                           required>

                    <button type="button"
                            class="password-toggle"
                            onclick="togglePassword()">

                        <i class="bi bi-eye" id="eyeIcon"></i>

                    </button>

                </div>

            </div>

            <!-- BUTTON LOGIN -->

            <button type="submit" class="login-btn">

                Masuk ke Dashboard

                <i class="bi bi-arrow-right"></i>

            </button>

        </form>

        <div class="login-note">

            &copy; <?= date('Y') ?> InventarisKu

            <br>

            Sistem Peminjaman Alat

        </div>

    </div>

</div>

<script>
function togglePassword() {

    const password = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    if (password.type === 'password') {

        password.type = 'text';
        eyeIcon.classList.replace('bi-eye', 'bi-eye-slash');

    } else {

        password.type = 'password';
        eyeIcon.classList.replace('bi-eye-slash', 'bi-eye');

    }
}
</script>

</body>
</html>
