
<?php
session_start();

$dashboard = [
    'admin' => 'admin/dashboard.php',
    'petugas' => 'petugas/dashboard.php',
    'peminjam' => 'peminjam/dashboard.php'
];

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';

if (!isset($dashboard[$role])) {
    session_unset();
    session_destroy();

    header('Location: login.php');
    exit;
}

header('Location: ' . $dashboard[$role]);
exit;
