<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

$barangs = $pdo->query("SELECT barang_id, nama_barang, satuan, stok_saat_ini FROM barang ORDER BY barang_id")->fetchAll();

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM penggunaan_barang WHERE penggunaan_barang_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: penggunaan_barang.php?error=" . urlencode("Catatan pemakaian tidak ditemukan."));
        exit;
    }
    $penggunaan_id = $row['penggunaan_barang_id'];
    $barang_id = $row['barang_id'];
    $tanggal_penggunaan = $row['tanggal_penggunaan'];
    $jumlah_pakai = $row['jumlah_pakai'];
} else {
    $penggunaan_id = generateNextId($pdo, 'penggunaan_barang', 'penggunaan_barang_id', 'PG', 2);
    $barang_id = '';
    $tanggal_penggunaan = date('Y-m-d');
    $jumlah_pakai = '1';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $penggunaan_id = $isEdit ? $id : trim($_POST['penggunaan_barang_id'] ?? '');
    $barang_id = trim($_POST['barang_id'] ?? '');
    $tanggal_penggunaan = trim($_POST['tanggal_penggunaan'] ?? '');
    $jumlah_raw = trim($_POST['jumlah_pakai'] ?? '');
    $jumlah_pakai = is_numeric($jumlah_raw) ? (float)$jumlah_raw : 0;

    if ($penggunaan_id === '' || $barang_id === '' || $tanggal_penggunaan === '') {
        $error = "Semua field wajib diisi.";
    } elseif ($jumlah_pakai <= 0) {
        $error = "Jumlah pakai harus lebih dari 0.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $oldStmt = $pdo->prepare("SELECT barang_id, jumlah_pakai FROM penggunaan_barang WHERE penggunaan_barang_id = :id");
                $oldStmt->execute([':id' => $id]);
                $old = $oldStmt->fetch();
                $pdo->prepare("UPDATE barang SET stok_saat_ini = stok_saat_ini + :jml WHERE barang_id = :bid")
                    ->execute([':jml' => $old['jumlah_pakai'], ':bid' => $old['barang_id']]);
            }

            $deduct = $pdo->prepare("UPDATE barang SET stok_saat_ini = stok_saat_ini - :jml WHERE barang_id = :bid AND stok_saat_ini >= :jml");
            $deduct->execute([':jml' => $jumlah_pakai, ':bid' => $barang_id]);
            if ($deduct->rowCount() === 0) {
                throw new RuntimeException("Stok barang tidak mencukupi untuk pemakaian ini.");
            }

            if ($isEdit) {
                $pdo->prepare("UPDATE penggunaan_barang SET barang_id = :bid, tanggal_penggunaan = :tgl, jumlah_pakai = :jml WHERE penggunaan_barang_id = :id")
                    ->execute([':bid' => $barang_id, ':tgl' => $tanggal_penggunaan, ':jml' => $jumlah_pakai, ':id' => $id]);
                $msg = "Catatan pemakaian {$id} diperbarui & stok disesuaikan.";
            } else {
                $pdo->prepare("INSERT INTO penggunaan_barang (penggunaan_barang_id, barang_id, tanggal_penggunaan, jumlah_pakai) VALUES (:id, :bid, :tgl, :jml)")
                    ->execute([':id' => $penggunaan_id, ':bid' => $barang_id, ':tgl' => $tanggal_penggunaan, ':jml' => $jumlah_pakai]);
                $msg = "Pemakaian {$penggunaan_id} dicatat & stok barang berkurang.";
            }

            $pdo->commit();
            header("Location: penggunaan_barang.php?success=" . urlencode($msg));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal menyimpan pemakaian: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Pemakaian' : 'Catat Pemakaian', 'Pemakaian bahan operasional', 'penggunaan_barang', '<a href="penggunaan_barang.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Pemakaian Barang' : 'Catat Pemakaian Barang' ?></h2>
          <p>Stok barang akan otomatis dikurangi sesuai jumlah pakai</p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="penggunaan_barang_id">ID Pemakaian</label>
            <input id="penggunaan_barang_id" type="text" name="penggunaan_barang_id" value="<?= e($penggunaan_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="tanggal_penggunaan">Tanggal Pemakaian</label>
            <input id="tanggal_penggunaan" type="date" name="tanggal_penggunaan" value="<?= e($tanggal_penggunaan) ?>" required>
          </div>
          <div class="field full">
            <label for="barang_id">Barang</label>
            <select id="barang_id" name="barang_id" required>
              <option value="">Pilih barang</option>
              <?php foreach ($barangs as $b): ?>
                <option value="<?= e($b['barang_id']) ?>" <?= $barang_id === $b['barang_id'] ? 'selected' : '' ?>>
                  <?= e($b['barang_id'] . ' - ' . $b['nama_barang'] . ' (Stok: ' . formatNumber($b['stok_saat_ini']) . ' ' . $b['satuan'] . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field full">
            <label for="jumlah_pakai">Jumlah Pakai</label>
            <input id="jumlah_pakai" type="number" step="any" min="0.01" name="jumlah_pakai" value="<?= e($jumlah_pakai) ?>" required>
          </div>
        </div>
        <div class="form-actions">
          <a href="penggunaan_barang.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Pemakaian' : 'Simpan Pemakaian' ?></button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
