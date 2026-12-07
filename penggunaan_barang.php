<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT barang_id, jumlah_pakai FROM penggunaan_barang WHERE penggunaan_barang_id = :id");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                $pdo->prepare("UPDATE barang SET stok_saat_ini = stok_saat_ini + :jml WHERE barang_id = :bid")
                    ->execute([':jml' => $row['jumlah_pakai'], ':bid' => $row['barang_id']]);
                $pdo->prepare("DELETE FROM penggunaan_barang WHERE penggunaan_barang_id = :id")
                    ->execute([':id' => $id]);
            }
            $pdo->commit();
            header("Location: penggunaan_barang.php?success=" . urlencode("Catatan pemakaian dihapus & stok barang dikembalikan."));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: penggunaan_barang.php?error=" . urlencode("Gagal menghapus: " . $e->getMessage()));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$dari = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');

$summary = $pdo->query("SELECT COUNT(*) AS total_log, COALESCE(SUM(jumlah_pakai), 0) AS total_pakai, COUNT(DISTINCT barang_id) AS jenis_barang FROM penggunaan_barang")->fetch();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(pb.penggunaan_barang_id ILIKE :q OR b.nama_barang ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($dari !== '') {
    $where[] = "pb.tanggal_penggunaan >= :dari";
    $params[':dari'] = $dari;
}
if ($sampai !== '') {
    $where[] = "pb.tanggal_penggunaan <= :sampai";
    $params[':sampai'] = $sampai;
}

$sql = "SELECT pb.penggunaan_barang_id, pb.barang_id, b.nama_barang, b.satuan, pb.tanggal_penggunaan, pb.jumlah_pakai
        FROM penggunaan_barang pb
        LEFT JOIN barang b ON pb.barang_id = b.barang_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY pb.tanggal_penggunaan DESC, pb.penggunaan_barang_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Pemakaian Barang', 'Pencatatan pemakaian bahan operasional (otomatis kurangi stok)', 'penggunaan_barang');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan pemakaian barang">
      <div class="stat"><div class="stat-icon">&#128221;</div><div><strong><?= (int)$summary['total_log'] ?></strong><span>Total catatan pemakaian</span></div></div>
      <div class="stat"><div class="stat-icon">&#8595;</div><div><strong><?= formatNumber($summary['total_pakai']) ?></strong><span>Total unit terpakai</span></div></div>
      <div class="stat"><div class="stat-icon">&#9638;</div><div><strong><?= (int)$summary['jenis_barang'] ?></strong><span>Jenis barang digunakan</span></div></div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Riwayat Pemakaian Barang</h2>
          <p>Setiap pemakaian otomatis mengurangi stok barang saat ini</p>
        </div>
        <a href="penggunaan_barang_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Catat Pemakaian</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID atau nama barang...">
        <input type="date" name="dari" value="<?= e($dari) ?>" title="Dari tanggal">
        <input type="date" name="sampai" value="<?= e($sampai) ?>" title="Sampai tanggal">
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
          <a href="penggunaan_barang.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Tanggal</th>
              <th>Nama Barang</th>
              <th>Jumlah Pakai</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($logs)): ?>
              <tr><td colspan="5" class="empty">Belum ada catatan pemakaian barang.</td></tr>
            <?php else: ?>
              <?php foreach ($logs as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['penggunaan_barang_id']) ?></span></td>
                  <td><?= e($row['tanggal_penggunaan']) ?></td>
                  <td><strong><?= e($row['nama_barang'] ?? $row['barang_id']) ?></strong></td>
                  <td><strong><?= formatNumber($row['jumlah_pakai']) ?></strong> <?= e($row['satuan']) ?></td>
                  <td>
                    <div class="actions">
                      <a href="penggunaan_barang_form.php?id=<?= urlencode($row['penggunaan_barang_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="penggunaan_barang.php?action=delete&id=<?= urlencode($row['penggunaan_barang_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus catatan <?= e(addslashes($row['penggunaan_barang_id'])) ?>? Stok barang akan dikembalikan.');">Hapus</a>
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
