<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

init_endpoint('POST');

$data = json_body();
$answers = $data['answers'] ?? null;

if (!is_array($answers) || !array_is_list($answers) || count($answers) !== SKIN_QUESTION_COUNT) {
    json_error('Kirim tepat ' . SKIN_QUESTION_COUNT . " jawaban dalam array 'answers'.", 400, 'answers');
}

$keys = [];
foreach ($answers as $i => $a) {
    $k = skin_normalize_answer($a);
    if ($k === null) {
        json_error('Jawaban nomor ' . ($i + 1) . ' tidak valid. Gunakan indeks 0–4 atau salah satu dari: ' . implode(', ', SKIN_TYPE_ORDER) . '.', 400, 'answers');
    }
    $keys[] = $k;
}

[$type, $scores] = skin_score($keys);
$result = skin_build_result($type, $scores);

// Token bersifat opsional: bila ada & valid, hasil disimpan ke riwayat akun.
$saved = false;
$user = current_user();
if ($user !== null) {
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO analyses (user_id, answers, skin_type, scores, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$user['id'], json_encode($keys), $type, json_encode($scores), now_db()]);
    $result['id'] = (int) $pdo->lastInsertId();
    $saved = true;
}

json_out(['ok' => true, 'saved' => $saved, 'result' => $result]);
