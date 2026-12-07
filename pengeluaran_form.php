<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

$pembelians = $pdo->query("SELECT p.pembelian_id, p.tanggal_pembelian, p.total_biaya, s.nama_supplier FROM pembelian p LEFT JOIN supplier s ON p.supplier_id = s.supplier_id ORDER BY p.pembelian_id DESC")->fetchAll();
$pemeliharaans = $pdo->query("SELECT pm.pemeliharaan_id, pm.tanggal_servis, pm.biaya_perawatan, m.nama_mesin FROM pemeliharaan_mesin pm LEFT JOIN mesin m ON pm.mesin_id = m.mesin_id ORDER BY pm.pemeliharaan_id DESC")->fetchAll();

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM pengeluaran_operasional WHERE pengeluaran_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: pengeluaran.php?error=" . urlencode("Data pengeluaran tidak ditemukan."));
        exit;
    }
    $pengeluaran_id = $row['pengeluaran_id'];
    $pembelian_id = $row['pembelian_id'] ?? '';
    $pemeliharaan_id = $row['pemeliharaan_id'] ?? '';
    $tanggal_pengeluaran = $row['tanggal_pengeluaran'];
    $kategori_pengeluaran = $row['kategori_pengeluaran'];
    $biaya = $row['biaya'];
} else {
    $pengeluaran_id = generateNextId($pdo, 'pengeluaran_operasional', 'pengeluaran_id', 'EXP', 2);
    $pembelian_id = '';
    $pemeliharaan_id = '';
    $tanggal_pengeluaran = date('Y-m-d');
    $kategori_pengeluaran = 'Biaya Utilitas & Listrik';
    $biaya = '0';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pengeluaran_id = $isEdit ? $id : trim($_POST['pengeluaran_id'] ?? '');
    $pembelian_id = trim($_POST['pembelian_id'] ?? '');
    $pemeliharaan_id = trim($_POST['pemeliharaan_id'] ?? '');
    $tanggal_pengeluaran = trim($_POST['tanggal_pengeluaran'] ?? '');
    $kategori_pengeluaran = trim($_POST['kategori_pengeluaran'] ?? '');
    $biaya_raw = trim($_POST['biaya'] ?? '');
    $biaya = is_numeric($biaya_raw) ? (int)round((float)$biaya_raw) : -1;

    if ($pengeluaran_id === '' || $tanggal_pengeluaran === '' || $kategori_pengeluaran === '') {
        $error = "ID, tanggal, dan kategori pengeluaran wajib diisi.";
    } elseif ($pembelian_id !== '' && $pemeliharaan_id !== '') {
        $error = "Pilih salah satu referensi saja (Pembelian atau Pemeliharaan), atau kosongkan keduanya.";
    } elseif ($biaya < 0) {
        $error = "Biaya minimal 0.";
    } else {
        try {
            $pemIdVal = $pemeliharaan_id !== '' ? $pemeliharaan_id : null;
            $pembIdVal = $pembelian_id !== '' ? $pembelian_id : null;

            if ($isEdit) {
                $pdo->prepare("UPDATE pengeluaran_operasional
                               SET pemeliharaan_id = :srv, pembelian_id = :pemb, tanggal_pengeluaran = :tgl, kategori_pengeluaran = :kat, biaya = :biaya
                               WHERE pengeluaran_id = :id")
                    ->execute([':srv' => $pemIdVal, ':pemb' => $pembIdVal, ':tgl' => $tanggal_pengeluaran, ':kat' => $kategori_pengeluaran, ':biaya' => $biaya, ':id' => $id]);
                header("Location: pengeluaran.php?success=" . urlencode("Pengeluaran {$id} berhasil diperbarui."));
            } else {
                $pdo->prepare("INSERT INTO pengeluaran_operasional (pengeluaran_id, pemeliharaan_id, pembelian_id, tanggal_pengeluaran, kategori_pengeluaran, biaya)
                               VALUES (:id, :srv, :pemb, :tgl, :kat, :biaya)")
                    ->execute([':id' => $pengeluaran_id, ':srv' => $pemIdVal, ':pemb' => $pembIdVal, ':tgl' => $tanggal_pengeluaran, ':kat' => $kategori_pengeluaran, ':biaya' => $biaya]);
                header("Location: pengeluaran.php?success=" . urlencode("Pengeluaran {$pengeluaran_id} berhasil dicatat."));
            }
            exit;
        } catch (PDOException $e) {
            $error = "Gagal menyimpan pengeluaran: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Pengeluaran' : 'Tambah Pengeluaran', 'Catat pengeluaran operasional usaha laundry', 'pengeluaran', '<a href="pengeluaran.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Pengeluaran Operasional' : 'Tambah Pengeluaran Operasional' ?></h2>
          <p>Untuk biaya listrik, air, gas, gaji, atau pengeluaran operasional lainnya</p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="pengeluaran_id">ID Pengeluaran</label>
            <input id="pengeluaran_id" type="text" name="pengeluaran_id" value="<?= e($pengeluaran_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="tanggal_pengeluaran">Tanggal Pengeluaran</label>
            <input id="tanggal_pengeluaran" type="date" name="tanggal_pengeluaran" value="<?= e($tanggal_pengeluaran) ?>" required>
          </div>
          <div class="field">
            <label for="kategori_pengeluaran">Kategori Pengeluaran</label>
            <input id="kategori_pengeluaran" type="text" name="kategori_pengeluaran" list="kategori-list" value="<?= e($kategori_pengeluaran) ?>" required>
            <datalist id="kategori-list">
              <option value="Biaya Utilitas &amp; Listrik">
              <option value="Biaya Air &amp; Gas">
              <option value="Pembelian Bahan Baku">
              <option value="Maintenance Mesin">
              <option value="Gaji Karyawan">
              <option value="Operasional Lainnya">
            </datalist>
          </div>
          <div class="field">
            <label for="biaya">Nominal Biaya (Rp)</label>
            <input id="biaya" type="number" min="0" name="biaya" value="<?= e($biaya) ?>" required>
          </div>
          <div class="field">
            <label for="pembelian_id">Ref. Pembelian (Opsional)</label>
            <select id="pembelian_id" name="pembelian_id">
              <option value="">— Tidak ada —</option>
              <?php foreach ($pembelians as $p): ?>
                <option value="<?= e($p['pembelian_id']) ?>" <?= $pembelian_id === $p['pembelian_id'] ? 'selected' : '' ?>>
                  <?= e($p['pembelian_id'] . ' (' . $p['tanggal_pembelian'] . ' - ' . formatRupiah($p['total_biaya']) . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="pemeliharaan_id">Ref. Pemeliharaan (Opsional)</label>
            <select id="pemeliharaan_id" name="pemeliharaan_id">
              <option value="">— Tidak ada —</option>
              <?php foreach ($pemeliharaans as $pm): ?>
                <option value="<?= e($pm['pemeliharaan_id']) ?>" <?= $pemeliharaan_id === $pm['pemeliharaan_id'] ? 'selected' : '' ?>>
                  <?= e($pm['pemeliharaan_id'] . ' (' . $pm['nama_mesin'] . ' - ' . formatRupiah($pm['biaya_perawatan']) . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-actions">
          <a href="pengeluaran.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Pengeluaran' : 'Simpan Pengeluaran' ?></button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
