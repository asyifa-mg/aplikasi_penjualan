<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

include 'config/koneksi.php';
include 'includes/header.php';

// Tentukan judul halaman dan konten
$pageTitle = isset($pageTitle) ? $pageTitle : "Judul Halaman";
?>

<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <div class="col-2">
      <?php include 'includes/navbar.php'; ?>
    </div>

    <!-- Konten Utama -->
    <div class="col-10 p-4">
      <div class="content">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="fw-bold"><?= $pageTitle; ?></h2>
          <?php if (isset($pageButton)) echo $pageButton; ?>
        </div>

        <div class="card shadow-sm">
          <div class="card-body">
            <?php if (isset($pageContent)) echo $pageContent; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>