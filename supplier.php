<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $stmt = $pdo->prepare("DELETE FROM supplier WHERE supplier_id = :id");
            $stmt->execute([':id' => $id]);
            header("Location: supplier.php?success=" . urlencode("Supplier berhasil dihapus."));
            exit;
        } catch (PDOException $e) {
            header("Location: supplier.php?error=" . urlencode("Supplier tidak bisa dihapus karena masih memiliki riwayat pembelian."));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT s.supplier_id, s.nama_supplier, s.no_telp_supplier, s.alamat_supplier,
               COUNT(p.pembelian_id) AS total_transaksi
        FROM supplier s
        LEFT JOIN pembelian p ON p.supplier_id = s.supplier_id";
$params = [];
if ($q !== '') {
    $sql .= " WHERE s.nama_supplier ILIKE :q OR s.supplier_id ILIKE :q OR s.alamat_supplier ILIKE :q";
    $params[':q'] = '%' . $q . '%';
}
$sql .= " GROUP BY s.supplier_id, s.nama_supplier, s.no_telp_supplier, s.alamat_supplier
          ORDER BY s.supplier_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Data Supplier', 'Kelola pemasok bahan operasional laundry', 'supplier');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Data Supplier</h2>
          <p>Daftar pemasok bahan dan perlengkapan laundry</p>
        </div>
        <a href="supplier_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Tambah Supplier</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama, ID, atau alamat supplier...">
        <button type="submit" class="btn btn-secondary">Cari</button>
        <?php if ($q !== ''): ?><a href="supplier.php" class="btn btn-secondary">Reset</a><?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Nama Supplier</th>
              <th>No. Telepon</th>
              <th>Alamat</th>
              <th>Transaksi</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($suppliers)): ?>
              <tr><td colspan="6" class="empty">Belum ada data supplier.</td></tr>
            <?php else: ?>
              <?php foreach ($suppliers as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['supplier_id']) ?></span></td>
                  <td><strong><?= e($row['nama_supplier']) ?></strong></td>
                  <td><?= e($row['no_telp_supplier']) ?></td>
                  <td class="wrap-cell"><?= e($row['alamat_supplier']) ?></td>
                  <td><?= (int)$row['total_transaksi'] ?>x</td>
                  <td>
                    <div class="actions">
                      <a href="supplier_form.php?id=<?= urlencode($row['supplier_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="supplier.php?action=delete&id=<?= urlencode($row['supplier_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus supplier <?= e(addslashes($row['nama_supplier'])) ?>?');">Hapus</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

<?php renderFooter(); ?>
