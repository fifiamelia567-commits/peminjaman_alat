
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$user = $_SESSION['user'] ?? $_SESSION['pengguna'] ?? [];

$idUser = $user['id_user'] ?? $_SESSION['id_user'] ?? null;
$namaUser = $user['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'Peminjam';
$roleUser = strtolower($user['role'] ?? $_SESSION['role'] ?? '');

if (!$idUser) {
    header('Location: ../login.php');
    exit;
}

if ($roleUser !== 'peminjam') {
    header('Location: ../login.php');
    exit;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function peminjamHeader($judul, $subjudul = 'Sistem Peminjaman Alat') {
    global $namaUser;

    $halaman = basename($_SERVER['PHP_SELF']);

    $menu = [
        [
            'judul' => 'MENU UTAMA',
            'items' => [
                ['Dashboard', 'dashboard.php', 'bi-grid'],
                ['Data Alat', 'alat.php', 'bi-box'],
            ]
        ],
        [
            'judul' => 'TRANSAKSI',
            'items' => [
                ['Pinjam Alat', 'pinjam.php', 'bi-clipboard-check'],
                ['Riwayat Peminjaman', 'riwayat.php', 'bi-clock-history'],
                ['Pengembalian', 'pengembalian.php', 'bi-arrow-return-left'],
            ]
        ],
        [
            'judul' => 'AKUN',
            'items' => [
                ['Profil Saya', 'profil.php', 'bi-person'],
            ]
        ]
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($judul) ?> | InventarisKu</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #5145ef;
            --primary-light: #efefff;
            --background: #f4f5fb;
            --text: #172b4d;
            --muted: #8795ad;
            --border: #e6eaf2;
            --sidebar-width: 238px;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, sans-serif;
            font-size: 13px;
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: var(--sidebar-width);
            background: white;
            border-right: 1px solid var(--border);
            padding: 22px 14px;
            overflow-y: auto;
            z-index: 1000;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 9px;
            margin-bottom: 32px;
        }

        .brand-icon, .user-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--primary);
            color: white;
            border-radius: 13px;
        }

        .brand-icon {
            width: 45px;
            height: 45px;
            font-size: 23px;
        }

        .brand-name {
            font-size: 16px;
            font-weight: 800;
        }

        .brand-desc {
            font-size: 10px;
            color: var(--muted);
            margin-top: 3px;
        }

        .menu-title {
            color: #9aa6bc;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .6px;
            padding: 0 11px;
            margin: 25px 0 12px;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 12px;
            margin-bottom: 5px;
            color: #63728c;
            text-decoration: none;
            border-radius: 13px;
            font-size: 12px;
            transition: .2s;
        }

        .menu-link i { font-size: 16px; }

        .menu-link:hover,
        .menu-link.active {
            background: var(--primary-light);
            color: var(--primary);
        }

        .menu-link.active { font-weight: 600; }

        .logout-link {
            color: #f04452;
            margin-top: 28px;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            padding: 28px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .page-title {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
        }

        .page-subtitle {
            color: var(--muted);
            font-size: 12px;
            margin-top: 7px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 9px 14px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
        }

        .user-icon {
            width: 37px;
            height: 37px;
            font-size: 17px;
        }

        .user-name {
            font-size: 12px;
            font-weight: 700;
        }

        .user-role {
            font-size: 10px;
            color: var(--muted);
            margin-top: 3px;
        }

        .content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            padding: 21px;
            margin-bottom: 22px;
            box-shadow: 0 3px 12px rgba(20,35,70,.025);
        }

        .card-heading {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 17px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
            height: 100%;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-light);
            color: var(--primary);
            border-radius: 12px;
            font-size: 20px;
        }

        .stat-number {
            font-size: 25px;
            font-weight: 800;
            margin-top: 15px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
        }

        .btn-primary-custom {
            background: var(--primary);
            color: white;
            border: 1px solid var(--primary);
            border-radius: 8px;
            padding: 10px 18px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary-custom:hover {
            background: #4035d5;
            color: white;
        }

        .btn-light-custom {
            background: #f8f9fc;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 18px;
            color: var(--text);
            text-decoration: none;
            display: inline-block;
            font-size: 12px;
        }

        .form-control, .form-select {
            border: 1px solid #dce1e9;
            border-radius: 9px;
            padding: 10px 12px;
            font-size: 13px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(81,69,239,.1);
        }

        .table {
            font-size: 12px;
            vertical-align: middle;
        }

        .table thead th {
            background: #f7f8fc;
            color: #71809a;
            font-weight: 700;
            padding: 15px 12px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px 12px;
            border-color: var(--border);
        }

        .badge-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 600;
        }

        .status-menunggu { background: #fff4d6; color: #b7791f; }
        .status-disetujui { background: #dcfce7; color: #15803d; }
        .status-ditolak { background: #fee2e2; color: #dc2626; }
        .status-dikembalikan { background: #e0e7ff; color: #4338ca; }

        .mobile-toggle {
            display: none;
            background: white;
            border: none;
            padding: 8px 12px;
            border-radius: 9px;
            font-size: 20px;
        }

        .sidebar-overlay { display: none; }

        @media(max-width:768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: .25s;
            }

            .sidebar.show { transform: translateX(0); }

            .sidebar-overlay.show {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,.35);
                z-index: 999;
            }

            .main-content {
                margin-left: 0;
                padding: 17px;
            }

            .mobile-toggle { display: inline-block; }
            .page-title { font-size: 19px; }
            .content-card { padding: 15px; }
            .user-info { padding: 7px; }
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <div class="brand-icon"><i class="bi bi-box"></i></div>
        <div>
            <div class="brand-name">InventarisKu</div>
            <div class="brand-desc">Sistem Peminjaman Alat</div>
        </div>
    </div>

    <?php foreach ($menu as $group): ?>
        <div class="menu-title"><?= h($group['judul']) ?></div>

        <?php foreach ($group['items'] as $item): ?>
            <a href="<?= h($item[1]) ?>"
               class="menu-link <?= $halaman === $item[1] ? 'active' : '' ?>">
                <i class="bi <?= h($item[2]) ?>"></i>
                <span><?= h($item[0]) ?></span>
            </a>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <a href="../logout.php"
       class="menu-link logout-link"
       onclick="return confirm('Yakin ingin logout?')">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>

</aside>

<main class="main-content">

    <div class="topbar">
        <div class="d-flex align-items-start gap-3">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>

            <div>
                <h1 class="page-title"><?= h($judul) ?></h1>
                <div class="page-subtitle"><?= h($subjudul) ?></div>
            </div>
        </div>

        <div class="user-info">
            <div class="user-icon"><i class="bi bi-person"></i></div>
            <div>
                <div class="user-name"><?= h($namaUser) ?></div>
                <div class="user-role">Peminjam</div>
            </div>
        </div>
    </div>
<?php
}

function peminjamFooter() {
?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
</script>

</body>
</html>
<?php
}
?>
