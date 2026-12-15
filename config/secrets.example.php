<?php
// config/secrets.example.php - Salin menjadi config/secrets.php untuk XAMPP atau InfinityFree
declare(strict_types=1);

return [
    // Google Gemini API Key
    'GEMINI_API_KEY' => 'ISI_DENGAN_GOOGLE_GEMINI_API_KEY_ANDA',
    'GEMINI_MODEL'   => 'gemini-flash-lite-latest',

    // Konfigurasi MySQL (Isi sesuai panel MySQL Databases di InfinityFree untuk kedaikopidjambu.free.je)
    // Contoh InfinityFree: DB_HOST => 'sqlXXX.infinityfree.com', DB_NAME => 'if0_XXXXXXX_kedaikopidjambu', DB_USER => 'if0_XXXXXXX'
    'DB_DRIVER' => 'mysql', // Gunakan 'mysql' di InfinityFree atau 'auto' di XAMPP lokal
    'DB_HOST'   => 'localhost',
    'DB_PORT'   => '3306',
    'DB_NAME'   => 'kedaikopidjambu',
    'DB_USER'   => 'root',
    'DB_PASS'   => '',
];
