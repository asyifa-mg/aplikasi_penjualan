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
include '../includes/header.php';

// Proses Tambah Stok Masuk
if (isset($_POST['tambah'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $id_supplier = !empty($_POST['id_supplier']) ? (int)$_POST['id_supplier'] : null;
    $id_barang   = (int)$_POST['id_barang'];
    $jumlah      = (int)$_POST['jumlah'];
    $keterangan  = trim($_POST['keterangan']);
    $kasir       = $_SESSION['username'];
    $tanggal     = date('Y-m-d H:i:s');

    mysqli_begin_transaction($koneksi);

    try {
        // Ambil stok awal barang
        $stmt_brg = mysqli_prepare($koneksi, "SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt_brg, "i", $id_barang);
        mysqli_stmt_execute($stmt_brg);
        $res_brg = mysqli_stmt_get_result($stmt_brg);
        $barang = mysqli_fetch_assoc($res_brg);

        if (!$barang) throw new Exception("Barang tidak ditemukan.");
        $stok_awal = $barang['stok'];
        $stok_akhir = $stok_awal + $jumlah;

        // Insert tabel stok_masuk
        $stmt_masuk = mysqli_prepare($koneksi, "INSERT INTO stok_masuk (tanggal, id_supplier, id_barang, jumlah, keterangan, kasir) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_masuk, "siiiss", $tanggal, $id_supplier, $id_barang, $jumlah, $keterangan, $kasir);
        mysqli_stmt_execute($stmt_masuk);

        // Insert tabel log_stok
        $jenis = 'masuk';
        $stmt_log = mysqli_prepare($koneksi, "INSERT INTO log_stok (tanggal, id_barang, jenis_transaksi, jumlah, stok_awal, stok_akhir, keterangan, kasir) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_log, "sisiiiss", $tanggal, $id_barang, $jenis, $jumlah, $stok_awal, $stok_akhir, $keterangan, $kasir);
        mysqli_stmt_execute($stmt_log);

        // Update tabel barang
        $stmt_update = mysqli_prepare($koneksi, "UPDATE barang SET stok = ? WHERE id_barang = ?");
        mysqli_stmt_bind_param($stmt_update, "ii", $stok_akhir, $id_barang);
        mysqli_stmt_execute($stmt_update);

        mysqli_commit($koneksi);
        $_SESSION['message'] = "<div class='alert alert-success'>Data stok masuk berhasil disimpan.</div>";
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['message'] = "<div class='alert alert-danger'>Gagal menyimpan: " . h($e->getMessage()) . "</div>";
    }

    header("Location: data_stok_masuk.php");
    exit;
}

$data = mysqli_query($koneksi, "SELECT s.*, b.nama_barang, sup.nama_supplier 
                                FROM stok_masuk s 
                                JOIN barang b ON s.id_barang = b.id_barang
                                LEFT JOIN supplier sup ON s.id_supplier = sup.id_supplier
                                ORDER BY s.tanggal DESC");
?>

<div class="d-flex">
  <?php include '../includes/navbar.php'; ?>
  <div class="content">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="fw-bold">Data Stok Masuk (Restock)</h2>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Catat Stok Masuk</button>
    </div>

    <?php if (isset($_SESSION['message'])) { echo $_SESSION['message']; unset($_SESSION['message']); } ?>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead class="table-dark">
              <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Barang</th>
                <th>Supplier</th>
                <th>Jumlah Masuk</th>
                <th>Admin/Kasir</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php $no=1; while($row = mysqli_fetch_assoc($data)) { ?>
              <tr>
                <td><?= $no++; ?></td>
                <td><?= h(date('d-m-Y H:i', strtotime($row['tanggal']))); ?></td>
                <td><?= h($row['nama_barang']); ?></td>
                <td><?= h($row['nama_supplier'] ?? '-'); ?></td>
                <td><?= h($row['jumlah']); ?> <i class="fas fa-arrow-up text-success ms-1"></i></td>
                <td><?= h($row['kasir']); ?></td>
                <td><?= h($row['keterangan']); ?></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Catat Stok Masuk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <div class="mb-3">
            <label>Barang</label>
            <select name="id_barang" class="form-select" required>
              <option value="">-- Pilih Barang --</option>
              <?php
              $resB = mysqli_query($koneksi, "SELECT id_barang, nama_barang, stok FROM barang");
              while($b = mysqli_fetch_assoc($resB)) echo "<option value='{$b['id_barang']}'>".h($b['nama_barang'])." (Stok Saat Ini: {$b['stok']})</option>";
              ?>
            </select>
          </div>
          <div class="mb-3">
            <label>Supplier (Opsional)</label>
            <select name="id_supplier" class="form-select">
              <option value="">-- Tanpa Supplier --</option>
              <?php
              $resS = mysqli_query($koneksi, "SELECT id_supplier, nama_supplier FROM supplier");
              while($s = mysqli_fetch_assoc($resS)) echo "<option value='{$s['id_supplier']}'>".h($s['nama_supplier'])."</option>";
              ?>
            </select>
          </div>
          <div class="mb-3">
            <label>Jumlah Masuk</label>
            <input type="number" name="jumlah" class="form-control" min="1" required>
          </div>
          <div class="mb-3">
            <label>Keterangan Tambahan</label>
            <textarea name="keterangan" class="form-control" placeholder="Contoh: Stok tiba bulan ini"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="tambah" class="btn btn-primary">Simpan Stok</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
