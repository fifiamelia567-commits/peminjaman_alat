
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'petugas') {
    header('Location: ../index.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function ambilNilai($pdo, $sql) {
    return $pdo->query($sql)->fetchColumn();
}

$totalAlat = ambilNilai($pdo, "SELECT COUNT(*) FROM alat");

$totalUnit = ambilNilai($pdo, "SELECT COUNT(*) FROM unit_alat");

$totalMenunggu = ambilNilai($pdo, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status='menunggu'
");

$totalDisetujui = ambilNilai($pdo, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status='disetujui'
");

$totalDitolak = ambilNilai($pdo, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status='ditolak'
");

$totalDikembalikan = ambilNilai($pdo, "
    SELECT COUNT(*) FROM peminjaman
    WHERE status='dikembalikan'
");

$totalDenda = ambilNilai($pdo, "
    SELECT COALESCE(SUM(denda),0) FROM pengembalian
");

$totalStok = ambilNilai($pdo, "
    SELECT COALESCE(SUM(stok),0) FROM alat
");

$stmt = $pdo->query("
    SELECT
        p.id_peminjaman,
        u.nama_lengkap,
        a.nama_alat,
        a.kode_alat,
        p.jumlah,
        p.tgl_pengajuan,
        p.tgl_pinjam,
        p.tgl_kembali_rencana,
        p.status
    FROM peminjaman p
    JOIN users u ON p.id_user=u.id_user
    JOIN alat a ON p.id_alat=a.id_alat
    ORDER BY p.tgl_pengajuan DESC
    LIMIT 8
");

$peminjamanTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("
    SELECT
        l.aktivitas,
        l.keterangan,
        l.waktu,
        u.nama_lengkap
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user=u.id_user
    ORDER BY l.waktu DESC
    LIMIT 8
");

$aktivitasTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query("
    SELECT
        nama_alat,
        kode_alat,
        nama_kategori,
        stok_tersedia,
        kondisi
    FROM v_inventaris_alat
    ORDER BY stok_tersedia ASC
    LIMIT 5
");

$inventaris = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusChart = [
    'menunggu' => (int)$totalMenunggu,
    'disetujui' => (int)$totalDisetujui,
    'ditolak' => (int)$totalDitolak,
    'dikembalikan' => (int)$totalDikembalikan
];

$namaPetugas = $_SESSION['nama_lengkap'] ?? 'Petugas';

$halamanAktif = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Petugas | Peminjaman Alat</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root {
    --primary: #4f46e5;
    --primary-soft: #eef2ff;
    --dark: #172033;
    --muted: #7b8498;
    --bg: #f5f7fb;
    --border: #edf0f5;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: var(--bg);
    color: var(--dark);
}

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #fff;
    border-right: 1px solid var(--border);
    padding: 25px 18px;
    z-index: 1000;
    overflow-y: auto;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px;
    margin-bottom: 32px;
}

.brand-icon {
    width: 44px;
    height: 44px;
    background: var(--primary);
    color: white;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.brand h5 {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
}

.brand small {
    color: var(--muted);
    font-size: 11px;
}

.menu-title {
    font-size: 10px;
    color: #9ba3b5;
    font-weight: 800;
    letter-spacing: 1px;
    padding: 0 12px;
    margin: 24px 0 10px;
}

.menu-link {
    text-decoration: none;
    color: #687287;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    margin-bottom: 5px;
    font-size: 13px;
    font-weight: 600;
    transition: .2s;
}

.menu-link i {
    font-size: 17px;
}

.menu-link:hover {
    background: #f4f5ff;
    color: var(--primary);
}

.menu-link.active {
    background: var(--primary-soft);
    color: var(--primary);
}

.sidebar-bottom {
    border-top: 1px solid var(--border);
    padding-top: 16px;
    margin-top: 30px;
}

.main {
    margin-left: 260px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h4 {
    font-weight: 800;
    margin: 0;
    font-size: 23px;
}

.topbar p {
    color: var(--muted);
    font-size: 13px;
    margin: 6px 0 0;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    background: #fff;
    padding: 10px 15px;
    border-radius: 14px;
    border: 1px solid var(--border);
}

.avatar {
    width: 40px;
    height: 40px;
    background: var(--primary-soft);
    color: var(--primary);
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 19px;
}

.admin-profile strong {
    font-size: 13px;
    display: block;
}

.admin-profile small {
    font-size: 11px;
    color: var(--muted);
}

.welcome {
    background: linear-gradient(120deg, #4f46e5, #7068f5);
    border-radius: 22px;
    padding: 30px;
    color: #fff;
    margin-bottom: 25px;
    position: relative;
    overflow: hidden;
}

.welcome h3 {
    font-size: 24px;
    font-weight: 800;
}

.welcome p {
    font-size: 13px;
    color: #e0e2ff;
    margin: 10px 0 0;
}

.welcome-icon {
    position: absolute;
    right: 40px;
    top: 15px;
    font-size: 100px;
    opacity: .13;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 22px;
    height: 100%;
    transition: .2s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(20,30,60,.05);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.stat-card h3 {
    font-size: 25px;
    font-weight: 800;
    margin: 20px 0 5px;
}

.stat-card p {
    font-size: 12px;
    color: var(--muted);
    margin: 0;
}

.stat-blue { background: #eef2ff; color: #4f46e5; }
.stat-green { background: #eafaf1; color: #16a34a; }
.stat-orange { background: #fff4e8; color: #f59e0b; }
.stat-red { background: #fff0f0; color: #ef4444; }
.stat-purple { background: #f4edff; color: #8b5cf6; }
.stat-cyan { background: #e8f9ff; color: #0891b2; }

.panel {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 23px;
    height: 100%;
}

.panel-title {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 5px;
}

.panel-subtitle {
    color: var(--muted);
    font-size: 12px;
}

.table {
    font-size: 12px;
    vertical-align: middle;
}

.table th {
    color: #8992a5;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .5px;
    background: #fafbfe;
    border-bottom: 1px solid var(--border);
    padding: 14px;
}

.table td {
    padding: 14px;
    border-color: var(--border);
}

.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    display: inline-block;
}

.status-menunggu { background: #fff5e5; color: #d97706; }
.status-disetujui { background: #e8f8ef; color: #15803d; }
.status-ditolak { background: #ffecec; color: #dc2626; }
.status-dikembalikan { background: #e8f2ff; color: #2563eb; }

.activity-item {
    display: flex;
    gap: 13px;
    padding: 15px 0;
    border-bottom: 1px solid var(--border);
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-soft);
    color: var(--primary);
    flex-shrink: 0;
}

.activity-item strong {
    font-size: 12px;
}

.activity-item p {
    font-size: 11px;
    color: var(--muted);
    margin: 5px 0;
}

.activity-item small {
    font-size: 10px;
    color: #a0a7b5;
}

.inventory-item {
    padding: 13px 0;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.inventory-item:last-child {
    border-bottom: none;
}

.inventory-item strong {
    font-size: 12px;
}

.inventory-item small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
}

.stock-badge {
    background: #fff4e8;
    color: #d97706;
    padding: 7px 10px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 700;
}

.footer {
    color: #a0a7b5;
    text-align: center;
    padding: 25px 0 5px;
    font-size: 11px;
}

@media(max-width:1100px) {
    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        padding: 20px;
    }
}

@media(max-width:768px) {
    .sidebar {
        width: 72px;
        padding: 20px 10px;
    }

    .brand {
        justify-content: center;
        padding: 0;
    }

    .brand-text,
    .menu-title,
    .menu-link span,
    .sidebar-bottom span {
        display: none;
    }

    .menu-link {
        justify-content: center;
        padding: 13px 5px;
    }

    .menu-link i {
        font-size: 20px;
    }

    .main {
        margin-left: 72px;
        padding: 15px;
    }

    .topbar h4 {
        font-size: 18px;
    }

    .admin-profile {
        padding: 7px;
    }

    .admin-profile .profile-text {
        display: none;
    }

    .welcome {
        padding: 22px;
    }

    .welcome h3 {
        font-size: 20px;
    }

    .welcome-icon {
        right: 10px;
        font-size: 75px;
    }
}

@media(max-width:480px) {
    .main {
        padding: 10px;
    }

    .topbar {
        align-items: flex-start;
    }

    .admin-profile {
        display: none;
    }

    .panel {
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

        <div class="brand-text">
            <h5>InventarisKu</h5>
            <small>Sistem Peminjaman Alat</small>
        </div>
    </div>

    <div class="menu-title">MENU UTAMA</div>

    <a href="dashboard.php"
       class="menu-link <?= $halamanAktif === 'dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid"></i>
        <span>Dashboard</span>
    </a>

    <a href="inventaris.php"
       class="menu-link <?= $halamanAktif === 'inventaris.php' ? 'active' : '' ?>">
        <i class="bi bi-clipboard-data"></i>
        <span>Inventaris Alat</span>
    </a>

    <div class="menu-title">TRANSAKSI</div>

    <a href="peminjaman.php"
       class="menu-link <?= $halamanAktif === 'peminjaman.php' ? 'active' : '' ?>">
        <i class="bi bi-journal-check"></i>
        <span>Peminjaman</span>

        <?php if ($totalMenunggu > 0): ?>
            <span class="badge bg-danger ms-auto">
                <?= (int)$totalMenunggu ?>
            </span>
        <?php endif; ?>
    </a>

    <a href="pengembalian.php"
       class="menu-link <?= $halamanAktif === 'pengembalian.php' ? 'active' : '' ?>">
        <i class="bi bi-arrow-return-left"></i>
        <span>Pengembalian</span>
    </a>

    <div class="menu-title">DATA & INFORMASI</div>

    <a href="riwayat.php"
       class="menu-link <?= $halamanAktif === 'riwayat.php' ? 'active' : '' ?>">
        <i class="bi bi-clock-history"></i>
        <span>Riwayat Peminjaman</span>
    </a>

    <a href="profil.php"
       class="menu-link <?= $halamanAktif === 'profil.php' ? 'active' : '' ?>">
        <i class="bi bi-person"></i>
        <span>Profil Saya</span>
    </a>

    <div class="sidebar-bottom">
        <a href="../logout.php"
           class="menu-link text-danger"
           onclick="return confirm('Apakah Anda yakin ingin keluar?')">

            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h4>Dashboard Petugas</h4>
            <p>Ringkasan pengelolaan peminjaman alat</p>
        </div>

        <div class="admin-profile">
            <div class="avatar">
                <i class="bi bi-person-fill"></i>
            </div>

            <div class="profile-text">
                <strong><?= e($namaPetugas) ?></strong>
                <small>Petugas</small>
            </div>
        </div>
    </div>

    <section class="welcome">
        <i class="bi bi-clipboard-check welcome-icon"></i>

        <h3>Selamat datang, <?= e($namaPetugas) ?>!</h3>

        <p>
            Kelola inventaris, periksa pengajuan peminjaman,
            setujui atau tolak permintaan, dan proses pengembalian alat.
        </p>
    </section>

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-blue">
                        <i class="bi bi-boxes"></i>
                    </div>
                </div>
                <h3><?= (int)$totalAlat ?></h3>
                <p>Total jenis alat</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-purple">
                        <i class="bi bi-upc-scan"></i>
                    </div>
                </div>
                <h3><?= (int)$totalUnit ?></h3>
                <p>Total unit aset</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-orange">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
                <h3><?= (int)$totalMenunggu ?></h3>
                <p>Menunggu persetujuan</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-green">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
                <h3><?= (int)$totalDisetujui ?></h3>
                <p>Peminjaman disetujui</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-red">
                        <i class="bi bi-x-circle"></i>
                    </div>
                </div>
                <h3><?= (int)$totalDitolak ?></h3>
                <p>Peminjaman ditolak</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-cyan">
                        <i class="bi bi-arrow-return-left"></i>
                    </div>
                </div>
                <h3><?= (int)$totalDikembalikan ?></h3>
                <p>Sudah dikembalikan</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-orange">
                        <i class="bi bi-archive"></i>
                    </div>
                </div>
                <h3><?= (int)$totalStok ?></h3>
                <p>Total stok alat</p>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon stat-purple">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
                <h3 style="font-size:20px">
                    <?= rupiah($totalDenda) ?>
                </h3>
                <p>Total denda tercatat</p>
            </div>
        </div>

    </div>

    <div class="row g-4 mb-4">

        <div class="col-xl-7">
            <div class="panel">

                <div class="mb-3">
                    <div class="panel-title">Statistik Peminjaman</div>
                    <div class="panel-subtitle">
                        Distribusi status seluruh peminjaman
                    </div>
                </div>

                <div style="height:300px">
                    <canvas id="statusChart"></canvas>
                </div>

            </div>
        </div>

        <div class="col-xl-5">
            <div class="panel">

                <div class="mb-3">
                    <div class="panel-title">Ringkasan Inventaris</div>
                    <div class="panel-subtitle">
                        Informasi stok alat yang tersedia
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="stat-icon stat-blue">
                        <i class="bi bi-archive"></i>
                    </div>

                    <div>
                        <h3 class="mb-0 fw-bold">
                            <?= (int)$totalStok ?>
                        </h3>

                        <small class="text-secondary">
                            Unit stok alat
                        </small>
                    </div>
                </div>

                <hr style="border-color:var(--border)">

                <div class="d-flex justify-content-between mb-3">
                    <strong style="font-size:13px">
                        Alat dengan stok terendah
                    </strong>

                    <a href="inventaris.php"
                       class="text-decoration-none small">
                        Lihat
                    </a>
                </div>

                <?php if (count($inventaris) > 0): ?>

                    <?php foreach ($inventaris as $item): ?>

                        <div class="inventory-item">
                            <div>
                                <strong><?= e($item['nama_alat']) ?></strong>

                                <small>
                                    <?= e($item['kode_alat']) ?>
                                    ·
                                    <?= e($item['nama_kategori']) ?>
                                </small>
                            </div>

                            <span class="stock-badge">
                                <?= (int)$item['stok_tersedia'] ?> unit
                            </span>
                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="text-secondary small">
                        Belum ada data inventaris.
                    </p>

                <?php endif; ?>

            </div>
        </div>

    </div>

    <div class="panel mb-4">

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

            <div>
                <div class="panel-title">Peminjaman Terbaru</div>

                <div class="panel-subtitle">
                    Daftar pengajuan dan transaksi terbaru
                </div>
            </div>

            <a href="peminjaman.php"
               class="btn btn-sm btn-light border">
                Kelola Peminjaman
            </a>

        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Peminjam</th>
                        <th>Alat</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Rencana Kembali</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($peminjamanTerbaru) > 0): ?>

                    <?php foreach ($peminjamanTerbaru as $p): ?>

                        <tr>

                            <td>
                                <strong>
                                    #<?= (int)$p['id_peminjaman'] ?>
                                </strong>
                            </td>

                            <td><?= e($p['nama_lengkap']) ?></td>

                            <td>
                                <strong><?= e($p['nama_alat']) ?></strong>

                                <small class="d-block text-secondary">
                                    <?= e($p['kode_alat']) ?>
                                </small>
                            </td>

                            <td><?= (int)$p['jumlah'] ?> unit</td>

                            <td>
                                <?= date('d/m/Y', strtotime($p['tgl_pinjam'])) ?>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($p['tgl_kembali_rencana'])) ?>
                            </td>

                            <td>
                                <span class="status status-<?= e($p['status']) ?>">
                                    <?= e(ucfirst($p['status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($p['status'] === 'menunggu'): ?>

                                    <a href="peminjaman.php"
                                       class="btn btn-sm btn-primary">
                                        Proses
                                    </a>

                                <?php else: ?>

                                    <span class="text-secondary">-</span>

                                <?php endif; ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8"
                            class="text-center text-secondary">
                            Belum ada data peminjaman.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="row g-4">

        <div class="col-xl-12">

            <div class="panel">

                <div class="mb-3">
                    <div class="panel-title">Aktivitas Terbaru</div>

                    <div class="panel-subtitle">
                        Riwayat aktivitas sistem
                    </div>
                </div>

                <?php if (count($aktivitasTerbaru) > 0): ?>

                    <?php foreach ($aktivitasTerbaru as $aktivitas): ?>

                        <div class="activity-item">

                            <div class="activity-icon">
                                <i class="bi bi-activity"></i>
                            </div>

                            <div>

                                <strong>
                                    <?= e($aktivitas['aktivitas']) ?>
                                </strong>

                                <p>
                                    <?= e($aktivitas['keterangan'] ?? '-') ?>
                                </p>

                                <small>
                                    <?= e($aktivitas['nama_lengkap'] ?? 'Pengguna') ?>
                                    ·
                                    <?= date(
                                        'd/m/Y H:i',
                                        strtotime($aktivitas['waktu'])
                                    ) ?>
                                </small>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="text-secondary small">
                        Belum ada aktivitas.
                    </p>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <div class="footer">
        InventarisKu · Sistem Peminjaman Alat · Dashboard Petugas
    </div>

</main>

<script>
const statusData = <?= json_encode(array_values($statusChart)) ?>;

const ctx = document.getElementById('statusChart');

new Chart(ctx, {
    type: 'bar',

    data: {
        labels: [
            'Menunggu',
            'Disetujui',
            'Ditolak',
            'Dikembalikan'
        ],

        datasets: [{
            label: 'Jumlah Peminjaman',

            data: statusData,

            backgroundColor: [
                '#f59e0b',
                '#22c55e',
                '#ef4444',
                '#4f46e5'
            ],

            borderRadius: 8,
            borderSkipped: false,
            barThickness: 38
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            y: {
                beginAtZero: true,

                ticks: {
                    precision: 0
                },

                grid: {
                    color: '#f1f3f7'
                }
            },

            x: {
                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

</body>
</html>
