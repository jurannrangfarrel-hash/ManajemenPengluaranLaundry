<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $pdo->prepare("DELETE FROM pengeluaran_operasional WHERE pengeluaran_id = :id")->execute([':id' => $id]);
            header("Location: pengeluaran.php?success=" . urlencode("Data pengeluaran {$id} berhasil dihapus."));
            exit;
        } catch (PDOException $e) {
            header("Location: pengeluaran.php?error=" . urlencode("Gagal menghapus pengeluaran: " . $e->getMessage()));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$katFilter = trim($_GET['kategori'] ?? '');
$dari = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');

$categories = $pdo->query("SELECT DISTINCT kategori_pengeluaran FROM pengeluaran_operasional ORDER BY kategori_pengeluaran")->fetchAll(PDO::FETCH_COLUMN);

$summary = $pdo->query("SELECT COUNT(*) AS total_trx, COALESCE(SUM(biaya), 0) AS total_biaya FROM pengeluaran_operasional")->fetch();
$utilSummary = $pdo->query("SELECT COALESCE(SUM(biaya), 0) AS total_utilitas FROM pengeluaran_operasional WHERE pembelian_id IS NULL AND pemeliharaan_id IS NULL")->fetch();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(eo.pengeluaran_id ILIKE :q OR eo.kategori_pengeluaran ILIKE :q OR COALESCE(eo.pembelian_id, '') ILIKE :q OR COALESCE(eo.pemeliharaan_id, '') ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($katFilter !== '') {
    $where[] = "eo.kategori_pengeluaran = :kat";
    $params[':kat'] = $katFilter;
}
if ($dari !== '') {
    $where[] = "eo.tanggal_pengeluaran >= :dari";
    $params[':dari'] = $dari;
}
if ($sampai !== '') {
    $where[] = "eo.tanggal_pengeluaran <= :sampai";
    $params[':sampai'] = $sampai;
}

$sql = "SELECT eo.*, s.nama_supplier, m.nama_mesin
        FROM pengeluaran_operasional eo
        LEFT JOIN pembelian p ON eo.pembelian_id = p.pembelian_id
        LEFT JOIN supplier s ON p.supplier_id = s.supplier_id
        LEFT JOIN pemeliharaan_mesin pm ON eo.pemeliharaan_id = pm.pemeliharaan_id
        LEFT JOIN mesin m ON pm.mesin_id = m.mesin_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY eo.tanggal_pengeluaran DESC, eo.pengeluaran_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$filteredTotal = array_sum(array_map(fn($r) => (int)$r['biaya'], $expenses));

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Pengeluaran Operasional', 'Rekap & pencatatan seluruh pengeluaran operasional usaha laundry', 'pengeluaran');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan pengeluaran operasional">
      <div class="stat"><div class="stat-icon">&#128179;</div><div><strong><?= (int)$summary['total_trx'] ?></strong><span>Total transaksi pengeluaran</span></div></div>
      <div class="stat"><div class="stat-icon">&#8377;</div><div><strong><?= formatRupiah($summary['total_biaya']) ?></strong><span>Total seluruh pengeluaran</span></div></div>
      <div class="stat"><div class="stat-icon">&#9889;</div><div><strong><?= formatRupiah($utilSummary['total_utilitas']) ?></strong><span>Biaya utilitas &amp; non-relasi</span></div></div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Data Pengeluaran Operasional</h2>
          <p>Menampilkan <?= count($expenses) ?> transaksi &bull; Total terfilter: <strong><?= formatRupiah($filteredTotal) ?></strong></p>
        </div>
        <a href="pengeluaran_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Tambah Pengeluaran</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID, kategori, atau ID referensi...">
        <select name="kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $kat): ?>
            <option value="<?= e($kat) ?>" <?= $katFilter === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="dari" value="<?= e($dari) ?>" title="Dari tanggal">
        <input type="date" name="sampai" value="<?= e($sampai) ?>" title="Sampai tanggal">
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $katFilter !== '' || $dari !== '' || $sampai !== ''): ?>
          <a href="pengeluaran.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Tanggal</th>
              <th>Kategori Pengeluaran</th>
              <th>Sumber / Referensi</th>
              <th>Biaya</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($expenses)): ?>
              <tr><td colspan="6" class="empty">Belum ada data pengeluaran operasional.</td></tr>
            <?php else: ?>
              <?php foreach ($expenses as $row): ?>
                <?php
                  if (!empty($row['pembelian_id'])) {
                      $sumber = 'Pembelian ' . $row['pembelian_id'] . ($row['nama_supplier'] ? ' (' . $row['nama_supplier'] . ')' : '');
                  } elseif (!empty($row['pemeliharaan_id'])) {
                      $sumber = 'Servis ' . $row['pemeliharaan_id'] . ($row['nama_mesin'] ? ' (' . $row['nama_mesin'] . ')' : '');
                  } else {
                      $sumber = 'Operasional Langsung';
                  }
                ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['pengeluaran_id']) ?></span></td>
                  <td><?= e($row['tanggal_pengeluaran']) ?></td>
                  <td><span class="category"><?= e($row['kategori_pengeluaran']) ?></span></td>
                  <td><?= e($sumber) ?></td>
                  <td><strong><?= formatRupiah($row['biaya']) ?></strong></td>
                  <td>
                    <div class="actions">
                      <a href="pengeluaran_form.php?id=<?= urlencode($row['pengeluaran_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="pengeluaran.php?action=delete&id=<?= urlencode($row['pengeluaran_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus pengeluaran <?= e(addslashes($row['pengeluaran_id'])) ?>?');">Hapus</a>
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
