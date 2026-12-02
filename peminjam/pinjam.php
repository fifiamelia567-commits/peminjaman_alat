
<?php
require_once __DIR__ . '/layout.php';

$pesan = '';
$jenisPesan = 'danger';

$idAlat = (int)($_GET['id_alat'] ?? $_POST['id_alat'] ?? 0);

$stmt = $pdo->query("
    SELECT id_alat, kode_alat, nama_alat, stok, kondisi
    FROM alat
    WHERE stok > 0 AND kondisi = 'baik'
    ORDER BY nama_alat
");
$daftarAlat = $stmt->fetchAll(PDO::FETCH_ASSOC);

$barcodeRows = $pdo->query("
    SELECT
        a.id_alat,
        a.nama_alat,
        a.kode_alat,
        a.barcode,
        u.kode_aset,
        u.barcode_pabrik,
        u.serial_number
    FROM alat a
    LEFT JOIN unit_alat u ON u.id_alat = a.id_alat
    WHERE a.stok > 0
      AND a.kondisi = 'baik'
")->fetchAll(PDO::FETCH_ASSOC);

$barcodeLookup = [];
foreach ($barcodeRows as $row) {
    $codes = [];
    foreach (['kode_alat', 'barcode', 'kode_aset', 'barcode_pabrik', 'serial_number'] as $field) {
        $code = trim((string)($row[$field] ?? ''));
        if ($code !== '') {
            $codes[] = $code;
        }
    }

    $barcodeLookup[] = [
        'id' => (int)$row['id_alat'],
        'nama' => $row['nama_alat'],
        'codes' => array_values(array_unique($codes))
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idAlat = (int)($_POST['id_alat'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $tglPinjam = $_POST['tgl_pinjam'] ?? '';
    $tglKembali = $_POST['tgl_kembali'] ?? '';

    try {
        if ($jumlah <= 0) {
            throw new Exception('Jumlah peminjaman harus lebih dari 0.');
        }

        if ($jumlah > 3) {
            throw new Exception('Maksimal 3 unit barang dalam satu pengajuan.');
        }

        if (!$tglPinjam || !$tglKembali) {
            throw new Exception('Tanggal peminjaman wajib diisi.');
        }

        if ($tglKembali < $tglPinjam) {
            throw new Exception('Tanggal kembali tidak boleh sebelum tanggal pinjam.');
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM peminjaman
            WHERE id_user = ?
            AND status IN ('menunggu','disetujui')
        ");
        $stmt->execute([$idUser]);

        if ((int)$stmt->fetchColumn() >= 3) {
            throw new Exception('Maksimal 3 peminjaman aktif.');
        }

        $stmt = $pdo->prepare("
            SELECT stok
            FROM alat
            WHERE id_alat = ? AND kondisi = 'baik'
        ");
        $stmt->execute([$idAlat]);
        $stok = $stmt->fetchColumn();

        if ($stok === false) {
            throw new Exception('Alat tidak ditemukan atau kondisinya tidak tersedia.');
        }

        if ($jumlah > (int)$stok) {
            throw new Exception('Jumlah peminjaman melebihi stok tersedia.');
        }

        $stmt = $pdo->prepare("
            CALL sp_ajukan_peminjaman(?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $idUser,
            $idAlat,
            $jumlah,
            $tglPinjam,
            $tglKembali
        ]);

        $hasil = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        $jenisPesan = 'success';
        $pesan = 'Pengajuan peminjaman berhasil dikirim. Nomor pengajuan: #' .
                 (int)($hasil['id_peminjaman'] ?? 0);

    } catch (Throwable $e) {
        $pesan = $e->getMessage();

        if (isset($stmt)) {
            try {
                $stmt->closeCursor();
            } catch (Throwable $ignored) {
            }
        }
    }
}

peminjamHeader('Pinjam Alat', 'Form pengajuan peminjaman alat');
?>

<div class="content-card">

    <h5 class="card-heading">Form Pengajuan Peminjaman</h5>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= h($jenisPesan) ?>">
            <?= h($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label fw-semibold" for="scanBarcodeAlat">Scan Barcode Barang (opsional)</label>
            <div class="input-group">
                <input type="text" id="scanBarcodeAlat" class="form-control"
                       placeholder="Scan kode aset, barcode pabrik, atau kode alat..."
                       autocomplete="off">
                <button type="button" class="btn btn-outline-primary" id="gunakanBarcode">
                    Pilih Barang
                </button>
            </div>
            <small id="pesanScanBarcode" class="form-text text-secondary">
                Scan menggunakan scanner keyboard lalu tekan Enter.
            </small>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Pilih Alat</label>

            <select name="id_alat" id="pilihAlat" class="form-select" required>
                <option value="">-- Pilih Alat --</option>

                <?php foreach ($daftarAlat as $a): ?>
                    <option value="<?= (int)$a['id_alat'] ?>"
                        <?= $idAlat == $a['id_alat'] ? 'selected' : '' ?>>
                        <?= h($a['nama_alat']) ?>
                        (<?= h($a['kode_alat']) ?>) -
                        Stok: <?= (int)$a['stok'] ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Jumlah Peminjaman</label>
            <input type="number" name="jumlah" class="form-control"
                   min="1" max="3" required placeholder="Masukkan jumlah alat">
            <div class="form-text">Maksimal 3 unit barang dalam satu pengajuan.</div>
        </div>

        <div class="row g-3">

            <div class="col-md-6">
                <label class="form-label fw-semibold">Tanggal Pinjam</label>
                <input type="date" name="tgl_pinjam" class="form-control"
                       min="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Rencana Tanggal Kembali</label>
                <input type="date" name="tgl_kembali" class="form-control"
                       min="<?= date('Y-m-d') ?>" required>
            </div>

        </div>

        <div class="alert alert-info mt-4">
            <i class="bi bi-info-circle"></i>
            Pengajuan akan menunggu persetujuan petugas.
            Maksimal 3 unit per pengajuan dan 3 pengajuan aktif.
        </div>

        <button type="submit" class="btn-primary-custom">
            <i class="bi bi-send"></i> Kirim Pengajuan
        </button>

        <a href="alat.php" class="btn-light-custom">Batal</a>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const barcodeLookup = <?= json_encode(
        $barcodeLookup,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;
    const input = document.getElementById('scanBarcodeAlat');
    const select = document.getElementById('pilihAlat');
    const message = document.getElementById('pesanScanBarcode');

    function pilihBarangDariBarcode() {
        const code = input.value.trim().toLocaleUpperCase();
        if (code === '') {
            message.textContent = 'Scan barcode terlebih dahulu.';
            message.className = 'form-text text-danger';
            return;
        }

        const matches = barcodeLookup.filter(function(item) {
            return item.codes.some(function(itemCode) {
                return itemCode.trim().toLocaleUpperCase() === code;
            });
        });
        const alatIds = Array.from(new Set(matches.map(function(item) {
            return item.id;
        })));

        if (alatIds.length === 0) {
            message.textContent = 'Barcode tidak ditemukan pada alat yang tersedia.';
            message.className = 'form-text text-danger';
            return;
        }

        if (alatIds.length > 1) {
            message.textContent = 'Barcode cocok dengan beberapa jenis alat. Gunakan kode aset unit.';
            message.className = 'form-text text-danger';
            return;
        }

        const alat = matches[0];
        select.value = String(alat.id);
        message.textContent = 'Barang terpilih: ' + alat.nama;
        message.className = 'form-text text-success';
        select.focus();
    }

    input.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            pilihBarangDariBarcode();
        }
    });

    document.getElementById('gunakanBarcode').addEventListener('click', pilihBarangDariBarcode);
});
</script>

<?php peminjamFooter(); ?>
