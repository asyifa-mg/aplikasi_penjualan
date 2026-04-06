<?php
session_start();
require_once '../config/koneksi.php';

// Auto-migrate schema silent update untuk fitur Pembayaran
$checkCol = mysqli_query($koneksi, "SHOW COLUMNS FROM penjualan LIKE 'bayar'");
if (mysqli_num_rows($checkCol) == 0) {
    mysqli_query($koneksi, "ALTER TABLE penjualan ADD COLUMN metode_pembayaran VARCHAR(50) DEFAULT 'Tunai', ADD COLUMN diskon INT(11) DEFAULT 0, ADD COLUMN bayar INT(11) DEFAULT 0, ADD COLUMN kembalian INT(11) DEFAULT 0");
}

// Pastikan request POST dan token benar
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("Invalid CSRF token or request method");
}

$id_pelanggan = (int)$_POST['id_pelanggan'];
$tanggal      = date('Y-m-d H:i:s');
$kasir        = $_SESSION['username'];

// Tangkap input pembayaran baru
$metode_bayar = $_POST['metode_pembayaran'] ?? 'Tunai';
$diskon       = isset($_POST['diskon']) ? (int)$_POST['diskon'] : 0;
$bayar        = isset($_POST['bayar']) ? (int)$_POST['bayar'] : 0;

// Mulai transaksi
mysqli_begin_transaction($koneksi);

try {
    // Insert header transaksi (sementara total_harga & kembalian = 0, status = 'Sukses')
    $stmt_header = mysqli_prepare($koneksi, "INSERT INTO penjualan (id_pelanggan, tanggal, total_harga, kasir, status, metode_pembayaran, diskon, bayar, kembalian) VALUES (?, ?, 0, ?, 'Sukses', ?, ?, ?, 0)");
    mysqli_stmt_bind_param($stmt_header, "isssii", $id_pelanggan, $tanggal, $kasir, $metode_bayar, $diskon, $bayar);
    mysqli_stmt_execute($stmt_header);
    $id_penjualan = mysqli_insert_id($koneksi);

    $total_harga = 0;

    // Persiapkan statement untuk dalam loop agar efisien dan aman
    $stmt_cek_barang = mysqli_prepare($koneksi, "SELECT stok, harga, nama_barang FROM barang WHERE id_barang = ? FOR UPDATE");
    $stmt_insert_detail = mysqli_prepare($koneksi, "INSERT INTO penjualan_detail (id_penjualan, id_barang, jumlah, harga) VALUES (?, ?, ?, ?)");
    $stmt_update_stok = mysqli_prepare($koneksi, "UPDATE barang SET stok = stok - ? WHERE id_barang = ?");
    $stmt_log = mysqli_prepare($koneksi, "INSERT INTO log_stok (tanggal, id_barang, jenis_transaksi, jumlah, stok_awal, stok_akhir, keterangan, kasir) VALUES (?, ?, 'keluar', ?, ?, ?, ?, ?)");

    // Validasi stok semua barang
    foreach($_POST['id_barang'] as $i => $id_barang) {
        $id_barang = (int)$id_barang;
        $jumlah    = (int)$_POST['jumlah'][$i];

        mysqli_stmt_bind_param($stmt_cek_barang, "i", $id_barang);
        mysqli_stmt_execute($stmt_cek_barang);
        $res_barang = mysqli_stmt_get_result($stmt_cek_barang);
        $barang = mysqli_fetch_assoc($res_barang);

        if (!$barang) {
            throw new Exception("Barang tidak ditemukan (ID $id_barang)");
        }
        if ($barang['stok'] < $jumlah) {
            throw new Exception("Stok barang {$barang['nama_barang']} hanya {$barang['stok']}, diminta $jumlah");
        }

        $harga    = $barang['harga'];
        $subtotal = $harga * $jumlah;
        $total_harga += $subtotal;

        // Insert detail
        mysqli_stmt_bind_param($stmt_insert_detail, "iiid", $id_penjualan, $id_barang, $jumlah, $harga);
        mysqli_stmt_execute($stmt_insert_detail);

        // Update stok
        mysqli_stmt_bind_param($stmt_update_stok, "ii", $jumlah, $id_barang);
        mysqli_stmt_execute($stmt_update_stok);
        
        // Catat ke log_stok
        $ket = "Penjualan INV-$id_penjualan";
        $stok_awal = $barang['stok'];
        $stok_akhir = $stok_awal - $jumlah;
        
        // Parameter: s(tanggal), i(id_barang), i(jumlah), i(stok_awal), i(stok_akhir), s(keterangan), s(kasir)
        // string(s), int(i), int(i), int(i), int(i), string(s), string(s)
        mysqli_stmt_bind_param($stmt_log, "siiiiss", $tanggal, $id_barang, $jumlah, $stok_awal, $stok_akhir, $ket, $kasir);
        mysqli_stmt_execute($stmt_log);
    }

    // Hitung kembalian dan total akhir
    $total_final = max(0, $total_harga - $diskon);
    $kembalian = $bayar - $total_final;

    if ($bayar < $total_final) {
        throw new Exception("Uang pembayaran kurang! Belanja: Rp " . number_format($total_final, 0, ',', '.') . " | Bayar: Rp " . number_format($bayar, 0, ',', '.'));
    }

    // Update total harga & kembalian di header
    $stmt_update_header = mysqli_prepare($koneksi, "UPDATE penjualan SET total_harga=?, kembalian=? WHERE id_penjualan=?");
    mysqli_stmt_bind_param($stmt_update_header, "iii", $total_final, $kembalian, $id_penjualan);
    mysqli_stmt_execute($stmt_update_header);

    // Commit transaksi
    mysqli_commit($koneksi);

    $_SESSION['message'] = "
      <div class='alert alert-success alert-dismissible fade show shadow-sm mt-3' role='alert'>
        <h5 class='alert-heading fw-bold'><i class='fas fa-check-circle text-success'></i> Transaksi <b>INV-$id_penjualan</b> Berhasil!</h5>
        <hr>
        <p class='mb-0'>Total Belanja: <b>Rp ".number_format($total_final,0,',','.')."</b><br>Diterima: <b>Rp ".number_format($bayar,0,',','.')."</b><br>Kembalian: <b class='text-primary'>Rp ".number_format($kembalian,0,',','.')."</b></p>
        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
      </div>";

} catch (Exception $e) {
    // Rollback kalau ada error
    mysqli_rollback($koneksi);
    $_SESSION['message'] = "
      <div class='alert alert-danger alert-dismissible fade show shadow-sm mt-3' role='alert'>
        <h5 class='alert-heading fw-bold'><i class='fas fa-exclamation-triangle'></i> Transaksi Gagal</h5>
        <hr>
        <p class='mb-0'>" . h($e->getMessage()) . "</p>
        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
      </div>";
}

// Redirect kembali
header("Location: data_penjualan.php");
exit;
?>