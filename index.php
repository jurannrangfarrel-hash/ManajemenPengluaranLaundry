<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$q = trim($_GET['q'] ?? '');
$katFilter = trim($_GET['kategori'] ?? '');
$stokFilter = trim($_GET['stok'] ?? '');

$katStmt = $pdo->query("SELECT kategori_barang_id, nama_kategori FROM kategori_barang ORDER BY kategori_barang_id");
$categories = $katStmt->fetchAll();

// Summary stats across all inventory
$allItems = $pdo->query("SELECT stok_saat_ini FROM barang")->fetchAll();
$totalJenis = count($allItems);
$totalStock = array_sum(array_map(fn($row) => (float)$row['stok_saat_ini'], $allItems));
$lowStock = count(array_filter($allItems, fn($row) => (float)$row['stok_saat_ini'] <= 10));

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(b.nama_barang ILIKE :q OR b.barang_id ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($katFilter !== '') {
    $where[] = "b.kategori_barang_id = :kat";
    $params[':kat'] = $katFilter;
}
if ($stokFilter === 'low') {
    $where[] = "b.stok_saat_ini <= 10";
}

$sql = "SELECT b.barang_id, b.kategori_barang_id, k.nama_kategori,
               b.nama_barang, b.satuan, b.stok_saat_ini
        FROM barang b
        LEFT JOIN kategori_barang k ON b.kategori_barang_id = k.kategori_barang_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY b.barang_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Inventaris Barang', 'Manajemen inventaris dan pengeluaran operasional', 'barang');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan inventaris">
      <div class="stat"><div class="stat-icon">&#9638;</div><div><strong><?= $totalJenis ?></strong><span>Total jenis barang</span></div></div>
      <div class="stat"><div class="stat-icon">&#8593;</div><div><strong><?= formatNumber($totalStock) ?></strong><span>Total stok tersedia</span></div></div>
      <div class="stat"><div class="stat-icon">&#9888;</div><div><strong><?= $lowStock ?></strong><span>Stok menipis (&le; 10)</span></div></div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Data Barang &amp; Stok</h2>
          <p>Daftar persediaan bahan operasional laundry</p>
        </div>
        <a href="create.php" class="btn btn-primary"><span aria-hidden="true">+</span> Tambah Barang</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau ID barang...">
        <select name="kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $kat): ?>
            <option value="<?= e($kat['kategori_barang_id']) ?>" <?= $katFilter === $kat['kategori_barang_id'] ? 'selected' : '' ?>>
              <?= e($kat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="stok">
          <option value="">Semua Status Stok</option>
          <option value="low" <?= $stokFilter === 'low' ? 'selected' : '' ?>>Stok Menipis (&le; 10)</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $katFilter !== '' || $stokFilter !== ''): ?>
          <a href="index.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Kategori</th>
              <th>Nama Barang</th>
              <th>Satuan</th>
              <th>Stok Saat Ini</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($items)): ?>
              <tr><td colspan="6" class="empty">Tidak ada data barang yang sesuai.</td></tr>
            <?php else: ?>
              <?php foreach ($items as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['barang_id']) ?></span></td>
                  <td><span class="category"><?= e($row['nama_kategori'] ?? $row['kategori_barang_id']) ?></span></td>
                  <td><strong><?= e($row['nama_barang']) ?></strong></td>
                  <td><?= e($row['satuan']) ?></td>
                  <td>
                    <?php $stock = (float)$row['stok_saat_ini']; ?>
                    <span class="stock <?= $stock <= 10 ? 'low' : 'ok' ?>"><?= formatNumber($stock) ?></span>
                  </td>
                  <td>
                    <div class="actions">
                      <a href="edit.php?id=<?= urlencode($row['barang_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="delete.php?id=<?= urlencode($row['barang_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Yakin ingin menghapus barang <?= e(addslashes($row['nama_barang'])) ?>?');">
                        Hapus
                      </a>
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
