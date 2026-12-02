<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

init_endpoint('POST');
rate_limit('register');

$data = json_body();
$name = trim((string) ($data['name'] ?? ''));
$email = mb_strtolower(trim((string) ($data['email'] ?? '')));
$password = (string) ($data['password'] ?? '');
$confirm = (string) ($data['confirm_password'] ?? $data['confirmPassword'] ?? '');

if ($name === '' || $email === '' || $password === '' || $confirm === '') {
    json_error('Lengkapi semua kolom terlebih dahulu.', 400);
}
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    json_error('Nama lengkap harus 2–100 karakter.', 400, 'name');
}
if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Format email tidak valid.', 400, 'email');
}
if (mb_strlen($password) < 8) {
    json_error('Kata sandi minimal 8 karakter.', 400, 'password');
}
if (strlen($password) > 72) { // batas bcrypt
    json_error('Kata sandi terlalu panjang (maksimal 72 karakter).', 400, 'password');
}
if ($password !== $confirm) {
    json_error('Konfirmasi kata sandi belum sama.', 400, 'confirm_password');
}

$pdo = db();
try {
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), now_db()]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') { // pelanggaran UNIQUE: email sudah ada
        json_error('Email sudah terdaftar. Silakan masuk.', 409, 'email');
    }
    throw $e;
}

$id = (int) $pdo->lastInsertId();
json_out([
    'ok' => true,
    'token' => make_token($id),
    'user' => ['id' => $id, 'name' => $name, 'email' => $email],
], 201);
