<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

init_endpoint('GET');
json_out(['ok' => true, 'user' => public_user(require_user())]);
