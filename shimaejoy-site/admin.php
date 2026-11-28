<?php
require 'api/config.php';

// Proses Update Status Pembayaran & Resi Pengiriman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $resi = trim($_POST['resi_pengiriman'] ?? '');
    $stmt = $pdo->prepare("UPDATE orders SET status_pembayaran = ?, resi_pengiriman = ? WHERE order_id = ?");
    $stmt->execute([
        $_POST['status_pembayaran'],
        $resi !== '' ? $resi : null,
        (int)$_POST['order_id']
    ]);
    header("Location: admin.php?msg=status");
    exit;
}

// Proses Update Stok Produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $stmt = $pdo->prepare("UPDATE products SET stok = ? WHERE id = ?");
    $stmt->execute([max(0, (int)$_POST['stok']), (int)$_POST['product_id']]);
    header("Location: admin.php?msg=stock");
    exit;
}

$products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();
$orders = $pdo->query("
    SELECT
        o.order_id,
        o.kode_order,
        o.user_id,
        o.subtotal,
        o.diskon,
        o.total_harga,
        o.metode_pembayaran,
        o.status_pembayaran,
        o.resi_pengiriman,
        o.catatan_kartu_ucapan,
        o.tanggal_order,
        u.nama AS nama_pembeli,
        u.no_hp,
        u.alamat_pengiriman
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.tanggal_order DESC
")->fetchAll();
$messages = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();

// Ambil detail item per pesanan
$orderItemsMap = [];
$itemsRows = $pdo->query("SELECT * FROM order_items ORDER BY id ASC")->fetchAll();
foreach ($itemsRows as $ir) {
    $orderItemsMap[$ir['order_id']][] = $ir;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — ShiMaeJOY</title>
  <style>
    body { font-family: Poppins, Arial, sans-serif; background: #fff8f5; color: #3c2323; margin: 0; padding: 24px; }
    .container { max-width: 1180px; margin: 0 auto; }
    .topbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; background: #ed4938; color: #fff; padding: 18px 24px; border-radius: 16px; margin-bottom: 24px; }
    .topbar a { background: #ffc64f; color: #a91413; text-decoration: none; padding: 9px 18px; border-radius: 999px; font-weight: 700; font-size: 14px; }
    .card { background: #fff; border: 1.5px solid #f4dede; border-radius: 18px; padding: 22px; margin-bottom: 24px; overflow-x: auto; }
    h2 { margin-top: 0; color: #ff5148; font-size: 20px; }
    table { width: 100%; border-collapse: collapse; font-size: 13.5px; min-width: 780px; }
    th, td { border-bottom: 1px solid #f4dede; padding: 12px 10px; text-align: left; vertical-align: top; }
    th { background: #fff3ec; color: #a91413; font-weight: 700; }
    input[type="number"], input[type="text"], select { padding: 7px 10px; border: 1.5px solid #e7caca; border-radius: 8px; font-family: inherit; font-size: 13px; }
    button { background: #ff5148; color: #fff; border: 0; padding: 7px 14px; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 13px; }
    button:hover { background: #ed4938; }
    .badge { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; display: inline-block; }
    .Lunas, .Selesai { background: #dcfce7; color: #166534; }
    .Menunggu, .Diproses, .Dikirim { background: #fef9c3; color: #854d0e; }
    .Dibatalkan { background: #fee2e2; color: #991b1b; }
    .method-pill { display: inline-block; padding: 3px 9px; border-radius: 999px; background: #fff3ec; border: 1px solid #f4dede; color: #a91413; font-size: 12px; font-weight: 600; }
    .alert { background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; font-weight: 700; }
    .prod-cell { display: flex; align-items: center; gap: 10px; }
    .prod-cell img { width: 42px; height: 42px; border-radius: 8px; object-fit: cover; border: 1px solid #f4dede; }
    .wa-link { color: #15803d; font-weight: 600; text-decoration: none; }
    .wa-link:hover { text-decoration: underline; }
  </style>
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <strong style="font-size:18px;">Dashboard Admin ShiMaeJOY</strong><br>
      <small>Kelola Stok Produk, Pesanan Pelanggan, Metode Pembayaran &amp; Resi Pengiriman</small>
    </div>
    <a href="index.html">Lihat Toko &rarr;</a>
  </div>

  <?php if (isset($_GET['msg'])): ?>
    <div class="alert">Perubahan berhasil disimpan ke database <code>db_shimaejoy</code>!</div>
  <?php endif; ?>

  <!-- 1. RIWAYAT PESANAN & TRANSAKSI -->
  <div class="card">
    <h2>1. Pesanan &amp; Riwayat Transaksi (<?= count($orders) ?>)</h2>
    <?php if (empty($orders)): ?>
      <p>Belum ada pesanan masuk.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Kode &amp; Tanggal</th>
            <th>Biodata Pembeli</th>
            <th>Produk Dipesan</th>
            <th>Pembayaran &amp; Total</th>
            <th>Status &amp; Resi Pengiriman</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <?php
          <small>HP/WA: <a class="wa-link" href="https://wa.me/<?= htmlspecialchars($waDigits) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($o['no_hp']) ?></a></sm
          ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($o['kode_order']) ?></strong><br>
              <small><?= htmlspecialchars($o['tanggal_order']) ?></small>
            </td>
            <td>
              <strong><?= htmlspecialchars($o['nama_pembeli']) ?></strong><br>
              <small>HP/WA: <a class="wa-link" href="https://wa.me/<?= htmlspecialchars($waDigits) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($o['no_hp']) ?></a></small><br>
              <small>Alamat: <?= nl2br(htmlspecialchars($o['alamat_pengiriman'])) ?></small>
              <?php if (!empty($o['catatan_kartu_ucapan'])): ?>
                <br><small><em>Kartu Ucapan: "<?= htmlspecialchars($o['catatan_kartu_ucapan']) ?>"</em></small>
              <?php endif; ?>
            </td>
            <td>
              <ul style="margin:0; padding-left:16px;">
                <?php foreach ($orderItemsMap[$o['order_id']] ?? [] as $it): ?>
                  <li>
                    <strong><?= htmlspecialchars($it['nama_produk']) ?></strong>
                    <?= $it['varian'] !== '' ? '(' . htmlspecialchars($it['varian']) . ')' : '' ?>
                    &times; <?= (int)$it['jumlah'] ?>
                    <br><small>@Rp <?= number_format((int)$it['harga_saat_beli'], 0, ',', '.') ?> = Rp <?= number_format((int)$it['subtotal'], 0, ',', '.') ?></small>
                  </li>
                <?php endforeach; ?>
              </ul>
            </td>
            <td>
              <span class="method-pill"><?= htmlspecialchars($o['metode_pembayaran']) ?></span><br><br>
              <?php if ((int)$o['subtotal'] > 0): ?>
                <small>Subtotal: Rp <?= number_format((int)$o['subtotal'], 0, ',', '.') ?></small><br>
              <?php endif; ?>
              <?php if ((int)$o['diskon'] > 0): ?>
                <small style="color:#166534;">Diskon: -Rp <?= number_format((int)$o['diskon'], 0, ',', '.') ?></small><br>
              <?php endif; ?>
              <strong>Total: Rp <?= number_format((int)$o['total_harga'], 0, ',', '.') ?></strong>
            </td>
            <td>
              <?php $cls = explode(' ', $o['status_pembayaran'])[0]; ?>
              <span class="badge <?= htmlspecialchars($cls) ?>"><?= htmlspecialchars($o['status_pembayaran']) ?></span>
              <form method="POST" style="margin-top:8px; display:grid; gap:6px;">
                <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                <select name="status_pembayaran">
                  <?php foreach (['Menunggu Pembayaran', 'Lunas', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'] as $st): ?>
                    <option value="<?= htmlspecialchars($st) ?>" <?= $o['status_pembayaran'] === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="text" name="resi_pengiriman" placeholder="No. Resi Pengiriman" value="<?= htmlspecialchars($o['resi_pengiriman'] ?? '') ?>">
                <button type="submit" name="update_status">Simpan</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <!-- 2. KELOLA STOK PRODUK -->
  <div class="card">
    <h2>2. Kelola Stok Produk (<?= count($products) ?>)</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Produk</th>
          <th>Kategori</th>
          <th>Harga</th>
          <th>Sisa Stok</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?= (int)$p['id'] ?></td>
          <td>
            <div class="prod-cell">
              <img src="<?= htmlspecialchars($p['url_gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
              <div>
                <strong><?= htmlspecialchars($p['nama_produk']) ?></strong>
              </div>
            </div>
          </td>
          <td><?= htmlspecialchars($p['kategori']) ?></td>
          <td>Rp <?= number_format((int)$p['harga'], 0, ',', '.') ?></td>
          <td>
            <form method="POST" style="display:flex; gap:8px; align-items:center;">
              <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
              <input type="number" name="stok" value="<?= (int)$p['stok'] ?>" min="0" style="width:76px;">
              <button type="submit" name="update_stock">Update Stok</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- 3. PESAN KRITIK & SARAN -->
  <div class="card">
    <h2>3. Kritik, Saran &amp; Komentar Pengunjung (<?= count($messages) ?>)</h2>
    <?php if (empty($messages)): ?>
      <p>Belum ada pesan dari pengunjung.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Pengirim</th>
            <th>Pesan</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($messages as $m): ?>
          <tr>
            <td><small><?= htmlspecialchars($m['created_at']) ?></small></td>
            <td><strong><?= htmlspecialchars($m['sender_name']) ?></strong><br><small><?= htmlspecialchars($m['sender_email']) ?></small></td>
            <td><?= nl2br(htmlspecialchars($m['message'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
