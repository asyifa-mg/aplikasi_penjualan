<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

// Proteksi: hanya admin yang boleh akses
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

include '../config/koneksi.php';

$id = $_GET['id'];
$stmt = mysqli_prepare($koneksi, "SELECT * FROM admin WHERE id_admin = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Proses Update Admin
if (isset($_POST['update'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $role     = $_POST['role'];

    // Jika password diisi, update juga password
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt_update = mysqli_prepare($koneksi, "UPDATE admin SET nama=?, username=?, email=?, password=?, role=? WHERE id_admin=?");
        mysqli_stmt_bind_param($stmt_update, "sssssi", $nama, $username, $email, $password, $role, $id);
    } else {
        $stmt_update = mysqli_prepare($koneksi, "UPDATE admin SET nama=?, username=?, email=?, role=? WHERE id_admin=?");
        mysqli_stmt_bind_param($stmt_update, "ssssi", $nama, $username, $email, $role, $id);
    }
    mysqli_stmt_execute($stmt_update);

    header("Location: data_admin.php");
    exit;
}

include '../includes/header.php';
?>

<div class="d-flex">
  <?php include '../includes/navbar.php'; ?>

  <div class="content">
    <h2 class="fw-bold mb-3">Edit Admin</h2>
    <div class="card shadow-sm">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" value="<?= h($data['nama']); ?>" required>
          </div>
          <div class="mb-3">
            <label>Username</label>
            <input type="text" name="username" class="form-control" value="<?= h($data['username']); ?>" required>
          </div>
          <div class="mb-3">
            <label>Password (isi jika ingin ganti)</label>
            <input type="password" name="password" class="form-control">
          </div>
          <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($data['email']); ?>">
          </div>
          <div class="mb-3">
            <label>Role / Hak Akses</label>
            <select name="role" class="form-select" required>
              <option value="admin" <?= h($data['role'])=='admin' ? 'selected' : ''; ?>>Admin</option>
              <option value="user" <?= h($data['role'])=='user' ? 'selected' : ''; ?>>User</option>
            </select>
          </div>
          <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
          <a href="data_admin.php" class="btn btn-secondary">Kembali</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>