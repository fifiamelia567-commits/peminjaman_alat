
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$pesan = '';
$jenisPesan = 'success';

function prefixAset($nama) {
    $nama = strtolower($nama);

    if (strpos($nama, 'laptop') !== false) return 'LPT';
    if (strpos($nama, 'router') !== false) return 'RTR';
    if (strpos($nama, 'monitor') !== false) return 'MON';
    if (strpos($nama, 'switch') !== false) return 'SWT';
    if (strpos($nama, 'keyboard') !== false) return 'KBD';
    if (strpos($nama, 'proyektor') !== false) return 'PRJ';
    if (strpos($nama, 'mouse') !== false) return 'MSE';
    if (strpos($nama, 'multimeter') !== false) return 'MTR';
    if (strpos($nama, 'crimping') !== false) return 'TLS';
    if (strpos($nama, 'solder') !== false) return 'TLS';

    return 'ALS';
}

/* PROSES FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah_unit') {
            $idAlat = (int)($_POST['id_alat'] ?? 0);
            $jumlah = (int)($_POST['jumlah'] ?? 1);
            $barcodePabrik = trim($_POST['barcode_pabrik'] ?? '');
            $serial = trim($_POST['serial_number'] ?? '');
            $lokasi = trim($_POST['lokasi'] ?? '');
            $kelompok = trim($_POST['kelompok_meja'] ?? '');
            $tahun = trim($_POST['tahun_perolehan'] ?? '');
            $kondisi = $_POST['kondisi'] ?? 'baik';
            $keterangan = trim($_POST['keterangan'] ?? '');

            if ($idAlat <= 0 || $jumlah < 1 || $jumlah > 500) {
                throw new Exception('Pilih barang dan masukkan jumlah unit antara 1 sampai 500.');
            }

            if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
                throw new Exception('Kondisi barang tidak valid.');
            }

            $stmt = $pdo->prepare("
                SELECT id_alat, nama_alat
                FROM alat
                WHERE id_alat = ?
            ");
            $stmt->execute([$idAlat]);
            $master = $stmt->fetch();

            if (!$master) {
                throw new Exception('Jenis alat tidak ditemukan.');
            }

            $prefix = prefixAset($master['nama_alat']);

            if ($tahun !== '' && (!ctype_digit($tahun) || (int)$tahun < 1901 || (int)$tahun > 2155)) {
                throw new Exception('Tahun perolehan tidak valid.');
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT IGNORE INTO counter_kode_aset
                (prefix, nomor_terakhir)
                VALUES (?, 0)
            ");
            $stmt->execute([$prefix]);

            $stmt = $pdo->prepare("
                SELECT nomor_terakhir
                FROM counter_kode_aset
                WHERE prefix = ?
                FOR UPDATE
            ");
            $stmt->execute([$prefix]);
            $nomor = (int)$stmt->fetchColumn();

            $insert = $pdo->prepare("
                INSERT INTO unit_alat
                (
                    id_alat,
                    kode_aset,
                    barcode_pabrik,
                    serial_number,
                    lokasi,
                    kelompok_meja,
                    tahun_perolehan,
                    kondisi,
                    status_unit,
                    keterangan
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            for ($i = 1; $i <= $jumlah; $i++) {
                $nomor++;
                $kodeAset = $prefix . '-' . str_pad($nomor, 4, '0', STR_PAD_LEFT);

                // Serial number hanya diisi jika jumlah unit satu.
                // Serial number pabrik setiap unit harus berbeda.
                $serialUnit = ($jumlah === 1 && $serial !== '') ? $serial : null;

                $insert->execute([
                    $idAlat,
                    $kodeAset,
                    $barcodePabrik !== '' ? $barcodePabrik : null,
                    $serialUnit,
                    $lokasi !== '' ? $lokasi : null,
                    $kelompok !== '' ? $kelompok : null,
                    $tahun !== '' ? (int)$tahun : null,
                    $kondisi,
                    $kondisi === 'baik' ? 'tersedia' : 'rusak',
                    $keterangan !== '' ? $keterangan : null
                ]);
            }

            $stmt = $pdo->prepare("
                UPDATE counter_kode_aset
                SET nomor_terakhir = ?
                WHERE prefix = ?
            ");
            $stmt->execute([$nomor, $prefix]);

            // Menjaga stok tersedia pada sistem peminjaman lama.
            $stmt = $pdo->prepare("
                UPDATE alat
                SET stok = stok + ?
                WHERE id_alat = ?
            ");
            $stmt->execute([
                $kondisi === 'baik' ? $jumlah : 0,
                $idAlat
            ]);

            $pdo->commit();

            $pesan = $jumlah . ' unit berhasil ditambahkan. Kode aset terakhir: ' . $kodeAset;

        } elseif ($aksi === 'edit_unit') {
            $idUnit = (int)($_POST['id_unit'] ?? 0);
            $serial = trim($_POST['serial_number'] ?? '');
            $lokasi = trim($_POST['lokasi'] ?? '');
            $kelompok = trim($_POST['kelompok_meja'] ?? '');
            $tahun = trim($_POST['tahun_perolehan'] ?? '');
            $kondisi = $_POST['kondisi'] ?? 'baik';
            $keterangan = trim($_POST['keterangan'] ?? '');

            if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
                throw new Exception('Kondisi barang tidak valid.');
            }

            if ($tahun !== '' && (!ctype_digit($tahun) || (int)$tahun < 1901 || (int)$tahun > 2155)) {
                throw new Exception('Tahun perolehan tidak valid.');
            }

            $stmt = $pdo->prepare("
                UPDATE unit_alat
                SET
                    serial_number = ?,
                    lokasi = ?,
                    kelompok_meja = ?,
                    tahun_perolehan = ?,
                    kondisi = ?,
                    keterangan = ?
                WHERE id_unit = ?
            ");

            $stmt->execute([
                $serial !== '' ? $serial : null,
                $lokasi !== '' ? $lokasi : null,
                $kelompok !== '' ? $kelompok : null,
                $tahun !== '' ? (int)$tahun : null,
                $kondisi,
                $keterangan !== '' ? $keterangan : null,
                $idUnit
            ]);

            $pesan = 'Data unit berhasil diperbarui.';
        }

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $pesan = $ex instanceof PDOException
            ? 'Gagal menyimpan data. Periksa kode, serial number, dan hubungan data.'
            : $ex->getMessage();

        $jenisPesan = 'danger';
    }
}

/* DATA KATEGORI */
$kategori = $pdo->query("
    SELECT *
    FROM kategori
    ORDER BY nama_kategori
")->fetchAll();

/* DATA MASTER ALAT */
$masterAlat = $pdo->query("
    SELECT
        a.id_alat,
        a.kode_alat,
        a.nama_alat,
        a.barcode,
        a.stok,
        a.kondisi,
        a.keterangan,
        a.id_kategori,
        k.nama_kategori,
        (SELECT COUNT(*) FROM unit_alat u WHERE u.id_alat = a.id_alat) AS jumlah_unit,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_alat = a.id_alat) AS jumlah_peminjaman
    FROM alat a
    LEFT JOIN kategori k ON k.id_kategori = a.id_kategori
    ORDER BY a.nama_alat
")->fetchAll();

/* FILTER */
$cari = trim($_GET['cari'] ?? '');
$filterKategori = (int)($_GET['kategori_id'] ?? 0);
$filterStatus = trim($_GET['status'] ?? '');

$sql = "
    SELECT
        u.*,
        a.nama_alat,
        a.kode_alat,
        a.id_kategori,
        k.nama_kategori
    FROM unit_alat u
    INNER JOIN alat a ON a.id_alat = u.id_alat
    LEFT JOIN kategori k ON k.id_kategori = a.id_kategori
    WHERE 1=1
";

$params = [];

if ($filterKategori > 0) {
    $sql .= " AND a.id_kategori = ?";
    $params[] = $filterKategori;
}

if ($filterStatus !== '' && in_array($filterStatus, [
    'tersedia', 'dipinjam', 'rusak', 'hilang', 'perlu_verifikasi'
], true)) {
    $sql .= " AND u.status_unit = ?";
    $params[] = $filterStatus;
}

if ($cari !== '') {
    $sql .= "
        AND (
            u.kode_aset LIKE ?
            OR u.barcode_pabrik LIKE ?
            OR u.serial_number LIKE ?
            OR a.kode_alat LIKE ?
            OR a.barcode LIKE ?
            OR a.nama_alat LIKE ?
            OR k.nama_kategori LIKE ?
            OR u.lokasi LIKE ?
            OR u.kelompok_meja LIKE ?
        )
    ";

    $keyword = '%' . $cari . '%';

    for ($i = 0; $i < 9; $i++) {
        $params[] = $keyword;
    }
}

$sql .= " ORDER BY u.id_unit DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$unit = $stmt->fetchAll();

/* STATISTIK */
$statistik = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status_unit = 'tersedia') AS tersedia,
        SUM(status_unit = 'dipinjam') AS dipinjam,
        SUM(status_unit = 'rusak') AS rusak,
        SUM(status_unit = 'hilang') AS hilang,
        SUM(status_unit = 'perlu_verifikasi') AS verifikasi
    FROM unit_alat
")->fetch();

adminHeader('Inventaris Unit');

$labelData = [];

foreach ($unit as $u) {
    $labelData[] = [
        'kode' => $u['kode_aset'],
        'nama' => $u['nama_alat'],
        'kategori' => $u['nama_kategori'] ?? '-',
        'lokasi' => $u['lokasi'] ?? '-',
        'kelompok' => $u['kelompok_meja'] ?? '-'
    ];
}

$unitKategoriCetak = $pdo->query("
    SELECT
        u.kode_aset,
        u.lokasi,
        u.kelompok_meja,
        a.nama_alat,
        a.id_kategori,
        k.nama_kategori
    FROM unit_alat u
    INNER JOIN alat a ON a.id_alat = u.id_alat
    LEFT JOIN kategori k ON k.id_kategori = a.id_kategori
    ORDER BY u.id_unit DESC
")->fetchAll(PDO::FETCH_ASSOC);

$labelDataKategori = [];
foreach ($unitKategoriCetak as $u) {
    $labelDataKategori[] = [
        'kode' => $u['kode_aset'],
        'nama' => $u['nama_alat'],
        'kategori' => $u['nama_kategori'] ?? '-',
        'kategoriId' => (int)$u['id_kategori'],
        'lokasi' => $u['lokasi'] ?? '-',
        'kelompok' => $u['kelompok_meja'] ?? '-'
    ];
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<style>
.card-custom {
    background: #fff;
    border-radius: 17px;
    padding: 22px;
    box-shadow: 0 4px 20px rgba(0,0,0,.045);
}

.btn-purple {
    background: #6c5ce7;
    color: #fff;
    border: 0;
}

.btn-purple:hover {
    background: #5746d4;
    color: #fff;
}

.stat-card {
    background: #fff;
    padding: 18px;
    border-radius: 15px;
    border: 1px solid #eee;
    height: 100%;
}

.stat-number {
    font-size: 25px;
    font-weight: 750;
}

.table td {
    vertical-align: middle;
}

.modal-content {
    border: 0;
    border-radius: 17px;
}

.kode-aset {
    font-weight: 750;
    color: #5546c8;
    white-space: nowrap;
}

.badge-status {
    padding: 7px 10px;
    border-radius: 20px;
    font-size: 11px;
}

@media(max-width:768px) {
    .card-custom {
        padding: 14px;
    }
}
</style>

<?php if ($pesan): ?>
<div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
    <?= e($pesan) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- JUDUL -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <div class="text-secondary">
            Kelola identitas setiap barang menggunakan kode aset unik.
        </div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-primary" href="barang.php?tambah=1">
            <i class="bi bi-plus-lg me-1"></i> Tambah Barang
        </a>
        <a class="btn btn-light border" href="barang.php">Kelola Data Barang</a>
        <button class="btn btn-purple" type="button" id="btnTambah">
            <i class="bi bi-plus-lg me-1"></i> Tambah Unit
        </button>
    </div>
</div>

<!-- CRUD JENIS BARANG -->
<div class="card-custom mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Data Jenis Barang</h5>
            <div class="text-secondary small">Tambah, edit, dan hapus jenis barang dari halaman Data Alat.</div>
        </div>
        <a class="btn btn-outline-primary btn-sm" href="barang.php">
            <i class="bi bi-list-ul me-1"></i> Kelola Lengkap
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Barcode</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($masterAlat as $m): ?>
                <?php
                $bolehHapusMaster = (int)$m['stok'] === 0
                    && (int)$m['jumlah_unit'] === 0
                    && (int)$m['jumlah_peminjaman'] === 0;
                ?>
                <tr>
                    <td><?= e($m['kode_alat']) ?></td>
                    <td class="fw-semibold"><?= e($m['nama_alat']) ?></td>
                    <td><?= e($m['nama_kategori'] ?? '-') ?></td>
                    <td><?= e($m['barcode'] ?? '-') ?></td>
                    <td><?= (int)$m['stok'] ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-light border text-primary"
                           href="barang.php?edit=<?= (int)$m['id_alat'] ?>">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <form method="POST" action="barang.php" class="d-inline"
                              onsubmit="return confirm('Hapus jenis barang ini?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_alat" value="<?= (int)$m['id_alat'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    title="<?= $bolehHapusMaster ? 'Hapus jenis barang' : 'Masih memiliki stok, unit, atau riwayat; klik untuk melihat alasannya.' ?>">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$masterAlat): ?>
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data barang.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- STATISTIK -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="text-secondary small">Total Unit</div>
            <div class="stat-number"><?= (int)$statistik['total'] ?></div>
        </div>
    </div>

    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="text-secondary small">Tersedia</div>
            <div class="stat-number text-success"><?= (int)$statistik['tersedia'] ?></div>
        </div>
    </div>

    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="text-secondary small">Dipinjam</div>
            <div class="stat-number text-primary"><?= (int)$statistik['dipinjam'] ?></div>
        </div>
    </div>

    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="text-secondary small">Rusak</div>
            <div class="stat-number text-danger"><?= (int)$statistik['rusak'] ?></div>
        </div>
    </div>

    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="text-secondary small">Hilang</div>
            <div class="stat-number"><?= (int)$statistik['hilang'] ?></div>
        </div>
    </div>

    <div class="col-6 col-lg-2">
        <div class="stat-card">
            <div class="text-secondary small">Verifikasi</div>
            <div class="stat-number text-warning"><?= (int)$statistik['verifikasi'] ?></div>
        </div>
    </div>
</div>

<div class="card-custom">

    <!-- TOOLBAR -->
    <div class="d-flex justify-content-between flex-wrap gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Daftar Inventaris</h5>
            <div class="text-secondary small">
                Satu baris mewakili satu barang fisik.
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-primary" id="btnScan">
                <i class="bi bi-upc-scan me-1"></i> Scan Blueprint
            </button>

            <button type="button" class="btn btn-outline-success" id="btnCetakSemua">
                <i class="bi bi-printer me-1"></i> Cetak Semua
            </button>
        </div>
    </div>

    <!-- FILTER -->
    <form method="GET" class="row g-2 mb-3">

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Kategori</label>
            <select name="kategori_id" class="form-select">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k['id_kategori'] ?>"
                        <?= $filterKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                        <?= e($k['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Status Unit</label>
            <select name="status" class="form-select">
                <option value="">Semua Status</option>
                <?php foreach ([
                    'tersedia' => 'Tersedia',
                    'dipinjam' => 'Dipinjam',
                    'rusak' => 'Rusak',
                    'hilang' => 'Hilang',
                    'perlu_verifikasi' => 'Perlu Verifikasi'
                ] as $value => $text): ?>
                    <option value="<?= e($value) ?>" <?= $filterStatus === $value ? 'selected' : '' ?>>
                        <?= e($text) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Pencarian</label>
            <input type="text"
                   name="cari"
                   class="form-control"
                   value="<?= e($cari) ?>"
                   placeholder="Scan atau cari kode aset, barcode, nama, serial...">
        </div>

        <div class="col-md-2 d-flex align-items-end gap-2">
            <button class="btn btn-purple w-100" type="submit">Filter</button>
            <a href="alat.php" class="btn btn-light border">Reset</a>
        </div>
    </form>

    <!-- CETAK KATEGORI -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="pilihSemua">
            <label class="form-check-label" for="pilihSemua">
                Pilih semua unit yang tampil
            </label>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-success btn-sm" id="btnCetakKategori">
                <i class="bi bi-printer me-1"></i> Cetak Kategori
            </button>

            <button type="button" class="btn btn-success btn-sm" id="btnCetakPilihan">
                <i class="bi bi-printer me-1"></i> Cetak Pilihan
            </button>
        </div>
    </div>

    <!-- TABEL -->
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th><input type="checkbox" class="form-check-input" disabled></th>
                    <th>No</th>
                    <th>Kode Aset</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Lokasi / Kelompok</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!$unit): ?>
                <tr>
                    <td colspan="9" class="text-center text-secondary py-5">
                        Data unit tidak ditemukan.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($unit as $i => $u): ?>
                <?php
                $statusWarna = [
                    'tersedia' => 'success',
                    'dipinjam' => 'primary',
                    'rusak' => 'danger',
                    'hilang' => 'dark',
                    'perlu_verifikasi' => 'warning'
                ];

                $warna = $statusWarna[$u['status_unit']] ?? 'secondary';
                ?>

                <tr>
                    <td>
                        <input type="checkbox"
                               class="form-check-input pilih-unit"
                               value="<?= (int)$u['id_unit'] ?>"
                               data-kode="<?= e($u['kode_aset']) ?>"
                               data-nama="<?= e($u['nama_alat']) ?>"
                               data-kategori="<?= e($u['nama_kategori'] ?? '-') ?>"
                               data-lokasi="<?= e($u['lokasi'] ?? '-') ?>"
                               data-kelompok="<?= e($u['kelompok_meja'] ?? '-') ?>">
                    </td>

                    <td><?= $i + 1 ?></td>

                    <td>
                        <span class="kode-aset"><?= e($u['kode_aset']) ?></span>
                    </td>

                    <td>
                        <div class="fw-semibold"><?= e($u['nama_alat']) ?></div>
                        <small class="text-secondary">
                            Serial: <?= e($u['serial_number'] ?: '-') ?>
                        </small>
                    </td>

                    <td><?= e($u['nama_kategori'] ?? '-') ?></td>

                    <td>
                        <div><?= e($u['lokasi'] ?: '-') ?></div>
                        <small class="text-secondary">
                            <?= e($u['kelompok_meja'] ?: '-') ?>
                        </small>
                    </td>

                    <td><?= e(ucwords($u['kondisi'])) ?></td>

                    <td>
                        <span class="badge bg-<?= $warna ?>-subtle text-<?= $warna ?> badge-status">
                            <?= e(ucwords(str_replace('_', ' ', $u['status_unit']))) ?>
                        </span>
                    </td>

                    <td>
                        <button type="button"
                                class="btn btn-sm btn-light border text-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#editUnit<?= (int)$u['id_unit'] ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-secondary small">
        Menampilkan <?= count($unit) ?> unit sesuai filter.
    </div>
</div>

<!-- MODAL TAMBAH UNIT -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <form method="POST">
                <input type="hidden" name="aksi" value="tambah_unit">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Unit Inventaris</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-info small">
                        Kode aset akan dibuat otomatis sesuai nama barang.
                        Setiap unit mendapatkan kode yang berbeda.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Jenis Barang</label>
                            <select name="id_alat" class="form-select" required>
                                <option value="">-- Pilih Barang --</option>
                                <?php foreach ($masterAlat as $m): ?>
                                    <option value="<?= (int)$m['id_alat'] ?>">
                                        <?= e($m['nama_alat']) ?> - <?= e($m['nama_kategori'] ?? '-') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Jumlah Unit Baru</label>
                            <input type="number" name="jumlah" class="form-control"
                                   min="1" max="500" value="1" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Barcode Pabrik</label>
                            <input type="text" name="barcode_pabrik" class="form-control"
                                   placeholder="Scan barcode pabrik jika ada">
                            <small class="text-secondary">
                                Barcode pabrik bukan kode aset unik.
                            </small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control"
                                   placeholder="Serial number barang">
                            <small class="text-secondary">
                                Isi jika hanya menambahkan satu unit.
                            </small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control"
                                   placeholder="Contoh: Lab RPL">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kelompok Meja</label>
                            <input type="text" name="kelompok_meja" class="form-control"
                                   placeholder="Contoh: RPL1-M07">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tahun Perolehan</label>
                            <input type="number" name="tahun_perolehan" class="form-control"
                                   min="1901" max="2155" placeholder="Contoh: 2026">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kondisi</label>
                            <select name="kondisi" class="form-select">
                                <option value="baik">Baik</option>
                                <option value="rusak ringan">Rusak Ringan</option>
                                <option value="rusak berat">Rusak Berat</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple">
                        <i class="bi bi-save me-1"></i> Simpan Unit
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- MODAL SCAN BLUEPRINT -->
<div class="modal fade" id="modalScan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Scan Barcode Blueprint</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-info">
                    Hubungkan scanner Blueprint ke komputer. Scanner akan mengetikkan kode aset ke kolom berikut.
                    Tidak membutuhkan kamera.
                </div>

                <form method="GET" action="alat.php" id="formScan">
                    <label class="form-label fw-semibold">Scan Kode Aset</label>
                    <input type="text"
                           name="cari"
                           id="inputScan"
                           class="form-control form-control-lg"
                           placeholder="Arahkan scanner ke label..."
                           autocomplete="off"
                           required>

                    <button type="submit" class="btn btn-purple w-100 mt-3">
                        Cari Unit
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

<!-- MODAL EDIT UNIT -->
<?php foreach ($unit as $u): ?>
<div class="modal fade" id="editUnit<?= (int)$u['id_unit'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <form method="POST">
                <input type="hidden" name="aksi" value="edit_unit">
                <input type="hidden" name="id_unit" value="<?= (int)$u['id_unit'] ?>">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        Edit Unit <?= e($u['kode_aset']) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-light border">
                        <strong><?= e($u['nama_alat']) ?></strong><br>
                        Kode aset: <?= e($u['kode_aset']) ?><br>
                        Status saat ini: <?= e($u['status_unit']) ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control"
                                   value="<?= e($u['serial_number'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control"
                                   value="<?= e($u['lokasi'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kelompok Meja</label>
                            <input type="text" name="kelompok_meja" class="form-control"
                                   value="<?= e($u['kelompok_meja'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tahun Perolehan</label>
                            <input type="number" name="tahun_perolehan" class="form-control"
                                   min="1901" max="2155"
                                   value="<?= e($u['tahun_perolehan'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kondisi</label>
                            <select name="kondisi" class="form-select">
                                <option value="baik" <?= $u['kondisi'] === 'baik' ? 'selected' : '' ?>>Baik</option>
                                <option value="rusak ringan" <?= $u['kondisi'] === 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                                <option value="rusak berat" <?= $u['kondisi'] === 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2"><?= e($u['keterangan'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple">Simpan Perubahan</button>
                </div>
            </form>

        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalTambah = document.getElementById('modalTambah');
    const modalScan = document.getElementById('modalScan');
    const inputScan = document.getElementById('inputScan');

    function bukaModal(element) {
        if (!element || typeof bootstrap === 'undefined') {
            alert('Modal tidak dapat dibuka. Periksa Bootstrap pada layout.php.');
            return;
        }

        bootstrap.Modal.getOrCreateInstance(element).show();
    }

    document.getElementById('btnTambah').addEventListener('click', function() {
        bukaModal(modalTambah);
    });

    document.getElementById('btnScan').addEventListener('click', function() {
        bukaModal(modalScan);
    });

    modalScan.addEventListener('shown.bs.modal', function() {
        inputScan.value = '';
        inputScan.focus();
    });

    // Scanner Blueprint bekerja seperti keyboard.
    // Jika scanner mengirim tombol Enter, form langsung mencari kode aset.
    inputScan.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            document.getElementById('formScan').requestSubmit();
        }
    });

    const pilihSemua = document.getElementById('pilihSemua');
    const checkboxUnit = document.querySelectorAll('.pilih-unit');

    pilihSemua.addEventListener('change', function() {
        checkboxUnit.forEach(function(cb) {
            cb.checked = pilihSemua.checked;
        });
    });

    checkboxUnit.forEach(function(cb) {
        cb.addEventListener('change', function() {
            const total = checkboxUnit.length;
            const terpilih = document.querySelectorAll('.pilih-unit:checked').length;
            pilihSemua.checked = total > 0 && total === terpilih;
        });
    });

    function ambilDataTerpilih() {
        return Array.from(document.querySelectorAll('.pilih-unit:checked')).map(function(cb) {
            return {
                kode: cb.dataset.kode,
                nama: cb.dataset.nama,
                kategori: cb.dataset.kategori,
                lokasi: cb.dataset.lokasi,
                kelompok: cb.dataset.kelompok
            };
        });
    }

    const semuaData = <?= json_encode(
        $labelData,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const dataKategoriCetak = <?= json_encode(
        $labelDataKategori,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    document.getElementById('btnCetakSemua').addEventListener('click', function() {
        cetakLabel(semuaData);
    });

    document.getElementById('btnCetakPilihan').addEventListener('click', function() {
        const data = ambilDataTerpilih();

        if (data.length === 0) {
            alert('Pilih minimal satu unit terlebih dahulu.');
            return;
        }

        cetakLabel(data);
    });

    document.getElementById('btnCetakKategori').addEventListener('click', function() {
        const kategoriId = Number(document.querySelector('select[name="kategori_id"]').value);

        if (kategoriId <= 0) {
            alert('Pilih kategori terlebih dahulu pada filter kategori.');
            return;
        }

        const data = dataKategoriCetak.filter(function(item) {
            return item.kategoriId === kategoriId;
        });

        if (data.length === 0) {
            alert('Tidak ada unit pada kategori ini.');
            return;
        }

        cetakLabel(data);
    });
});

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, function(char) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];
    });
}

function cetakLabel(data) {
    if (!data || data.length === 0) {
        alert('Tidak ada unit untuk dicetak.');
        return;
    }

    const popup = window.open('', '_blank', 'width=1000,height=800');

    if (!popup) {
        alert('Popup diblokir. Izinkan popup untuk localhost terlebih dahulu.');
        return;
    }

    const labelHTML = data.map(function(item, index) {
        return `
            <div class="label">
                <div class="sekolah">SMK PGRI 2 PONOROGO</div>
                <div class="nama">${escapeHTML(item.nama)}</div>
                <div class="kode">${escapeHTML(item.kode)}</div>
                <svg class="barcode" id="barcode${index}" aria-label="Barcode CODE128 kode aset"></svg>
                <div class="detail">${escapeHTML(item.lokasi || '-')}</div>
                <div class="detail">${escapeHTML(item.kelompok || '-')}</div>
            </div>
        `;
    }).join('');

    const jsonData = JSON.stringify(data)
        .replace(/</g, '\\u003c')
        .replace(/>/g, '\\u003e')
        .replace(/&/g, '\\u0026');

    popup.document.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Cetak Label Inventaris</title>
            <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"><\/script>
            <style>
                * { box-sizing: border-box; }

                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 8mm;
                }

                .toolbar {
                    text-align: center;
                    margin-bottom: 15px;
                }

                .toolbar button {
                    padding: 10px 22px;
                    border: 0;
                    border-radius: 7px;
                    background: #6c5ce7;
                    color: white;
                    cursor: pointer;
                }

                .container-label {
                    display: grid;
                    grid-template-columns: repeat(3, 50mm);
                    gap: 4mm;
                }

                .label {
                    width: 50mm;
                    height: 25mm;
                    border: 1px dashed #aaa;
                    padding: 1mm;
                    text-align: center;
                    overflow: hidden;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    align-items: center;
                    break-inside: avoid;
                }

                .sekolah {
                    font-size: 6px;
                    font-weight: bold;
                    margin-bottom: 1px;
                }

                .nama {
                    font-size: 8px;
                    font-weight: bold;
                    max-width: 100%;
                    overflow: hidden;
                    white-space: nowrap;
                }

                .kode {
                    font-size: 9px;
                    font-weight: bold;
                }

                .barcode {
                    width: 46mm;
                    height: 10mm;
                    flex: 0 0 10mm;
                }

                .detail {
                    font-size: 4px;
                }

                @media print {
                    body { padding: 0; }
                    .toolbar { display: none; }
                    .label { border: 1px dashed #ddd; }
                }

                @page {
                    margin: 5mm;
                }
            </style>
        </head>
        <body>
            <div class="toolbar">
                <button id="btnCetakLabel" onclick="window.print()" disabled>Cetak Label</button>
                <div id="statusLabel" role="status">Menyiapkan barcode CODE128...</div>
            </div>

            <div class="container-label">
                ${labelHTML}
            </div>

            <script>
                const data = ${jsonData};

                window.onload = function() {
                    const status = document.getElementById('statusLabel');
                    const tombolCetak = document.getElementById('btnCetakLabel');

                    if (typeof JsBarcode !== 'function') {
                        status.textContent = 'Gagal memuat generator barcode. Periksa koneksi internet lalu cetak ulang.';
                        status.style.color = '#b42318';
                        return;
                    }

                    data.forEach(function(item, index) {
                        JsBarcode('#barcode' + index, item.kode, {
                            format: 'CODE128',
                            width: 1.5,
                            height: 38,
                            displayValue: false,
                            margin: 0,
                            marginLeft: 12,
                            marginRight: 12
                        });
                    });

                    status.textContent = 'Barcode garis CODE128 siap dicetak.';
                    tombolCetak.disabled = false;
                };
            <\/script>
        </body>
        </html>
    `);

    popup.document.close();
}
</script>

<?php adminFooter(); ?>
