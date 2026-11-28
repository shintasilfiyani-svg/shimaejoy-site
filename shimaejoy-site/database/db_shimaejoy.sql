-- ============================================================
-- Database: db_shimaejoy
-- Deskripsi: Skema database e-commerce ShiMaeJOY
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_shimaejoy`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_shimaejoy`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `carts`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. Tabel users (Akun Pelanggan)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat_pengiriman` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel products (Katalog Produk)
-- ------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `harga` INT UNSIGNED NOT NULL,
  `stok` INT UNSIGNED NOT NULL DEFAULT 0,
  `kategori` VARCHAR(80) NOT NULL,
  `url_gambar` VARCHAR(255) NOT NULL,
  `varian` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel carts (Header Keranjang Belanja per User)
-- ------------------------------------------------------------
CREATE TABLE `carts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_carts_user` (`user_id`),
  CONSTRAINT `fk_carts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel cart_items (Item Sementara di Keranjang Belanja)
-- ------------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `varian` VARCHAR(100) NOT NULL DEFAULT '',
  `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_product_varian` (`cart_id`, `product_id`, `varian`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_items_cart`
    FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `chk_cart_items_jumlah` CHECK (`jumlah` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Tabel orders (Pesanan / Transaksi Masuk)
-- ------------------------------------------------------------
CREATE TABLE `orders` (
  `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_order` VARCHAR(30) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
  `diskon` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_harga` INT UNSIGNED NOT NULL,
  `metode_pembayaran` VARCHAR(60) NOT NULL DEFAULT 'Transfer Bank',
  `status_pembayaran` ENUM(
    'Menunggu Pembayaran',
    'Lunas',
    'Diproses',
    'Dikirim',
    'Selesai',
    'Dibatalkan'
  ) NOT NULL DEFAULT 'Menunggu Pembayaran',
  `resi_pengiriman` VARCHAR(100) NULL DEFAULT NULL,
  `catatan_kartu_ucapan` TEXT NULL,
  `tanggal_order` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uq_orders_kode` (`kode_order`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status_pembayaran`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. Tabel order_items (Detail Barang per Pesanan)
-- ------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `varian` VARCHAR(100) NOT NULL DEFAULT '',
  `jumlah` INT UNSIGNED NOT NULL,
  `harga_saat_beli` INT UNSIGNED NOT NULL,
  `subtotal` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT `chk_order_items_jumlah` CHECK (`jumlah` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel tambahan: messages (Kritik, Saran & Komentar Pengunjung)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_name` VARCHAR(100) NOT NULL,
  `sender_email` VARCHAR(120) NULL,
  `subject` VARCHAR(100) NULL DEFAULT 'Kritik & Saran',
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL (SEED DATA)
-- ============================================================

-- Contoh Data Pelanggan
INSERT INTO `users` (`nama`, `email`, `password_hash`, `no_hp`, `alamat_pengiriman`) VALUES
('Siti Aisyah', 'aisyah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'Jl. Melati No. 12, Kec. Coblong, Bandung, Jawa Barat 40132'),
('Budi Santoso', 'budi@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '085678901234', 'Jl. Kenanga Raya No. 45, Kec. Tebet, Jakarta Selatan 12810');

-- Data Katalog Produk ShiMaeJOY
INSERT INTO `products` (`nama_produk`, `deskripsi`, `harga`, `stok`, `kategori`, `url_gambar`, `varian`) VALUES
('Ganci Stroberi', 'Gantungan kunci handmade rajut & charm stroberi merah ceria buatan tangan.', 18000, 15, 'Keychain', 'assets/images/ganci-stroberi.png', '["Stroberi Merah", "Stroberi Pink"]'),
('Felt Charm Keychain', 'Gantungan kunci flanel jahit tangan bentuk bintang, apel, dan semanggi dengan karakter Snoopy & Miffy.', 16000, 15, 'Keychain', 'assets/images/produk-1.jpg', '["Snoopy Bintang Biru", "Snoopy Apel Merah", "Miffy Semanggi Hijau", "Apel Putih Merah", "Apel Putih Hijau"]'),
('Jepit Rambut Kancing Lucu', 'Jepit rambut handmade berhias kancing pastel, motif kotak gingham, bulan, kucing, dan buah apel.', 9000, 20, 'Hair Clip', 'assets/images/produk-2.jpg', '["Biru Pastel", "Kucing Pink", "Apel Merah Kotak", "Hati Merah Gingham", "Kuning Apel", "Hijau Apel"]'),
('Felt Card Holder Tomat & Bintang', 'Tempat kartu / photocard bahan flanel sulam tangan dengan detail tomat ceria, bintang, dan kancing.', 28000, 10, 'Card Holder', 'assets/images/produk-3.jpg', '["Merah Bintang Hijau", "Biru Tomat Ceria"]'),
('Crochet Cup Holder Bunga', 'Tas gelas minuman rajut tangan (cup sleeve) praktis dengan hiasan bunga matahari, daisy, dan mawar.', 22000, 12, 'Rajut', 'assets/images/produk-4.jpg', '["Coklat Bunga Matahari", "Hijau Bunga Daisy", "Hitam Bunga Oranye"]'),
('Crochet Drawstring Pouch', 'Pouch serut rajut lembut motif semangka, semanggi keberuntungan, kucing hitam, dan bunga tulip.', 35000, 8, 'Rajut', 'assets/images/produk-5.jpg', '["Semangka Merah", "Kucing Hitam Lilac", "Semanggi Pink", "Tulip Cream"]'),
('Clay Charm Strap Bintang & Apel', 'Gantungan clay handmade lukis tangan motif bintang berpita dan apel dengan tag keberuntungan.', 33000, 10, 'Strap & Charm', 'assets/images/produk-6.jpg', '["Bintang Kuning", "Apel Merah"]'),
('Felt Photostrip Frame', 'Bingkai photostrip flanel hias pita gelombang, kancing bunga, dan renda emas untuk foto bersama sahabat.', 5000, 25, 'Photo Frame', 'assets/images/produk-7.jpg', '["Biru Pink BFFS", "Kuning Hijau Daisy"]'),
('Phone Strap Kancing & Kupu', 'Gantungan HP manik-manik dengan kancing lucu, charm kupu-kupu, hati, dan buah apel warna pastel.', 18000, 14, 'Strap & Charm', 'assets/images/produk-8.jpg', '["Biru Kupu-kupu", "Pink Peach Hati", "Merah Apel", "Ungu Pastel"]'),
('Gelang Tali Kepang Bintang', 'Gelang tali kepang etnik manis dengan manik batu alam, kerang mutiara, dan bandul bintang kaca.', 14000, 18, 'Gelang', 'assets/images/produk-9.jpg', '["Bintang Biru Muda", "Bintang Pink Kerang", "Bintang Hijau Batu", "Bintang Ungu Pastel"]'),
('Gelang Manik Pastel Star Bear', 'Gelang manik warna-warni pastel dengan charm bintang imut dan gummy bear transparan yang menggemaskan.', 11000, 20, 'Gelang', 'assets/images/produk-10.jpg', '["Pastel Bear (16 cm)", "Pastel Bear (18 cm)"]');

-- Contoh Keranjang Belanja Sementara (User 1)
INSERT INTO `carts` (`user_id`) VALUES (1);
INSERT INTO `cart_items` (`cart_id`, `product_id`, `varian`, `jumlah`) VALUES
(1, 1, 'Stroberi Merah', 2),
(1, 3, 'Biru Pastel', 1);

-- Contoh Transaksi Pesanan & Detail Pesanan (User 2)
INSERT INTO `orders` (`kode_order`, `user_id`, `total_harga`, `status_pembayaran`, `resi_pengiriman`, `catatan_kartu_ucapan`, `tanggal_order`) VALUES
('SMJ-20261127-001', 2, 54000, 'Dikirim', 'JNE-0123456789', 'Selamat ulang tahun ya!', '2026-11-27 14:30:00');

INSERT INTO `order_items` (`order_id`, `product_id`, `nama_produk`, `varian`, `jumlah`, `harga_saat_beli`, `subtotal`) VALUES
(1, 1, 'Ganci Stroberi', 'Stroberi Merah', 2, 18000, 36000),
(1, 9, 'Phone Strap Kancing & Kupu', 'Biru Kupu-kupu', 1, 18000, 18000);
