<?php
// api/ai_query.php - Djambu AI (Google Gemini API + DB-Grounded Curated Fallback)
declare(strict_types=1);

require_once __DIR__ . '/../includes/helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$input = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$csrf = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 403);
}

$query = mb_substr(trim((string)($input['query'] ?? '')), 0, 500);
if ($query === '') {
    json_response(['ok' => false, 'message' => 'Pertanyaan tidak boleh kosong.'], 400);
}

$q = mb_strtolower($query, 'UTF-8');
$pdo = Database::getConnection();

// 1. Guardrail cepat: Tolak topik di luar domain kedai kopi (FR-04.4 / E-11)
$outOfDomainKeywords = ['presiden', 'politik', 'kripto', 'saham', 'matematika', 'coding', 'python', 'javascript', 'cuaca jakarta', 'skripsi bab', 'obat sakit', 'prediksi togel', 'judi'];
foreach ($outOfDomainKeywords as $bad) {
    if (str_contains($q, $bad)) {
        json_response([
            'ok' => true,
            'provider' => 'guardrail',
            'intent' => 'out_of_domain',
            'reply' => 'Maaf, saya Djambu AI yang hanya dapat membantu informasi seputar menu, harga, jam buka, fasilitas, dan reservasi Kedai Kopi Djambu ya! Mau saya rekomendasikan kopi atau camilan yang tersedia hari ini?',
            'items' => [],
            'fallback_links' => [
                ['label' => 'Lihat Menu Lengkap', 'url' => 'index.php?page=menu'],
            ],
        ]);
    }
}

// Ekstrak batas budget numerik jika ada (mis. "di bawah 18rb", "< 15000")
function extract_max_budget(string $q): ?int {
    if (preg_match('/(?:di\s*bawah|kurang\s*dari|maks(?:imal)?|budget|<)\s*(?:rp\.?\s*)?(\d+)(?:\s*(?:rb|ribu|k))?/u', $q, $m)) {
        $num = (int)$m[1];
        return ($num < 1000) ? $num * 1000 : $num;
    }
    if (preg_match('/(\d+)\s*(?:rb|ribu|k)/u', $q, $m)) {
        return ((int)$m[1]) * 1000;
    }
    return null;
}

function format_ai_menu_item(array $row): array {
    return [
        'id' => (int)$row['id'],
        'name' => $row['name'],
        'category_name' => $row['category_name'],
        'description' => $row['description'],
        'base_price' => (float)$row['base_price'],
        'formatted_price' => format_rupiah($row['base_price']),
        'image_url' => $row['image_url'] ?: 'public/assets/images/kopi-susu-aren.jpg',
        'label' => $row['label'],
    ];
}

$maxPrice = extract_max_budget($q);

// Ambil katalog menu tersedia langsung dari DB sebagai Single Source of Truth (FR-04.5 / E-10)
$availableRows = $pdo->query(
    'SELECT m.*, c.name AS category_name, c.slug AS category_slug
     FROM menu_items m
     JOIN menu_categories c ON c.id = m.category_id
     WHERE m.is_available = 1
     ORDER BY c.sort_order ASC, m.id ASC'
)->fetchAll();

$availableById = [];
$catalogForPrompt = [];
foreach ($availableRows as $row) {
    $id = (int)$row['id'];
    $availableById[$id] = $row;
    $catalogForPrompt[] = [
        'id' => $id,
        'name' => $row['name'],
        'category' => $row['category_name'],
        'price_rp' => (int)$row['base_price'],
        'is_coffee' => ((int)$row['is_coffee'] === 1),
        'sweetness' => $row['sweetness_level'],
        'label' => $row['label'],
        'desc' => $row['description'],
    ];
}

// 2. Panggil Google Gemini API jika API Key tersedia & mode tidak dipaksa lokal
$aiMode = getenv('DJAMBU_AI_MODE') ?: 'auto';
if ($aiMode !== 'local' && defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
    try {
        $storeStatus = get_store_status();
        $systemPrompt = "Kamu adalah Djambu AI, asisten resmi Kedai Kopi Djambu (Yogyakarta) berbahasa Indonesia yang ramah, ringkas, dan akurat.\n"
            . "ATURAN WAJIB:\n"
            . "1. Jawab HANYA berdasarkan data resmi kedai di bawah ini. Dilarang keras mengarang menu, harga, promo, atau fasilitas di luar data.\n"
            . "2. Jika pertanyaan tidak berkaitan dengan Kedai Kopi Djambu (misal politik, coding, matematika, kripto, dll), set intent='out_of_domain' dan recommended_ids=[].\n"
            . "3. Jika informasi tidak ada di basis pengetahuan kedai, set intent='unknown_fallback', akui tidak tahu dengan sopan, arahkan ke kasir/katalog, dan recommended_ids=[].\n"
            . "4. Untuk rekomendasi menu, pilih maksimal 4 id dari daftar MENU_TERSEDIA di bawah yang paling relevan"
            . ($maxPrice !== null ? " dengan price_rp <= {$maxPrice}" : "")
            . ". Jangan menyebut menu yang tidak ada di MENU_TERSEDIA.\n\n"
            . "INFO_KEDAI:\n"
            . "- Alamat: " . CAFE_ADDRESS . "\n"
            . "- Jam Buka: Setiap hari 10.00 - 02.00 WIB (Last Order 01.30 WIB). Status saat ini ({$storeStatus['current_time']} WIB): " . ($storeStatus['can_order'] ? 'BUKA menerima pesanan' : 'TUTUP / lewat last order') . ".\n"
            . "- WiFi: SSID '" . CAFE_WIFI_SSID . "', Sandi '" . CAFE_WIFI_PASS . "'. Banyak colokan listrik di area Indoor AC dan Rooftop Outdoor.\n"
            . "- Reservasi Rombongan: Minimal " . MIN_RESERVATION_PAX . " orang, bebas biaya sewa ruang (deposit Rp0), pilihan area Indoor AC / Rooftop Outdoor.\n"
            . "- Pembayaran: QRIS dinamis di meja, biaya layanan Rp0 (harga nett).\n\n"
            . "MENU_TERSEDIA (JSON):\n" . json_encode($catalogForPrompt, JSON_UNESCAPED_UNICODE);

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $query]]],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 450,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'intent' => [
                            'type' => 'STRING',
                            'enum' => ['menu_recommendation', 'facility_info', 'hours_info', 'reservation_info', 'out_of_domain', 'unknown_fallback'],
                        ],
                        'reply' => ['type' => 'STRING'],
                        'recommended_ids' => [
                            'type' => 'ARRAY',
                            'items' => ['type' => 'INTEGER'],
                        ],
                    ],
                    'required' => ['intent', 'reply', 'recommended_ids'],
                ],
            ],
        ];

        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL) . ':generateContent?key=' . rawurlencode(GEMINI_API_KEY);
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $rawResp = false;
        $httpCode = 0;

        if (function_exists('curl_init') && $jsonPayload !== false) {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $jsonPayload,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_CONNECTTIMEOUT => 4,
            ]);
            $rawResp = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } elseif (ini_get('allow_url_fopen') && $jsonPayload !== false) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => $jsonPayload,
                    'timeout' => 8,
                    'ignore_errors' => true,
                ],
            ]);
            $rawResp = @file_get_contents($endpoint, false, $ctx);
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $hm)) {
                $httpCode = (int)$hm[1];
            }
        }

        if ($rawResp !== false && $httpCode >= 200 && $httpCode < 300) {
            $apiData = json_decode((string)$rawResp, true);
            $rawText = $apiData['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode((string)$rawText, true);

            if (is_array($parsed) && !empty($parsed['reply'])) {
                $intent = (string)($parsed['intent'] ?? 'menu_recommendation');
                $recItems = [];
                foreach ((array)($parsed['recommended_ids'] ?? []) as $rid) {
                    $ridInt = (int)$rid;
                    if (!isset($availableById[$ridInt])) {
                        continue;
                    }
                    if ($maxPrice !== null && (float)$availableById[$ridInt]['base_price'] > $maxPrice) {
                        continue;
                    }
                    $recItems[$ridInt] = format_ai_menu_item($availableById[$ridInt]);
                    if (count($recItems) >= 4) {
                        break;
                    }
                }

                $links = [];
                if ($intent === 'reservation_info') {
                    $links[] = ['label' => 'Buka Formulir Reservasi', 'url' => 'index.php?page=reservation'];
                }
                if ($intent === 'unknown_fallback') {
                    $waUrl = 'https://wa.me/' . CAFE_WHATSAPP . '?text=' . rawurlencode('Halo Kedai Kopi Djambu, saya mau tanya: ' . $query);
                    $links[] = ['label' => 'Hubungi Kasir (WhatsApp)', 'url' => $waUrl, 'external' => true];
                }
                $links[] = ['label' => 'Lihat Semua Menu', 'url' => 'index.php?page=menu'];

                json_response([
                    'ok' => true,
                    'provider' => 'gemini',
                    'model' => GEMINI_MODEL,
                    'intent' => $intent,
                    'reply' => (string)$parsed['reply'],
                    'items' => array_values($recItems),
                    'fallback_links' => $links,
                ]);
            }
        }
    } catch (Throwable $e) {
        // Lanjut ke Fallback Lokal Terkurasi di bawah jika koneksi Gemini gagal/dibatasi hosting
    }
}

// 3. Fallback Lokal Terkurasi (Aktif otomatis jika offline / timeout / mode local - E-14)
if (preg_match('/wifi|wi-fi|password|sandi|colokan|stop kontak|listrik|ac|rooftop|nugas|tempat/u', $q) && !preg_match('/menu|kopi|makan|minum|rekomendasi|harga|murah|manis|segar/u', $q)) {
    json_response([
        'ok' => true,
        'provider' => 'fallback',
        'intent' => 'facility_info',
        'reply' => "Fasilitas nugas di Kedai Kopi Djambu siap menemani kamu:\n• WiFi: **" . CAFE_WIFI_SSID . "** (Sandi: `" . CAFE_WIFI_PASS . "`)\n• Tersedia banyak colokan listrik di area **Indoor AC** dan **Rooftop Outdoor**.\n• Lokasi: " . CAFE_ADDRESS . ".",
        'items' => [],
        'fallback_links' => [
            ['label' => 'Reservasi Rombongan', 'url' => 'index.php?page=reservation'],
            ['label' => 'Jelajah Menu', 'url' => 'index.php?page=menu'],
        ],
    ]);
}

if (preg_match('/jam buka|tutup|buka jam|last order|operasional|kapan buka/u', $q)) {
    $status = get_store_status();
    $stateMsg = $status['can_order']
        ? 'Saat ini kedai sedang **BUKA** dan masih menerima pesanan.'
        : ($status['is_open'] ? 'Kedai masih buka, namun batas **Last Order 01.30 WIB** telah lewat.' : 'Saat ini kedai sedang **TUTUP**.');
    json_response([
        'ok' => true,
        'provider' => 'fallback',
        'intent' => 'hours_info',
        'reply' => "Kedai Kopi Djambu buka setiap hari pukul **10.00 – 02.00 WIB**, dengan batas pemesanan terakhir (*Last Order*) pukul **01.30 WIB**.\n{$stateMsg}",
        'items' => [],
        'fallback_links' => [
            ['label' => 'Lihat Menu', 'url' => 'index.php?page=menu'],
        ],
    ]);
}

if (preg_match('/reservasi|booking|rombongan|rapat|komunitas|pesan tempat/u', $q)) {
    json_response([
        'ok' => true,
        'provider' => 'fallback',
        'intent' => 'reservation_info',
        'reply' => "Untuk reservasi rombongan minimal **4 orang** (bebas biaya sewa ruang / deposit Rp0). Kamu bisa memilih area **Indoor AC** atau **Rooftop Outdoor**, lalu konfirmasi akan dikirim staf via WhatsApp.",
        'items' => [],
        'fallback_links' => [
            ['label' => 'Buka Formulir Reservasi', 'url' => 'index.php?page=reservation'],
        ],
    ]);
}

$sql = 'SELECT m.*, c.name AS category_name, c.slug AS category_slug
        FROM menu_items m
        JOIN menu_categories c ON c.id = m.category_id
        WHERE m.is_available = 1';
$params = [];

if ($maxPrice !== null) {
    $sql .= ' AND m.base_price <= :max_price';
    $params[':max_price'] = $maxPrice;
}

$wantsNonCoffee = (bool)preg_match('/non[\s-]?kopi|bukan kopi|tanpa kopi|teh|cokelat|matcha/u', $q);
$wantsCoffee = !$wantsNonCoffee && (bool)preg_match('/kopi|coffee|espresso|latte|mocktail|cold brew|tubruk|americano/u', $q);
$wantsFood = (bool)preg_match('/makan|makanan|lapar|indomie|cireng|roti|kentang|camilan|kudapan/u', $q);
$wantsSweet = (bool)preg_match('/manis|creamy|aren|caramel|cokelat|nugas/u', $q);
$wantsFresh = (bool)preg_match('/segar|seger|buah|soda|mocktail|dingin|lemon/u', $q);
$wantsCheap = (bool)preg_match('/murah|hemat|terjangkau/u', $q);

if ($wantsNonCoffee && !$wantsFood) {
    $sql .= " AND m.is_coffee = 0 AND c.slug != 'food'";
} elseif ($wantsCoffee && !$wantsFood) {
    $sql .= ' AND m.is_coffee = 1';
} elseif ($wantsFood && !$wantsCoffee) {
    $sql .= " AND c.slug = 'food'";
}

if ($wantsSweet && !$wantsFresh) {
    $sql .= " AND m.sweetness_level IN ('sweet', 'mild')";
} elseif ($wantsFresh) {
    $sql .= " AND (c.slug = 'coffee-mocktail' OR m.name LIKE '%Lemon%' OR m.name LIKE '%Americano%' OR m.name LIKE '%Berry%')";
}

if ($wantsCheap && $maxPrice === null) {
    $sql .= ' ORDER BY m.base_price ASC, m.id ASC LIMIT 4';
} else {
    $sql .= " ORDER BY CASE WHEN m.label = 'terlaris' THEN 0 WHEN m.label = 'baru' THEN 1 ELSE 2 END, m.base_price ASC LIMIT 4";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

if (empty($items)) {
    $isMenuIntent = ($maxPrice !== null || $wantsCoffee || $wantsNonCoffee || $wantsFood || $wantsSweet || $wantsFresh || $wantsCheap || preg_match('/menu|rekomendasi|rekom|pesan|jual|ada apa/u', $q));
    if ($isMenuIntent) {
        $waUrl = 'https://wa.me/' . CAFE_WHATSAPP . '?text=' . rawurlencode('Halo Kasir Kedai Kopi Djambu, saya ingin bertanya tentang: ' . $query);
        json_response([
            'ok' => true,
            'provider' => 'fallback',
            'intent' => 'no_match_menu',
            'reply' => 'Maaf, saya belum menemukan menu tersedia yang cocok persis dengan kriteria tersebut di daftar menu saat ini. Kamu bisa cek katalog lengkap atau tanyakan langsung ke kasir ya.',
            'items' => [],
            'fallback_links' => [
                ['label' => 'Buka Katalog Menu', 'url' => 'index.php?page=menu'],
                ['label' => 'Tanya Kasir via WhatsApp', 'url' => $waUrl, 'external' => true],
            ],
        ]);
    }

    $waUrl = 'https://wa.me/' . CAFE_WHATSAPP . '?text=' . rawurlencode('Halo Kedai Kopi Djambu, saya mau tanya: ' . $query);
    json_response([
        'ok' => true,
        'provider' => 'fallback',
        'intent' => 'unknown_fallback',
        'reply' => 'Maaf, informasi tersebut belum tersedia di basis pengetahuan resmi Kedai Kopi Djambu. Agar tidak keliru, silakan hubungi staf/kasir kami langsung via WhatsApp atau jelajahi katalog menu kami.',
        'items' => [],
        'fallback_links' => [
            ['label' => 'Hubungi Kasir (WhatsApp)', 'url' => $waUrl, 'external' => true],
            ['label' => 'Lihat Menu Resmi', 'url' => 'index.php?page=menu'],
        ],
    ]);
}

$intro = 'Berikut rekomendasi menu **tersedia** dari database resmi Kedai Kopi Djambu';
if ($maxPrice !== null) {
    $intro .= ' dengan harga maksimal **' . format_rupiah($maxPrice) . '**';
}
$intro .= ':';

$formattedItems = array_map('format_ai_menu_item', $items);

json_response([
    'ok' => true,
    'provider' => 'fallback',
    'intent' => 'menu_recommendation',
    'reply' => $intro,
    'items' => $formattedItems,
    'fallback_links' => [
        ['label' => 'Lihat Semua Menu', 'url' => 'index.php?page=menu'],
    ],
]);
