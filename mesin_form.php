<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

$mesin_id = generateNextId($pdo, 'mesin', 'mesin_id', 'M', 2);
$nama_mesin = '';
$daya_listrik = '1000';
$status_operasional = 'Aktif';
$jenis = 'cuci';
$kapasitas = '10';
$tipe_drum = 'Stainless Steel';
$suhu = '75';
$tipe_alas = 'Teflon Anti Lengket';

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM mesin WHERE mesin_id = :id");
    $stmt->execute([':id' => $id]);
    $m = $stmt->fetch();
    if (!$m) {
        header("Location: mesin.php?error=" . urlencode("Data mesin tidak ditemukan."));
        exit;
    }
    $mesin_id = $m['mesin_id'];
    $nama_mesin = $m['nama_mesin'];
    $daya_listrik = $m['daya_listrik_mesin'];
    $status_operasional = $m['status_operasional_mesin'];

    $mc = $pdo->prepare("SELECT * FROM mesin_cuci WHERE mesin_id = :id");
    $mc->execute([':id' => $id]);
    if ($r = $mc->fetch()) {
        $jenis = 'cuci';
        $kapasitas = $r['kapasitas_mesin'];
        $tipe_drum = $r['tipe_drum'];
    } else {
        $mp = $pdo->prepare("SELECT * FROM mesin_pengering WHERE mesin_id = :id");
        $mp->execute([':id' => $id]);
        if ($r = $mp->fetch()) {
            $jenis = 'pengering';
            $kapasitas = $r['kapasitas_mesin'];
            $suhu = $r['suhu'];
        } else {
            $sl = $pdo->prepare("SELECT * FROM setrika_listrik WHERE mesin_id = :id");
            $sl->execute([':id' => $id]);
            if ($r = $sl->fetch()) {
                $jenis = 'setrika';
                $tipe_alas = $r['tipe_alas'];
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mesin_id = $isEdit ? $id : trim($_POST['mesin_id'] ?? '');
    $nama_mesin = trim($_POST['nama_mesin'] ?? '');
    $daya_listrik = filter_input(INPUT_POST, 'daya_listrik_mesin', FILTER_VALIDATE_INT);
    $status_operasional = trim($_POST['status_operasional_mesin'] ?? '');
    $jenis = trim($_POST['jenis'] ?? 'cuci');
    $kapasitas = trim($_POST['kapasitas_mesin'] ?? '');
    $tipe_drum = trim($_POST['tipe_drum'] ?? '');
    $suhu = trim($_POST['suhu'] ?? '');
    $tipe_alas = trim($_POST['tipe_alas'] ?? '');

    if ($mesin_id === '' || $nama_mesin === '' || $status_operasional === '') {
        $error = "Semua field utama mesin wajib diisi.";
    } elseif ($daya_listrik === false || $daya_listrik <= 0) {
        $error = "Daya listrik harus bilangan bulat > 0.";
    } elseif ($jenis === 'cuci' && (!is_numeric($kapasitas) || $tipe_drum === '')) {
        $error = "Kapasitas dan tipe drum wajib diisi untuk Mesin Cuci.";
    } elseif ($jenis === 'pengering' && (!is_numeric($kapasitas) || !is_numeric($suhu))) {
        $error = "Kapasitas dan suhu wajib diisi untuk Mesin Pengering.";
    } elseif ($jenis === 'setrika' && $tipe_alas === '') {
        $error = "Tipe alas wajib diisi untuk Setrika Listrik.";
    } else {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $pdo->prepare("UPDATE mesin SET nama_mesin = :nama, daya_listrik_mesin = :daya, status_operasional_mesin = :st WHERE mesin_id = :id")
                    ->execute([':nama' => $nama_mesin, ':daya' => $daya_listrik, ':st' => $status_operasional, ':id' => $id]);
                $pdo->prepare("DELETE FROM mesin_cuci WHERE mesin_id = :id")->execute([':id' => $id]);
                $pdo->prepare("DELETE FROM mesin_pengering WHERE mesin_id = :id")->execute([':id' => $id]);
                $pdo->prepare("DELETE FROM setrika_listrik WHERE mesin_id = :id")->execute([':id' => $id]);
            } else {
                $pdo->prepare("INSERT INTO mesin (mesin_id, nama_mesin, daya_listrik_mesin, status_operasional_mesin) VALUES (:id, :nama, :daya, :st)")
                    ->execute([':id' => $mesin_id, ':nama' => $nama_mesin, ':daya' => $daya_listrik, ':st' => $status_operasional]);
            }

            if ($jenis === 'cuci') {
                $pdo->prepare("INSERT INTO mesin_cuci (mesin_id, kapasitas_mesin, tipe_drum) VALUES (:id, :kap, :drum)")
                    ->execute([':id' => $mesin_id, ':kap' => (float)$kapasitas, ':drum' => $tipe_drum]);
            } elseif ($jenis === 'pengering') {
                $pdo->prepare("INSERT INTO mesin_pengering (mesin_id, kapasitas_mesin, suhu) VALUES (:id, :kap, :suhu)")
                    ->execute([':id' => $mesin_id, ':kap' => (float)$kapasitas, ':suhu' => (float)$suhu]);
            } elseif ($jenis === 'setrika') {
                $pdo->prepare("INSERT INTO setrika_listrik (mesin_id, tipe_alas) VALUES (:id, :alas)")
                    ->execute([':id' => $mesin_id, ':alas' => $tipe_alas]);
            }

            $pdo->commit();
            header("Location: mesin.php?success=" . urlencode($isEdit ? "Data mesin {$id} berhasil diperbarui." : "Mesin {$mesin_id} berhasil ditambahkan."));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal menyimpan mesin: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Mesin' : 'Tambah Mesin', 'Kelola data mesin & subclass', 'mesin', '<a href="mesin.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Mesin' : 'Tambah Mesin Baru' ?></h2>
          <p>Pilih jenis mesin untuk mengisi spesifikasi khusus (subclass)</p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
          <div class="field">
            <label for="mesin_id">ID Mesin</label>
            <input id="mesin_id" type="text" name="mesin_id" value="<?= e($mesin_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="jenis">Jenis Mesin</label>
            <select id="jenis" name="jenis" onchange="toggleSubfields()">
              <option value="cuci" <?= $jenis === 'cuci' ? 'selected' : '' ?>>Mesin Cuci</option>
              <option value="pengering" <?= $jenis === 'pengering' ? 'selected' : '' ?>>Mesin Pengering</option>
              <option value="setrika" <?= $jenis === 'setrika' ? 'selected' : '' ?>>Setrika Listrik</option>
            </select>
          </div>
          <div class="field full">
            <label for="nama_mesin">Nama Mesin</label>
            <input id="nama_mesin" type="text" name="nama_mesin" value="<?= e($nama_mesin) ?>" placeholder="Contoh: Mesin Cuci Front Load 4" required>
          </div>
          <div class="field">
            <label for="daya_listrik_mesin">Daya Listrik (Watt)</label>
            <input id="daya_listrik_mesin" type="number" min="1" name="daya_listrik_mesin" value="<?= e($daya_listrik) ?>" required>
          </div>
          <div class="field">
            <label for="status_operasional_mesin">Status Operasional</label>
            <select id="status_operasional_mesin" name="status_operasional_mesin" required>
              <option value="Aktif" <?= $status_operasional === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
              <option value="Rusak" <?= $status_operasional === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
              <option value="Nonaktif" <?= $status_operasional === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>

          <div class="field sub-field sub-cuci sub-pengering">
            <label for="kapasitas_mesin">Kapasitas Mesin (Kg)</label>
            <input id="kapasitas_mesin" type="number" step="any" min="1" name="kapasitas_mesin" value="<?= e($kapasitas) ?>">
          </div>
          <div class="field sub-field sub-cuci">
            <label for="tipe_drum">Tipe Drum</label>
            <input id="tipe_drum" type="text" name="tipe_drum" value="<?= e($tipe_drum) ?>" placeholder="Stainless Steel">
          </div>
          <div class="field sub-field sub-pengering">
            <label for="suhu">Suhu Pengering (°C)</label>
            <input id="suhu" type="number" step="any" name="suhu" value="<?= e($suhu) ?>">
          </div>
          <div class="field full sub-field sub-setrika">
            <label for="tipe_alas">Tipe Alas Setrika</label>
            <input id="tipe_alas" type="text" name="tipe_alas" value="<?= e($tipe_alas) ?>" placeholder="Teflon Anti Lengket">
          </div>
        </div>

        <div class="form-actions">
          <a href="mesin.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Mesin' : 'Simpan Mesin' ?></button>
        </div>
      </form>
    </section>

    <script>
      function toggleSubfields() {
        const jenis = document.getElementById('jenis').value;
        document.querySelectorAll('.sub-field').forEach(el => {
          el.style.display = el.classList.contains('sub-' + jenis) ? '' : 'none';
        });
      }
      toggleSubfields();
    </script>

<?php renderFooter(); ?>
