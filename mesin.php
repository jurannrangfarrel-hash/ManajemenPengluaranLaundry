<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

if (($_GET['action'] ?? '') === 'delete') {
    $id = trim($_GET['id'] ?? '');
    if ($id !== '') {
        try {
            $stmt = $pdo->prepare("DELETE FROM mesin WHERE mesin_id = :id");
            $stmt->execute([':id' => $id]);
            header("Location: mesin.php?success=" . urlencode("Data mesin berhasil dihapus."));
            exit;
        } catch (PDOException $e) {
            header("Location: mesin.php?error=" . urlencode("Mesin tidak bisa dihapus karena masih memiliki log listrik atau riwayat pemeliharaan."));
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$jenisFilter = trim($_GET['jenis'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$allMesin = $pdo->query("SELECT status_operasional_mesin FROM mesin")->fetchAll();
$totalMesin = count($allMesin);
$aktifMesin = count(array_filter($allMesin, fn($r) => strcasecmp((string)$r['status_operasional_mesin'], 'Aktif') === 0));
$rusakMesin = $totalMesin - $aktifMesin;

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(m.nama_mesin ILIKE :q OR m.mesin_id ILIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if ($jenisFilter === 'cuci') {
    $where[] = "mc.mesin_id IS NOT NULL";
} elseif ($jenisFilter === 'pengering') {
    $where[] = "mp.mesin_id IS NOT NULL";
} elseif ($jenisFilter === 'setrika') {
    $where[] = "sl.mesin_id IS NOT NULL";
}
if ($statusFilter !== '') {
    $where[] = "m.status_operasional_mesin = :st";
    $params[':st'] = $statusFilter;
}

$sql = "SELECT m.mesin_id, m.nama_mesin, m.daya_listrik_mesin, m.status_operasional_mesin,
               mc.kapasitas_mesin AS cuci_kapasitas, mc.tipe_drum,
               mp.kapasitas_mesin AS pengering_kapasitas, mp.suhu,
               sl.tipe_alas,
               CASE
                 WHEN mc.mesin_id IS NOT NULL THEN 'Mesin Cuci'
                 WHEN mp.mesin_id IS NOT NULL THEN 'Mesin Pengering'
                 WHEN sl.mesin_id IS NOT NULL THEN 'Setrika Listrik'
                 ELSE 'Umum'
               END AS jenis_mesin
        FROM mesin m
        LEFT JOIN mesin_cuci mc ON m.mesin_id = mc.mesin_id
        LEFT JOIN mesin_pengering mp ON m.mesin_id = mp.mesin_id
        LEFT JOIN setrika_listrik sl ON m.mesin_id = sl.mesin_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY m.mesin_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$machines = $stmt->fetchAll();

$flashError = getFlashError();
$flashSuccess = getFlashSuccess();

renderHeader('Data Mesin', 'Inventaris mesin cuci, mesin pengering, dan setrika listrik', 'mesin');
?>

    <?php if ($flashError !== ''): ?><p class="error"><?= e($flashError) ?></p><?php endif; ?>
    <?php if ($flashSuccess !== ''): ?><p class="success"><?= e($flashSuccess) ?></p><?php endif; ?>

    <section class="stats" aria-label="Ringkasan mesin">
      <div class="stat"><div class="stat-icon">&#9881;</div><div><strong><?= $totalMesin ?></strong><span>Total unit mesin</span></div></div>
      <div class="stat"><div class="stat-icon">&#10004;</div><div><strong><?= $aktifMesin ?></strong><span>Mesin aktif</span></div></div>
      <div class="stat"><div class="stat-icon">&#9888;</div><div><strong><?= $rusakMesin ?></strong><span>Rusak / non-aktif</span></div></div>
    </section>

    <section class="card">
      <div class="card-header">
        <div>
          <h2>Daftar Mesin Operasional</h2>
          <p>Superclass mesin beserta spesifikasi tiap jenis mesin (subclass)</p>
        </div>
        <a href="mesin_form.php" class="btn btn-primary"><span aria-hidden="true">+</span> Tambah Mesin</a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari ID atau nama mesin...">
        <select name="jenis">
          <option value="">Semua Jenis Mesin</option>
          <option value="cuci" <?= $jenisFilter === 'cuci' ? 'selected' : '' ?>>Mesin Cuci</option>
          <option value="pengering" <?= $jenisFilter === 'pengering' ? 'selected' : '' ?>>Mesin Pengering</option>
          <option value="setrika" <?= $jenisFilter === 'setrika' ? 'selected' : '' ?>>Setrika Listrik</option>
        </select>
        <select name="status">
          <option value="">Semua Status</option>
          <option value="Aktif" <?= $statusFilter === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="Rusak" <?= $statusFilter === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
          <option value="Nonaktif" <?= $statusFilter === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q !== '' || $jenisFilter !== '' || $statusFilter !== ''): ?>
          <a href="mesin.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Nama Mesin</th>
              <th>Jenis</th>
              <th>Daya</th>
              <th>Spesifikasi Khusus</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($machines)): ?>
              <tr><td colspan="7" class="empty">Belum ada data mesin.</td></tr>
            <?php else: ?>
              <?php foreach ($machines as $row): ?>
                <?php
                  $spec = '-';
                  if ($row['jenis_mesin'] === 'Mesin Cuci') {
                      $spec = formatNumber($row['cuci_kapasitas']) . ' Kg • Drum ' . $row['tipe_drum'];
                  } elseif ($row['jenis_mesin'] === 'Mesin Pengering') {
                      $spec = formatNumber($row['pengering_kapasitas']) . ' Kg • Suhu ' . formatNumber($row['suhu']) . '°C';
                  } elseif ($row['jenis_mesin'] === 'Setrika Listrik') {
                      $spec = 'Alas: ' . $row['tipe_alas'];
                  }
                  $isAktif = strcasecmp((string)$row['status_operasional_mesin'], 'Aktif') === 0;
                ?>
                <tr>
                  <td><span class="id-badge"><?= e($row['mesin_id']) ?></span></td>
                  <td><strong><?= e($row['nama_mesin']) ?></strong></td>
                  <td><span class="category"><?= e($row['jenis_mesin']) ?></span></td>
                  <td><?= (int)$row['daya_listrik_mesin'] ?> W</td>
                  <td><?= e($spec) ?></td>
                  <td><span class="stock <?= $isAktif ? 'ok' : 'low' ?>"><?= e($row['status_operasional_mesin']) ?></span></td>
                  <td>
                    <div class="actions">
                      <a href="mesin_form.php?id=<?= urlencode($row['mesin_id']) ?>" class="btn btn-edit">Edit</a>
                      <a href="mesin.php?action=delete&id=<?= urlencode($row['mesin_id']) ?>"
                         class="btn btn-delete"
                         onclick="return confirm('Hapus mesin <?= e(addslashes($row['nama_mesin'])) ?>?');">Hapus</a>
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
