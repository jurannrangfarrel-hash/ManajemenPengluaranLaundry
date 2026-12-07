<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

$machines = $pdo->query("SELECT mesin_id, nama_mesin FROM mesin ORDER BY mesin_id")->fetchAll();

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM pemeliharaan_mesin WHERE pemeliharaan_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: pemeliharaan.php?error=" . urlencode("Data pemeliharaan tidak ditemukan."));
        exit;
    }
    $pemeliharaan_id = $row['pemeliharaan_id'];
    $mesin_id = $row['mesin_id'];
    $tanggal_servis = $row['tanggal_servis'];
    $jenis_perawatan = $row['jenis_perawatan'];
    $biaya_perawatan = $row['biaya_perawatan'];
} else {
    $pemeliharaan_id = generateNextId($pdo, 'pemeliharaan_mesin', 'pemeliharaan_id', 'SRV', 2);
    $mesin_id = '';
    $tanggal_servis = date('Y-m-d');
    $jenis_perawatan = '';
    $biaya_perawatan = '0';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pemeliharaan_id = $isEdit ? $id : trim($_POST['pemeliharaan_id'] ?? '');
    $mesin_id = trim($_POST['mesin_id'] ?? '');
    $tanggal_servis = trim($_POST['tanggal_servis'] ?? '');
    $jenis_perawatan = trim($_POST['jenis_perawatan'] ?? '');
    $biaya_raw = trim($_POST['biaya_perawatan'] ?? '');
    $biaya_perawatan = is_numeric($biaya_raw) ? (int)round((float)$biaya_raw) : -1;

    if ($pemeliharaan_id === '' || $mesin_id === '' || $tanggal_servis === '' || $jenis_perawatan === '') {
        $error = "Semua field wajib diisi.";
    } elseif ($biaya_perawatan < 0) {
        $error = "Biaya perawatan minimal 0.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $pdo->prepare("UPDATE pemeliharaan_mesin SET mesin_id = :mid, tanggal_servis = :tgl, jenis_perawatan = :jns, biaya_perawatan = :biaya WHERE pemeliharaan_id = :id")
                    ->execute([':mid' => $mesin_id, ':tgl' => $tanggal_servis, ':jns' => $jenis_perawatan, ':biaya' => $biaya_perawatan, ':id' => $id]);
                $pdo->prepare("UPDATE pengeluaran_operasional SET tanggal_pengeluaran = :tgl, biaya = :biaya WHERE pemeliharaan_id = :id")
                    ->execute([':tgl' => $tanggal_servis, ':biaya' => $biaya_perawatan, ':id' => $id]);
                $msg = "Data pemeliharaan {$id} & pengeluaran terkait diperbarui.";
            } else {
                $pdo->prepare("INSERT INTO pemeliharaan_mesin (pemeliharaan_id, mesin_id, tanggal_servis, jenis_perawatan, biaya_perawatan) VALUES (:id, :mid, :tgl, :jns, :biaya)")
                    ->execute([':id' => $pemeliharaan_id, ':mid' => $mesin_id, ':tgl' => $tanggal_servis, ':jns' => $jenis_perawatan, ':biaya' => $biaya_perawatan]);

                $expId = generateNextId($pdo, 'pengeluaran_operasional', 'pengeluaran_id', 'EXP', 2);
                $pdo->prepare("INSERT INTO pengeluaran_operasional (pengeluaran_id, pemeliharaan_id, pembelian_id, tanggal_pengeluaran, kategori_pengeluaran, biaya)
                               VALUES (:eid, :sid, NULL, :tgl, 'Maintenance Mesin', :biaya)")
                    ->execute([':eid' => $expId, ':sid' => $pemeliharaan_id, ':tgl' => $tanggal_servis, ':biaya' => $biaya_perawatan]);
                $msg = "Servis {$pemeliharaan_id} dicatat & masuk ke pengeluaran operasional.";
            }

            $pdo->commit();
            header("Location: pemeliharaan.php?success=" . urlencode($msg));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal menyimpan pemeliharaan: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Pemeliharaan' : 'Catat Pemeliharaan', 'Servis & perawatan mesin', 'pemeliharaan', '<a href="pemeliharaan.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Pemeliharaan Mesin' : 'Catat Pemeliharaan Mesin' ?></h2>
          <p>Biaya perawatan otomatis tercatat ke Pengeluaran Operasional</p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="pemeliharaan_id">ID Pemeliharaan</label>
            <input id="pemeliharaan_id" type="text" name="pemeliharaan_id" value="<?= e($pemeliharaan_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="tanggal_servis">Tanggal Servis</label>
            <input id="tanggal_servis" type="date" name="tanggal_servis" value="<?= e($tanggal_servis) ?>" required>
          </div>
          <div class="field full">
            <label for="mesin_id">Mesin</label>
            <select id="mesin_id" name="mesin_id" required>
              <option value="">Pilih mesin</option>
              <?php foreach ($machines as $m): ?>
                <option value="<?= e($m['mesin_id']) ?>" <?= $mesin_id === $m['mesin_id'] ? 'selected' : '' ?>>
                  <?= e($m['mesin_id'] . ' - ' . $m['nama_mesin']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="jenis_perawatan">Jenis Perawatan</label>
            <input id="jenis_perawatan" type="text" name="jenis_perawatan" value="<?= e($jenis_perawatan) ?>" placeholder="Contoh: Pembersihan Tabung Berkala" required>
          </div>
          <div class="field">
            <label for="biaya_perawatan">Biaya Perawatan (Rp)</label>
            <input id="biaya_perawatan" type="number" min="0" name="biaya_perawatan" value="<?= e($biaya_perawatan) ?>" required>
          </div>
        </div>
        <div class="form-actions">
          <a href="pemeliharaan.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Servis' : 'Simpan Servis' ?></button>
        </div>
      </form>
    </section>

<?php renderFooter(); ?>
