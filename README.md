# InventarisKu – Sistem Peminjaman Alat

Aplikasi berbasis web untuk mengelola inventaris barang, pendataan unit alat, peminjaman, pengembalian, dan pencetakan label barcode.

## Identitas Project

- **Nama Aplikasi:** InventarisKu
- **Jenis Aplikasi:** Sistem Informasi Peminjaman Alat
- **Konsentrasi Keahlian:** Rekayasa Perangkat Lunak (RPL)
- **Bahasa Pemrograman:** PHP
- **Database:** MySQL / MariaDB

## Fitur Aplikasi

### 1. Dashboard
- Menampilkan ringkasan data inventaris.
- Menampilkan informasi peminjaman dan pengembalian.

### 2. Manajemen Data Alat
- Menambah data alat.
- Mengedit data alat.
- Menghapus data alat.
- Mengelola kategori dan kondisi alat.
- Mencari data alat.

### 3. Inventaris Unit
- Mencatat setiap unit barang secara terpisah.
- Menggunakan kode aset unik untuk setiap unit.
- Menyimpan kondisi dan status setiap unit.
- Membedakan kode aset dengan barcode pabrik.

### 4. Barcode Scanner
- Mendukung scanner barcode fisik Blueprint.
- Barcode dapat dibaca melalui kolom input.
- Memudahkan pencarian dan identifikasi barang.

### 5. Cetak Label
- Mencetak semua label inventaris.
- Mencetak label berdasarkan kategori.
- Mencetak label berdasarkan pilihan unit.
- Menampilkan kode aset dan barcode pada label.

### 6. Peminjaman dan Pengembalian
- Mengajukan peminjaman alat.
- Mengelola persetujuan peminjaman.
- Mencatat pengembalian alat.
- Memantau status peminjaman.

### 7. Hak Akses Pengguna
- Admin
- Petugas
- Peminjam

## Teknologi yang Digunakan

- PHP Native
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- Bootstrap 5
- Bootstrap Icons
- JsBarcode

## Persyaratan Sistem

- Windows
- XAMPP
- PHP 8.0 atau lebih baru
- MySQL / MariaDB
- Browser Google Chrome atau browser lainnya

## Cara Instalasi

1. Install dan jalankan XAMPP.
2. Aktifkan Apache dan MySQL.
3. Salin folder project ke:

   `C:\xampp\htdocs\`

4. Buka phpMyAdmin melalui:

   `http://localhost/phpmyadmin`

5. Buat database dengan nama:

   `db_peminjaman_alat`

6. Import file database `db_peminjaman_alat.sql`.
7. Sesuaikan konfigurasi database pada file `config/database.php`.

Contoh konfigurasi:

```php
<?php
$host = 'localhost';
$db   = 'db_peminjaman_alat';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
]);
```

8. Buka aplikasi melalui browser:

   `http://localhost/nama_folder_project/`

## Sistem Barcode

Aplikasi mendukung penggunaan scanner barcode fisik yang terhubung ke komputer. Scanner bekerja dengan mengirimkan hasil pemindaian sebagai input keyboard.

Setiap unit barang menggunakan kode aset unik agar dapat dibedakan dari unit lainnya, meskipun memiliki jenis barang yang sama.

Contoh kode aset:

- LPT-0001
- LPT-0002
- MSE-0001
- RTR-0001
- MON-0001

## Struktur Database

Database utama bernama `db_peminjaman_alat`, dengan tabel antara lain:

- `users`
- `kategori`
- `alat`
- `unit_alat`
- `counter_kode_aset`
- `peminjaman`
- `detail_peminjaman_unit`
- `pengembalian`
- `log_aktivitas`

## Tujuan Aplikasi

InventarisKu dibuat untuk membantu sekolah dalam mengelola barang dan peralatan praktik secara terstruktur, mempermudah proses peminjaman dan pengembalian, serta meningkatkan ketertiban pendataan inventaris menggunakan barcode.

---

**InventarisKu – Sistem Peminjaman Alat**

Dibuat sebagai project pembelajaran Rekayasa Perangkat Lunak (RPL).