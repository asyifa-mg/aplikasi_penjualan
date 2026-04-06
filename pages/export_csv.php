<?php
include '../config/koneksi.php';

$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : '';

// Set header untuk CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=laporan_penjualan.csv');

// Buka output stream
$output = fopen('php://output', 'w');

// Header kolom
fputcsv($output, ['Bulan', 'Nama Barang', 'Total Terjual', 'Stok Tersisa', 'Total Pendapatan', 'Kasir']);

// Query laporan
$sql = "SELECT DATE_FORMAT(p.tanggal, '%M %Y') AS bulan,
               b.nama_barang,
               SUM(pd.jumlah) AS total_terjual,
               b.stok AS stok_tersisa,
               SUM(pd.jumlah * pd.harga) AS total_pendapatan,
               p.kasir
        FROM penjualan p
        JOIN penjualan_detail pd ON p.id_penjualan = pd.id_penjualan
        JOIN barang b ON pd.id_barang = b.id_barang";

// Filter bulan + tahun
if ($bulan_filter != '') {
    $sql .= " WHERE DATE_FORMAT(p.tanggal, '%M %Y') = ?";
}

$sql .= " GROUP BY YEAR(p.tanggal), MONTH(p.tanggal), b.id_barang, p.kasir
          ORDER BY p.tanggal DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($bulan_filter != '') {
    mysqli_stmt_bind_param($stmt, "s", $bulan_filter);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Debug jika query error
if (!$result) {
    die("Query error!");
}

// Tulis data ke CSV
while($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, [
        $row['bulan'],
        $row['nama_barang'],
        $row['total_terjual'],
        $row['stok_tersisa'],
        $row['total_pendapatan'],
        $row['kasir']
    ]);
}

fclose($output);
exit;
?>