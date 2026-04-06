<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

$id = $_GET['id'];
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pelanggan WHERE id_pelanggan = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (isset($_POST['update'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama   = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $no_hp  = trim($_POST['no_hp']);
    $email  = trim($_POST['email']);

    $stmt_update = mysqli_prepare($koneksi, "UPDATE pelanggan SET nama=?, alamat=?, no_hp=?, email=? WHERE id_pelanggan=?");
    mysqli_stmt_bind_param($stmt_update, "ssssi", $nama, $alamat, $no_hp, $email, $id);
    mysqli_stmt_execute($stmt_update);
    header("Location: data_pelanggan.php");
    exit;
}

include '../includes/header.php';
?>

<div class="d-flex">
  <!-- Sidebar -->
  <?php include '../includes/navbar.php'; ?>

  <!-- Konten Utama -->
  <div class="content">
    <h2 class="fw-bold mb-3">Edit Pelanggan</h2>
    <div class="card shadow-sm mx-auto" style="max-width: 700px;">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label class="form-label">Nama</label>
            <input type="text" name="nama" class="form-control" 
                   value="<?= h($pelanggan['nama']); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat</label>
            <textarea name="alamat" class="form-control" required><?= h($pelanggan['alamat']); ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">No HP</label>
            <input type="text" name="no_hp" class="form-control" 
                   value="<?= h($pelanggan['no_hp']); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" 
                   value="<?= h($pelanggan['email']); ?>">
          </div>
          <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
          <a href="data_pelanggan.php" class="btn btn-secondary">Kembali</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>