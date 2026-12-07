<?php
require_once 'config/db.php';
require_once 'includes/helpers.php';

$id = trim($_GET['id'] ?? '');
$isEdit = $id !== '';
$error = '';

$suppliers = $pdo->query("SELECT supplier_id, nama_supplier FROM supplier ORDER BY supplier_id")->fetchAll();
$barangs = $pdo->query("SELECT barang_id, nama_barang, satuan, stok_saat_ini FROM barang ORDER BY barang_id")->fetchAll();

$pembelian_id = generateNextId($pdo, 'pembelian', 'pembelian_id', 'P', 3);
$supplier_id = '';
$tanggal_pembelian = date('Y-m-d');
$detailRows = [['barang_id' => '', 'jumlah_beli' => '1', 'harga_satuan' => '0']];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM pembelian WHERE pembelian_id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: pembelian.php?error=" . urlencode("Data pembelian tidak ditemukan."));
        exit;
    }
    $pembelian_id = $row['pembelian_id'];
    $supplier_id = $row['supplier_id'];
    $tanggal_pembelian = $row['tanggal_pembelian'];

    $dStmt = $pdo->prepare("SELECT barang_id, jumlah_beli, harga_satuan FROM detail_pembelian WHERE pembelian_id = :id ORDER BY barang_id");
    $dStmt->execute([':id' => $id]);
    $fetchedDetails = $dStmt->fetchAll();
    if (!empty($fetchedDetails)) {
        $detailRows = $fetchedDetails;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pembelian_id = $isEdit ? $id : trim($_POST['pembelian_id'] ?? '');
    $supplier_id = trim($_POST['supplier_id'] ?? '');
    $tanggal_pembelian = trim($_POST['tanggal_pembelian'] ?? '');
    $postedBarang = $_POST['barang_id'] ?? [];
    $postedJumlah = $_POST['jumlah_beli'] ?? [];
    $postedHarga = $_POST['harga_satuan'] ?? [];

    $items = [];
    $seenBarang = [];
    $total_biaya = 0;

    for ($i = 0; $i < count($postedBarang); $i++) {
        $bid = trim($postedBarang[$i] ?? '');
        $jml = is_numeric($postedJumlah[$i] ?? '') ? (float)$postedJumlah[$i] : 0;
        $hrg = is_numeric($postedHarga[$i] ?? '') ? (float)$postedHarga[$i] : -1;

        if ($bid === '') {
            continue;
        }
        if (isset($seenBarang[$bid])) {
            $error = "Barang {$bid} dipilih lebih dari satu kali dalam satu transaksi.";
            break;
        }
        if ($jml <= 0 || $hrg < 0) {
            $error = "Jumlah beli harus > 0 dan harga satuan minimal 0.";
            break;
        }
        $seenBarang[$bid] = true;
        $sub = (int)round($jml * $hrg);
        $total_biaya += $sub;
        $items[] = [
            'barang_id' => $bid,
            'jumlah_beli' => $jml,
            'harga_satuan' => $hrg,
            'sub_total' => $sub,
        ];
    }

    if ($error === '' && ($pembelian_id === '' || $supplier_id === '' || $tanggal_pembelian === '' || empty($items))) {
        $error = "Lengkapi data transaksi dan minimal 1 item barang.";
    }

    if ($error !== '') {
        $detailRows = [];
        for ($i = 0; $i < count($postedBarang); $i++) {
            $detailRows[] = [
                'barang_id' => $postedBarang[$i] ?? '',
                'jumlah_beli' => $postedJumlah[$i] ?? '1',
                'harga_satuan' => $postedHarga[$i] ?? '0',
            ];
        }
    } else {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $oldStmt = $pdo->prepare("SELECT barang_id, jumlah_beli FROM detail_pembelian WHERE pembelian_id = :id");
                $oldStmt->execute([':id' => $id]);
                $oldDetails = $oldStmt->fetchAll();

                $revStok = $pdo->prepare("UPDATE barang SET stok_saat_ini = stok_saat_ini - :jml WHERE barang_id = :bid AND stok_saat_ini >= :jml");
                foreach ($oldDetails as $old) {
                    $revStok->execute([':jml' => $old['jumlah_beli'], ':bid' => $old['barang_id']]);
                    if ($revStok->rowCount() === 0) {
                        throw new RuntimeException("Stok barang {$old['barang_id']} tidak cukup untuk merevisi pembelian.");
                    }
                }

                $pdo->prepare("DELETE FROM detail_pembelian WHERE pembelian_id = :id")->execute([':id' => $id]);
                $pdo->prepare("UPDATE pembelian SET supplier_id = :sup, tanggal_pembelian = :tgl, total_biaya = :total WHERE pembelian_id = :id")
                    ->execute([':sup' => $supplier_id, ':tgl' => $tanggal_pembelian, ':total' => $total_biaya, ':id' => $id]);

                $expUpd = $pdo->prepare("UPDATE pengeluaran_operasional SET tanggal_pengeluaran = :tgl, biaya = :biaya WHERE pembelian_id = :id");
                $expUpd->execute([':tgl' => $tanggal_pembelian, ':biaya' => $total_biaya, ':id' => $id]);
            } else {
                $pdo->prepare("INSERT INTO pembelian (pembelian_id, supplier_id, tanggal_pembelian, total_biaya) VALUES (:id, :sup, :tgl, :total)")
                    ->execute([':id' => $pembelian_id, ':sup' => $supplier_id, ':tgl' => $tanggal_pembelian, ':total' => $total_biaya]);

                $expId = generateNextId($pdo, 'pengeluaran_operasional', 'pengeluaran_id', 'EXP', 2);
                $pdo->prepare("INSERT INTO pengeluaran_operasional (pengeluaran_id, pemeliharaan_id, pembelian_id, tanggal_pengeluaran, kategori_pengeluaran, biaya)
                               VALUES (:eid, NULL, :pid, :tgl, 'Pembelian Bahan Baku', :biaya)")
                    ->execute([':eid' => $expId, ':pid' => $pembelian_id, ':tgl' => $tanggal_pembelian, ':biaya' => $total_biaya]);
            }

            $insDet = $pdo->prepare("INSERT INTO detail_pembelian (pembelian_id, barang_id, jumlah_beli, harga_satuan, sub_total) VALUES (:pid, :bid, :jml, :hrg, :sub)");
            $addStok = $pdo->prepare("UPDATE barang SET stok_saat_ini = stok_saat_ini + :jml WHERE barang_id = :bid");

            foreach ($items as $it) {
                $insDet->execute([
                    ':pid' => $pembelian_id,
                    ':bid' => $it['barang_id'],
                    ':jml' => $it['jumlah_beli'],
                    ':hrg' => $it['harga_satuan'],
                    ':sub' => $it['sub_total'],
                ]);
                $addStok->execute([':jml' => $it['jumlah_beli'], ':bid' => $it['barang_id']]);
            }

            $pdo->commit();
            header("Location: pembelian.php?success=" . urlencode($isEdit ? "Pembelian {$id} berhasil diperbarui." : "Pembelian {$pembelian_id} berhasil dicatat & stok bertambah."));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal menyimpan pembelian: " . $e->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Pembelian' : 'Catat Pembelian', 'Transaksi pembelian stok barang', 'pembelian', '<a href="pembelian.php" class="btn btn-secondary">Kembali</a>');
?>

    <section class="card form-card wide-form">
      <div class="card-header">
        <div>
          <h2><?= $isEdit ? 'Edit Transaksi Pembelian' : 'Catat Pembelian Baru' ?></h2>
          <p>Stok barang dan catatan pengeluaran operasional akan diperbarui otomatis</p>
        </div>
      </div>
      <form method="POST" class="form-body">
        <?php if ($error !== ''): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid three-col">
          <div class="field">
            <label for="pembelian_id">ID Pembelian</label>
            <input id="pembelian_id" type="text" name="pembelian_id" value="<?= e($pembelian_id) ?>" <?= $isEdit ? 'readonly' : 'required' ?>>
          </div>
          <div class="field">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id" required>
              <option value="">Pilih supplier</option>
              <?php foreach ($suppliers as $sup): ?>
                <option value="<?= e($sup['supplier_id']) ?>" <?= $supplier_id === $sup['supplier_id'] ? 'selected' : '' ?>>
                  <?= e($sup['supplier_id'] . ' - ' . $sup['nama_supplier']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="tanggal_pembelian">Tanggal Pembelian</label>
            <input id="tanggal_pembelian" type="date" name="tanggal_pembelian" value="<?= e($tanggal_pembelian) ?>" required>
          </div>
        </div>

        <div class="detail-section">
          <div class="detail-header">
            <h3>Daftar Barang yang Dibeli</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="addDetailRow()">+ Tambah Item</button>
          </div>
          <div id="detail-rows">
            <?php foreach ($detailRows as $idx => $dr): ?>
              <div class="detail-row">
                <div class="field">
                  <label>Barang</label>
                  <select name="barang_id[]" required>
                    <option value="">Pilih barang</option>
                    <?php foreach ($barangs as $b): ?>
                      <option value="<?= e($b['barang_id']) ?>" <?= ($dr['barang_id'] ?? '') === $b['barang_id'] ? 'selected' : '' ?>>
                        <?= e($b['barang_id'] . ' - ' . $b['nama_barang'] . ' (' . $b['satuan'] . ')') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="field">
                  <label>Jumlah Beli</label>
                  <input type="number" step="any" min="0.01" name="jumlah_beli[]" value="<?= e($dr['jumlah_beli']) ?>" oninput="recalcTotals()" required>
                </div>
                <div class="field">
                  <label>Harga Satuan (Rp)</label>
                  <input type="number" step="any" min="0" name="harga_satuan[]" value="<?= e($dr['harga_satuan']) ?>" oninput="recalcTotals()" required>
                </div>
                <div class="field">
                  <label>Subtotal</label>
                  <input type="text" class="row-subtotal" readonly value="Rp 0">
                </div>
                <div class="field row-remove">
                  <button type="button" class="btn btn-delete" onclick="removeDetailRow(this)" title="Hapus baris">&times;</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="total-bar">
            <span>Total Biaya Pembelian:</span>
            <strong id="grand-total">Rp 0</strong>
          </div>
        </div>

        <div class="form-actions">
          <a href="pembelian.php" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Pembelian' : 'Simpan Pembelian' ?></button>
        </div>
      </form>
    </section>

    <script>
      function formatRp(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
      }
      function recalcTotals() {
        let total = 0;
        document.querySelectorAll('.detail-row').forEach(row => {
          const jml = parseFloat(row.querySelector('input[name="jumlah_beli[]"]').value) || 0;
          const hrg = parseFloat(row.querySelector('input[name="harga_satuan[]"]').value) || 0;
          const sub = jml * hrg;
          total += sub;
          row.querySelector('.row-subtotal').value = formatRp(sub);
        });
        document.getElementById('grand-total').textContent = formatRp(total);
      }
      function addDetailRow() {
        const container = document.getElementById('detail-rows');
        const firstRow = container.querySelector('.detail-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelector('select[name="barang_id[]"]').value = '';
        clone.querySelector('input[name="jumlah_beli[]"]').value = '1';
        clone.querySelector('input[name="harga_satuan[]"]').value = '0';
        clone.querySelector('.row-subtotal').value = 'Rp 0';
        container.appendChild(clone);
        recalcTotals();
      }
      function removeDetailRow(btn) {
        const rows = document.querySelectorAll('.detail-row');
        if (rows.length <= 1) return;
        btn.closest('.detail-row').remove();
        recalcTotals();
      }
      recalcTotals();
    </script>

<?php renderFooter(); ?>
