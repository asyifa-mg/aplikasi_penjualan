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

include '../config/koneksi.php';

// Proses Tambah Stok Masuk / Update Tambah Barang 
if (isset($_POST['tambah_stok'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $nama_barang = trim($_POST['nama_barang']);
    $id_kategori = !empty($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : null;
    $harga = (int)$_POST['harga'];
    $jumlah = (int)$_POST['jumlah'];
    $id_supplier = !empty($_POST['id_supplier']) ? (int)$_POST['id_supplier'] : null;
    $keterangan = trim($_POST['keterangan']);
    $kasir = $_SESSION['username'];
    $tanggal = date('Y-m-d H:i:s');

    mysqli_begin_transaction($koneksi);

    try {
        // Cek apakah barang sudah ada berdasarkan namanya
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id_barang, stok FROM barang WHERE nama_barang = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt_cek, "s", $nama_barang);
        mysqli_stmt_execute($stmt_cek);
        $res_cek = mysqli_stmt_get_result($stmt_cek);
        $barang_exist = mysqli_fetch_assoc($res_cek);

        if ($barang_exist) {
            $id_barang = $barang_exist['id_barang'];
            $stok_awal = $barang_exist['stok'];
            $stok_akhir = $stok_awal + $jumlah;

            // Update harga, kategori, dan stok
            $stmt_up_brg = mysqli_prepare($koneksi, "UPDATE barang SET stok = ?, harga = ?, id_kategori = ? WHERE id_barang = ?");
            mysqli_stmt_bind_param($stmt_up_brg, "iiii", $stok_akhir, $harga, $id_kategori, $id_barang);
            mysqli_stmt_execute($stmt_up_brg);
        } else {
            // Barang barusan diciptakan
            $stok_awal = 0;
            $stok_akhir = $jumlah;

            $stmt_in_brg = mysqli_prepare($koneksi, "INSERT INTO barang (nama_barang, id_kategori, harga, stok) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_in_brg, "siii", $nama_barang, $id_kategori, $harga, $stok_akhir);
            mysqli_stmt_execute($stmt_in_brg);
            $id_barang = mysqli_insert_id($koneksi);
        }

        // Tambah ke stok_masuk
        $stmt_masuk = mysqli_prepare($koneksi, "INSERT INTO stok_masuk (tanggal, id_supplier, id_barang, jumlah, keterangan, kasir) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_masuk, "siiiss", $tanggal, $id_supplier, $id_barang, $jumlah, $keterangan, $kasir);
        mysqli_stmt_execute($stmt_masuk);

        // Tambah log_stok
        $jenis = 'masuk';
        $stmt_log = mysqli_prepare($koneksi, "INSERT INTO log_stok (tanggal, id_barang, jenis_transaksi, jumlah, stok_awal, stok_akhir, keterangan, kasir) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_log, "sisiiiss", $tanggal, $id_barang, $jenis, $jumlah, $stok_awal, $stok_akhir, $keterangan, $kasir);
        mysqli_stmt_execute($stmt_log);

        mysqli_commit($koneksi);
        $_SESSION['message'] = "<div class='alert alert-success'>Catatan stok untuk: <b>".h($nama_barang)."</b> berhasil disimpan.</div>";
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['message'] = "<div class='alert alert-danger'>Gagal menyimpan stok: " . h($e->getMessage()) . "</div>";
    }

    header("Location: data_barang.php");
    exit;
}

// Proses Hapus Barang
if (isset($_GET['hapus']) && isset($_GET['token']) && hash_equals($_SESSION['csrf_token'], $_GET['token'])) {
    $id = $_GET['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM barang WHERE id_barang = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header("Location: data_barang.php");
    exit;
}

// Ambil Data Barang dan join Kategori
$data = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori FROM barang b LEFT JOIN kategori k ON b.id_kategori = k.id_kategori ORDER BY b.id_barang DESC");

include '../includes/header.php';
?>

<div class="d-flex">
  <?php include '../includes/navbar.php'; ?>
    <div class="content">
      <div class="d-flex justify-content-between align-items-center mb-4">
       <h2 class="fw-bold mb-0"><i class="fas fa-boxes text-primary me-2"></i> Data Barang</h2>
       <div>
         <button class="btn btn-primary fw-bold shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#modalStokMasuk">
           <i class="fas fa-plus-circle me-1"></i> Stok & Barang Baru
         </button>
       </div>
      </div>
  
     <?php if (isset($_SESSION['message'])) { echo $_SESSION['message']; unset($_SESSION['message']); } ?>
  
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle table-striped">
             <thead class="table-light text-muted">
               <tr>
                  <th>ID</th>
                  <th>Nama Barang</th>
                  <th>Kategori</th>
                  <th>Harga</th>
                  <th>Stok</th>
                  <th style="width:150px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php while($row = mysqli_fetch_assoc($data)) { ?>
                <tr>
                  <td><?= h($row['id_barang']); ?></td>
                  <td><?= h($row['nama_barang']); ?></td>
                  <td><?= h($row['nama_kategori'] ?? '-'); ?></td>
                  <td>Rp <?= number_format($row['harga'],0,',','.'); ?></td>
                  <td><?= h($row['stok']); ?></td>
                  <td>
                    <a href="edit_barang.php?id=<?= $row['id_barang']; ?>" class="btn btn-sm badge-soft-primary me-1" title="Edit">
                      <i class="fas fa-edit"></i>
                    </a>
                    <a href="data_barang.php?hapus=<?= $row['id_barang']; ?>&token=<?= $_SESSION['csrf_token']; ?>" onclick="return confirm('Yakin hapus data?')" class="btn btn-sm badge-soft-danger" title="Hapus">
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
</div>

<!-- Modal Catat Stok Masuk (Gabungan) -->
<div class="modal fade" id="modalStokMasuk" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Catat Stok Masuk / Barang Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          
          <div class="mb-3">
            <label>Nama Barang</label>
            <input type="text" name="nama_barang" id="nama_barang" class="form-control" list="list_barang" oninput="autoFillBarang()" autocomplete="off" required>
            <datalist id="list_barang">
              <?php
              $js_barang = [];
              $resB = mysqli_query($koneksi, "SELECT * FROM barang");
              while($b = mysqli_fetch_assoc($resB)) {
                  echo "<option value=\"".h($b['nama_barang'])."\"></option>";
                  $js_barang[$b['nama_barang']] = [
                      'id_kategori' => $b['id_kategori'],
                      'harga' => $b['harga'],
                      'stok' => $b['stok']
                  ];
              }
              ?>
            </datalist>
            <small id="info_stok" class="text-primary mt-1 d-block fw-bold"></small>
          </div>

          <div class="mb-3">
            <label>Harga (Harga Jual)</label>
            <input type="number" name="harga" id="harga_barang" class="form-control" required>
          </div>

          <div class="mb-3">
            <label>Kategori</label>
            <select name="id_kategori" id="id_kategori" class="form-select">
              <option value="">-- Tanpa Kategori --</option>
              <?php
              $resK = mysqli_query($koneksi, "SELECT * FROM kategori");
              while($k = mysqli_fetch_assoc($resK)) echo "<option value='{$k['id_kategori']}'>".h($k['nama_kategori'])."</option>";
              ?>
            </select>
          </div>

          <div class="mb-3">
            <label>Supplier (Opsional)</label>
            <select name="id_supplier" class="form-select">
              <option value="">-- Tanpa Supplier --</option>
              <?php
              $resS = mysqli_query($koneksi, "SELECT * FROM supplier");
              while($s = mysqli_fetch_assoc($resS)) echo "<option value='{$s['id_supplier']}'>".h($s['nama_supplier'])."</option>";
              ?>
            </select>
          </div>

          <div class="mb-3">
            <label>Jumlah Masuk / Tambahan</label>
            <input type="number" name="jumlah" class="form-control" min="1" required>
          </div>

          <div class="mb-3">
            <label>Keterangan Tambahan</label>
            <textarea name="keterangan" class="form-control" placeholder="Contoh: Stok tiba bulan ini"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="tambah_stok" class="btn btn-primary">Simpan Stok</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  const dataBarang = <?= json_encode($js_barang) ?>;
  function autoFillBarang() {
      const val = document.getElementById('nama_barang').value;
      const info = document.getElementById('info_stok');
      const harga = document.getElementById('harga_barang');
      const kat = document.getElementById('id_kategori');

      if(dataBarang[val]) {
          info.innerHTML = '<i class="fa fa-info-circle"></i> Item ditemukan! Stok Saat ini: ' + dataBarang[val].stok + ' pcs';
          info.className = 'text-success mt-1 d-block fw-bold';
          harga.value = dataBarang[val].harga;
          kat.value = dataBarang[val].id_kategori;
      } else {
          info.innerHTML = '<i class="fa fa-info-circle"></i> Barang Baru (Info Stok saat ini disetel ke Kosong / Masuk Baru)';
          info.className = 'text-primary mt-1 d-block fw-bold';
          harga.value = '';
          kat.value = '';
      }
  }
</script>

<?php include '../includes/footer.php'; ?>