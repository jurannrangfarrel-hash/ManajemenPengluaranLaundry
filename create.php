<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$katStmt = $pdo->query("SELECT kategori_barang_id, nama_kategori FROM kategori_barang ORDER BY kategori_barang_id");
$categories = $katStmt->fetchAll();

$suggestedId = generateNextId($pdo, 'barang', 'barang_id', 'B', 2);
$error = '';

$barang_id = $suggestedId;
$kategori_barang_id = '';
$nama_barang = '';
$satuan = '';
$stok_saat_ini = '0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barang_id = trim($_POST['barang_id'] ?? '');
    $kategori_barang_id = trim($_POST['kategori_barang_id'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $satuan = trim($_POST['satuan'] ?? '');
    $stok_raw = trim($_POST['stok_saat_ini'] ?? '');
    $stok_saat_ini = is_numeric($stok_raw) ? (float)$stok_raw : -1;

    if ($barang_id === '' || $kategori_barang_id === '' || $nama_barang === '' || $satuan === '') {
        $error = "Semua field wajib diisi.";
    } elseif ($stok_saat_ini < 0) {
        $error = "Stok harus berupa angka minimal 0.";
    } else {
        try {
            $sql = "INSERT INTO barang (barang_id, kategori_barang_id, nama_barang, satuan, stok_saat_ini)
                    VALUES (:id, :kat, :nama, :satuan, :stok)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id' => $barang_id,
                ':kat' => $kategori_barang_id,
                ':nama' => $nama_barang,
                ':satuan' => $satuan,
                ':stok' => $stok_saat_ini,
            ]);
            header("Location: index.php?success=" . urlencode("Barang berhasil ditambahkan."));
            exit;
        } catch (PDOException $e) {
            $error = "Gagal menyimpan data: " . $e->getMessage();
        }
    }
}

renderHeader('Tambah Barang', 'Tambah data persediaan barang', 'barang', '<a href="index.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div><h2>Tambah Barang Baru</h2><p>Lengkapi informasi barang dengan benar</p></div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="barang_id">ID Barang</label>
            <input id="barang_id" type="text" name="barang_id" value="<?= e($barang_id) ?>" placeholder="Contoh: B31" required>
          </div>
          <div class="field">
            <label for="kategori_barang_id">Kategori Barang</label>
            <select id="kategori_barang_id" name="kategori_barang_id" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= e($kat['kategori_barang_id']) ?>" <?= $kategori_barang_id === $kat['kategori_barang_id'] ? 'selected' : '' ?>>
                  <?= e($kat['kategori_barang_id'] . ' - ' . $kat['nama_kategori']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label for="nama_barang">Nama Barang</label>
            <input id="nama_barang" type="text" name="nama_barang" value="<?= e($nama_barang) ?>" placeholder="Contoh: Deterjen Cair Lavender" required>
          </div>
          <div class="field">
            <label for="satuan">Satuan</label>
            <input id="satuan" type="text" name="satuan" value="<?= e($satuan) ?>" placeholder="Liter / Kg / Botol / Pcs" required>
          </div>
          <div class="field">
            <label for="stok_saat_ini">Stok Saat Ini</label>
            <input id="stok_saat_ini" type="number" step="any" name="stok_saat_ini" min="0" value="<?= e($stok_saat_ini) ?>" required>
          </div>
        </div>
        <div class="form-actions">
          <a href="index.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary">Simpan Barang</button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
