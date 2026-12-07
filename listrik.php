<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $pdo->prepare("DELETE FROM penggunaan_listrik WHERE log_listrik_id = :id")->execute([':id' => $id]);
            header("Location: listrik.php?success=" . urlencode("Log listrik berhasil dihapus."));
            exit;
        } catch (PDOException $e) {
            header("Location: listrik.php?error=" . urlencode("Gagal menghapus log listrik: " . $e->getMessage()));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$mesinFilter = trim($_GET['mesin'] ?? '');

$machines = $pdo->query("SELECT mesin_id, nama_mesin FROM mesin ORDER BY mesin_id")->fetchAll();
$summary = $pdo->query("SELECT COUNT(*) AS total_log, COALESCE(SUM(durasi_menit), 0) AS total_durasi, COALESCE(SUM(konsumsi_listrik), 0) AS total_kwh FROM penggunaan_listrik")->fetch();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(pl.log_listrik_id ILIKE :q OR m.nama_mesin ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($mesinFilter !== '') {
    $where[] = "pl.mesin_id = :mid";
    $params[':mid'] = $mesinFilter;
}

$sql = "SELECT pl.log_listrik_id, pl.mesin_id, m.nama_mesin, m.daya_listrik_mesin, pl.durasi_menit, pl.konsumsi_listrik
        FROM penggunaan_listrik pl
        LEFT JOIN mesin m ON pl.mesin_id = m.mesin_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY pl.log_listrik_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Penggunaan Listrik', 'Pemantauan durasi pemakaian dan konsumsi listrik (kWh) tiap mesin', 'listrik');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan penggunaan listrik">
      <div class="stat"><div class="stat-icon">&#9889;</div><div><strong><?= (int)$summary['total_log'] ?></strong><span>Total log pemakaian</span></div></div>
      <div class="stat"><div class="stat-icon">&#9201;</div><div><strong><?= formatNumber($summary['total_durasi']) ?> mnt</strong><span>Total durasi operasi</span></div></div>
      <div class="stat"><div class="stat-icon">&#9728;</div><div><strong><?= formatNumber($summary['total_kwh']) ?> kWh</strong><span>Total konsumsi listrik</span></div></div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Log Penggunaan Listrik Mesin</h2>
          <p>Pantau efisiensi dan konsumsi daya listrik masing-masing mesin</p>
        </div>
        <a href="listrik_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Catat Log Listrik</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID log atau nama mesin...">
        <select name="mesin">
          <option value="">Semua Mesin</option>
          <?php foreach ($machines as $m): ?>
            <option value="<?= e($m['mesin_id']) ?>" <?= $mesinFilter === $m['mesin_id'] ? 'selected' : '' ?>>
              <?= e($m['mesin_id'] . ' - ' . $m['nama_mesin']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $mesinFilter !== ''): ?>
          <a href="listrik.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID Log</th>
              <th>Mesin</th>
              <th>Daya Mesin</th>
              <th>Durasi</th>
              <th>Konsumsi Listrik</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($logs)): ?>
              <tr><td colspan="6" class="empty">Belum ada log penggunaan listrik.</td></tr>
            <?php else: ?>
              <?php foreach ($logs as $row): ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['log_listrik_id']) ?></span></td>
                  <td><strong><?= e($row['nama_mesin'] ?? $row['mesin_id']) ?></strong></td>
                  <td><?= (int)$row['daya_listrik_mesin'] ?> W</td>
                  <td><?= (int)$row['durasi_menit'] ?> menit</td>
                  <td><strong><?= formatNumber($row['konsumsi_listrik']) ?> kWh</strong></td>
                  <td>
                    <div class="actions">
                      <a href="listrik_form.php?id=<?= urlencode($row['log_listrik_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="listrik.php?action=delete&id=<?= urlencode($row['log_listrik_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus log listrik <?= e(addslashes($row['log_listrik_id'])) ?>?');">Hapus</a>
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
