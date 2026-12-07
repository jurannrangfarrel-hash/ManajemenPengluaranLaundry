<?php
require_once 'config/db.php';

$id = trim($_GET['id'] ?? '');
if ($id !== '') {
    try {
        $stmt = $pdo->prepare("DELETE FROM barang WHERE barang_id = :id");
        $stmt->execute([':id' => $id]);
        header("Location: index.php?success=" . urlencode("Barang berhasil dihapus."));
        exit;
    } catch (PDOException $e) {
        header("Location: index.php?error=" . urlencode("Tidak bisa menghapus barang karena masih dipakai di data pembelian atau penggunaan."));
        exit;
    }
}

header("Location: index.php");
exit;
