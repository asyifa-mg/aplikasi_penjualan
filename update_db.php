<?php
require 'config/koneksi.php';

$queries = [
    "ALTER TABLE admin ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER email",
    "UPDATE admin SET role = 'admin'",
    "ALTER TABLE barang DROP COLUMN kategori",
    "ALTER TABLE barang ADD COLUMN id_kategori INT(11) DEFAULT NULL AFTER nama_barang",
    "ALTER TABLE penjualan ADD COLUMN kasir VARCHAR(50) DEFAULT NULL",
    "RENAME TABLE detail_penjualan TO penjualan_detail",
    "ALTER TABLE penjualan_detail DROP COLUMN subtotal",
    
    "CREATE TABLE IF NOT EXISTS kategori (
      id_kategori INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      nama_kategori VARCHAR(100) NOT NULL
    )",

    "CREATE TABLE IF NOT EXISTS supplier (
      id_supplier INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      nama_supplier VARCHAR(100) NOT NULL,
      alamat TEXT,
      no_hp VARCHAR(20)
    )",

    "CREATE TABLE IF NOT EXISTS stok_masuk (
      id_stok_masuk INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      tanggal DATETIME NOT NULL,
      id_supplier INT(11) DEFAULT NULL,
      id_barang INT(11) NOT NULL,
      jumlah INT(11) NOT NULL,
      keterangan TEXT,
      kasir VARCHAR(50) NOT NULL
    )",

    "CREATE TABLE IF NOT EXISTS log_stok (
      id_log INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      tanggal DATETIME NOT NULL,
      id_barang INT(11) NOT NULL,
      jenis_transaksi ENUM('masuk', 'keluar') NOT NULL,
      jumlah INT(11) NOT NULL,
      stok_awal INT(11) NOT NULL,
      stok_akhir INT(11) NOT NULL,
      keterangan TEXT,
      kasir VARCHAR(50) NOT NULL
    )"
];

echo "<h2>Proses Update Database:</h2><ul>";
foreach ($queries as $query) {
    if (mysqli_query($koneksi, $query)) {
        echo "<li><span style='color:green;'>SUCCESS:</span> $query</li>";
    } else {
        // Abaikan error duplicate column/table since it means it's already updated
        if(strpos(mysqli_error($koneksi), 'Duplicate column name') !== false || 
           strpos(mysqli_error($koneksi), 'already exists') !== false ||
           strpos(mysqli_error($koneksi), 'Unknown column') !== false || 
           strpos(mysqli_error($koneksi), 'Can\'t DROP') !== false) {
             echo "<li><span style='color:gray;'>SKIPPED (Already Applied):</span> $query</li>";
        } else {
             echo "<li><span style='color:red;'>ERROR:</span> " . mysqli_error($koneksi) . " <br><small>[$query]</small></li>";
        }
    }
}
echo "</ul><h3>Update Selesai! Anda bisa <a href='login.php'>Login ke Aplikasi</a>. File ini (update_db.php) bisa dihapus.</h3>";
?>
