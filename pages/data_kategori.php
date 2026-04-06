<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Proteksi: hanya role admin yang boleh akses halaman ini
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

include '../config/koneksi.php';

// Proses Tambah Kategori
if (isset($_POST['tambah'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama_kategori = trim($_POST['nama_kategori']);

    $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori) VALUES (?)");
    mysqli_stmt_bind_param($stmt, "s", $nama_kategori);
    mysqli_stmt_execute($stmt);
    header("Location: data_kategori.php");
    exit;
}

// Proses Hapus Kategori
if (isset($_GET['hapus']) && isset($_GET['token']) && hash_equals($_SESSION['csrf_token'], $_GET['token'])) {
    $id = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE id_kategori = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: data_kategori.php");
    exit;
}

// Ambil Data Kategori
$data = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY id_kategori DESC");

include '../includes/header.php';
?>

<div class="d-flex">
  <?php include '../includes/navbar.php'; ?>

  <div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-bold mb-0"><i class="fas fa-layer-group text-primary me-2"></i> Kategori Barang</h2>
      <button class="btn btn-primary fw-bold shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="fas fa-plus-circle me-1"></i> Tambah Kategori
      </button>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <table class="table table-hover align-middle table-striped">
          <thead class="table-light text-muted">
            <tr>
              <th style="width: 80px;">ID</th>
              <th>Nama Kategori</th>
              <th style="width: 150px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while($row = mysqli_fetch_assoc($data)) { ?>
            <tr>
              <td><?= h($row['id_kategori']); ?></td>
              <td><?= h($row['nama_kategori']); ?></td>
              <td>
                <a href="edit_kategori.php?id=<?= $row['id_kategori']; ?>" class="btn btn-sm badge-soft-primary me-1" title="Edit">
                  <i class="fas fa-edit"></i>
                </a>
                <a href="data_kategori.php?hapus=<?= $row['id_kategori']; ?>&token=<?= $_SESSION['csrf_token']; ?>" onclick="return confirm('Hapus kategori?')" class="btn btn-sm badge-soft-danger" title="Hapus">
                  <i class="fas fa-trash-alt"></i>
                </a>
              </td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label>Nama Kategori</label>
            <input type="text" name="nama_kategori" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
