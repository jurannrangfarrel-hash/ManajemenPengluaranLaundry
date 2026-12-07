<?php

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatRupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function formatNumber($number): string
{
    $num = (float)$number;
    if (floor($num) == $num) {
        return number_format($num, 0, ',', '.');
    }
    return number_format($num, 2, ',', '.');
}

function generateNextId(PDO $pdo, string $table, string $column, string $prefix, int $padLength = 2): string
{
    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE :prefix");
    $stmt->execute([':prefix' => $prefix . '%']);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $maxNum = 0;
    $prefixLen = strlen($prefix);
    foreach ($rows as $id) {
        $suffix = substr((string)$id, $prefixLen);
        if (ctype_digit($suffix)) {
            $val = (int)$suffix;
            if ($val > $maxNum) {
                $maxNum = $val;
            }
        }
    }

    $next = $maxNum + 1;
    return $prefix . str_pad((string)$next, $padLength, '0', STR_PAD_LEFT);
}

function getFlashError(): string
{
    return trim((string)($_GET['error'] ?? ''));
}

function getFlashSuccess(): string
{
    return trim((string)($_GET['success'] ?? ''));
}

function renderHeader(string $pageTitle, string $subtitle, string $activeNav, string $topActionHtml = ''): void
{
    $navItems = [
        'barang' => ['href' => 'index.php', 'label' => 'Barang'],
        'kategori' => ['href' => 'kategori.php', 'label' => 'Kategori'],
        'supplier' => ['href' => 'supplier.php', 'label' => 'Supplier'],
        'pembelian' => ['href' => 'pembelian.php', 'label' => 'Pembelian'],
        'penggunaan_barang' => ['href' => 'penggunaan_barang.php', 'label' => 'Pemakaian'],
        'mesin' => ['href' => 'mesin.php', 'label' => 'Mesin'],
        'pemeliharaan' => ['href' => 'pemeliharaan.php', 'label' => 'Pemeliharaan'],
        'listrik' => ['href' => 'listrik.php', 'label' => 'Listrik'],
        'pengeluaran' => ['href' => 'pengeluaran.php', 'label' => 'Pengeluaran'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — Laundry Inventory &amp; Ops</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <main class="shell">
    <header class="topbar">
      <div class="brand">
        <div class="brand-mark" aria-hidden="true">&#9733;</div>
        <div>
          <h1>Clean &amp; Fresh Laundry</h1>
          <p><?= e($subtitle) ?></p>
        </div>
      </div>
      <?php if ($topActionHtml !== ''): ?>
        <div class="topbar-actions"><?= $topActionHtml ?></div>
      <?php endif; ?>
    </header>

    <nav class="nav-tabs" aria-label="Menu utama">
      <?php foreach ($navItems as $key => $item): ?>
        <a href="<?= e($item['href']) ?>" class="nav-tab <?= $activeNav === $key ? 'active' : '' ?>">
          <?= e($item['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <?php
}

function renderFooter(): void
{
    ?>
  </main>
</body>
</html>
    <?php
}
