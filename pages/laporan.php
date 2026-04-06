<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';
include '../includes/header.php';

// Ambil filter bulan dari dropdown
$bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : '';

// Query laporan bulanan per barang + kasir
$sql = "
    SELECT DATE_FORMAT(p.tanggal, '%M %Y') AS bulan,
           b.nama_barang,
           SUM(pd.jumlah) AS total_terjual,
           b.stok AS stok_tersisa,
           SUM(pd.jumlah * pd.harga) AS total_pendapatan,
           p.kasir
    FROM penjualan p
    JOIN penjualan_detail pd ON p.id_penjualan = pd.id_penjualan
    JOIN barang b ON pd.id_barang = b.id_barang
    WHERE p.status != 'Void'
";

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
$laporan = mysqli_stmt_get_result($stmt);

// Hitung Grand Total (transaksi & pendapatan) — hanya transaksi sukses
$sql_total = "SELECT COUNT(DISTINCT p.id_penjualan) AS total_transaksi,
                     COALESCE(SUM(pd.jumlah * pd.harga), 0) AS total_penjualan
              FROM penjualan p
              JOIN penjualan_detail pd ON p.id_penjualan = pd.id_penjualan
              WHERE p.status != 'Void'";
if ($bulan_filter != '') {
    $sql_total .= " AND DATE_FORMAT(p.tanggal, '%M %Y') = ?";
    $stmt_total = mysqli_prepare($koneksi, $sql_total);
    mysqli_stmt_bind_param($stmt_total, "s", $bulan_filter);
} else {
    $stmt_total = mysqli_prepare($koneksi, $sql_total);
}
mysqli_stmt_execute($stmt_total);
$res_total = mysqli_stmt_get_result($stmt_total);
$row_total = mysqli_fetch_assoc($res_total);
$total_transaksi = $row_total['total_transaksi'] ?? 0;
$total_penjualan = $row_total['total_penjualan'] ?? 0;
?>

<div class="app-container">
  <?php include '../includes/navbar.php'; ?>

  <div class="content">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
      <h2 class="fw-bold mb-0 text-dark">
        <i class="fas fa-file-invoice-dollar text-primary me-2"></i> Laporan Bulanan
      </h2>
      <div class="btn-group shadow-sm">
        <a href="export_pdf.php?bulan=<?= urlencode($bulan_filter); ?>" class="btn btn-danger fw-bold">
          <i class="fas fa-file-pdf me-1"></i> PDF
        </a>
        <a href="export_excel.php?bulan=<?= urlencode($bulan_filter); ?>" class="btn btn-success fw-bold">
          <i class="fas fa-file-excel me-1"></i> Excel
        </a>
      </div>
    </div>

    <!-- Filter Periode -->
    <div class="card shadow-sm mb-4 border-0">
      <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
          <div class="col-md-5">
            <label class="form-label text-muted fw-bold mb-1" style="font-size:0.85rem">
              <i class="fas fa-calendar-alt me-1"></i> Filter Berdasarkan Periode:
            </label>
            <select name="bulan" class="form-select border-primary" onchange="this.form.submit()">
              <option value="">-- Semua Bulan (Akumulasi) --</option>
              <?php
              $bulanList = mysqli_query($koneksi, "SELECT DISTINCT DATE_FORMAT(tanggal, '%M %Y') AS bulan FROM penjualan WHERE status != 'Void' ORDER BY tanggal DESC");
              while ($b = mysqli_fetch_assoc($bulanList)) {
                $selected = ($bulan_filter == $b['bulan']) ? 'selected' : '';
                echo "<option value='{$b['bulan']}' $selected>{$b['bulan']}</option>";
              }
              ?>
            </select>
          </div>
          <?php if ($bulan_filter != ''): ?>
          <div class="col-md-2">
            <a href="laporan.php" class="btn btn-outline-secondary w-100 fw-bold">
              <i class="fas fa-undo me-1"></i> Reset
            </a>
          </div>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Grand Total Ringkasan -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-left: 4px solid #198754 !important;">
          <div class="card-body py-3">
            <div class="row align-items-center">
              <div class="col-md-6 d-flex align-items-center">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:48px; height:48px; background:rgba(25,135,84,0.1);">
                  <i class="fas fa-receipt text-success" style="font-size:1.2rem;"></i>
                </div>
                <div>
                  <p class="text-muted mb-0 fw-bold" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px;">Total Transaksi Valid</p>
                  <h4 class="fw-bold text-dark mb-0">
                    <?= number_format($total_transaksi, 0, ',', '.'); ?>
                    <small class="text-muted" style="font-size:0.8rem;">Struk</small>
                  </h4>
                </div>
              </div>
              <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <p class="text-muted mb-0 fw-bold" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px;">Grand Total Pendapatan</p>
                <h3 class="fw-bold mb-0 text-success">
                  Rp <?= number_format($total_penjualan, 0, ',', '.'); ?>
                </h3>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabel Laporan -->
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive">
          <table id="dtLaporan" class="table table-hover align-middle table-striped" style="width:100%">
            <thead class="table-light text-muted">
              <tr>
                <th width="15%">Periode</th>
                <th width="25%">Nama Barang</th>
                <th class="text-center" width="10%">Terjual</th>
                <th class="text-center" width="10%">Sisa Stok</th>
                <th class="text-end" width="20%">Total Omzet</th>
                <th width="20%">PIC / Kasir</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($laporan)) { ?>
                <tr>
                  <td><span class="badge badge-soft-primary px-2"><?= h($row['bulan']); ?></span></td>
                  <td class="fw-bold"><?= h($row['nama_barang']); ?></td>
                  <td class="text-center fw-bold text-primary"><?= h($row['total_terjual']); ?></td>
                  <td class="text-center"><?= h($row['stok_tersisa']); ?></td>
                  <td class="text-end fw-bold text-success">Rp <?= number_format($row['total_pendapatan'], 0, ',', '.'); ?></td>
                  <td><i class="fas fa-user-circle me-1 text-muted opacity-50"></i> <?= h($row['kasir']); ?></td>
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
$(document).ready(function() {
  $('#dtLaporan').DataTable({
    pageLength: 25,
    ordering: true,
    language: {
      search: "Cari Laporan:",
      lengthMenu: "Tampil _MENU_",
      info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data laporan",
      paginate: { next: ">", previous: "<" }
    }
  });
});
</script>

<?php include '../includes/footer.php'; ?>