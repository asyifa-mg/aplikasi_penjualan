<?php
require_once '../config/koneksi.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$id_penjualan = $_GET['id'] ?? 0;

// Ambil data penjualan
$stmt_penjualan = mysqli_prepare($koneksi, "SELECT p.*, pl.nama, pl.alamat, pl.no_hp 
                                       FROM penjualan p 
                                       JOIN pelanggan pl ON p.id_pelanggan=pl.id_pelanggan 
                                       WHERE p.id_penjualan = ?");
mysqli_stmt_bind_param($stmt_penjualan, "i", $id_penjualan);
mysqli_stmt_execute($stmt_penjualan);
$penjualan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_penjualan));

if(!$penjualan){
    die("Data penjualan tidak ditemukan.");
}

// Ambil detail barang
$stmt_detail = mysqli_prepare($koneksi, "SELECT d.*, b.nama_barang, b.harga 
                                    FROM penjualan_detail d 
                                    JOIN barang b ON d.id_barang=b.id_barang 
                                    WHERE d.id_penjualan = ?");
mysqli_stmt_bind_param($stmt_detail, "i", $id_penjualan);
mysqli_stmt_execute($stmt_detail);
$q_detail = mysqli_stmt_get_result($stmt_detail);

// Ambil logo sebagai base64
$logoPath = __DIR__ . "/../assets/img/logo.png"; 
$logoData = base64_encode(file_get_contents($logoPath));
$logoSrc = 'data:image/png;base64,' . $logoData;

// Buat HTML invoice
$html = "
<div style='text-align:center;'>
  <img src='$logoSrc' width='100' style='margin-bottom:15px;'><br>
  <h2 style='margin:0;'>TOKO ELEKTRONIK PALDRI</h2>
  <p style='margin:0;'>Jl. Raya Sindang Jaya No.123, Banten<br>
  Telp: (021)1234567 | Email: info@tokopaldr.com</p>
</div>
<hr>
<h3 style='text-align:center;'>INVOICE PENJUALAN</h3>
<p><b>Pelanggan:</b> " . h($penjualan['nama']) . "<br>
<b>Alamat:</b> " . h($penjualan['alamat']) . "<br>
<b>No HP:</b> " . h($penjualan['no_hp']) . "<br>
<b>Tanggal:</b> ".date('d-m-Y', strtotime($penjualan['tanggal']))."<br>
<b>ID Penjualan:</b> " . h($penjualan['id_penjualan']) . "</p>

<table border='1' cellspacing='0' cellpadding='5' width='100%'>
<tr>
  <th>No</th>
  <th>Barang</th>
  <th>Jumlah</th>
  <th>Harga Satuan</th>
  <th>Total</th>
</tr>";

$no=1; $grand_total=0;
while($d = mysqli_fetch_assoc($q_detail)){
    $total = $d['jumlah'] * $d['harga'];
    $grand_total += $total;
    $html .= "
    <tr>
      <td>{$no}</td>
      <td>" . h($d['nama_barang']) . "</td>
      <td>" . h($d['jumlah']) . "</td>
      <td>Rp ".number_format($d['harga'],0,',','.')."</td>
      <td>Rp ".number_format($total,0,',','.')."</td>
    </tr>";
    $no++;
}

$html .= "
<tr>
  <td colspan='4' align='right'><b>Total Bayar</b></td>
  <td><b>Rp ".number_format($grand_total,0,',','.')."</b></td>
</tr>
</table>
<br><br>
<table width='100%'>
<tr>
  <td style='text-align:center;'>
    Kasir<br><br><br>____________________<br>
    <img src='$logoSrc' width='60' style='margin-top:10px;'>
  </td>
  <td style='text-align:center;'>
    Pelanggan<br><br><br>____________________<br>(" . h($penjualan['nama']) . ")
  </td>
</tr>
</table>
";

// Konfigurasi Dompdf
$options = new Options();
$options->set('enable_remote', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("invoice_{$id_penjualan}.pdf", array("Attachment" => false));
?>