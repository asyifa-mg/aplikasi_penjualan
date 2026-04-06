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
$stmt = mysqli_prepare($koneksi, "SELECT * FROM kategori WHERE id_kategori = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    die("Data tidak ditemukan.");
}

// Proses Update Kategori
if (isset($_POST['update'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama_kategori = trim($_POST['nama_kategori']);

    $stmt_update = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori=? WHERE id_kategori=?");
    mysqli_stmt_bind_param($stmt_update, "si", $nama_kategori, $id);
    mysqli_stmt_execute($stmt_update);

    header("Location: data_kategori.php");
    exit;
}

include '../includes/header.php';
?>

<div class="d-flex">
  <?php include '../includes/navbar.php'; ?>

  <div class="content">
    <h2 class="fw-bold mb-3">Edit Kategori</h2>
    <div class="card shadow-sm mx-auto" style="max-width: 700px;">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label>Nama Kategori</label>
            <input type="text" name="nama_kategori" class="form-control" value="<?= h($data['nama_kategori']); ?>" required>
          </div>
          <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
          <a href="data_kategori.php" class="btn btn-secondary">Kembali</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
