<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

include 'config/koneksi.php';
include 'includes/header.php';

// === AUTO-FIX: Pastikan semua status NULL diisi 'Sukses' ===
mysqli_query($koneksi, "UPDATE penjualan SET status = 'Sukses' WHERE status IS NULL");

// Ambil tahun dari dropdown (default tahun sekarang)
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

// Hitung jumlah data
$admin     = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM admin"));
$pelanggan = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM pelanggan"));
$barang    = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM barang"));
$penjualan = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM penjualan WHERE status = 'Sukses'"));

// Data penjualan bulanan untuk grafik (Hanya transaksi Sukses)
$bulanLengkap = [
  'January','February','March','April','May','June',
  'July','August','September','October','November','December'
];
$data = array_fill(0, 12, 0);

$query = mysqli_query($koneksi, "
    SELECT MONTH(tanggal) AS bulan, SUM(total_harga) AS total
    FROM penjualan
    WHERE YEAR(tanggal) = $tahun AND status = 'Sukses'
    GROUP BY MONTH(tanggal)
    ORDER BY MONTH(tanggal)
");
while ($row = mysqli_fetch_assoc($query)) {
    $index = (int)$row['bulan'] - 1;
    $data[$index] = (int)$row['total'];
}

$labels_json = json_encode($bulanLengkap);
$data_json   = json_encode($data);
?>

<div class="app-container">
  <!-- Sidebar -->
  <?php include 'includes/navbar.php'; ?>

  <!-- Konten Utama -->
  <div class="content container-fluid">
    <!-- Judul Dashboard -->
    <div class="text-center mb-4">
      <h1 class="fw-bold">APLIKASI PENJUALAN</h1>
      <p class="text-muted">Dashboard Ringkasan Data</p>
      <hr class="w-25 mx-auto">
    </div>

    <!-- Info kasir yang login -->
    <div class="alert badge-soft-primary text-center shadow-sm border-0 py-3 mb-4">
      <i class="fas fa-user-circle me-2"></i> Anda login sebagai: <strong><?= $_SESSION['username']; ?></strong> <span class="mx-2">|</span> <span class="badge-soft-accent px-2 py-1 rounded" style="font-size: 0.8rem;">Role: <?= ucfirst($_SESSION['role']); ?></span>
    </div>

    <!-- Ringkasan Card -->
    <div class="row mb-4">
      <?php if ($_SESSION['role'] == 'admin'): ?>
      <!-- Card Admin -->
      <div class="col-12 col-sm-6 col-md-3 mb-3">
        <div class="card shadow-sm h-100 border-0" style="background: #fff; border-bottom: 4px solid #4A8BDF !important;">
          <div class="card-body text-center py-4">
            <div class="icon-box icon-box-primary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.8rem;">
              <i class="fas fa-shield-alt"></i>
            </div>
            <p class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Data Admin</p>
            <h3 class="fw-bold mb-3"><?= number_format($admin, 0, ',', '.'); ?></h3>
            <a href="pages/data_admin.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Detail <i class="fas fa-chevron-right ms-1" style="font-size: 0.7rem;"></i></a>
          </div>
        </div>
      </div>

      <!-- Card Pelanggan -->
      <div class="col-12 col-sm-6 col-md-3 mb-3">
        <div class="card shadow-sm h-100 border-0" style="background: #fff; border-bottom: 4px solid #A0006D !important;">
          <div class="card-body text-center py-4">
            <div class="icon-box icon-box-accent mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.8rem;">
              <i class="fas fa-user-friends"></i>
            </div>
            <p class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Data Pelanggan</p>
            <h3 class="fw-bold mb-3"><?= number_format($pelanggan, 0, ',', '.'); ?></h3>
            <a href="pages/data_pelanggan.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3" style="color: var(--accent); border-color: var(--accent);">Detail <i class="fas fa-chevron-right ms-1" style="font-size: 0.7rem;"></i></a>
          </div>
        </div>
      </div>

      <!-- Card Barang -->
      <div class="col-12 col-sm-6 col-md-3 mb-3">
        <div class="card shadow-sm h-100 border-0" style="background: #fff; border-bottom: 4px solid #4A8BDF !important;">
          <div class="card-body text-center py-4">
            <div class="icon-box icon-box-primary mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.8rem;">
              <i class="fas fa-boxes"></i>
            </div>
            <p class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Data Barang</p>
            <h3 class="fw-bold mb-3"><?= number_format($barang, 0, ',', '.'); ?></h3>
            <a href="pages/data_barang.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">Detail <i class="fas fa-chevron-right ms-1" style="font-size: 0.7rem;"></i></a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Card Penjualan -->
      <div class="col-12 col-sm-6 col-md-3 mb-3">
        <div class="card shadow-sm h-100 border-0" style="background: #fff; border-bottom: 4px solid #A0006D !important;">
          <div class="card-body text-center py-4">
            <div class="icon-box icon-box-accent mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.8rem;">
              <i class="fas fa-shopping-basket"></i>
            </div>
            <p class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Data Penjualan</p>
            <h3 class="fw-bold mb-3"><?= number_format($penjualan, 0, ',', '.'); ?></h3>
            <a href="pages/data_penjualan.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3" style="color: var(--accent); border-color: var(--accent);">Detail <i class="fas fa-chevron-right ms-1" style="font-size: 0.7rem;"></i></a>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter Tahun -->
    <div class="card mb-4 shadow-sm">
      <div class="card-body text-center">
        <form method="get">
          <label for="tahun" class="fw-bold me-2">Pilih Tahun:</label>
          <select name="tahun" id="tahun" onchange="this.form.submit()" class="form-select d-inline-block w-auto">
            <?php
            $tahunSekarang = date('Y');
            for ($i = $tahunSekarang-2; $i <= $tahunSekarang; $i++) {
                $selected = ($i == $tahun) ? 'selected' : '';
                echo "<option value='$i' $selected>$i</option>";
            }
            ?>
          </select>
        </form>
      </div>
    </div>

    <!-- Grafik Penjualan Bulanan -->
    <div class="card shadow-lg">
      <div class="card-header fw-bold"><i class="fas fa-chart-line"></i> Grafik Penjualan Bulanan (<?= $tahun ?>)</div>
      <div class="card-body" style="height:400px;">
        <canvas id="chartPenjualan"></canvas>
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
              return 'Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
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

<?php include 'includes/footer.php'; ?>