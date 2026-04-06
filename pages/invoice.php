<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID penjualan tidak diberikan.");
}

$stmt = mysqli_prepare($koneksi, "SELECT p.*, pl.nama AS nama_pelanggan, pl.alamat, pl.no_hp 
                                 FROM penjualan p
                                 JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
                                 WHERE p.id_penjualan = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    die("Data penjualan tidak ditemukan.");
}

$isVoid = ($data['status'] === 'Void');

$stmt_detail = mysqli_prepare($koneksi, "SELECT d.*, b.nama_barang, b.harga 
                                  FROM penjualan_detail d
                                  JOIN barang b ON d.id_barang = b.id_barang
                                  WHERE d.id_penjualan = ?");
mysqli_stmt_bind_param($stmt_detail, "i", $id);
mysqli_stmt_execute($stmt_detail);
$detail = mysqli_stmt_get_result($stmt_detail);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoice #<?= h($data['id_penjualan']); ?></title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    body { 
      font-family: 'Inter', sans-serif;
      background-color: #f3f4f6;
      color: #1f2937;
    }
    .invoice-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.05);
      border: none;
      max-width: 800px;
      margin: 40px auto;
      padding: 40px;
      position: relative;
      overflow: hidden;
    }
    .void-watermark {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%) rotate(-30deg);
      font-size: 8rem;
      font-weight: 900;
      color: rgba(220, 38, 38, 0.15);
      pointer-events: none;
      text-transform: uppercase;
      white-space: nowrap;
      z-index: 10;
      border: 15px solid rgba(220, 38, 38, 0.15);
      padding: 0 40px;
      border-radius: 20px;
    }
    .header-section {
      border-bottom: 2px solid #f3f4f6;
      padding-bottom: 20px;
      margin-bottom: 30px;
    }
    .company-name {
      font-weight: 800;
      letter-spacing: -0.5px;
      color: #4A8BDF;
    }
    .table-receipt thead th {
      background-color: #f9fafb;
      color: #6b7280;
      text-transform: uppercase;
      font-size: 0.75rem;
      letter-spacing: 0.05em;
      border-top: none;
    }
    .table-receipt td {
      padding: 15px 0;
      vertical-align: middle;
      border-bottom: 1px solid #f3f4f6;
    }
    .mono {
      font-family: 'JetBrains Mono', monospace;
      font-weight: 500;
    }
    .summary-row {
      display: flex;
      justify-content: flex-end;
      margin-bottom: 8px;
    }
    .summary-label {
      width: 150px;
      text-align: right;
      color: #6b7280;
    }
    .summary-value {
      width: 180px;
      text-align: right;
      font-weight: 700;
    }
    .receipt-footer {
      margin-top: 50px;
      padding-top: 20px;
      border-top: 2px dashed #e5e7eb;
      text-align: center;
      color: #9ca3af;
      font-size: 0.875rem;
    }
    @media print {
      body { background-color: #fff; margin: 0; padding: 0; }
      .invoice-card { box-shadow: none; margin: 0; width: 100%; max-width: 100%; border-radius: 0; padding: 20px; }
      .btn-print-group { display: none; }
      .receipt-footer { position: fixed; bottom: 20px; width: 100%; }
    }
  </style>
</head>
<body>

  <div class="invoice-card">
    <?php if($isVoid): ?>
      <div class="void-watermark">DIBATALKAN</div>
    <?php endif; ?>

    <div class="header-section d-flex justify-content-between align-items-start">
      <div>
        <h3 class="company-name mb-1"><i class="fas fa-gem me-2"></i>TOKO BIAN</h3>
        <p class="text-muted small mb-0">Ruko Mitra Blok A-12, Tangerang</p>
        <p class="text-muted small mb-0">WA: 0821-1102-0808 | Support: help@tokobian.com</p>
      </div>
      <div class="text-end">
        <h4 class="fw-bold mb-0">#INV-<?= h($data['id_penjualan']); ?></h4>
        <p class="text-muted small"><?= h(date('d F Y, H:i', strtotime($data['tanggal']))); ?></p>
        <?php if($isVoid): ?>
          <span class="badge bg-danger">TRANSAKSI BATAL</span>
        <?php else: ?>
          <span class="badge bg-success">TRANSAKSI BERHASIL</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="row mb-5">
      <div class="col-6">
        <p class="text-muted small text-uppercase fw-bold mb-2" style="letter-spacing:1px">Ditujukan Untuk:</p>
        <h6 class="fw-bold mb-1"><?= h($data['nama_pelanggan']); ?></h6>
        <p class="text-muted small mb-0"><?= h($data['no_hp']); ?></p>
        <p class="text-muted small"><?= h($data['alamat']); ?></p>
      </div>
      <div class="col-6 text-end">
        <p class="text-muted small text-uppercase fw-bold mb-2" style="letter-spacing:1px">Rincian Kasir:</p>
        <h6 class="fw-bold mb-1">Kasir: <?= h($data['kasir']); ?></h6>
        <p class="text-muted small mb-0">Metode: <b><?= h($data['metode_pembayaran']); ?></b></p>
        <p class="text-muted small">Status: Paid</p>
      </div>
    </div>

    <table class="table table-receipt mb-4" width="100%">
      <thead>
        <tr>
          <th>Nama Produk</th>
          <th class="text-center">Qty</th>
          <th class="text-end">Harga Satuan</th>
          <th class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $total_item_price = 0;
        while($row = mysqli_fetch_assoc($detail)) {
          $subtotal = $row['jumlah'] * $row['harga'];
          $total_item_price += $subtotal;
        ?>
        <tr>
          <td class="fw-bold"><?= h($row['nama_barang']); ?></td>
          <td class="text-center mono"><?= h($row['jumlah']); ?></td>
          <td class="text-end mono">Rp <?= number_format($row['harga'],0,',','.'); ?></td>
          <td class="text-end fw-bold mono">Rp <?= number_format($subtotal,0,',','.'); ?></td>
        </tr>
        <?php } ?>
      </tbody>
    </table>

    <div class="mt-4 border-top pt-4">
      <div class="summary-row">
        <div class="summary-label">Subtotal Belanja:</div>
        <div class="summary-value mono">Rp <?= number_format($total_item_price,0,',','.'); ?></div>
      </div>
      <?php if($data['diskon'] > 0): ?>
      <div class="summary-row text-danger">
        <div class="summary-label">Diskon:</div>
        <div class="summary-value mono">- Rp <?= number_format($data['diskon'],0,',','.'); ?></div>
      </div>
      <?php endif; ?>
      <div class="summary-row fs-4 mt-2 mb-4">
        <div class="summary-label text-dark fw-bold">TOTAL AKHIR:</div>
        <div class="summary-value text-primary fw-800 mono">Rp <?= number_format($data['total_harga'],0,',','.'); ?></div>
      </div>
      
      <div class="summary-row">
        <div class="summary-label">Bayar / Tunai:</div>
        <div class="summary-value mono">Rp <?= number_format($data['bayar'],0,',','.'); ?></div>
      </div>
      <div class="summary-row">
        <div class="summary-label text-success">Kembalian:</div>
        <div class="summary-value text-success mono">Rp <?= number_format($data['kembalian'],0,',','.'); ?></div>
      </div>
    </div>

    <?php if($isVoid): ?>
    <div class="alert alert-danger mt-5">
      <h6 class="fw-bold"><i class="fas fa-info-circle me-2"></i>Alasan Pembatalan:</h6>
      <p class="mb-0 small italic">"<?= h($data['alasan_void']) ?>."</p>
    </div>
    <?php endif; ?>

    <div class="receipt-footer">
      <p class="mb-1 fw-bold">Terima Kasih Atas Kunjungan Anda!</p>
      <p class="mb-0">Barang yang sudah dibeli tidak dapat ditukar atau dikembalikan.</p>
      <p class="mt-3 small">Printed at: <?= date('d/m/Y H:i:s') ?></p>
    </div>
  </div>

  <div class="btn-print-group text-center mb-5 mt-4">
    <button onclick="window.print()" class="btn btn-primary btn-lg shadow-sm px-5 py-3 fw-bold rounded-pill">
      <i class="fas fa-print me-2"></i> CETAK STRUK SEKARANG
    </button>
    <a href="data_penjualan.php" class="btn btn-light btn-lg shadow-sm px-4 py-3 fw-bold rounded-pill ms-3 border">
      <i class="fas fa-arrow-left me-2"></i> KEMBALI
    </a>
  </div>

</body>
</html>