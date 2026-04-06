<?php
// Tentukan base path agar link selalu benar
$basePath    = (basename(dirname($_SERVER['PHP_SELF'])) == 'pages') ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<style>
/* CSS Spesifik untuk Navigasi (Hanya diload jika halaman pakai navbar) */
.sidebar .logo-section {
  padding: 1.5rem;
  background: rgba(0,0,0,0.1);
  text-align: center;
  border-bottom: 1px solid rgba(255,255,255,0.05);
  margin-bottom: 1rem;
}
.sidebar h4 {
  font-weight: 800;
  letter-spacing: 1px;
  margin: 0;
  font-size: 1.1rem;
  background: -webkit-linear-gradient(45deg, #4A8BDF, #A0006D);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}
.sidebar .nav-link, .offcanvas .nav-link {
  color: #9ca3af;
  padding: 0.8rem 1.5rem;
  margin: 0.2rem 1.2rem;
  border-radius: 8px;
  font-weight: 500;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  text-decoration: none;
}
.sidebar .nav-link i, .offcanvas .nav-link i {
  width: 24px;
  text-align: center;
  margin-right: 12px;
  font-size: 1.1rem;
  opacity: 0.8;
}
.sidebar .nav-link:hover, .offcanvas .nav-link:hover {
  background: var(--dark-sidebar-hover);
  color: #fff;
  transform: translateX(4px);
}
.sidebar .nav-link.active, .offcanvas .nav-link.active {
  background: linear-gradient(135deg, #4A8BDF 0%, #A0006D 100%);
  color: #fff;
  box-shadow: 0 4px 12px rgba(74,139,223,0.4);
}
.mobile-top-nav {
  background: rgba(255,255,255,0.9);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid #e5e7eb;
  z-index: 1030;
}
</style>

<!-- ================= MOBILE TOP NAV (Khusus Layar Kecil) ================= -->
<div class="d-md-none fixed-top mobile-top-nav p-3 d-flex justify-content-between align-items-center shadow-sm">
  <h5 class="m-0 fw-bold" style="color:#A0006D;"><i class="fas fa-store"></i> TOKOBIAN</h5>
  <button class="btn btn-outline-primary border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasMobile">
    <i class="fas fa-bars fa-lg"></i>
  </button>
</div>

<!-- ================= OFFCANVAS SIDEBAR (Khusus Layar Kecil) ================= -->
<div class="offcanvas offcanvas-start" style="background: var(--dark-sidebar); color:#fff;" tabindex="-1" id="offcanvasMobile">
  <div class="offcanvas-header border-bottom border-secondary">
    <h5 class="offcanvas-title fw-bold" style="color:#4A8BDF;"><i class="fas fa-store me-2"></i> TOKOBIAN</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body p-0 pt-3">
    <!-- Konten Menu Sama Namun Dalam Offcanvas -->
    <?php renderMenuLinks($basePath, $currentPage); ?>
  </div>
</div>

<!-- ================= DESKTOP SIDEBAR ================= -->
<div class="sidebar d-none d-md-flex">
  <div class="logo-section">
    <h4><i class="fas fa-gem me-2"></i> TOKOBIAN</h4>
  </div>
  <div class="overflow-auto pb-4">
    <?php renderMenuLinks($basePath, $currentPage); ?>
  </div>
</div>


<!-- Fungsi PHP Pembantu agar kode link menu tidak kembar di offcanvas dan desktop -->
<?php
function renderMenuLinks($basePath, $currentPage) {
?>
  <div class="text-uppercase px-4 py-2 mt-2" style="font-size:0.65rem; letter-spacing:1.2px; font-weight:700; opacity: 0.3;">Menu Utama</div>
  <a href="<?= $basePath ?>index.php" class="nav-link <?= $currentPage=='index.php' ? 'active' : '' ?>">
    <i class="fas fa-th-large fa-fw"></i> Dashboard
  </a>

  <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') { ?>
    <div class="text-uppercase px-4 py-2 mt-3" style="font-size:0.65rem; letter-spacing:1.2px; font-weight:700; opacity: 0.3;">Master Data</div>
    <a href="<?= $basePath ?>pages/data_admin.php" class="nav-link <?= $currentPage=='data_admin.php' ? 'active' : '' ?>">
      <i class="fas fa-shield-alt fa-fw"></i> Data Admin
    </a>
    <a href="<?= $basePath ?>pages/data_pelanggan.php" class="nav-link <?= $currentPage=='data_pelanggan.php' ? 'active' : '' ?>">
      <i class="fas fa-user-friends fa-fw"></i> Data Pelanggan
    </a>
    <a href="<?= $basePath ?>pages/data_kategori.php" class="nav-link <?= $currentPage=='data_kategori.php' ? 'active' : '' ?>">
      <i class="fas fa-layer-group fa-fw"></i> Kategori Barang
    </a>
    <a href="<?= $basePath ?>pages/data_supplier.php" class="nav-link <?= $currentPage=='data_supplier.php' ? 'active' : '' ?>">
      <i class="fas fa-truck-loading fa-fw"></i> Supplier
    </a>
    <a href="<?= $basePath ?>pages/data_barang.php" class="nav-link <?= $currentPage=='data_barang.php' ? 'active' : '' ?>">
      <i class="fas fa-boxes fa-fw"></i> Manajemen Barang
    </a>
  <?php } ?>

  <div class="text-uppercase px-4 py-2 mt-3" style="font-size:0.65rem; letter-spacing:1.2px; font-weight:700; opacity: 0.3;">Transaksi & Laporan</div>
  <a href="<?= $basePath ?>pages/data_penjualan.php" class="nav-link <?= $currentPage=='data_penjualan.php' ? 'active' : '' ?>">
    <i class="fas fa-shopping-basket fa-fw"></i> Data Penjualan
  </a>
  <a href="<?= $basePath ?>pages/kartu_stok.php" class="nav-link <?= $currentPage=='kartu_stok.php' ? 'active' : '' ?>">
    <i class="fas fa-exchange-alt fa-fw"></i> Kartu Stok Mutasi
  </a>
  <a href="<?= $basePath ?>pages/laporan.php" class="nav-link <?= $currentPage=='laporan.php' ? 'active' : '' ?>">
    <i class="fas fa-file-invoice fa-fw"></i> Laporan
  </a>

  <hr class="mx-3 border-secondary opacity-25">
  <a href="<?= $basePath ?>logout.php" class="nav-link text-danger">
    <i class="fas fa-power-off fa-fw"></i> Keluar
  </a>
<?php
}
?>