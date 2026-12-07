<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM kategori_barang WHERE kategori_barang_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: kategori.php?error=" . urlencode("Kategori tidak ditemukan."));
        exit;
    }
    $kategori_id = $row['kategori_barang_id'];
    $nama_kategori = $row['nama_kategori'];
} else {
    $kategori_id = generateNextId($pdo, 'kategori_barang', 'kategori_barang_id', 'KB', 2);
    $nama_kategori = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori_id = $isEdit ? $id : trim($_POST['kategori_barang_id'] ?? '');
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');

    if ($kategori_id === '' || $nama_kategori === '') {
        $error = "Semua field wajib diisi.";
    } else {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE kategori_barang SET nama_kategori = :nama WHERE kategori_barang_id = :id");
                $stmt->execute([':nama' => $nama_kategori, ':id' => $id]);
                header("Location: kategori.php?success=" . urlencode("Kategori berhasil diperbarui."));
            } else {
                $stmt = $pdo->prepare("INSERT INTO kategori_barang (kategori_barang_id, nama_kategori) VALUES (:id, :nama)");
                $stmt->execute([':id' => $kategori_id, ':nama' => $nama_kategori]);
                header("Location: kategori.php?success=" . urlencode("Kategori berhasil ditambahkan."));
            }
            exit;
        } catch (PDOException $e) {
            $error = "Gagal menyimpan kategori: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Kategori' : 'Tambah Kategori', 'Kelola kategori barang', 'kategori', '<a href="kategori.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h2>
          <p><?= $isEdit ? 'Perbarui kategori ' . e($id) : 'Tambahkan kategori baru untuk inventaris' ?></p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="kategori_barang_id">ID Kategori</label>
            <input id="kategori_barang_id" type="text" name="kategori_barang_id" value="<?= e($kategori_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="nama_kategori">Nama Kategori</label>
            <input id="nama_kategori" type="text" name="nama_kategori" value="<?= e($nama_kategori) ?>" placeholder="Contoh: Deterjen & Pembersih" required>
          </div>
        </div>
        <div class="form-actions">
          <a href="kategori.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Kategori' : 'Simpan Kategori' ?></button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
