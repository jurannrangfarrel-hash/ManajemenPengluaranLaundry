<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $stmt = $pdo->prepare("DELETE FROM kategori_barang WHERE kategori_barang_id = :id");
            $stmt->execute([':id' => $id]);
            header("Location: kategori.php?success=" . urlencode("Kategori berhasil dihapus."));
            exit;
        } catch (PDOException $e) {
            header("Location: kategori.php?error=" . urlencode("Kategori tidak bisa dihapus karena masih digunakan oleh data barang."));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT k.kategori_barang_id, k.nama_kategori, COUNT(b.barang_id) AS jumlah_barang
        FROM kategori_barang k
        LEFT JOIN barang b ON b.kategori_barang_id = k.kategori_barang_id";
$params = [];
if ($q !== '') {
    $sql .= " WHERE k.nama_kategori ILIKE :q OR k.kategori_barang_id ILIKE :q";
    $params[':q'] = '%' . $q . '%';
}
$sql .= " GROUP BY k.kategori_barang_id, k.nama_kategori ORDER BY k.kategori_barang_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Kategori Barang', 'Kelola kategori barang inventaris', 'kategori');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Kategori Barang</h2>
          <p>Pengelompokan bahan operasional laundry</p>
        </div>
        <a href="kategori_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Tambah Kategori</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID atau nama kategori...">
        <button type="submit" class="btn btn-secondary">Cari</button>
        <?php if ($q !== ''): ?><a href="kategori.php" class="btn btn-secondary">Reset</a><?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID Kategori</th>
              <th>Nama Kategori</th>
              <th>Jumlah Barang</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($categories)): ?>
              <tr><td colspan="4" class="empty">Belum ada data kategori.</td></tr>
            <?php else: ?>
              <?php foreach ($categories as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['kategori_barang_id']) ?></span></td>
                  <td><strong><?= e($row['nama_kategori']) ?></strong></td>
                  <td><?= (int)$row['jumlah_barang'] ?> item</td>
                  <td>
                    <div class="actions">
                      <a href="kategori_form.php?id=<?= urlencode($row['kategori_barang_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="kategori.php?action=delete&id=<?= urlencode($row['kategori_barang_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus kategori <?= e(addslashes($row['nama_kategori'])) ?>?');">Hapus</a>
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
