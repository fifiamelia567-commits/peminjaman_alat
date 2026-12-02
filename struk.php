<?php
session_start();

if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

if (!in_array($_SESSION['role'], ['admin', 'petugas'], true)) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

$jenis = $_GET['jenis'] ?? '';
$idPeminjaman = (int)($_GET['id'] ?? 0);

if ($idPeminjaman <= 0 || !in_array($jenis, ['peminjaman', 'pengembalian'], true)) {
    http_response_code(404);
    exit('Struk tidak ditemukan.');
}

if ($jenis === 'peminjaman') {
    $stmt = $pdo->prepare("
        SELECT
            p.id_peminjaman,
            p.jumlah,
            p.tgl_pengajuan,
            p.tgl_pinjam,
            p.tgl_kembali_rencana,
            p.status,
            p.catatan,
            u.nama_lengkap AS nama_peminjam,
            u.username,
            u.no_telp,
            a.nama_alat,
            a.kode_alat,
            k.nama_kategori,
            pet.nama_lengkap AS nama_petugas
        FROM peminjaman p
        JOIN users u ON u.id_user = p.id_user
        JOIN alat a ON a.id_alat = p.id_alat
        LEFT JOIN kategori k ON k.id_kategori = a.id_kategori
        LEFT JOIN users pet ON pet.id_user = p.id_petugas
        WHERE p.id_peminjaman = ?
          AND p.status IN ('disetujui', 'dikembalikan')
    ");
    $stmt->execute([$idPeminjaman]);
} else {
    $stmt = $pdo->prepare("
        SELECT
            pg.id_pengembalian,
            pg.tgl_kembali,
            pg.kondisi_kembali,
            pg.hari_terlambat,
            pg.denda,
            pg.catatan AS catatan_pengembalian,
            pet.nama_lengkap AS nama_petugas,
            p.id_peminjaman,
            p.jumlah,
            p.tgl_pinjam,
            p.tgl_kembali_rencana,
            u.nama_lengkap AS nama_peminjam,
            u.username,
            u.no_telp,
            a.nama_alat,
            a.kode_alat,
            k.nama_kategori
        FROM pengembalian pg
        JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
        JOIN users u ON u.id_user = p.id_user
        JOIN alat a ON a.id_alat = p.id_alat
        LEFT JOIN kategori k ON k.id_kategori = a.id_kategori
        JOIN users pet ON pet.id_user = pg.id_petugas
        WHERE p.id_peminjaman = ?
          AND p.status = 'dikembalikan'
    ");
    $stmt->execute([$idPeminjaman]);
}

$struk = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$struk) {
    http_response_code(404);
    exit('Struk belum tersedia untuk transaksi ini.');
}

function strukH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function strukTanggal($value)
{
    return $value ? date('d-m-Y', strtotime($value)) : '-';
}

$judul = $jenis === 'peminjaman' ? 'Struk Peminjaman' : 'Struk Pengembalian';
$nomorStruk = $jenis === 'peminjaman'
    ? 'PMJ-' . $struk['id_peminjaman']
    : 'KMB-' . $struk['id_pengembalian'];
$halamanKembali = $_SESSION['role'] . '/' .
    ($jenis === 'peminjaman' ? 'peminjaman.php' : 'pengembalian.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= strukH($judul . ' ' . $nomorStruk) ?> | InventarisKu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            background: #f3f4f6;
            color: #172033;
            font-family: Arial, sans-serif;
        }
        .receipt {
            width: 76mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 18px;
            background: #fff;
            border: 1px solid #dfe3eb;
        }
        .brand, .receipt-title { text-align: center; }
        .brand h1 { margin: 0; font-size: 19px; }
        .brand p { margin: 4px 0 0; color: #667085; font-size: 11px; }
        .receipt-title { margin: 18px 0 4px; font-size: 16px; }
        .receipt-number { text-align: center; font-size: 12px; font-weight: 700; }
        .divider { border: 0; border-top: 1px dashed #7b8498; margin: 14px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        td { padding: 5px 0; vertical-align: top; }
        td:first-child { width: 42%; color: #667085; padding-right: 8px; }
        td:last-child { overflow-wrap: anywhere; font-weight: 600; }
        .amount { font-size: 14px; }
        .note { margin: 14px 0 0; font-size: 10px; text-align: center; color: #667085; }
        .print-actions { display: flex; justify-content: center; gap: 8px; margin: 18px auto 0; }
        .print-actions a, .print-actions button {
            padding: 9px 14px;
            border: 1px solid #5146ed;
            border-radius: 7px;
            background: #5146ed;
            color: white;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }
        .print-actions a { background: white; color: #5146ed; }
        @media print {
            @page { size: 80mm auto; margin: 2mm; }
            body { padding: 0; background: white; }
            .receipt { width: 100%; max-width: none; border: 0; padding: 2mm; }
            .print-actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="brand">
            <h1>InventarisKu</h1>
            <p>Sistem Peminjaman Alat</p>
        </header>

        <hr class="divider">
        <h2 class="receipt-title"><?= strukH($judul) ?></h2>
        <div class="receipt-number"><?= strukH($nomorStruk) ?></div>
        <hr class="divider">

        <table>
            <tbody>
                <?php if ($jenis === 'pengembalian'): ?>
                    <tr>
                        <td>ID Peminjaman</td>
                        <td>#<?= (int)$struk['id_peminjaman'] ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>Nama Peminjam</td>
                    <td><?= strukH($struk['nama_peminjam']) ?></td>
                </tr>
                <tr>
                    <td>Username</td>
                    <td><?= strukH($struk['username']) ?></td>
                </tr>
                <tr>
                    <td>No. Telepon</td>
                    <td><?= strukH($struk['no_telp'] ?: '-') ?></td>
                </tr>
                <tr>
                    <td>Nama Alat</td>
                    <td><?= strukH($struk['nama_alat']) ?></td>
                </tr>
                <tr>
                    <td>Kode Alat</td>
                    <td><?= strukH($struk['kode_alat']) ?></td>
                </tr>
                <tr>
                    <td>Kategori</td>
                    <td><?= strukH($struk['nama_kategori'] ?: '-') ?></td>
                </tr>
                <tr>
                    <td>Jumlah</td>
                    <td><?= (int)$struk['jumlah'] ?></td>
                </tr>
                <?php if ($jenis === 'peminjaman'): ?>
                    <tr>
                        <td>Tanggal Pengajuan</td>
                        <td><?= strukH(strukTanggal($struk['tgl_pengajuan'])) ?></td>
                    </tr>
                    <tr>
                        <td>Tanggal Pinjam</td>
                        <td><?= strukH(strukTanggal($struk['tgl_pinjam'])) ?></td>
                    </tr>
                    <tr>
                        <td>Rencana Kembali</td>
                        <td><?= strukH(strukTanggal($struk['tgl_kembali_rencana'])) ?></td>
                    </tr>
                    <tr>
                        <td>Status</td>
                        <td><?= strukH(ucfirst($struk['status'])) ?></td>
                    </tr>
                    <tr>
                        <td>Disetujui oleh</td>
                        <td><?= strukH($struk['nama_petugas'] ?: '-') ?></td>
                    </tr>
                    <?php if (!empty($struk['catatan'])): ?>
                        <tr>
                            <td>Catatan</td>
                            <td><?= strukH($struk['catatan']) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php else: ?>
                    <tr>
                        <td>Tanggal Kembali</td>
                        <td><?= strukH(strukTanggal($struk['tgl_kembali'])) ?></td>
                    </tr>
                    <tr>
                        <td>Kondisi Alat</td>
                        <td><?= strukH(ucwords($struk['kondisi_kembali'])) ?></td>
                    </tr>
                    <tr>
                        <td>Hari Terlambat</td>
                        <td><?= (int)$struk['hari_terlambat'] ?> hari</td>
                    </tr>
                    <tr>
                        <td>Denda</td>
                        <td class="amount">Rp <?= number_format((float)$struk['denda'], 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Diproses oleh</td>
                        <td><?= strukH($struk['nama_petugas']) ?></td>
                    </tr>
                    <?php if (!empty($struk['catatan_pengembalian'])): ?>
                        <tr>
                            <td>Catatan</td>
                            <td><?= strukH($struk['catatan_pengembalian']) ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <hr class="divider">
        <p class="note">Simpan struk ini sebagai bukti transaksi.</p>
    </main>

    <nav class="print-actions">
        <a href="<?= strukH($halamanKembali) ?>">Kembali</a>
        <button type="button" onclick="window.print()">Cetak Struk</button>
    </nav>
</body>
</html>
