<?php
// modules/customer/reservation.php (SCR-08 & SCR-08b: Formulir Reservasi Rombongan & Status)
declare(strict_types=1);

$errors = [];
$createdReservation = null;
$todayStr = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $picName = mb_substr(trim((string)($_POST['pic_name'] ?? '')), 0, 100);
        $whatsapp = preg_replace('/[^0-9+]/', '', (string)($_POST['whatsapp_number'] ?? ''));
        $resDate = trim((string)($_POST['reservation_date'] ?? ''));
        $resTime = trim((string)($_POST['reservation_time'] ?? ''));
        $partySize = (int)($_POST['party_size'] ?? 0);
        $roomType = (string)($_POST['room_type'] ?? 'indoor_ac');
        $specialReq = mb_substr(trim((string)($_POST['special_request'] ?? '')), 0, 300);

        if ($picName === '') {
            $errors[] = 'Nama PIC / Komunitas wajib diisi.';
        }
        if (strlen($whatsapp) < 9 || strlen($whatsapp) > 15) {
            $errors[] = 'Nomor WhatsApp aktif tidak valid (9–15 digit).';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $resDate) || $resDate < $todayStr) {
            $errors[] = 'Tanggal reservasi tidak boleh di masa lalu.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $resTime)) {
            $errors[] = 'Format jam kedatangan tidak valid.';
        }
        if ($partySize < MIN_RESERVATION_PAX) {
            $errors[] = 'Jumlah peserta rombongan minimal ' . MIN_RESERVATION_PAX . ' orang.';
        }
        if (!in_array($roomType, ['indoor_ac', 'rooftop_outdoor'], true)) {
            $roomType = 'indoor_ac';
        }

        if (empty($errors)) {
            $bookingCode = 'RSV-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $stmt = $pdo->prepare(
                'INSERT INTO reservations (booking_code, pic_name, whatsapp_number, reservation_date, reservation_time, party_size, room_type, special_request, status)
                 VALUES (:code, :pic, :wa, :rdate, :rtime, :pax, :room, :req, :status)'
            );
            $stmt->execute([
                ':code' => $bookingCode,
                ':pic' => $picName,
                ':wa' => $whatsapp,
                ':rdate' => $resDate,
                ':rtime' => $resTime . ':00',
                ':pax' => $partySize,
                ':room' => $roomType,
                ':req' => $specialReq !== '' ? $specialReq : null,
                ':status' => 'pending',
            ]);
            $_SESSION['last_booking_code'] = $bookingCode;
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Location: index.php?page=reservation&booking=' . urlencode($bookingCode));
            exit;
        }
    }
}

$viewCode = trim((string)($_GET['booking'] ?? ''));
if ($viewCode !== '') {
    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE booking_code = :code LIMIT 1');
    $stmt->execute([':code' => $viewCode]);
    $createdReservation = $stmt->fetch();
}
?>
<div class="max-w-xl mx-auto flex flex-col gap-5">
    <?php if ($createdReservation): ?>
        <!-- SCR-08b: Status Reservasi Terkirim -->
        <?php
        $waText = "Halo Admin Kedai Kopi Djambu, saya telah mengajukan reservasi rombongan:\n"
            . "Kode: {$createdReservation['booking_code']}\n"
            . "PIC: {$createdReservation['pic_name']}\n"
            . "Tanggal: {$createdReservation['reservation_date']} jam " . substr($createdReservation['reservation_time'], 0, 5) . " WIB\n"
            . "Jumlah: {$createdReservation['party_size']} orang (" . format_table_location($createdReservation['room_type']) . ")\n"
            . "Mohon konfirmasinya ya. Terima kasih!";
        $waLink = 'https://wa.me/' . CAFE_WHATSAPP . '?text=' . rawurlencode($waText);
        ?>
        <section class="bg-surface-card rounded-2xl p-6 border border-border-subtle shadow-sm text-center flex flex-col items-center gap-3">
            <div class="w-14 h-14 rounded-full bg-status-success-bg text-status-success flex items-center justify-center">
                <span class="material-symbols-outlined text-[32px]">event_available</span>
            </div>
            <div>
                <span class="px-3 py-1 rounded-full bg-status-warning-bg text-status-warning text-xs font-bold uppercase">
                    Status: <?= e(ucfirst($createdReservation['status'])) ?> (Menunggu Konfirmasi)
                </span>
                <h2 class="text-xl font-extrabold text-text-main mt-2">Permintaan Reservasi Terkirim!</h2>
                <p class="text-xs text-text-muted mt-1">Kode Booking Anda: <strong class="text-primary"><?= e($createdReservation['booking_code']) ?></strong></p>
            </div>
            <div class="w-full bg-surface-container-low rounded-xl p-4 text-left text-xs flex flex-col gap-2 border border-border-subtle">
                <div class="flex justify-between"><span class="text-text-muted">Penanggung Jawab</span><strong><?= e($createdReservation['pic_name']) ?></strong></div>
                <div class="flex justify-between"><span class="text-text-muted">Jadwal</span><strong><?= e($createdReservation['reservation_date']) ?> • <?= e(substr($createdReservation['reservation_time'], 0, 5)) ?> WIB</strong></div>
                <div class="flex justify-between"><span class="text-text-muted">Peserta</span><strong><?= (int)$createdReservation['party_size'] ?> Orang</strong></div>
                <div class="flex justify-between"><span class="text-text-muted">Area</span><strong><?= e(format_table_location($createdReservation['room_type'])) ?></strong></div>
                <?php if ($createdReservation['special_request']): ?>
                    <div class="pt-1 border-t border-border-subtle/50 text-text-muted">Catatan: <em>"<?= e($createdReservation['special_request']) ?>"</em></div>
                <?php endif; ?>
            </div>
            <a href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer" class="w-full h-11 rounded-xl bg-status-success text-white font-bold text-xs flex items-center justify-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-[18px]">chat</span>
                Konfirmasi Cepat via WhatsApp Admin
            </a>
            <a href="index.php?page=reservation" class="text-xs font-semibold text-primary hover:underline">Buat Reservasi Lainnya</a>
        </section>
    <?php else: ?>
        <!-- SCR-08: Formulir Reservasi Rombongan -->
        <div>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-extrabold text-text-main">Reservasi Rombongan</h2>
                <span class="px-2.5 py-1 rounded-full bg-status-success-bg text-status-success text-xs font-semibold">Slot Buka</span>
            </div>
            <p class="text-xs text-text-muted mt-1">Min. 4 orang • Bebas biaya sewa ruang (Deposit Rp0)</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-error-container text-status-error rounded-xl p-3.5 text-xs font-semibold border border-status-error/20">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=reservation" class="flex flex-col gap-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex flex-col gap-3">
                <h3 class="text-sm font-bold text-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[19px]">badge</span> Kontak Penanggung Jawab
                </h3>
                <div>
                    <label for="pic_name" class="text-xs font-semibold block mb-1">Nama PIC / Komunitas *</label>
                    <input id="pic_name" name="pic_name" type="text" required value="<?= e($_POST['pic_name'] ?? '') ?>" placeholder="Contoh: Bima Komunitas Film" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label for="whatsapp_number" class="text-xs font-semibold block mb-1">Nomor WhatsApp Aktif *</label>
                    <input id="whatsapp_number" name="whatsapp_number" type="tel" required value="<?= e($_POST['whatsapp_number'] ?? '') ?>" placeholder="081234567890" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
            </div>

            <div class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex flex-col gap-3">
                <h3 class="text-sm font-bold text-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[19px]">calendar_clock</span> Jadwal &amp; Kapasitas
                </h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="reservation_date" class="text-xs font-semibold block mb-1">Tanggal *</label>
                        <input id="reservation_date" name="reservation_date" type="date" min="<?= e($todayStr) ?>" required value="<?= e($_POST['reservation_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label for="reservation_time" class="text-xs font-semibold block mb-1">Jam Kedatangan *</label>
                        <input id="reservation_time" name="reservation_time" type="time" required value="<?= e($_POST['reservation_time'] ?? '19:00') ?>" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                </div>
                <div>
                    <label for="party_size" class="text-xs font-semibold block mb-1">Jumlah Orang (Minimal 4 orang) *</label>
                    <input id="party_size" name="party_size" type="number" min="4" max="60" required value="<?= e($_POST['party_size'] ?? '6') ?>" class="w-full h-11 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <span class="text-xs font-semibold block mb-1.5">Pilihan Area</span>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="p-3 rounded-xl border border-border-subtle bg-surface-container-low cursor-pointer flex items-center gap-2">
                            <input type="radio" name="room_type" value="indoor_ac" <?= (($_POST['room_type'] ?? 'indoor_ac') === 'indoor_ac') ? 'checked' : '' ?> class="accent-primary">
                            <div class="text-xs">
                                <p class="font-bold text-text-main">Indoor AC</p>
                                <p class="text-text-muted">Banyak colokan, tenang</p>
                            </div>
                        </label>
                        <label class="p-3 rounded-xl border border-border-subtle bg-surface-container-low cursor-pointer flex items-center gap-2">
                            <input type="radio" name="room_type" value="rooftop_outdoor" <?= (($_POST['room_type'] ?? '') === 'rooftop_outdoor') ? 'checked' : '' ?> class="accent-primary">
                            <div class="text-xs">
                                <p class="font-bold text-text-main">Rooftop Outdoor</p>
                                <p class="text-text-muted">Santai, bebas asap</p>
                            </div>
                        </label>
                    </div>
                </div>
                <div>
                    <label for="special_request" class="text-xs font-semibold block mb-1">Catatan Khusus (Opsional)</label>
                    <textarea id="special_request" name="special_request" rows="2" placeholder="Misal: butuh stop kontak proyektor, meja panjang..." class="w-full p-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary"><?= e($_POST['special_request'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Ketentuan & Lokasi -->
            <div class="bg-surface-subtle rounded-2xl p-4 border border-border-subtle text-xs text-text-muted space-y-1.5">
                <p class="font-bold text-text-main">Ketentuan Reservasi &amp; Lokasi</p>
                <p>• Pembatalan atau perubahan jadwal dapat dilakukan maksimal H-1 melalui WhatsApp kedai.</p>
                <p>• Alamat: <?= e(CAFE_ADDRESS) ?> • Instagram: <strong><?= e(CAFE_INSTAGRAM) ?></strong></p>
            </div>

            <button type="submit" class="w-full h-12 rounded-xl bg-primary hover:bg-brand-primary-hover text-white font-bold text-sm shadow-md active:scale-98 transition-transform">
                Kirim Permintaan Reservasi
            </button>
        </form>
    <?php endif; ?>
</div>
