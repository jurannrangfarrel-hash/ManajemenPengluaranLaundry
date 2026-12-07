<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM pengeluaran_operasional WHERE pemeliharaan_id = :id")->execute([':id' => $id]);
            $pdo->prepare("DELETE FROM pemeliharaan_mesin WHERE pemeliharaan_id = :id")->execute([':id' => $id]);
            $pdo->commit();
            header("Location: pemeliharaan.php?success=" . urlencode("Data pemeliharaan {$id} & pengeluaran terkait berhasil dihapus."));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            header("Location: pemeliharaan.php?error=" . urlencode("Gagal menghapus: " . $e->getMessage()));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$dari = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');

$summary = $pdo->query("SELECT COUNT(*) AS total_servis, COALESCE(SUM(biaya_perawatan), 0) AS total_biaya, COUNT(DISTINCT mesin_id) AS mesin_diservis FROM pemeliharaan_mesin")->fetch();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(pm.pemeliharaan_id ILIKE :q OR m.nama_mesin ILIKE :q OR pm.jenis_perawatan ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($dari !== '') {
    $where[] = "pm.tanggal_servis >= :dari";
    $params[':dari'] = $dari;
}
if ($sampai !== '') {
    $where[] = "pm.tanggal_servis <= :sampai";
    $params[':sampai'] = $sampai;
}

$sql = "SELECT pm.pemeliharaan_id, pm.mesin_id, m.nama_mesin, pm.tanggal_servis, pm.jenis_perawatan, pm.biaya_perawatan
        FROM pemeliharaan_mesin pm
        LEFT JOIN mesin m ON pm.mesin_id = m.mesin_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY pm.tanggal_servis DESC, pm.pemeliharaan_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Pemeliharaan Mesin', 'Riwayat servis & perawatan mesin (otomatis tercatat di pengeluaran)', 'pemeliharaan');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan pemeliharaan">
      <div class="stat"><div class="stat-icon">&#128295;</div><div><strong><?= (int)$summary['total_servis'] ?></strong><span>Total riwayat servis</span></div></div>
      <div class="stat"><div class="stat-icon">&#9881;</div><div><strong><?= (int)$summary['mesin_diservis'] ?></strong><span>Unit mesin diservis</span></div></div>
      <div class="stat"><div class="stat-icon">&#8377;</div><div><strong><?= formatRupiah($summary['total_biaya']) ?></strong><span>Total biaya perawatan</span></div></div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Riwayat Pemeliharaan Mesin</h2>
          <p>Setiap pencatatan servis otomatis membuat entri di Pengeluaran Operasional</p>
        </div>
        <a href="pemeliharaan_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Catat Servis</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID, nama mesin, atau jenis perawatan...">
        <input type="date" name="dari" value="<?= e($dari) ?>" title="Dari tanggal">
        <input type="date" name="sampai" value="<?= e($sampai) ?>" title="Sampai tanggal">
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $dari !== '' || $sampai !== ''): ?>
          <a href="pemeliharaan.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Tanggal Servis</th>
              <th>Mesin</th>
              <th>Jenis Perawatan</th>
              <th>Biaya Perawatan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="6" class="empty">Belum ada data pemeliharaan mesin.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['pemeliharaan_id']) ?></span></td>
                  <td><?= e($row['tanggal_servis']) ?></td>
                  <td><strong><?= e($row['nama_mesin'] ?? $row['mesin_id']) ?></strong></td>
                  <td><?= e($row['jenis_perawatan']) ?></td>
                  <td><strong><?= formatRupiah($row['biaya_perawatan']) ?></strong></td>
                  <td>
                    <div class="actions">
                      <a href="pemeliharaan_form.php?id=<?= urlencode($row['pemeliharaan_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="pemeliharaan.php?action=delete&id=<?= urlencode($row['pemeliharaan_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus servis <?= e(addslashes($row['pemeliharaan_id'])) ?>? Catatan pengeluaran terkait juga akan dihapus.');">Hapus</a>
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
