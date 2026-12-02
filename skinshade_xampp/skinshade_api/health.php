<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

init_endpoint('GET');

// Cek koneksi database sekalian, supaya mudah mendiagnosis masalah XAMPP.
try {
    db()->query('SELECT 1');
    json_out(['ok' => true, 'service' => 'skinshade-api', 'database' => 'terhubung']);
} catch (Throwable $e) {
    error_log('[skinshade] health: ' . $e->getMessage());
    json_out(['ok' => false, 'service' => 'skinshade-api', 'error' => 'Database tidak terhubung. Pastikan MySQL di XAMPP menyala dan database.sql sudah di-import.'], 503);
}
