<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Format request tidak valid.']));
}

$nama = trim((string)($in['nama'] ?? $in['customer_name'] ?? ''));
$noHp = trim((string)($in['no_hp'] ?? $in['customer_contact'] ?? ''));
$alamat = trim((string)($in['alamat_pengiriman'] ?? ''));
$catatan = trim((string)($in['catatan_kartu_ucapan'] ?? $in['greeting_card_note'] ?? ''));
$metode = trim((string)($in['metode_pembayaran'] ?? 'Transfer Bank'));
$items = $in['items'] ?? [];
$isFirstPurchase = !empty($in['is_first_purchase']);

if ($nama === '' || $noHp === '' || $alamat === '') {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Nama lengkap, nomor WhatsApp/HP, dan alamat pengiriman wajib diisi.']));
}

if (empty($items) || !is_array($items)) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Pilih minimal 1 produk untuk dipesan.']));
}

$pdo->beginTransaction();
try {
    // Simpan atau perbarui data pelanggan di tabel users berdasarkan no_hp atau email
    $phoneDigits = preg_replace('/\D+/', '', $noHp) ?: (string)time();
    $email = trim((string)($in['email'] ?? ''));
    if ($email === '') {
        $email = "wa_{$phoneDigits}@pelanggan.shimaejoy.id";
    }

    $stmtFind = $pdo->prepare("SELECT id FROM users WHERE no_hp = ? OR email = ? LIMIT 1");
    $stmtFind->execute([$noHp, $email]);
    $existingUser = $stmtFind->fetch();

    if ($existingUser) {
        $userId = (int)$existingUser['id'];
        $stmtUpdUser = $pdo->prepare("UPDATE users SET nama = ?, no_hp = ?, alamat_pengiriman = ? WHERE id = ?");
        $stmtUpdUser->execute([$nama, $noHp, $alamat, $userId]);
    } else {
        $stmtInsUser = $pdo->prepare("INSERT INTO users (nama, email, password_hash, no_hp, alamat_pengiriman) VALUES (?, ?, ?, ?, ?)");
        $stmtInsUser->execute([
            $nama,
            $email,
            password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
            $noHp,
            $alamat
        ]);
        $userId = (int)$pdo->lastInsertId();
    }

    // Validasi stok & hitung harga berdasarkan database products
    $stmtGetProduct = $pdo->prepare("SELECT id, nama_produk, harga, stok FROM products WHERE id = ? FOR UPDATE");
    $stmtDeductStock = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ? AND stok >= ?");

    $verifiedItems = [];
    $serverSubtotal = 0;

    foreach ($items as $item) {
        $productId = (int)($item['id'] ?? $item['product_id'] ?? 0);
        $qty = max(1, (int)($item['jumlah'] ?? $item['qty'] ?? 1));
        $varian = trim((string)($item['varian'] ?? $item['variant'] ?? ''));

        $stmtGetProduct->execute([$productId]);
        $product = $stmtGetProduct->fetch();

        if (!$product) {
            throw new Exception("Produk dengan ID {$productId} tidak ditemukan di katalog.");
        }

        if ((int)$product['stok'] < $qty) {
            throw new Exception("Stok {$product['nama_produk']} tidak mencukupi (sisa stok: {$product['stok']}).");
        }

        $stmtDeductStock->execute([$qty, $productId, $qty]);
        if ($stmtDeductStock->rowCount() === 0) {
            throw new Exception("Gagal memperbarui stok {$product['nama_produk']}.");
        }

        $unitPrice = (int)$product['harga'];
        $lineSubtotal = $unitPrice * $qty;
        $serverSubtotal += $lineSubtotal;

        $verifiedItems[] = [
            'product_id' => $productId,
            'nama_produk' => $product['nama_produk'],
            'varian' => $varian,
            'jumlah' => $qty,
            'harga_saat_beli' => $unitPrice,
            'subtotal' => $lineSubtotal
        ];
    }

    $requestedDiscount = max(0, (int)($in['diskon'] ?? $in['discount_amount'] ?? 0));
    $maxFirstDiscount = (int)round($serverSubtotal * 0.15);
    $diskon = $isFirstPurchase ? $maxFirstDiscount : min($requestedDiscount, $maxFirstDiscount);
    $totalHarga = max(0, $serverSubtotal - $diskon);

    $kodeOrder = 'SMJ-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

    $stmtOrder = $pdo->prepare("
        INSERT INTO orders (kode_order, user_id, subtotal, diskon, total_harga, metode_pembayaran, status_pembayaran, catatan_kartu_ucapan)
        VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Pembayaran', ?)
    ");
    $stmtOrder->execute([
        $kodeOrder,
        $userId,
        $serverSubtotal,
        $diskon,
        $totalHarga,
        $metode,
        $catatan !== '' ? $catatan : null
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $stmtOrderItem = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, nama_produk, varian, jumlah, harga_saat_beli, subtotal)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($verifiedItems as $vi) {
        $stmtOrderItem->execute([
            $orderId,
            $vi['product_id'],
            $vi['nama_produk'],
            $vi['varian'],
            $vi['jumlah'],
            $vi['harga_saat_beli'],
            $vi['subtotal']
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'order_id' => $orderId,
        'kode_order' => $kodeOrder,
        'order_code' => $kodeOrder,
        'subtotal' => $serverSubtotal,
        'diskon' => $diskon,
        'total_harga' => $totalHarga,
        'metode_pembayaran' => $metode
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
