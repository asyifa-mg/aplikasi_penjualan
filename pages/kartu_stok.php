<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';
include '../includes/header.php';

$id_barang_filter = isset($_GET['id_barang']) ? (int)$_GET['id_barang'] : 0;

if ($id_barang_filter > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT l.*, b.nama_barang 
                                      FROM log_stok l 
                                      JOIN barang b ON l.id_barang = b.id_barang 
                                      WHERE l.id_barang = ? 
                                      ORDER BY l.tanggal DESC, l.id_log DESC");
    mysqli_stmt_bind_param($stmt, "i", $id_barang_filter);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    // Tampilkan 100 aktivitas terakhir jika tidak ada filter barang khusus
    $data = mysqli_query($koneksi, "SELECT l.*, b.nama_barang 
                                    FROM log_stok l 
                                    JOIN barang b ON l.id_barang = b.id_barang 
                                    ORDER BY l.tanggal DESC, l.id_log DESC LIMIT 100");
}
?>

<div class="app-container">
  <?php include '../includes/navbar.php'; ?>
  <div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-history text-primary me-2"></i> Kartu Stok (Mutasi)</h2>
    </div>

    <div class="card shadow-sm mb-4 border-0">
      <div class="card-body">
        <form method="GET" class="row g-3 align-items-center">
          <div class="col-md-6">
            <label class="form-label text-muted fw-bold mb-1" style="font-size:0.85rem">Pilih Barang untuk Riwayat Spesifik:</label>
            <select name="id_barang" class="form-select border-primary" onchange="this.form.submit()">
              <option value="0">-- Lihat Semua Aktivitas Terbaru --</option>
              <?php
              $brg = mysqli_query($koneksi, "SELECT id_barang, nama_barang FROM barang ORDER BY nama_barang ASC");
              while($b = mysqli_fetch_assoc($brg)) {
                  $sel = ($b['id_barang'] == $id_barang_filter) ? 'selected' : '';
                  echo "<option value='{$b['id_barang']}' $sel>" . h($b['nama_barang']) . "</option>";
              }
              ?>
            </select>
          </div>
          <?php if($id_barang_filter > 0): ?>
          <div class="col-md-2 mt-auto">
            <a href="kartu_stok.php" class="btn btn-outline-secondary w-100 fw-bold">Reset</a>
          </div>
          <?php endif; ?>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive">
          <table id="dtKartuStok" class="table table-hover align-middle table-striped">
            <thead class="table-light text-muted">
              <tr>
                <th width="5%">#</th>
                <th width="15%">Waktu</th>
                <th width="20%">Nama Barang</th>
                <th class="text-center" width="10%">Jenis</th>
                <th class="text-center" width="10%">Mutasi</th>
                <th class="text-center" width="10%">Awal</th>
                <th class="text-center" width="10%">Akhir</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              if (mysqli_num_rows($data) > 0) {
                  while ($row = mysqli_fetch_assoc($data)) {
                      $isMasuk = ($row['jenis_transaksi'] == 'masuk');
                      $badge = $isMasuk ? '<span class="badge badge-soft-success w-100">MASUK</span>' : '<span class="badge badge-soft-danger w-100">KELUAR</span>';
                      
                      // Highlight Void activities
                      $isVoid = (stripos($row['keterangan'], 'Void') !== false);
                      $rowClass = $isVoid ? 'bg-light opacity-75' : '';
              ?>
              <tr class="<?= $rowClass ?>">
                <td class="text-muted small"><?= $no++; ?></td>
                <td class="small text-muted"><?= h(date('d M Y, H:i', strtotime($row['tanggal']))); ?></td>
                <td class="fw-bold"><?= h($row['nama_barang']); ?></td>
                <td class="text-center"><?= $badge; ?></td>
                <td class="text-center fw-bold <?= $isMasuk ? 'text-success' : 'text-danger' ?>">
                    <?= $isMasuk ? '+' : '-' ?> <?= h($row['jumlah']); ?>
                </td>
                <td class="text-center text-muted"><?= h($row['stok_awal']); ?></td>
                <td class="text-center"><span class="badge badge-soft-primary fw-bold"><?= h($row['stok_akhir']); ?></span></td>
                <td>
                    <div class="fw-bold small"><?= h($row['keterangan']); ?></div>
                    <div class="text-muted" style="font-size:0.7rem"><i class="fas fa-user-edit me-1"></i> <?= h($row['kasir']); ?></div>
                </td>
              </tr>
              <?php 
                  }
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    $('#dtKartuStok').DataTable({
        pageLength: 50,
        lengthMenu: [[25, 50, 100], [25, 50, 100]],
        ordering: false,
        language: {
            search: "Cari riwayat:",
            lengthMenu: "Tampil _MENU_",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ mutasi",
            paginate: { next: ">", previous: "<" }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
