<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}
include '../config/koneksi.php';

// Auto-migrate database (Silent Schema Update)
$checkCol = mysqli_query($koneksi, "SHOW COLUMNS FROM penjualan LIKE 'bayar'");
if (mysqli_num_rows($checkCol) == 0) {
    mysqli_query($koneksi, "ALTER TABLE penjualan ADD COLUMN metode_pembayaran VARCHAR(50) DEFAULT 'Tunai' AFTER kasir, ADD COLUMN diskon INT(11) DEFAULT 0 AFTER metode_pembayaran, ADD COLUMN bayar INT(11) DEFAULT 0 AFTER diskon, ADD COLUMN kembalian INT(11) DEFAULT 0 AFTER bayar");
}

$checkColType = mysqli_query($koneksi, "SHOW COLUMNS FROM penjualan LIKE 'tanggal'");
$colData = mysqli_fetch_assoc($checkColType);
if ($colData && strtolower($colData['Type']) == 'date') {
    mysqli_query($koneksi, "ALTER TABLE penjualan MODIFY COLUMN tanggal DATETIME NOT NULL");
}

$cek_guest = mysqli_query($koneksi, "SELECT id_pelanggan FROM pelanggan WHERE nama = 'Pelanggan Umum'");
if (mysqli_num_rows($cek_guest) == 0) {
    mysqli_query($koneksi, "INSERT INTO pelanggan (nama, alamat, no_hp) VALUES ('Pelanggan Umum', '-', '-')");
}

$checkColStatus = mysqli_query($koneksi, "SHOW COLUMNS FROM penjualan LIKE 'status'");
if (mysqli_num_rows($checkColStatus) == 0) {
    mysqli_query($koneksi, "ALTER TABLE penjualan ADD COLUMN status VARCHAR(20) DEFAULT 'Sukses' AFTER kasir, ADD COLUMN alasan_void TEXT DEFAULT NULL AFTER status");
}

// LOGIC UNTUK VOID TRANSAKSI
if (isset($_POST['action']) && $_POST['action'] == 'voidTrans') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }

    $id_penjualan = (int)$_POST['id_penjualan'];
    $alasan       = trim($_POST['alasan_void']);
    $kasir        = $_SESSION['username'];
    $tanggal_log  = date('Y-m-d H:i:s');
    
    // Cek status saat ini
    $cek = mysqli_query($koneksi, "SELECT status FROM penjualan WHERE id_penjualan = $id_penjualan");
    if ($dt_cek = mysqli_fetch_assoc($cek)) {
        if ($dt_cek['status'] == 'Sukses') {
            mysqli_begin_transaction($koneksi);
            try {
                // Update penjualan jadi Void
                $stmt_v = mysqli_prepare($koneksi, "UPDATE penjualan SET status = 'Void', alasan_void = ? WHERE id_penjualan = ?");
                mysqli_stmt_bind_param($stmt_v, "si", $alasan, $id_penjualan);
                mysqli_stmt_execute($stmt_v);
                
                // Ambil semua detail barang yang terlibat dalam transaksi ini
                $detail = mysqli_query($koneksi, "SELECT * FROM penjualan_detail WHERE id_penjualan = $id_penjualan");
                while ($det = mysqli_fetch_assoc($detail)) {
                    $id_brg = (int)$det['id_barang'];
                    $qty    = (int)$det['jumlah'];
                    
                    // Ambil stok sekarang
                    $s_cek = mysqli_query($koneksi, "SELECT stok, nama_barang FROM barang WHERE id_barang = $id_brg FOR UPDATE");
                    $b_cek = mysqli_fetch_assoc($s_cek);
                    $stok_awal = (int)$b_cek['stok'];
                    $stok_akhir = $stok_awal + $qty;
                    
                    // Kembalikan stok
                    mysqli_query($koneksi, "UPDATE barang SET stok = $stok_akhir WHERE id_barang = $id_brg");
                    
                    // Catat ke kartu stok
                    $ket = "Void Transaksi INV-" . $id_penjualan . " (" . $alasan . ")";
                    $stmt_log = mysqli_prepare($koneksi, "INSERT INTO log_stok (tanggal, id_barang, jenis_transaksi, jumlah, stok_awal, stok_akhir, keterangan, kasir) VALUES (?, ?, 'masuk', ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_log, "siiiiss", $tanggal_log, $id_brg, $qty, $stok_awal, $stok_akhir, $ket, $kasir);
                    mysqli_stmt_execute($stmt_log);
                }

                mysqli_commit($koneksi);
                $_SESSION['message'] = "<div class='alert alert-warning border-warning shadow-sm alert-dismissible fade show fw-bold'><i class='fas fa-ban text-danger'></i> Transaksi INV-$id_penjualan <b>berhasil Dibatalkan (Void)</b> dan stok otomatis telah dikembalikan ke tabel produk.<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
            } catch (Exception $e) {
                mysqli_rollback($koneksi);
                $_SESSION['message'] = "<div class='alert alert-danger'>Gagal memproses Void: " . h($e->getMessage()) . "</div>";
            }
        }
    }
    header("Location: data_penjualan.php");
    exit;
}

// Filter Spesifik Tanggal
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date   = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$sql = "SELECT p.*, pl.nama AS nama_pelanggan
        FROM penjualan p
        JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan";

if (!empty($start_date) && !empty($end_date)) {
    $sql .= " WHERE DATE(p.tanggal) BETWEEN '$start_date' AND '$end_date'";
} elseif (!empty($start_date)) {
    $sql .= " WHERE DATE(p.tanggal) >= '$start_date'";
} elseif (!empty($end_date)) {
    $sql .= " WHERE DATE(p.tanggal) <= '$end_date'";
}
$sql .= " ORDER BY p.id_penjualan DESC";

$data = mysqli_query($koneksi, $sql);

// Hitung total penjualan periode (Hanya yang Statusnya Sukses)
$total_penjualan = 0;
$total_transaksi = 0;
$rows = [];
while ($row = mysqli_fetch_assoc($data)) {
    if ($row['status'] === 'Sukses') {
        $total_penjualan += $row['total_harga'];
        $total_transaksi++;
    }
    $rows[] = $row;
}
?>

<?php include '../includes/header.php'; ?>

<div class="app-container">
  <?php include '../includes/navbar.php'; ?>

  <div class="content w-100">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
      <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-shopping-basket text-primary me-2"></i> Data Penjualan</h2>
      <?php if ($_SESSION['role'] == 'admin'): ?>
        <button class="btn btn-primary fw-bold shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
          <i class="fas fa-cash-register me-1"></i> Transaksi Kasir
        </button>
      <?php endif; ?>
    </div>

    <!-- Peringatan Alert -->
    <?php if(isset($_SESSION['message'])): ?>
      <?= $_SESSION['message']; unset($_SESSION['message']); ?>
    <?php endif; ?>

    <!-- Form Filter Tanggal (Spesifik) -->
    <div class="card shadow-sm mb-4 border-0 bg-white">
      <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label text-muted fw-bold mb-1" style="font-size: 0.85rem;">Tanggal Awal</label>
            <input type="date" name="start_date" class="form-control bg-light" value="<?= h($start_date) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label text-muted fw-bold mb-1" style="font-size: 0.85rem;">Tanggal Akhir</label>
            <input type="date" name="end_date" class="form-control bg-light" value="<?= h($end_date) ?>">
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-primary fw-bold"><i class="fas fa-search me-2"></i>Terapkan Filter</button>
            <a href="data_penjualan.php" class="btn btn-outline-secondary fw-bold ms-2"><i class="fas fa-sync-alt me-1"></i> Reset</a>
          </div>
        </form>
      </div>
    </div>
    
    <!-- Grand Total Ringkasan -->
    <div class="row mb-4">
      <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-left: 4px solid #198754 !important;">
          <div class="card-body py-3">
            <div class="row align-items-center">
              <div class="col-md-6 d-flex align-items-center">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width:48px; height:48px; background:rgba(25,135,84,0.1);">
                  <i class="fas fa-receipt text-success" style="font-size:1.2rem;"></i>
                </div>
                <div>
                  <p class="text-muted mb-0 fw-bold" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px;">Total Transaksi Valid</p>
                  <h4 class="fw-bold text-dark mb-0">
                    <?= number_format($total_transaksi, 0, ',', '.'); ?>
                    <small class="text-muted" style="font-size:0.8rem;">Struk</small>
                  </h4>
                </div>
              </div>
              <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <p class="text-muted mb-0 fw-bold" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px;">Grand Total Pendapatan</p>
                <h3 class="text-success fw-bold mb-0">
                  Rp <?= number_format($total_penjualan, 0, ',', '.'); ?>
                </h3>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabel Penjualan -->
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive">
          <!-- Gunakan ID dtPenjualan untuk mentarget inisiasi di jQuery -->
          <table id="dtPenjualan" class="table table-hover align-middle table-striped" style="width:100%">
            <thead class="table-light text-muted">
              <tr>
                <th class="text-center" width="8%">INV</th>
                <th width="15%">Waktu</th>
                <th width="20%">Pelanggan</th>
                <th width="18%">Total Akhir</th>
                <th width="12%">Status</th>
                <th class="text-center" width="15%">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($rows)) { foreach($rows as $row) { 
                $isVoid = ($row['status'] === 'Void');
                $rowClass = $isVoid ? 'text-decoration-line-through bg-light text-muted' : '';
                $textClass = $isVoid ? 'text-muted' : 'text-dark';
              ?>
                <tr class="<?= $rowClass ?>">
                  <td class="text-center fw-bold text-secondary">#<?= h($row['id_penjualan']); ?></td>
                  <td class="<?= $textClass ?>"><?= h(date('d-M-Y H:i', strtotime($row['tanggal']))); ?></td>
                  <td class="fw-bold <?= $textClass ?>"><?= h($row['nama_pelanggan']); ?></td>
                  <td>
                    <?php if($isVoid) { ?>
                        <span class="text-muted fw-bold">Rp <?= number_format($row['total_harga'],0,',','.'); ?></span>
                    <?php } else { ?>
                        <span class="text-success fw-bold">Rp <?= number_format($row['total_harga'],0,',','.'); ?></span>
                    <?php } ?>
                  </td>
                  <td>
                    <?php if($isVoid) { ?>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1"><i class="fas fa-ban me-1"></i> Dibatalakan</span>
                        <div style="font-size: 0.7rem; margin-top:4px;" class="text-dangerfst-italic" title="<?= h($row['alasan_void']) ?>">"<?= h(substr($row['alasan_void'],0,20)) ?>..."</div>
                    <?php } else { ?>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1"><i class="fas fa-check-circle me-1"></i> Sukses</span>
                    <?php } ?>
                  </td>
                  <td class="text-center text-nowrap">
                    <?php if(!$isVoid) { ?>
                      <!-- Tombol Cetak Struk -->
                      <a href="invoice.php?id=<?= $row['id_penjualan']; ?>" class="btn btn-sm badge-soft-primary me-1" title="Cetak Struk">
                        <i class="fas fa-print"></i>
                      </a>
                      
                      <!-- Tombol Batal/Void (Admin Only) -->
                      <?php if ($_SESSION['role'] == 'admin'): ?>
                        <button class="btn btn-sm badge-soft-danger" onclick="siapkanVoid(<?= $row['id_penjualan'] ?>)" data-bs-toggle="modal" data-bs-target="#modalVoidTransaction" title="Membatalkan Transaksi">
                          <i class="fas fa-ban"></i>
                        </button>
                      <?php endif; ?>

                    <?php } else { ?>
                      <!-- Tombol Bukti Void -->
                      <a href="invoice.php?id=<?= $row['id_penjualan']; ?>" class="btn btn-sm badge-soft-accent" title="Lihat Catatan Pembatalan">
                        <i class="fas fa-file-invoice"></i>
                      </a>
                    <?php } ?>
                  </td>
                </tr>
              <?php }} ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah Penjualan POS (Point of Sales) -->
<div class="modal fade" id="modalTambah" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <form method="POST" action="proses_penjualan.php" id="formPenjualan">
        <div class="modal-header border-bottom">
          <h5 class="modal-title fw-bold text-primary"><i class="fas fa-shopping-cart me-2"></i> Transaksi Penjualan Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body bg-light">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          
          <div class="card shadow-sm mb-3 border-0">
            <div class="card-body">
              <label class="form-label text-muted fw-bold" style="font-size:0.85rem">Pilih Pelanggan / Kasir Front Desk</label>
              <select name="id_pelanggan" class="form-select form-select-lg border-primary fw-bold" required style="font-size:1.1rem">
                <?php
                // ORDER BY agar Pelanggan Umum muncul paling atas (Guest checkout instan)
                $pelanggan = mysqli_query($koneksi, "SELECT * FROM pelanggan ORDER BY (nama='Pelanggan Umum') DESC, nama ASC");
                while($pl = mysqli_fetch_assoc($pelanggan)) {
                    $selected = ($pl['nama'] == 'Pelanggan Umum') ? 'selected' : '';
                    echo "<option value='{$pl['id_pelanggan']}' $selected>".h($pl['nama'])." - ".h($pl['no_hp'])."</option>";
                }
                ?>
              </select>
            </div>
          </div>

          <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-bold"><i class="fas fa-box text-primary me-2"></i> Keranjang Belanja</div>
            <div class="card-body bg-white" id="barang-wrapper">
              <div class="row mb-2 barang-row align-items-center">
                <div class="col-md-7 mb-2">
                  <select name="id_barang[]" class="form-select select-barang border-secondary" required>
                    <option value="" data-harga="0">-- Tambahkan Produk --</option>
                    <?php
                    $barang = mysqli_query($koneksi, "SELECT * FROM barang WHERE stok > 0");
                    while($b = mysqli_fetch_assoc($barang)) {
                        echo "<option value='{$b['id_barang']}' data-harga='{$b['harga']}'>{$b['nama_barang']} (Rp ".number_format($b['harga'],0,',','.')." | Sisa Stok: {$b['stok']})</option>";
                    }
                    ?>
                  </select>
                </div>
                <div class="col-md-3 mb-2">
                  <input type="number" name="jumlah[]" class="form-control input-qty border-secondary text-center fw-bold" min="1" required placeholder="Qty" value="1">
                </div>
                <div class="col-md-2 mb-2">
                  <button type="button" class="btn btn-outline-danger btn-sm btn-remove w-100 py-2"><i class="fas fa-trash"></i></button>
                </div>
              </div>
            </div>
            <div class="card-footer bg-white border-top-0 pt-0">
               <button type="button" id="btnTambahBarang" class="btn btn-outline-primary btn-sm fw-bold w-100 py-2 border-dashed"><i class="fas fa-plus me-1"></i> Tambah Item Lain</button>
            </div>
          </div>

          <div class="card shadow-sm border-0">
            <div class="card-body pb-1">
              <div class="row align-items-start">
                <div class="col-md-6 border-end pb-3">
                  <h6 class="fw-bold mb-3 text-secondary text-uppercase" style="font-size:0.8rem; letter-spacing:1px">Metode & Diskon</h6>
                  <div class="mb-3">
                    <label class="form-label fw-bold text-muted" style="font-size:0.9rem">Cara Bayar</label>
                    <select name="metode_pembayaran" class="form-select bg-light">
                      <option value="Tunai">Tunai / Cash</option>
                      <option value="Transfer Bank">Transfer Bank</option>
                      <option value="QRIS">QRIS / E-Wallet</option>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label fw-bold text-success" style="font-size:0.9rem">Potongan Harga (Rp)</label>
                    <input type="number" name="diskon" id="inputDiskon" class="form-control text-success bg-success bg-opacity-10 fw-bold border-success border-opacity-50" value="0" min="0" placeholder="0">
                  </div>
                </div>
                
                <div class="col-md-6 ps-md-4 pt-2">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted fw-bold" style="font-size:0.9rem">Total Keseluruhan</span>
                    <span id="labelTotal" data-total="0" class="fw-bold fs-4 text-dark">Rp 0</span>
                  </div>
                  <hr class="my-3 border-secondary border-opacity-25">
                  <div class="mb-2">
                    <label class="form-label fw-bold text-primary fs-6 mb-1">Diterima Kasir (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="bayar" id="inputBayar" class="form-control form-control-lg border-primary text-end shadow-sm" style="font-size:2.2rem; font-weight:800; background-color:#EFFAFD;" required placeholder="0" autocomplete="off" min="0">
                    <small id="errorBayar" class="text-danger d-none fw-bold mt-2 d-block bg-danger bg-opacity-10 p-2 rounded"><i class="fas fa-exclamation-triangle"></i> Uang pembayaran kurang dari Harga Total!</small>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary border-opacity-25">
                    <span class="text-muted fw-bold" style="font-size:0.9rem">KEMBALIAN</span>
                    <span id="labelKembalian" class="fw-bold text-success" style="font-size: 2rem;">Rp 0</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-white border-top-0 pt-3 pb-4 pe-4 shadow-sm">
          <button type="button" class="btn btn-light border px-4 py-2 fw-bold text-muted" data-bs-dismiss="modal">BATALKAN</button>
          <button type="submit" name="tambah" id="btnSimpanTrans" class="btn btn-primary px-5 py-2 fw-bold shadow ms-2" style="font-size:1.1rem; border-radius: 8px;" disabled><i class="fas fa-check-circle me-2"></i> BAYAR SEKARANG</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Validasi Void Transaksi -->
<div class="modal fade" id="modalVoidTransaction" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 shadow-lg">
      <form action="data_penjualan.php" method="POST">
        <div class="modal-header bg-danger text-white border-0">
          <h5 class="modal-title fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> Konfirmasi Void Transaksi</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body bg-light p-4">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
          <input type="hidden" name="action" value="voidTrans">
          <input type="hidden" name="id_penjualan" id="inputVoidId">
          
          <div class="alert alert-warning border-warning shadow-sm">
            <strong class="text-danger d-block mb-2">Peringatan Keras!</strong>
            Membatalkan (Void) invoice <b id="textLabelInvoice" class="text-dark"></b> akan mengembalikan seluruh kuantitas stok barang ke gudang dan membatalkan pendapatan kotor kasir.<br><b>Aksi ini akan dicatat dalam histori Log Stok secara permanen.</b>
          </div>

          <label class="form-label fw-bold mt-2">Alasan Pembatalan (Wajib) <span class="text-danger">*</span></label>
          <textarea name="alasan_void" class="form-control border-danger border-opacity-50" rows="3" required placeholder="Contoh: Kesalahan input quantity oleh kasir, atau Pelanggan tidak jadi beli saat bayar..."></textarea>
        </div>
        <div class="modal-footer bg-white border-0">
          <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-danger fw-bold shadow-sm px-4"><i class="fas fa-ban me-2"></i> Eksekusi Void (Batal)</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Logic Menempelkan ID Invoice ke Modal Void
function siapkanVoid(idInv) {
    document.getElementById('inputVoidId').value = idInv;
    document.getElementById('textLabelInvoice').innerText = "INV-" + idInv;
}

const wrapper = document.getElementById('barang-wrapper');

function formatRupiah(angka) {
  return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka || 0);
}

function hitungTotal() {
  let total = 0;
  const rows = wrapper.querySelectorAll('.barang-row');
  
  rows.forEach(row => {
    const selector = row.querySelector('.select-barang');
    const inputQty = row.querySelector('.input-qty');
    if (selector && inputQty) {
      const option = selector.options[selector.selectedIndex];
      const harga = parseInt(option.getAttribute('data-harga')) || 0;
      const qty = parseInt(inputQty.value) || 0;
      total += (harga * qty);
    }
  });

  const diskon = parseInt(document.getElementById('inputDiskon').value) || 0;
  const finalTotal = Math.max(0, total - diskon);

  const labelTotal = document.getElementById('labelTotal');
  labelTotal.innerText = formatRupiah(finalTotal);
  labelTotal.setAttribute('data-total', finalTotal);
  
  hitungKembalian(); // Hitung ulang kembalian otomatis jika bayar sudah terisi
}

function hitungKembalian() {
  const finalTotal = parseInt(document.getElementById('labelTotal').getAttribute('data-total')) || 0;
  const valBayar = document.getElementById('inputBayar').value;
  const bayar = valBayar === "" ? 0 : parseInt(valBayar);
  const kembalian = bayar - finalTotal;
  
  const labelKembalian = document.getElementById('labelKembalian');
  const errBayar = document.getElementById('errorBayar');
  const btnSimpan = document.getElementById('btnSimpanTrans');

  if (bayar > 0 && bayar < finalTotal) {
    labelKembalian.innerText = formatRupiah(kembalian);
    labelKembalian.className = 'fw-bold text-danger';
    errBayar.classList.remove('d-none');
    btnSimpan.disabled = true;
  } else {
    labelKembalian.innerText = formatRupiah(Math.max(0, kembalian));
    labelKembalian.className = 'fw-bold text-success';
    errBayar.classList.add('d-none');
    // Disable form if total is 0 to prevent empty transaction
    btnSimpan.disabled = finalTotal === 0 || bayar < finalTotal; 
  }
}

// Tombol cloning barang
document.getElementById('btnTambahBarang').addEventListener('click', function() {
  let row = wrapper.querySelector('.barang-row').cloneNode(true);
  row.querySelector('.input-qty').value = '1'; 
  row.querySelector('.select-barang').selectedIndex = 0;
  
  // Attach listeners 
  row.querySelector('.select-barang').addEventListener('change', hitungTotal);
  row.querySelector('.input-qty').addEventListener('input', hitungTotal);
  row.querySelector('.btn-remove').addEventListener('click', function() {
    if (wrapper.querySelectorAll('.barang-row').length > 1) {
      row.remove();
      hitungTotal();
    }
  });
  
  wrapper.appendChild(row);
  hitungTotal();
});

// Listener Event Pertama Form Kasir
document.querySelector('.select-barang').addEventListener('change', hitungTotal);
document.querySelector('.input-qty').addEventListener('input', hitungTotal);
document.querySelector('.btn-remove').addEventListener('click', function() {
  if (wrapper.querySelectorAll('.barang-row').length > 1) {
    this.closest('.barang-row').remove();
    hitungTotal();
  }
});
document.getElementById('inputDiskon').addEventListener('input', hitungTotal);
document.getElementById('inputBayar').addEventListener('input', hitungKembalian);

// Cegah submit form pakai enter
document.getElementById('formPenjualan').onkeypress = function(e) {
  var key = e.charCode || e.keyCode || 0;     
  if (key == 13 && e.target.nodeName !== 'TEXTAREA') {
    e.preventDefault();
  }
}

hitungTotal();

// Inisiasi Spesifik DataTables (Paginasi & Pencarian Tabel Penjualan)
document.addEventListener("DOMContentLoaded", function() {
    $('#dtPenjualan').DataTable({
        pageLength: 25, // Batasi 25 Data
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        ordering: false, // Disabling ordering since it's pre-ordered by newest
        language: {
            search: "Cari Data / Invoice:",
            lengthMenu: "Tampilkan _MENU_ transaksi per halaman",
            info: "Menampilkan transaksi ke-_START_ sampai _END_ dari Total _TOTAL_ baris",
            paginate: {
                first: "Awal",
                last: "Akhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            },
            emptyTable: "Belum ada catatan transaksi yang sesuai dengan filter / histori anda."
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>