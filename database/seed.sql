-- ==============================================================================
-- KEDAI KOPI DJAMBU AI E-SERVICE
-- database/seed.sql - Data Sampel Realistis & Akun Demo Role (MySQL / MariaDB)
-- ==============================================================================

USE `kedaikopidjambu`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `order_items`;
TRUNCATE TABLE `payments`;
TRUNCATE TABLE `orders`;
TRUNCATE TABLE `reservations`;
TRUNCATE TABLE `menu_variants`;
TRUNCATE TABLE `menu_items`;
TRUNCATE TABLE `menu_categories`;
TRUNCATE TABLE `tables`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. AKUN DEMO STAF & ADMIN (Password default: 'password123')
INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `role`, `is_active`) VALUES
(1, 'admin', '$2y$10$I2i0Ie4SzzimMOwceM02NeQH5tacNrYKvkZSeDYIK4C9oVlRR.IE2', 'Pak Hartono (Pemilik)', 'admin', 1),
(2, 'barista', '$2y$10$I2i0Ie4SzzimMOwceM02NeQH5tacNrYKvkZSeDYIK4C9oVlRR.IE2', 'Rian Barista', 'staff', 1),
(3, 'kasir', '$2y$10$I2i0Ie4SzzimMOwceM02NeQH5tacNrYKvkZSeDYIK4C9oVlRR.IE2', 'Siti Kasir', 'staff', 1);

-- 2. DATA MEJA KEDAI
INSERT INTO `tables` (`id`, `table_number`, `qr_token`, `capacity`, `location`, `is_active`) VALUES
(1, '01', 'token_meja_01_djambu_ac', 4, 'indoor_ac', 1),
(2, '02', 'token_meja_02_djambu_ac', 4, 'indoor_ac', 1),
(3, '03', 'token_meja_03_djambu_ac', 2, 'indoor_ac', 1),
(4, '04', 'token_meja_04_djambu_rooftop', 6, 'rooftop_outdoor', 1),
(5, '05', 'token_meja_05_djambu_rooftop', 4, 'rooftop_outdoor', 1),
(6, '06', 'token_meja_06_djambu_rooftop', 4, 'rooftop_outdoor', 1),
(7, '07', 'token_meja_07_djambu_garden', 4, 'garden', 1),
(8, '08', 'token_meja_08_djambu_garden', 8, 'garden', 1);

-- 3. KATEGORI MENU (5 Kategori Inti)
INSERT INTO `menu_categories` (`id`, `name`, `slug`, `icon`, `sort_order`) VALUES
(1, 'Classic Coffee', 'classic-coffee', 'coffee', 1),
(2, 'Flavour Coffee', 'flavour-coffee', 'local_cafe', 2),
(3, 'Coffee Mocktail', 'coffee-mocktail', 'local_bar', 3),
(4, 'Non-Coffee', 'non-coffee', 'emoji_food_beverage', 4),
(5, 'Makanan & Kudapan', 'food', 'skillet', 5);

-- 4. ITEM MENU REALISTIS
INSERT INTO `menu_items` (`id`, `category_id`, `name`, `description`, `base_price`, `image_url`, `label`, `is_available`, `is_coffee`, `sweetness_level`) VALUES
(1, 1, 'Kopi Tubruk Djambu', 'Seduhan tubruk biji robusta Temanggung dengan aroma earthy pekat dan crema halus.', 10000.00, 'public/assets/images/kopi-tubruk-djambu.jpg', 'none', 1, 1, 'none'),
(2, 1, 'Americano Dingin', 'Double shot espresso murni dengan air dingin dan es batu kristal yang menyegarkan.', 14000.00, 'public/assets/images/americano-dingin.jpg', 'none', 1, 1, 'none'),
(3, 1, 'Espresso Single', 'Ekstraksi 30ml biji sangrai medium-dark khas racikan Kedai Kopi Djambu.', 12000.00, 'public/assets/images/espresso-single.jpg', 'none', 1, 1, 'none'),

(4, 2, 'Kopi Susu Djambu Aren', 'Espresso, susu segar lembut, dan gula aren organik cair asli Kulon Progo. Favorit harian.', 16000.00, 'public/assets/images/kopi-susu-aren.jpg', 'terlaris', 1, 1, 'sweet'),
(5, 2, 'Caramel Macchiato Nugas', 'Paduan espresso, sirup vanila artisan, susu steam, dan kucuran saus karamel leleh.', 20000.00, 'public/assets/images/caramel-macchiato.jpg', 'none', 1, 1, 'sweet'),
(6, 2, 'Hazelnut Latte', 'Latte hangat/dingin dengan sensasi nutty hazelnut gurih yang creamy.', 19000.00, 'public/assets/images/hazelnut-latte.jpg', 'none', 1, 1, 'mild'),

(7, 3, 'Djambu Fresca Mocktail', 'Signature mocktail: Espresso shot dipadukan puree jambu klutuk segar, tonic water, dan daun mint.', 18000.00, 'public/assets/images/djambu-fresca.jpg', 'terlaris', 1, 1, 'mild'),
(8, 3, 'Berry Cold Brew', 'Cold brew 12 jam dengan ekstrak strawberry segar, perasan jeruk lemon, dan soda.', 18000.00, 'public/assets/images/berry-cold-brew.jpg', 'baru', 1, 1, 'mild'),
(9, 3, 'Sunset in Djambu', 'Espresso dingin berlapis jus jeruk manis dan sirup delima merah yang eksotis.', 19000.00, 'public/assets/images/sunset-djambu.jpg', 'promo', 1, 1, 'sweet'),

(10, 4, 'Matcha Latte Uji', 'Bubuk matcha murni dengan susu segar creamy, seimbang antara pahit dan manis lembut.', 18000.00, 'public/assets/images/matcha-latte-uji.jpg', 'terlaris', 1, 0, 'mild'),
(11, 4, 'Cokelat Klasik Djambu', 'Kakao pekat asli dipadu susu hangat atau dingin yang menenangkan suasana nugas.', 16000.00, 'public/assets/images/cokelat-klasik.jpg', 'none', 1, 0, 'sweet'),
(12, 4, 'Es Lemon Tea Sereh', 'Teh melati wangi dengan perasan lemon asli dan geprekan batang sereh segar.', 12000.00, 'public/assets/images/lemon-tea-sereh.jpg', 'none', 1, 0, 'mild'),

(13, 5, 'Indomie Kuah/Goreng Khas Djambu', 'Mie instan favorit dengan bumbu racik istimewa, sayur sawi hijau, dan irisan cabai rawit.', 10000.00, 'public/assets/images/indomie-djambu.jpg', 'terlaris', 1, 0, 'none'),
(14, 5, 'Cireng Salju Bumbu Rujak', 'Cireng kenyal renyah di luar isi 10 pcs dengan cocolan sambal rujak gula merah pedas manis.', 14000.00, 'public/assets/images/cireng-salju.jpg', 'none', 1, 0, 'none'),
(15, 5, 'Roti Bakar Cokelat Keju', 'Roti tebal bakar mentega dengan lumeran meses cokelat dan parutan keju cheddar melimpah.', 15000.00, 'public/assets/images/roti-bakar.jpg', 'none', 1, 0, 'sweet'),
(16, 5, 'Kentang Goreng Krispi', 'French fries renyah tabur bumbu keju gurih disajikan dengan saus sambal tomat.', 14000.00, 'public/assets/images/kentang-goreng.jpg', 'none', 0, 0, 'none');

-- 5. VARIAN / MODIFIER MENU
INSERT INTO `menu_variants` (`id`, `menu_item_id`, `variant_name`, `additional_price`) VALUES
(1, 13, 'Polos (Kuah / Goreng)', 0.00),
(2, 13, '+ Telur Setengah Matang / Matang', 3000.00),
(3, 13, '+ Telur & Kornet Spesial', 6000.00),
(4, 4, 'Regular (Ice)', 0.00),
(5, 4, 'Upsize Large (+ Shot Espresso)', 4000.00),
(6, 7, 'Normal Sugar (Rekomendasi)', 0.00),
(7, 7, 'Less Sugar (Rendah Gula)', 0.00),
(8, 10, 'Normal Sugar', 0.00),
(9, 10, 'Less Sugar', 0.00),
(10, 15, 'Cokelat Saja', 0.00),
(11, 15, 'Keju Saja', 0.00),
(12, 15, 'Campur Cokelat Keju Komplit', 2000.00);

-- 6. CONTOH PESANAN AKTIF
INSERT INTO `orders` (`id`, `order_code`, `table_id`, `customer_name`, `order_status`, `subtotal`, `service_fee`, `total_amount`, `customer_notes`, `estimated_minutes`) VALUES
(1, 'DJ-240501', 7, 'Pelanggan Meja 07', 'processing', 34000.00, 0.00, 34000.00, 'Tolong es dipisah ya mas', 8),
(2, 'DJ-240502', 4, 'Bima Rombongan', 'received', 48000.00, 0.00, 48000.00, 'Less sugar untuk semua mocktail', 12);

-- 7. RINCIAN ITEM PESANAN CONTOH
INSERT INTO `order_items` (`id`, `order_id`, `menu_item_id`, `variant_id`, `quantity`, `unit_price_snapshot`, `item_subtotal`, `item_note`) VALUES
(1, 1, 4, 4, 1, 16000.00, 16000.00, 'Normal sugar'),
(2, 1, 7, 7, 1, 18000.00, 18000.00, 'Less sugar'),
(3, 2, 7, 7, 2, 18000.00, 36000.00, 'Less sugar'),
(4, 2, 12, NULL, 1, 12000.00, 12000.00, 'Dingin');

-- 8. PEMBAYARAN TERVERIFIKASI
INSERT INTO `payments` (`id`, `order_id`, `payment_method`, `qris_payload`, `amount`, `status`, `expires_at`, `paid_at`) VALUES
(1, 1, 'QRIS', '00020101021226580014ID.GO.QRIS.WWW01189360099900000102035204581253033605405340005802ID5918Kedai Kopi Djambu6010Yogyakarta6304A1B2', 34000.00, 'paid', DATE_ADD(NOW(), INTERVAL 10 MINUTE), NOW()),
(2, 2, 'QRIS', '00020101021226580014ID.GO.QRIS.WWW01189360099900000102035204581253033605405480005802ID5918Kedai Kopi Djambu6010Yogyakarta6304C3D4', 48000.00, 'paid', DATE_ADD(NOW(), INTERVAL 10 MINUTE), NOW());

-- 9. CONTOH RESERVASI AKTIF
INSERT INTO `reservations` (`id`, `booking_code`, `pic_name`, `whatsapp_number`, `reservation_date`, `reservation_time`, `party_size`, `room_type`, `special_request`, `status`) VALUES
(1, 'RSV-DJ01', 'Bima Komunitas Film', '081234567890', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '19:00:00', 12, 'rooftop_outdoor', 'Butuh colokan proyektor dan area meja panjang', 'confirmed'),
(2, 'RSV-DJ02', 'Dian Nugas Rombongan', '089876543210', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '15:30:00', 6, 'indoor_ac', 'Dekat stop kontak WiFi kuat', 'pending');
