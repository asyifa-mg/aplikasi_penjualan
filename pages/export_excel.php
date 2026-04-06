<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$filename = 'Laporan_Penjualan' . ($bulan_filter ? '_' . str_replace(' ', '_', $bulan_filter) : '_Semua') . '.xls';

// Set header agar browser mendownload sebagai file Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Query laporan (hanya transaksi Sukses)
$sql = "SELECT DATE_FORMAT(p.tanggal, '%M %Y') AS bulan,
               b.nama_barang,
               SUM(pd.jumlah) AS total_terjual,
               b.stok AS stok_tersisa,
               SUM(pd.jumlah * pd.harga) AS total_pendapatan,
               p.kasir
        FROM penjualan p
        JOIN penjualan_detail pd ON p.id_penjualan = pd.id_penjualan
        JOIN barang b ON pd.id_barang = b.id_barang
        WHERE p.status = 'Sukses'";

if ($bulan_filter != '') {
    $sql .= " AND DATE_FORMAT(p.tanggal, '%M %Y') = ?";
}

$sql .= " GROUP BY YEAR(p.tanggal), MONTH(p.tanggal), b.id_barang, p.kasir
          ORDER BY p.tanggal DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($bulan_filter != '') {
    mysqli_stmt_bind_param($stmt, "s", $bulan_filter);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Query error: " . mysqli_error($koneksi));
}

// Hitung Grand Total
$grandTotal = 0;
$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $grandTotal += $row['total_pendapatan'];
    $rows[] = $row;
}
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<!--[if gte mso 9]>
<xml>
 <x:ExcelWorkbook>
  <x:ExcelWorksheets>
   <x:ExcelWorksheet>
    <x:Name>Laporan Penjualan</x:Name>
    <x:WorksheetOptions>
     <x:DisplayGridlines/>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
  table { border-collapse: collapse; }
  th, td { border: 1px solid #333; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 11pt; }
  th { background-color: #4A8BDF; color: #ffffff; font-weight: bold; text-align: center; }
  .header-row td { font-weight: bold; font-size: 14pt; text-align: center; border: none; }
  .sub-header td { font-size: 10pt; text-align: center; color: #666; border: none; }
  .total-row td { font-weight: bold; background-color: #f0fdf4; font-size: 12pt; }
  .number { mso-number-format: "\#\,\#\#0"; text-align: right; }
  .currency { mso-number-format: "Rp\#\,\#\#0"; text-align: right; }
</style>
</head>
<body>

<table>
  <!-- Header Perusahaan -->
  <tr class="header-row">
    <td colspan="6">LAPORAN PENJUALAN</td>
  </tr>
  <tr class="sub-header">
    <td colspan="6">Periode: <?= $bulan_filter ? htmlspecialchars($bulan_filter) : 'Semua Bulan' ?> | Dicetak: <?= date('d M Y, H:i') ?> WIB | Oleh: <?= htmlspecialchars($_SESSION['username']) ?></td>
  </tr>
  <tr><td colspan="6"></td></tr>

  <!-- Header Kolom -->
  <tr>
    <th>Periode</th>
    <th>Nama Barang</th>
    <th>Total Terjual</th>
    <th>Stok Tersisa</th>
    <th>Total Pendapatan</th>
    <th>Kasir / PIC</th>
  </tr>

  <!-- Data -->
  <?php if (!empty($rows)) { 
    $no = 1;
    foreach ($rows as $row) { ?>
  <tr>
    <td><?= htmlspecialchars($row['bulan']); ?></td>
    <td><?= htmlspecialchars($row['nama_barang']); ?></td>
    <td class="number"><?= $row['total_terjual']; ?></td>
    <td class="number"><?= $row['stok_tersisa']; ?></td>
    <td class="currency"><?= $row['total_pendapatan']; ?></td>
    <td><?= htmlspecialchars($row['kasir']); ?></td>
  </tr>
  <?php }
  } else { ?>
  <tr>
    <td colspan="6" style="text-align:center; color:#999;">Tidak ada data laporan untuk periode ini.</td>
  </tr>
  <?php } ?>

  <!-- Grand Total -->
  <tr class="total-row">
    <td colspan="4" style="text-align:right;">GRAND TOTAL PENDAPATAN:</td>
    <td class="currency"><?= $grandTotal; ?></td>
    <td></td>
  </tr>
</table>

</body>
</html>
