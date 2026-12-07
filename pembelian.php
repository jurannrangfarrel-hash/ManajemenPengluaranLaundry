<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $pdo->beginTransaction();
            $detStmt = $pdo->prepare("SELECT barang_id, jumlah_beli FROM detail_pembelian WHERE pembelian_id = :id");
            $detStmt->execute([':id' => $id]);
            $details = $detStmt->fetchAll();

            $updStok = $pdo->prepare("UPDATE barang SET stok_saat_ini = stok_saat_ini - :jml WHERE barang_id = :bid AND stok_saat_ini >= :jml");
            foreach ($details as $d) {
                $updStok->execute([':jml' => $d['jumlah_beli'], ':bid' => $d['barang_id']]);
                if ($updStok->rowCount() === 0) {
                    throw new RuntimeException("Stok barang {$d['barang_id']} tidak mencukupi untuk membatalkan pembelian ini.");
                }
            }

            $delExp = $pdo->prepare("DELETE FROM pengeluaran_operasional WHERE pembelian_id = :id");
            $delExp->execute([':id' => $id]);

            $delPem = $pdo->prepare("DELETE FROM pembelian WHERE pembelian_id = :id");
            $delPem->execute([':id' => $id]);

            $pdo->commit();
            header("Location: pembelian.php?success=" . urlencode("Transaksi pembelian {$id} dihapus, stok & pengeluaran telah disesuaikan."));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: pembelian.php?error=" . urlencode("Gagal menghapus pembelian: " . $e->getMessage()));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$dari = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$detailId = trim($_GET['detail'] ?? '');

$summary = $pdo->query("SELECT COUNT(*) AS total_trx, COALESCE(SUM(total_biaya), 0) AS total_biaya FROM pembelian")->fetch();
$totalItemRow = $pdo->query("SELECT COALESCE(SUM(jumlah_beli), 0) AS total_item FROM detail_pembelian")->fetch();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(p.pembelian_id ILIKE :q OR s.nama_supplier ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($dari !== '') {
    $where[] = "p.tanggal_pembelian >= :dari";
    $params[':dari'] = $dari;
}
if ($sampai !== '') {
    $where[] = "p.tanggal_pembelian <= :sampai";
    $params[':sampai'] = $sampai;
}

$sql = "SELECT p.pembelian_id, p.supplier_id, s.nama_supplier, p.tanggal_pembelian, p.total_biaya,
               COUNT(d.barang_id) AS jumlah_jenis, COALESCE(SUM(d.jumlah_beli), 0) AS total_unit
        FROM pembelian p
        LEFT JOIN supplier s ON p.supplier_id = s.supplier_id
        LEFT JOIN detail_pembelian d ON p.pembelian_id = d.pembelian_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " GROUP BY p.pembelian_id, p.supplier_id, s.nama_supplier, p.tanggal_pembelian, p.total_biaya
          ORDER BY p.tanggal_pembelian DESC, p.pembelian_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

$detailHeader = null;
$detailItems = [];
if ($detailId !== '') {
    $hStmt = $pdo->prepare("SELECT p.*, s.nama_supplier FROM pembelian p LEFT JOIN supplier s ON p.supplier_id = s.supplier_id WHERE p.pembelian_id = :id");
    $hStmt->execute([':id' => $detailId]);
    $detailHeader = $hStmt->fetch();
    if ($detailHeader) {
        $iStmt = $pdo->prepare("SELECT d.*, b.nama_barang, b.satuan FROM detail_pembelian d LEFT JOIN barang b ON d.barang_id = b.barang_id WHERE d.pembelian_id = :id ORDER BY d.barang_id");
        $iStmt->execute([':id' => $detailId]);
        $detailItems = $iStmt->fetchAll();
    }
}

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Pembelian Barang', 'Transaksi pembelian stok ke supplier (otomatis update stok & pengeluaran)', 'pembelian');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan pembelian">
      <div class="stat"><div class="stat-icon">&#128722;</div><div><strong><?= (int)$summary['total_trx'] ?></strong><span>Total transaksi pembelian</span></div></div>
      <div class="stat"><div class="stat-icon">&#9638;</div><div><strong><?= formatNumber($totalItemRow['total_item']) ?></strong><span>Total unit dibeli</span></div></div>
      <div class="stat"><div class="stat-icon">&#8377;</div><div><strong><?= formatRupiah($summary['total_biaya']) ?></strong><span>Total biaya pembelian</span></div></div>
    </section>

    <?php if ($detailHeader): ?>
      <section class="card" style="margin-bottom: 20px;">
        <div class="card-header">
          <div>
            <h2>Rincian Pembelian <span class="id-badge"><?= e($detailHeader['pembelian_id']) ?></span></h2>
            <p>Supplier: <strong><?= e($detailHeader['nama_supplier']) ?></strong> &bull; Tanggal: <?= e($detailHeader['tanggal_pembelian']) ?></p>
          </div>
          <a href="pembelian.php" class="btn btn-secondary">Tutup Detail</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID Barang</th>
                <th>Nama Barang</th>
                <th>Jumlah Beli</th>
                <th>Harga Satuan</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($detailItems as $di): ?>
                <tr>
                  <td><span class="id-badge"><?= e($di['barang_id']) ?></span></td>
                  <td><strong><?= e($di['nama_barang']) ?></strong></td>
                  <td><?= formatNumber($di['jumlah_beli']) . ' ' . e($di['satuan']) ?></td>
                  <td><?= formatRupiah($di['harga_satuan']) ?></td>
                  <td><strong><?= formatRupiah($di['sub_total']) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Riwayat Pembelian Barang</h2>
          <p>Setiap pembelian otomatis menambah stok barang &amp; mencatat pengeluaran operasional</p>
        </div>
        <a href="pembelian_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Catat Pembelian</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID pembelian atau nama supplier...">
        <input type="date" name="dari" value="<?= e($dari) ?>" title="Dari tanggal">
        <input type="date" name="sampai" value="<?= e($sampai) ?>" title="Sampai tanggal">
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
          <a href="pembelian.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Tanggal</th>
              <th>Supplier</th>
              <th>Rincian</th>
              <th>Total Biaya</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($purchases)): ?>
              <tr><td colspan="6" class="empty">Belum ada data pembelian.</td></tr>
            <?php else: ?>
              <?php foreach ($purchases as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['pembelian_id']) ?></span></td>
                  <td><?= e($row['tanggal_pembelian']) ?></td>
                  <td><strong><?= e($row['nama_supplier'] ?? $row['supplier_id']) ?></strong></td>
                  <td><?= (int)$row['jumlah_jenis'] ?> jenis (<?= formatNumber($row['total_unit']) ?> unit)</td>
                  <td><strong><?= formatRupiah($row['total_biaya']) ?></strong></td>
                  <td>
                    <div class="actions">
                      <a href="pembelian.php?detail=<?= urlencode($row['pembelian_id']) ?>" class="btn btn-secondary btn-sm">Detail</a>
                      <a href="pembelian_form.php?id=<?= urlencode($row['pembelian_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="pembelian.php?action=delete&id=<?= urlencode($row['pembelian_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus pembelian <?= e(addslashes($row['pembelian_id'])) ?>? Stok barang dan catatan pengeluaran terkait akan ikut dibatalkan.');">Hapus</a>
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
