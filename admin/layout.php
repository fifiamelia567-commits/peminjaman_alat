<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

function adminHeader($judul)
{
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($judul) ?> | InventarisKu</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #f5f6fb;
            color: #172033;
            margin: 0;
        }

        .sidebar {
            width: 255px;
            height: 100vh;
            background: #fff;
            position: fixed;
            left: 0;
            top: 0;
            border-right: 1px solid #e9edf5;
            padding: 24px 15px;
            overflow-y: auto;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 10px;
            margin-bottom: 35px;
        }

        .brand-icon {
            background: #5146ed;
            color: white;
            width: 48px;
            height: 48px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
        }

        .brand-name {
            font-size: 17px;
            font-weight: 800;
        }

        .brand-sub {
            font-size: 11px;
            color: #77829b;
        }

        .menu-title {
            font-size: 10px;
            font-weight: 800;
            color: #9aa4b7;
            margin: 22px 12px 10px;
            letter-spacing: 1px;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 13px;
            border-radius: 13px;
            text-decoration: none;
            color: #596780;
            font-size: 13px;
            margin-bottom: 5px;
            transition: .2s;
        }

        .menu-link:hover,
        .menu-link.active {
            background: #eef0ff;
            color: #5146ed;
        }

        .menu-link i {
            font-size: 17px;
        }

        .logout {
            color: #ef4444;
            margin-top: 25px;
        }

        .main {
            margin-left: 255px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .page-subtitle {
            color: #8993a8;
            font-size: 13px;
        }

        .user-badge {
            background: white;
            border: 1px solid #e9edf5;
            border-radius: 15px;
            padding: 10px 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: #5146ed;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-custom {
            background: white;
            border: 1px solid #e9edf5;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 3px 10px rgba(20, 30, 60, .02);
        }

        .table th {
            background: #f8f9fc;
            color: #78839a;
            font-size: 12px;
            font-weight: 700;
            padding: 15px;
            white-space: nowrap;
        }

        .table td {
            padding: 15px;
            vertical-align: middle;
            font-size: 13px;
        }

        .btn-purple {
            background: #5146ed;
            color: white;
            border: none;
        }

        .btn-purple:hover {
            background: #4338ca;
            color: white;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 10px 12px;
        }

        .badge-status {
            padding: 7px 10px;
            border-radius: 20px;
            font-size: 11px;
        }

        @media(max-width: 900px) {
            .sidebar {
                width: 75px;
                padding: 15px 8px;
            }

            .brand-name, .brand-sub, .menu-title, .menu-link span {
                display: none;
            }

            .brand {
                justify-content: center;
                padding: 0;
            }

            .menu-link {
                justify-content: center;
            }

            .main {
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
            <i class="bi bi-box"></i>
        </div>
        <div>
            <div class="brand-name">InventarisKu</div>
            <div class="brand-sub">Sistem Peminjaman Alat</div>
        </div>
    </div>

    <div class="menu-title">MENU UTAMA</div>

    <a href="dashboard.php" class="menu-link">
        <i class="bi bi-grid"></i><span>Dashboard</span>
    </a>

    <a href="alat.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) === 'alat.php' ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i><span>Data Alat</span>
    </a>

    <a href="kategori.php" class="menu-link">
        <i class="bi bi-tags"></i><span>Kategori</span>
    </a>

    <a href="inventaris.php" class="menu-link">
        <i class="bi bi-clipboard-data"></i><span>Inventaris</span>
    </a>

    <div class="menu-title">TRANSAKSI</div>

    <a href="peminjaman.php" class="menu-link">
        <i class="bi bi-journal-check"></i><span>Peminjaman</span>
    </a>

    <a href="pengembalian.php" class="menu-link">
        <i class="bi bi-arrow-return-left"></i><span>Pengembalian</span>
    </a>

    <div class="menu-title">DATA & LAPORAN</div>

    <a href="pengguna.php" class="menu-link">
        <i class="bi bi-people"></i><span>Data Pengguna</span>
    </a>

    <a href="laporan.php" class="menu-link">
        <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan</span>
    </a>

    <a href="log_aktivitas.php" class="menu-link">
        <i class="bi bi-clock-history"></i><span>Log Aktivitas</span>
    </a>

    <a href="backup.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) === 'backup.php' ? 'active' : '' ?>">
        <i class="bi bi-database"></i><span>Backup & Restore</span>
    </a>

    <a href="../logout.php" class="menu-link logout">
        <i class="bi bi-box-arrow-right"></i><span>Logout</span>
    </a>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <div class="page-title"><?= htmlspecialchars($judul) ?></div>
            <div class="page-subtitle">Kelola sistem peminjaman alat</div>
        </div>

        <div class="user-badge">
            <div class="avatar">
                <i class="bi bi-person"></i>
            </div>
            <div>
                <div class="fw-bold small">
                    <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin') ?>
                </div>
                <div class="text-secondary" style="font-size:11px">Administrator</div>
            </div>
        </div>
    </div>
<?php
}

function adminFooter()
{
?>
</main>
</body>
</html>
<?php
}
?>