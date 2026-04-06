<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';
require(__DIR__ . '/../fpdf186/fpdf.php'); // path fix ke fpdf.php

$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : '';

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

// Buat PDF
$pdf = new FPDF();
$pdf->AddPage();

// Sisipkan logo di kiri atas
$pdf->Image('../assets/img/logo.png',10,8,20); // (path, x, y, width)

$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,'Laporan Penjualan Bulanan',0,1,'C');

$pdf->SetFont('Arial','',10);
$pdf->Cell(0,10,'Periode: ' . ($bulan_filter != '' ? $bulan_filter : 'Semua Bulan'),0,1,'C');

// Header tabel
$pdf->SetFont('Arial','B',10);
$pdf->Cell(35,10,'Bulan',1);
$pdf->Cell(40,10,'Nama Barang',1);
$pdf->Cell(25,10,'Terjual',1);
$pdf->Cell(25,10,'Stok',1);
$pdf->Cell(40,10,'Pendapatan',1);
$pdf->Cell(25,10,'Kasir',1);
$pdf->Ln();

// Isi tabel
$pdf->SetFont('Arial','',10);
while($row = mysqli_fetch_assoc($result)) {
    $pdf->Cell(35,10,$row['bulan'],1);
    $pdf->Cell(40,10,$row['nama_barang'],1);
    $pdf->Cell(25,10,$row['total_terjual'],1,0,'C');
    $pdf->Cell(25,10,$row['stok_tersisa'],1,0,'C');
    $pdf->Cell(40,10,'Rp '.number_format($row['total_pendapatan'],0,',','.'),1);
    $pdf->Cell(25,10,$row['kasir'],1);
    $pdf->Ln();
}

$pdf->Output('D','laporan_penjualan.pdf');
?>