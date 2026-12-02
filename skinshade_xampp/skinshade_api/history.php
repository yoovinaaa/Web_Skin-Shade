<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

init_endpoint('GET');
$user = require_user();

$stmt = db()->prepare('SELECT id, skin_type, scores, created_at FROM analyses WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
$stmt->execute([$user['id']]);

$details = skin_details();
$items = [];
foreach ($stmt->fetchAll() as $r) {
    $items[] = [
        'id' => (int) $r['id'],
        'type' => $r['skin_type'],
        'name' => $details[$r['skin_type']]['name'] ?? $r['skin_type'],
        'scores' => json_decode($r['scores'], true),
        'created_at' => to_iso($r['created_at']),
    ];
}

json_out(['ok' => true, 'items' => $items]);
