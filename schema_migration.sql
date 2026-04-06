USE aplikasi_penjualan;

-- Modify admin
ALTER TABLE admin ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER email;
UPDATE admin SET role = 'admin';

-- Modify barang
ALTER TABLE barang DROP COLUMN kategori;
ALTER TABLE barang ADD COLUMN id_kategori INT(11) DEFAULT NULL AFTER nama_barang;

-- Fix penjualan & penjualan_detail
ALTER TABLE penjualan ADD COLUMN kasir VARCHAR(50) DEFAULT NULL;
RENAME TABLE detail_penjualan TO penjualan_detail;
ALTER TABLE penjualan_detail DROP COLUMN subtotal;

-- Create kategori
CREATE TABLE kategori (
  id_kategori INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(100) NOT NULL
);

-- Create supplier
CREATE TABLE supplier (
  id_supplier INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_supplier VARCHAR(100) NOT NULL,
  alamat TEXT,
  no_hp VARCHAR(20)
);

-- Create stok_masuk
CREATE TABLE stok_masuk (
  id_stok_masuk INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tanggal DATETIME NOT NULL,
  id_supplier INT(11) DEFAULT NULL,
  id_barang INT(11) NOT NULL,
  jumlah INT(11) NOT NULL,
  keterangan TEXT,
  kasir VARCHAR(50) NOT NULL
);

-- Create log_stok
CREATE TABLE log_stok (
  id_log INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tanggal DATETIME NOT NULL,
  id_barang INT(11) NOT NULL,
  jenis_transaksi ENUM('masuk', 'keluar') NOT NULL,
  jumlah INT(11) NOT NULL,
  stok_awal INT(11) NOT NULL,
  stok_akhir INT(11) NOT NULL,
  keterangan TEXT,
  kasir VARCHAR(50) NOT NULL
);
