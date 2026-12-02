<?php
/**
 * Konfigurasi Skin&Shade API.
 * Default di bawah cocok untuk XAMPP bawaan (MySQL user "root" tanpa password).
 */

function skinshade_env(string $key, string $default): string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

// --- Database (XAMPP default) ---
define('DB_DSN', skinshade_env('SKINSHADE_DB_DSN', 'mysql:host=127.0.0.1;port=3306;dbname=skinshade;charset=utf8mb4'));
define('DB_USER', skinshade_env('SKINSHADE_DB_USER', 'root'));
define('DB_PASS', skinshade_env('SKINSHADE_DB_PASS', ''));

// --- Kunci penandatangan token login ---
// WAJIB diganti sebelum website dipakai online (string acak panjang, jangan dibagikan).
define('SECRET_KEY', skinshade_env('SKINSHADE_SECRET', '789b5747801f7abf164b0d4b7acc2f8fc3807508a2c1b167bc3b3d1a3fa8fbf9'));

// Masa berlaku token login (jam)
define('TOKEN_HOURS', 72);

// Batas percobaan daftar/login per IP dalam 5 menit
define('RATE_LIMIT_MAX', (int) skinshade_env('SKINSHADE_RATE_LIMIT', '10'));
define('RATE_LIMIT_WINDOW', 300);

// Origin website yang boleh memanggil API ini.
// 5501 = port Live Server di settings.json websitemu.
define('ALLOWED_ORIGINS', [
    'http://127.0.0.1:5501',
    'http://localhost:5501',
    'http://127.0.0.1:5500',
    'http://localhost:5500',
    'http://localhost',
    'http://127.0.0.1',
    'https://gitakhoiruna.github.io',
]);
