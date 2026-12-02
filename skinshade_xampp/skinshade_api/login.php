<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

init_endpoint('POST');
rate_limit('login');

$data = json_body();
$email = mb_strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');

if ($email === '' || $password === '') {
    json_error('Lengkapi email dan kata sandi terlebih dahulu.', 400);
}

$stmt = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Tetap verifikasi hash palsu bila email tidak ada, supaya waktu respons tidak membocorkan keberadaan akun.
$hash = $user ? $user['password_hash'] : '$2y$10$g5I/8LveeOhHIZoIYKvXZOdJqPrJzkH2Kk7gZnPkKb7jwj8Mck2f2';
$valid = password_verify($password, $hash);

if (!$user || !$valid) {
    json_error('Email atau kata sandi salah.', 401);
}

json_out(['ok' => true, 'token' => make_token((int) $user['id']), 'user' => public_user($user)]);
