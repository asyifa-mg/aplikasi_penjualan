<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';
include '../includes/header.php';

// === AUTO-FIX: Set semua status NULL menjadi 'Sukses' (data transaksi lama) ===
mysqli_query($koneksi, "UPDATE penjualan SET status = 'Sukses' WHERE status IS NULL");

// === GRAFIK: Penjualan Bulanan (hanya Sukses) ===
$query = mysqli_query($koneksi, "
    SELECT DATE_FORMAT(tanggal, '%M %Y') AS bulan, SUM(total_harga) AS total
    FROM penjualan
    WHERE status = 'Sukses'
    GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
    ORDER BY MIN(tanggal) ASC
");

$labels = [];
$data   = [];
while ($row = mysqli_fetch_assoc($query)) {
    $labels[] = $row['bulan'];
    $data[]   = (float)$row['total'];
}
$labels_json = json_encode($labels);
$data_json   = json_encode($data);

// === WIDGET DATA ===
// Pendapatan Hari Ini
$resToday = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COALESCE(SUM(total_harga),0) AS total, COUNT(*) AS jml FROM penjualan WHERE DATE(tanggal) = CURDATE() AND status = 'Sukses'"
));
$pendapatanHariIni = $resToday['total'];
$transaksiHariIni  = $resToday['jml'];

// Total Pendapatan Keseluruhan
$resTotal = mysqli_fetch_assoc(mysqli_query($koneksi, 
    "SELECT COALESCE(SUM(total_harga),0) AS total, COUNT(*) AS jml FROM penjualan WHERE status = 'Sukses'"
));
$pendapatanTotal  = $resTotal['total'];
$totalTransaksi   = $resTotal['jml'];

// Stok Tipis
$resLowStock = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM barang WHERE stok <= 5"));
$lowStock = $resLowStock['jml'] ?? 0;

// Jumlah Produk
$resTotalBarang = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM barang"));
$totalBarang = $resTotalBarang['jml'] ?? 0;

// Best Sellers (Hanya dari transaksi Sukses)
$resBestSeller = mysqli_query($koneksi, "SELECT b.nama_barang, SUM(pd.jumlah) AS terjual 
                                         FROM penjualan_detail pd 
                                         JOIN barang b ON pd.id_barang=b.id_barang 
                                         JOIN penjualan p ON pd.id_penjualan = p.id_penjualan
                                         WHERE p.status = 'Sukses'
                                         GROUP BY b.id_barang ORDER BY terjual DESC LIMIT 5");
?>

<div class="app-container">
  <!-- Sidebar -->
  <?php include '../includes/navbar.php'; ?>

  <div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
      <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-tachometer-alt text-primary me-2"></i> Dashboard</h2>
      <span class="text-muted small"><i class="fas fa-clock me-1"></i> <?= date('l, d F Y — H:i') ?> WIB</span>
    </div>

    <!-- ROW 1: Widget Utama -->
    <div class="row mb-4 g-3">
      <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #4A8BDF !important">
          <div class="card-body">
            <p class="text-muted fw-bold mb-1" style="font-size:0.8rem"><i class="fas fa-calendar-day me-1 text-primary"></i> HARI INI</p>
            <h3 class="fw-800 text-primary mb-0">Rp <?= number_format($pendapatanHariIni,0,',','.'); ?></h3>
            <small class="text-muted"><?= $transaksiHariIni ?> transaksi</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #16a34a !important">
          <div class="card-body">
            <p class="text-muted fw-bold mb-1" style="font-size:0.8rem"><i class="fas fa-wallet me-1 text-success"></i> TOTAL PENDAPATAN</p>
            <h3 class="fw-800 text-success mb-0">Rp <?= number_format($pendapatanTotal,0,',','.'); ?></h3>
            <small class="text-muted"><?= $totalTransaksi ?> total struk</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #A0006D !important">
          <div class="card-body">
            <p class="text-muted fw-bold mb-1" style="font-size:0.8rem"><i class="fas fa-boxes me-1" style="color:#A0006D"></i> TOTAL PRODUK</p>
            <h3 class="fw-800 mb-0" style="color:#A0006D"><?= $totalBarang ?></h3>
            <small class="text-muted">Jenis barang terdaftar</small>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #dc2626 !important">
          <div class="card-body">
            <p class="text-muted fw-bold mb-1" style="font-size:0.8rem"><i class="fas fa-exclamation-triangle me-1 text-danger"></i> STOK TIPIS</p>
            <h3 class="fw-800 text-danger mb-0"><?= $lowStock ?></h3>
            <small class="text-muted">Barang stok ≤ 5</small>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <!-- Chart -->
      <div class="col-md-8">
        <div class="card shadow-sm mb-4">
          <div class="card-header fw-bold"><i class="fas fa-chart-line"></i> Grafik Penjualan Bulanan</div>
          <div class="card-body" style="height:350px;">
            <canvas id="chartPenjualan"></canvas>
          </div>
        </div>
      </div>
      
      <!-- Top 5 Best Sellers -->
      <div class="col-md-4">
        <div class="card shadow-sm mb-4">
          <div class="card-header fw-bold"><i class="fas fa-star text-warning"></i> 5 Barang Terlaris</div>
          <ul class="list-group list-group-flush">
            <?php while($bs = mysqli_fetch_assoc($resBestSeller)) { ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <?= h($bs['nama_barang']); ?>
                <span class="badge bg-primary rounded-pill"><?= h($bs['terjual']); ?> terjual</span>
              </li>
            <?php } ?>
          </ul>
        </div>
      </div>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const ctx = document.getElementById('chartPenjualan');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= $labels_json; ?>,
      datasets: [{
        label: 'Total Penjualan',
        data: <?= $data_json; ?>,
        backgroundColor: 'rgba(74, 139, 223, 0.7)',
        borderColor: 'rgba(74, 139, 223, 1)',
        borderWidth: 1
      }]
    },
    options: {
      maintainAspectRatio: false,
      responsive: true,
      plugins: {
        tooltip: {
          callbacks: {
            label: function(context) {
              let value = context.raw || 0;
              return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: function(value) {
              return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            }
          }
        }
      }
    }
  });
</script>

<?php include '../includes/footer.php'; ?>