<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $rows = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();
    $data = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'number' => (int)$r['id'],
        'name' => $r['nama_produk'],
        'category' => $r['kategori'],
        'price' => (int)$r['harga'],
        'stock' => (int)$r['stok'],
        'image' => $r['url_gambar'],
        'isPhoto' => true,
        'alt' => $r['nama_produk'],
        'description' => $r['deskripsi'] ?? '',
        'variants' => json_decode($r['varian'] ?? '[]', true) ?: ['Standar'],
        'keywords' => strtolower($r['nama_produk'] . ' ' . $r['kategori'] . ' ' . ($r['deskripsi'] ?? ''))
    ], $rows);

    echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil data produk dari database.']);
}
