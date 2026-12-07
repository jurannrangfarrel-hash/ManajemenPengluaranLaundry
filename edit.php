<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
if ($id === '') {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM barang WHERE barang_id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    header("Location: index.php?error=" . urlencode("Data barang tidak ditemukan."));
    exit;
}

$katStmt = $pdo->query("SELECT kategori_barang_id, nama_kategori FROM kategori_barang ORDER BY kategori_barang_id");
$categories = $katStmt->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori_barang_id = trim($_POST['kategori_barang_id'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $satuan = trim($_POST['satuan'] ?? '');
    $stok_raw = trim($_POST['stok_saat_ini'] ?? '');
    $stok_saat_ini = is_numeric($stok_raw) ? (float)$stok_raw : -1;

    if ($kategori_barang_id === '' || $nama_barang === '' || $satuan === '') {
        $error = "Semua field wajib diisi.";
    } elseif ($stok_saat_ini < 0) {
        $error = "Stok harus berupa angka minimal 0.";
    } else {
        try {
            $sql = "UPDATE barang
                    SET kategori_barang_id = :kat,
                        nama_barang = :nama,
                        satuan = :satuan,
                        stok_saat_ini = :stok
                    WHERE barang_id = :id";
            $upd = $pdo->prepare($sql);
            $upd->execute([
                ':kat' => $kategori_barang_id,
                ':nama' => $nama_barang,
                ':satuan' => $satuan,
                ':stok' => $stok_saat_ini,
                ':id' => $id,
            ]);
            header("Location: index.php?success=" . urlencode("Data barang berhasil diperbarui."));
            exit;
        } catch (PDOException $e) {
            $error = "Gagal mengupdate data: " . $e->getMessage();
        }
    }
}

renderHeader('Edit Barang', 'Edit data persediaan barang', 'barang', '<a href="index.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2>Edit Barang</h2>
          <p>Perbarui informasi <span class="id-badge"><?= e($item['barang_id']) ?></span></p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field full">
            <label for="kategori_barang_id">Kategori Barang</label>
            <select id="kategori_barang_id" name="kategori_barang_id" required>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= e($kat['kategori_barang_id']) ?>"
                  <?= $kat['kategori_barang_id'] === $item['kategori_barang_id'] ? 'selected' : '' ?>>
                  <?= e($kat['kategori_barang_id'] . ' - ' . $kat['nama_kategori']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label for="nama_barang">Nama Barang</label>
            <input id="nama_barang" type="text" name="nama_barang" value="<?= e($item['nama_barang']) ?>" required>
          </div>
          <div class="field">
            <label for="satuan">Satuan</label>
            <input id="satuan" type="text" name="satuan" value="<?= e($item['satuan']) ?>" required>
          </div>
          <div class="field">
            <label for="stok_saat_ini">Stok Saat Ini</label>
            <input id="stok_saat_ini" type="number" step="any" name="stok_saat_ini" min="0" value="<?= e($item['stok_saat_ini']) ?>" required>
          </div>
        </div>
        <div class="form-actions">
          <a href="index.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary">Update Barang</button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
