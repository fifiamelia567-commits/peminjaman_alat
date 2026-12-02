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
- CRUD jenis barang dan pengelolaan unit inventaris secara terpisah.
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
- Menampilkan barcode garis CODE128 untuk dibaca Google Lens dan scanner fisik.

### 6. Peminjaman dan Pengembalian
- Mengajukan peminjaman alat.
- Maksimal 3 unit barang per pengajuan dan 3 pengajuan aktif per peminjam.
- Mengelola persetujuan peminjaman.
- Mencatat pengembalian alat.
- Memantau status peminjaman.
- Mencetak struk peminjaman setelah disetujui dan struk pengembalian setelah diproses.

### 7. Hak Akses Pengguna
- Admin
- Petugas
- Peminjam
- CRUD akun; akun yang masih memiliki riwayat transaksi dinonaktifkan agar riwayat tetap terjaga.

### 8. Backup dan Restore
- Admin dapat mengunduh backup database lengkap dalam format SQL.
- Admin dapat memulihkan database dari file backup InventarisKu.
- Sistem membuat backup otomatis sementara sebelum restore dan mencoba memulihkannya jika restore gagal.
- Buka menu **Backup & Restore** pada panel admin untuk mengunduh atau memulihkan backup.
- Restore mengganti isi database saat ini; konfirmasi dengan mengetik `PULIHKAN`.
- XAMPP harus menyediakan `mysqldump` dan `mysql` pada folder `mysql/bin` (atau atur environment variable `MYSQL_BIN_DIR`).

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
Label cetak menggunakan barcode garis CODE128 berisi kode aset. Ukuran barcode dan ruang kosong di sisi barcode dioptimalkan agar lebih mudah dipindai dengan Google Lens maupun scanner fisik.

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