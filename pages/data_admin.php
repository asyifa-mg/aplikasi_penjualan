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

// Proses Tambah Admin
if (isset($_POST['tambah'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email    = trim($_POST['email']);
    $role     = $_POST['role'];

    $stmt = mysqli_prepare($koneksi, "INSERT INTO admin (nama, username, password, email, role) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssss", $nama, $username, $password, $email, $role);
    mysqli_stmt_execute($stmt);
    header("Location: data_admin.php");
    exit;
}

// Proses Hapus Admin
if (isset($_GET['hapus']) && isset($_GET['token']) && hash_equals($_SESSION['csrf_token'], $_GET['token'])) {
    $id = $_GET['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM admin WHERE id_admin = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: data_admin.php");
    exit;
}

// Ambil Data Admin
$data = mysqli_query($koneksi, "SELECT * FROM admin");

include '../includes/header.php';
?>

<div class="d-flex">
  <!-- Sidebar -->
  <?php include '../includes/navbar.php'; ?>

  <!-- Konten Utama -->
  <div class="content">
    <!-- Judul + Tombol sejajar -->
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-bold mb-0"><i class="fas fa-shield-alt text-primary me-2"></i> Data Admin Utama</h2>
      <button class="btn btn-primary fw-bold shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#modalTambahAdmin">
        <i class="fas fa-user-plus me-1"></i> Tambah Admin
      </button>
    </div>

    <!-- Tabel Admin -->
    <div class="card shadow-sm">
      <div class="card-body">
        <table class="table table-hover align-middle table-striped">
          <thead class="table-light text-muted">
            <tr>
              <th>ID</th>
              <th>Nama</th>
              <th>Username</th>
              <th>Email</th>
              <th>Role</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while($row = mysqli_fetch_assoc($data)) { ?>
            <tr>
              <td><?= h($row['id_admin']); ?></td>
              <td><?= h($row['nama']); ?></td>
              <td><?= h($row['username']); ?></td>
              <td><?= h($row['email']); ?></td>
              <td><?= h($row['role']); ?></td>
              <td>
                <a href="edit_admin.php?id=<?= $row['id_admin']; ?>" class="btn btn-sm badge-soft-primary me-1" title="Edit">
                  <i class="fas fa-edit"></i>
                </a>
                <a href="data_admin.php?hapus=<?= $row['id_admin']; ?>&token=<?= $_SESSION['csrf_token']; ?>" onclick="return confirm('Yakin hapus?')" class="btn btn-sm badge-soft-danger" title="Hapus">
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

<!-- Modal Tambah Admin -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Admin</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Username</label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="mb-3">
            <label>Role / Hak Akses</label>
            <select name="role" class="form-select" required>
              <option value="admin">Admin</option>
              <option value="user">User</option>
            </select>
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