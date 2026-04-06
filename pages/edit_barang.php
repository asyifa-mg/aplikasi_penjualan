<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

$id = $_GET['id'];
$stmt = mysqli_prepare($koneksi, "SELECT * FROM barang WHERE id_barang = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (isset($_POST['update'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama_barang = trim($_POST['nama_barang']);
    $id_kategori = (int)$_POST['id_kategori'];
    $harga       = $_POST['harga'];
    $stok        = $_POST['stok'];

    $stmt_update = mysqli_prepare($koneksi, "UPDATE barang SET nama_barang=?, id_kategori=?, harga=?, stok=? WHERE id_barang=?");
    mysqli_stmt_bind_param($stmt_update, "siiii", $nama_barang, $id_kategori, $harga, $stok, $id);
    mysqli_stmt_execute($stmt_update);
    header("Location: data_barang.php");
    exit;
}

include '../includes/header.php';
?>

<div class="d-flex">
  <!-- Sidebar -->
  <?php include '../includes/navbar.php'; ?>

  <!-- Konten Utama -->
  <div class="content">
    <h2 class="fw-bold mb-3">Edit Barang</h2>
    <div class="card shadow-sm mx-auto" style="max-width: 700px;">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label class="form-label">Nama Barang</label>
            <input type="text" name="nama_barang" class="form-control" 
                   value="<?= h($barang['nama_barang']); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Kategori</label>
            <select name="id_kategori" class="form-select">
              <option value="">-- Tanpa Kategori --</option>
              <?php
              $kategoriData = mysqli_query($koneksi, "SELECT * FROM kategori");
              while($k = mysqli_fetch_assoc($kategoriData)) {
                  $selected = ($barang['id_kategori'] == $k['id_kategori']) ? "selected" : "";
                  echo "<option value='{$k['id_kategori']}' $selected>" . h($k['nama_kategori']) . "</option>";
              }
              ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Harga</label>
            <input type="number" name="harga" class="form-control" 
                   value="<?= h($barang['harga']); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Stok</label>
            <input type="number" name="stok" class="form-control" 
                   value="<?= h($barang['stok']); ?>" required>
          </div>
          <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
          <a href="data_barang.php" class="btn btn-secondary">Kembali</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>