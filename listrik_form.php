<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

$machines = $pdo->query("SELECT mesin_id, nama_mesin, daya_listrik_mesin FROM mesin ORDER BY mesin_id")->fetchAll();

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM penggunaan_listrik WHERE log_listrik_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: listrik.php?error=" . urlencode("Log listrik tidak ditemukan."));
        exit;
    }
    $log_id = $row['log_listrik_id'];
    $mesin_id = $row['mesin_id'];
    $durasi_menit = $row['durasi_menit'];
    $konsumsi_listrik = $row['konsumsi_listrik'];
} else {
    $log_id = generateNextId($pdo, 'penggunaan_listrik', 'log_listrik_id', 'LOG', 2);
    $mesin_id = '';
    $durasi_menit = '60';
    $konsumsi_listrik = '0';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $log_id = $isEdit ? $id : trim($_POST['log_listrik_id'] ?? '');
    $mesin_id = trim($_POST['mesin_id'] ?? '');
    $durasi_menit = filter_input(INPUT_POST, 'durasi_menit', FILTER_VALIDATE_INT);
    $konsumsi_raw = trim($_POST['konsumsi_listrik'] ?? '');
    $konsumsi_listrik = is_numeric($konsumsi_raw) ? (float)$konsumsi_raw : -1;

    if ($log_id === '' || $mesin_id === '') {
        $error = "Semua field wajib diisi.";
    } elseif ($durasi_menit === false || $durasi_menit <= 0) {
        $error = "Durasi menit harus bilangan bulat > 0.";
    } elseif ($konsumsi_listrik < 0) {
        $error = "Konsumsi listrik minimal 0 kWh.";
    } else {
        try {
            if ($isEdit) {
                $pdo->prepare("UPDATE penggunaan_listrik SET mesin_id = :mid, durasi_menit = :dur, konsumsi_listrik = :kwh WHERE log_listrik_id = :id")
                    ->execute([':mid' => $mesin_id, ':dur' => $durasi_menit, ':kwh' => $konsumsi_listrik, ':id' => $id]);
                header("Location: listrik.php?success=" . urlencode("Log listrik {$id} berhasil diperbarui."));
            } else {
                $pdo->prepare("INSERT INTO penggunaan_listrik (log_listrik_id, mesin_id, durasi_menit, konsumsi_listrik) VALUES (:id, :mid, :dur, :kwh)")
                    ->execute([':id' => $log_id, ':mid' => $mesin_id, ':dur' => $durasi_menit, ':kwh' => $konsumsi_listrik]);
                header("Location: listrik.php?success=" . urlencode("Log listrik {$log_id} berhasil dicatat."));
            }
            exit;
        } catch (PDOException $e) {
            $error = "Gagal menyimpan log listrik: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Log Listrik' : 'Catat Log Listrik', 'Pencatatan konsumsi listrik mesin', 'listrik', '<a href="listrik.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Log Penggunaan Listrik' : 'Catat Penggunaan Listrik' ?></h2>
          <p>Konsumsi kWh dapat dihitung otomatis dari daya mesin &times; durasi</p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="log_listrik_id">ID Log Listrik</label>
            <input id="log_listrik_id" type="text" name="log_listrik_id" value="<?= e($log_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="mesin_id">Mesin</label>
            <select id="mesin_id" name="mesin_id" onchange="calcKwh()" required>
              <option value="" data-watt="0">Pilih mesin</option>
              <?php foreach ($machines as $m): ?>
                <option value="<?= e($m['mesin_id']) ?>" data-watt="<?= (int)$m['daya_listrik_mesin'] ?>" <?= $mesin_id === $m['mesin_id'] ? 'selected' : '' ?>>
                  <?= e($m['mesin_id'] . ' - ' . $m['nama_mesin'] . ' (' . $m['daya_listrik_mesin'] . 'W)') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="durasi_menit">Durasi Pemakaian (Menit)</label>
            <input id="durasi_menit" type="number" min="1" name="durasi_menit" value="<?= e($durasi_menit) ?>" oninput="calcKwh()" required>
          </div>
          <div class="field">
            <label for="konsumsi_listrik">Konsumsi Listrik (kWh)</label>
            <input id="konsumsi_listrik" type="number" step="0.01" min="0" name="konsumsi_listrik" value="<?= e($konsumsi_listrik) ?>" required>
          </div>
        </div>
        <div class="form-actions">
          <a href="listrik.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Log' : 'Simpan Log' ?></button>
        </div>
      </form>
    </section>

    <script>
      function calcKwh() {
        const sel = document.getElementById('mesin_id');
        const watt = parseFloat(sel.options[sel.selectedIndex]?.dataset?.watt || '0');
        const menit = parseFloat(document.getElementById('durasi_menit').value || '0');
        if (watt > 0 && menit > 0) {
          const kwh = (watt * (menit / 60)) / 1000;
          document.getElementById('konsumsi_listrik').value = kwh.toFixed(2);
        }
      }
    </script>

<?php renderFooter(); ?>
