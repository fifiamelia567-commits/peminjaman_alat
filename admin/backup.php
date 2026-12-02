<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout.php';

if (empty($_SESSION['backup_csrf'])) {
    $_SESSION['backup_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$notice = $_SESSION['backup_notice'] ?? '';
unset($_SESSION['backup_notice']);

function mysqlClientPath($name)
{
    $binary = $name . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    $candidates = [];

    $configuredDirectory = getenv('MYSQL_BIN_DIR');
    if ($configuredDirectory) {
        $candidates[] = $configuredDirectory . DIRECTORY_SEPARATOR . $binary;
    }

    $runtimeDirectory = dirname(PHP_BINARY);
    for ($level = 0; $level < 4; $level++) {
        $candidates[] = $runtimeDirectory . DIRECTORY_SEPARATOR . 'mysql' .
            DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $binary;
        $runtimeDirectory = dirname($runtimeDirectory);
    }

    foreach ($candidates as $candidate) {
        $resolved = realpath($candidate);
        if ($resolved !== false && is_file($resolved)) {
            return $resolved;
        }
    }

    throw new RuntimeException(
        'Program database ' . $binary . ' tidak ditemukan. Pastikan MySQL/MariaDB client terpasang atau atur MYSQL_BIN_DIR.'
    );
}

function createMysqlOptionsFile($host, $username, $password)
{
    $path = tempnam(sys_get_temp_dir(), 'inventarisku-mysql-');
    if ($path === false) {
        throw new RuntimeException('File konfigurasi sementara tidak dapat dibuat.');
    }

    $escape = function ($value) {
        return str_replace(
            ["\\", '"'],
            ["\\\\", '\\"'],
            (string)$value
        );
    };

    $contents = "[client]\n" .
        'host="' . $escape($host) . '"' . "\n" .
        'user="' . $escape($username) . '"' . "\n" .
        'password="' . $escape($password) . '"' . "\n" .
        "default-character-set=utf8mb4\n";

    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        @unlink($path);
        throw new RuntimeException('File konfigurasi database sementara gagal ditulis.');
    }

    @chmod($path, 0600);
    return $path;
}

function createDatabaseDump($client, $optionsFile, $database, $destination)
{
    $stderrPath = tempnam(sys_get_temp_dir(), 'inventarisku-error-');
    if ($stderrPath === false) {
        throw new RuntimeException('File log sementara tidak dapat dibuat.');
    }

    try {
        $process = proc_open(
            [
                $client,
                '--defaults-extra-file=' . $optionsFile,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--events',
                '--hex-blob',
                '--default-character-set=utf8mb4',
                $database
            ],
            [
                0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'],
                1 => ['file', $destination, 'w'],
                2 => ['file', $stderrPath, 'w']
            ],
            $pipes,
            null,
            null,
            ['bypass_shell' => true]
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Proses backup database tidak dapat dijalankan.');
        }

        $exitCode = proc_close($process);
        if ($exitCode !== 0 || !is_file($destination) || filesize($destination) === 0) {
            $details = trim((string)file_get_contents($stderrPath));
            throw new RuntimeException(
                'Backup database gagal.' . ($details !== '' ? ' ' . $details : '')
            );
        }
    } finally {
        @unlink($stderrPath);
    }
}

function importDatabaseDump($client, $optionsFile, $database, $source)
{
    $stdoutPath = tempnam(sys_get_temp_dir(), 'inventarisku-output-');
    $stderrPath = tempnam(sys_get_temp_dir(), 'inventarisku-error-');
    if ($stdoutPath === false || $stderrPath === false) {
        if ($stdoutPath !== false) {
            @unlink($stdoutPath);
        }
        if ($stderrPath !== false) {
            @unlink($stderrPath);
        }
        throw new RuntimeException('File proses restore sementara tidak dapat dibuat.');
    }

    try {
        $process = proc_open(
            [
                $client,
                '--defaults-extra-file=' . $optionsFile,
                '--default-character-set=utf8mb4',
                $database
            ],
            [
                0 => ['file', $source, 'r'],
                1 => ['file', $stdoutPath, 'w'],
                2 => ['file', $stderrPath, 'w']
            ],
            $pipes,
            null,
            null,
            ['bypass_shell' => true]
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Proses restore database tidak dapat dijalankan.');
        }

        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            $details = trim((string)file_get_contents($stderrPath));
            throw new RuntimeException(
                'Restore database gagal.' . ($details !== '' ? ' ' . $details : '')
            );
        }
    } finally {
        @unlink($stdoutPath);
        @unlink($stderrPath);
    }
}

function isInventarisKuBackup($path)
{
    $requiredMarkers = [
        'create table `users`',
        'create table `alat`',
        'create table `peminjaman`'
    ];
    $found = array_fill_keys($requiredMarkers, false);
    $handle = fopen($path, 'rb');

    if ($handle === false) {
        return false;
    }

    $tail = '';
    try {
        while (!feof($handle)) {
            $chunk = fread($handle, 8192);
            if ($chunk === false) {
                return false;
            }

            $content = strtolower($tail . $chunk);
            foreach ($requiredMarkers as $marker) {
                if (!$found[$marker] && strpos($content, $marker) !== false) {
                    $found[$marker] = true;
                }
            }

            if (!in_array(false, $found, true)) {
                return true;
            }

            $tail = substr($content, -64);
        }
    } finally {
        fclose($handle);
    }

    return false;
}

function temporaryBackupPath()
{
    $path = tempnam(sys_get_temp_dir(), 'inventarisku-backup-');
    if ($path === false) {
        throw new RuntimeException('File backup sementara tidak dapat dibuat.');
    }
    return $path;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'download') {
    $optionsFile = null;
    $backupPath = null;

    try {
        $client = mysqlClientPath('mysqldump');
        $optionsFile = createMysqlOptionsFile($host, $user, $pass);
        $backupPath = temporaryBackupPath();
        createDatabaseDump($client, $optionsFile, $db, $backupPath);

        $filename = 'inventarisku-backup-' . date('Y-m-d-His') . '.sql';
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($backupPath));
        header('X-Content-Type-Options: nosniff');
        readfile($backupPath);
        @unlink($backupPath);
        @unlink($optionsFile);
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    } finally {
        if ($backupPath !== null && is_file($backupPath)) {
            @unlink($backupPath);
        }
        if ($optionsFile !== null && is_file($optionsFile)) {
            @unlink($optionsFile);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'restore') {
    $optionsFile = null;
    $automaticBackup = null;

    try {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['backup_csrf'], $csrf)) {
            throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
        }

        if (($_POST['confirmation'] ?? '') !== 'PULIHKAN') {
            throw new RuntimeException('Ketik PULIHKAN sebagai konfirmasi restore.');
        }

        if (!isset($_FILES['backup_file']) ||
            $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK ||
            !is_uploaded_file($_FILES['backup_file']['tmp_name'])) {
            throw new RuntimeException('Pilih file backup SQL yang valid untuk di-restore.');
        }

        if (strtolower(pathinfo($_FILES['backup_file']['name'], PATHINFO_EXTENSION)) !== 'sql' ||
            !isInventarisKuBackup($_FILES['backup_file']['tmp_name'])) {
            throw new RuntimeException(
                'File harus berupa backup SQL InventarisKu yang berisi tabel users, alat, dan peminjaman.'
            );
        }

        $dumpClient = mysqlClientPath('mysqldump');
        $mysqlClient = mysqlClientPath('mysql');
        $optionsFile = createMysqlOptionsFile($host, $user, $pass);
        $automaticBackup = temporaryBackupPath();

        createDatabaseDump($dumpClient, $optionsFile, $db, $automaticBackup);

        try {
            importDatabaseDump(
                $mysqlClient,
                $optionsFile,
                $db,
                $_FILES['backup_file']['tmp_name']
            );
        } catch (Throwable $restoreError) {
            try {
                importDatabaseDump($mysqlClient, $optionsFile, $db, $automaticBackup);
            } catch (Throwable $rollbackError) {
                throw new RuntimeException(
                    $restoreError->getMessage() .
                    ' Pemulihan otomatis juga gagal: ' . $rollbackError->getMessage()
                );
            }

            throw new RuntimeException(
                $restoreError->getMessage() . ' Database telah dikembalikan ke backup otomatis sebelum restore.'
            );
        }

        $_SESSION['backup_notice'] = 'Database berhasil di-restore. Backup otomatis sebelumnya dibuat sebelum proses restore.';
        header('Location: backup.php');
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    } finally {
        if ($automaticBackup !== null && is_file($automaticBackup)) {
            @unlink($automaticBackup);
        }
        if ($optionsFile !== null && is_file($optionsFile)) {
            @unlink($optionsFile);
        }
    }
}

adminHeader('Backup & Restore');
?>

<?php if ($notice !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <section class="card-custom h-100">
            <div class="d-flex align-items-center gap-3 mb-3">
                <i class="bi bi-database-down fs-3 text-primary"></i>
                <div>
                    <h2 class="h5 fw-bold mb-1">Backup Database</h2>
                    <p class="text-secondary small mb-0">Unduh salinan database lengkap dalam format SQL.</p>
                </div>
            </div>
            <p class="small text-secondary">
                Backup mencakup data, struktur tabel, view, trigger, dan prosedur database.
                Simpan file di tempat yang aman.
            </p>
            <a class="btn btn-purple" href="backup.php?action=download">
                <i class="bi bi-download me-1"></i> Unduh Backup
            </a>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card-custom h-100 border border-danger-subtle">
            <div class="d-flex align-items-center gap-3 mb-3">
                <i class="bi bi-database-up fs-3 text-danger"></i>
                <div>
                    <h2 class="h5 fw-bold mb-1">Restore Database</h2>
                    <p class="text-secondary small mb-0">Pulihkan database dari file backup InventarisKu.</p>
                </div>
            </div>
            <div class="alert alert-warning small">
                Restore akan mengganti data database saat ini. Sistem membuat backup otomatis sebelum restore.
            </div>
            <form method="POST" enctype="multipart/form-data"
                  onsubmit="return confirm('Restore akan mengganti isi database saat ini. Lanjutkan?')">
                <input type="hidden" name="action" value="restore">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['backup_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label class="form-label" for="backup_file">File backup (.sql)</label>
                    <input class="form-control" type="file" id="backup_file" name="backup_file"
                           accept=".sql,application/sql" required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="confirmation">
                        Ketik <strong>PULIHKAN</strong> untuk konfirmasi
                    </label>
                    <input class="form-control" type="text" id="confirmation" name="confirmation"
                           autocomplete="off" required>
                </div>

                <button class="btn btn-danger" type="submit">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Restore Database
                </button>
            </form>
        </section>
    </div>
</div>

<?php adminFooter(); ?>
