<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

include '../config/koneksi.php';

$id = (int)$_GET['id'];
$stmt = mysqli_prepare($koneksi, "SELECT * FROM supplier WHERE id_supplier = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    die("Data tidak ditemukan.");
}

// Proses Update Supplier
if (isset($_POST['update'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama_supplier = trim($_POST['nama_supplier']);
    $alamat        = trim($_POST['alamat']);
    $no_hp         = trim($_POST['no_hp']);

    $stmt_update = mysqli_prepare($koneksi, "UPDATE supplier SET nama_supplier=?, alamat=?, no_hp=? WHERE id_supplier=?");
    mysqli_stmt_bind_param($stmt_update, "sssi", $nama_supplier, $alamat, $no_hp, $id);
    mysqli_stmt_execute($stmt_update);

    header("Location: data_supplier.php");
    exit;
}

include '../includes/header.php';
?>

<div class="d-flex">
  <?php include '../includes/navbar.php'; ?>

  <div class="content">
    <h2 class="fw-bold mb-3">Edit Supplier</h2>
    <div class="card shadow-sm mx-auto" style="max-width: 700px;">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label>Nama Supplier</label>
            <input type="text" name="nama_supplier" class="form-control" value="<?= h($data['nama_supplier']); ?>" required>
          </div>
          <div class="mb-3">
            <label>Alamat</label>
            <textarea name="alamat" class="form-control" required><?= h($data['alamat']); ?></textarea>
          </div>
          <div class="mb-3">
            <label>No HP</label>
            <input type="text" name="no_hp" class="form-control" value="<?= h($data['no_hp']); ?>" required>
          </div>
          <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
          <a href="data_supplier.php" class="btn btn-secondary">Kembali</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
