
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'petugas') {
    header('Location: ../index.php');
    exit;
}

$namaPetugas = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Petugas';
$halamanAktif = basename($_SERVER['PHP_SELF']);

function menuAktif($file, $halamanAktif) {
    return $file === $halamanAktif ? 'active' : '';
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function badgeStatus($status) {
    $status = (string)$status;
    return '<span class="badge-status status-' . e($status) . '">' .
        e(ucfirst($status)) . '</span>';
}

function headerPetugas($judul) {
    global $namaPetugas, $halamanAktif;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> | Panel Petugas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f5f6fa;
            color: #252638;
        }

        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #fff;
            border-right: 1px solid #eee;
            padding: 25px 18px;
            overflow-y: auto;
            z-index: 1000;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 35px;
            color: #33245f;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eee9ff;
            color: #7652d5;
            border-radius: 13px;
            font-size: 21px;
        }

        .menu-label {
            color: #a0a0af;
            font-size: 11px;
            font-weight: 700;
            margin: 22px 10px 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #77778a;
            padding: 12px 14px;
            margin-bottom: 5px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #eee9ff;
            color: #7652d5;
        }

        .sidebar a i {
            font-size: 17px;
        }

        .main-content {
            margin-left: 260px;
            padding: 28px;
        }

        .topbar {
            background: #fff;
            padding: 16px 22px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.025);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 40px;
            height: 40px;
            background: #eee9ff;
            color: #7652d5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }

        .content-card {
            background: #fff;
            border-radius: 15px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0,0,0,.025);
            margin-bottom: 22px;
        }

        .page-title {
            font-size: 23px;
            font-weight: 800;
            color: #29253b;
        }

        .table th {
            font-size: 12px;
            color: #88889a;
            font-weight: 700;
            background: #faf9fd;
            white-space: nowrap;
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .badge-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .status-menunggu { background: #fff5e5; color: #d97706; }
        .status-disetujui { background: #e8f8ee; color: #15803d; }
        .status-ditolak { background: #ffecec; color: #dc2626; }
        .status-dikembalikan { background: #e8f2ff; color: #2563eb; }

        .btn-purple {
            background: #7652d5;
            color: #fff;
            border: none;
        }

        .btn-purple:hover {
            background: #6240bd;
            color: #fff;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 75px;
                padding: 20px 10px;
            }

            .brand span,
            .sidebar a span,
            .menu-label {
                display: none;
            }

            .sidebar a {
                justify-content: center;
                padding: 13px 5px;
            }

            .main-content {
                margin-left: 75px;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">
        <div class="brand-icon">
            <i class="bi bi-box-seam"></i>
        </div>
        <span>InventarisKu</span>
    </div>

    <div class="menu-label">Menu Utama</div>

    <a href="dashboard.php" class="<?= menuAktif('dashboard.php', $halamanAktif) ?>">
        <i class="bi bi-grid"></i>
        <span>Dashboard</span>
    </a>

    <a href="inventaris.php" class="<?= menuAktif('inventaris.php', $halamanAktif) ?>">
        <i class="bi bi-boxes"></i>
        <span>Data Inventaris</span>
    </a>

    <div class="menu-label">Transaksi</div>

    <a href="peminjaman.php" class="<?= menuAktif('peminjaman.php', $halamanAktif) ?>">
        <i class="bi bi-clipboard-check"></i>
        <span>Persetujuan Peminjaman</span>
    </a>

    <a href="pengembalian.php" class="<?= menuAktif('pengembalian.php', $halamanAktif) ?>">
        <i class="bi bi-arrow-return-left"></i>
        <span>Pengembalian</span>
    </a>

    <a href="riwayat.php" class="<?= menuAktif('riwayat.php', $halamanAktif) ?>">
        <i class="bi bi-clock-history"></i>
        <span>Riwayat Transaksi</span>
    </a>

    <div class="menu-label">Akun</div>

    <a href="profil.php" class="<?= menuAktif('profil.php', $halamanAktif) ?>">
        <i class="bi bi-person-circle"></i>
        <span>Profil Saya</span>
    </a>

    <a href="../logout.php" onclick="return confirm('Yakin ingin keluar?')">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>
</aside>

<main class="main-content">

    <div class="topbar">
        <div>
            <div class="fw-bold"><?= e($judul) ?></div>
            <small class="text-secondary">Sistem Informasi Peminjaman Alat</small>
        </div>

        <div class="user-info">
            <div class="text-end">
                <div class="fw-bold small"><?= e($namaPetugas) ?></div>
                <small class="text-secondary">Petugas</small>
            </div>

            <div class="avatar">
                <?= e(strtoupper(substr($namaPetugas, 0, 1))) ?>
            </div>
        </div>
    </div>
<?php
}

function footerPetugas() {
?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
?>
