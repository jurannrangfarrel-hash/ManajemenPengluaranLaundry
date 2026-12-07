<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM supplier WHERE supplier_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: supplier.php?error=" . urlencode("Supplier tidak ditemukan."));
        exit;
    }
    $supplier_id = $row['supplier_id'];
    $nama_supplier = $row['nama_supplier'];
    $no_telepon = $row['no_telp_supplier'];
    $alamat = $row['alamat_supplier'];
} else {
    $supplier_id = generateNextId($pdo, 'supplier', 'supplier_id', 'SUP', 2);
    $nama_supplier = '';
    $no_telepon = '';
    $alamat = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = $isEdit ? $id : trim($_POST['supplier_id'] ?? '');
    $nama_supplier = trim($_POST['nama_supplier'] ?? '');
    $no_telepon = trim($_POST['no_telp_supplier'] ?? '');
    $alamat = trim($_POST['alamat_supplier'] ?? '');

    if ($supplier_id === '' || $nama_supplier === '' || $no_telepon === '' || $alamat === '') {
        $error = "Semua field wajib diisi.";
    } else {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE supplier SET nama_supplier = :nama, no_telp_supplier = :telp, alamat_supplier = :alamat WHERE supplier_id = :id");
                $stmt->execute([':nama' => $nama_supplier, ':telp' => $no_telepon, ':alamat' => $alamat, ':id' => $id]);
                header("Location: supplier.php?success=" . urlencode("Data supplier berhasil diperbarui."));
            } else {
                $stmt = $pdo->prepare("INSERT INTO supplier (supplier_id, nama_supplier, no_telp_supplier, alamat_supplier) VALUES (:id, :nama, :telp, :alamat)");
                $stmt->execute([':id' => $supplier_id, ':nama' => $nama_supplier, ':telp' => $no_telepon, ':alamat' => $alamat]);
                header("Location: supplier.php?success=" . urlencode("Supplier berhasil ditambahkan."));
            }
            exit;
        } catch (PDOException $e) {
            $error = "Gagal menyimpan supplier: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Supplier' : 'Tambah Supplier', 'Kelola data pemasok', 'supplier', '<a href="supplier.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Supplier' : 'Tambah Supplier Baru' ?></h2>
          <p><?= $isEdit ? 'Perbarui data supplier ' . e($id) : 'Tambahkan data pemasok bahan laundry' ?></p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="supplier_id">ID Supplier</label>
            <input id="supplier_id" type="text" name="supplier_id" value="<?= e($supplier_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="no_telp_supplier">No. Telepon</label>
            <input id="no_telp_supplier" type="text" name="no_telp_supplier" value="<?= e($no_telepon) ?>" placeholder="081234567890" required>
          </div>
          <div class="field full">
            <label for="nama_supplier">Nama Supplier</label>
            <input id="nama_supplier" type="text" name="nama_supplier" value="<?= e($nama_supplier) ?>" placeholder="Contoh: PT Kimia Laundry Nusantara" required>
          </div>
          <div class="field full">
            <label for="alamat_supplier">Alamat</label>
            <input id="alamat_supplier" type="text" name="alamat_supplier" value="<?= e($alamat) ?>" placeholder="Jl. ..." required>
          </div>
        </div>
        <div class="form-actions">
          <a href="supplier.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Supplier' : 'Simpan Supplier' ?></button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
