<?php
declare(strict_types=1);

/**
 * Fungsi bersama untuk semua endpoint: CORS, JSON, database, token login, rate limit.
 * File ini di-include oleh register.php, login.php, dst.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/skin.php';

// Error PHP jangan ikut tercetak ke respons (merusak JSON); catat ke log Apache saja.
ini_set('display_errors', '0');
error_reporting(E_ALL);

// ---------------------------------------------------------------- Respons JSON
function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, ?string $field = null): void
{
    $body = ['ok' => false, 'error' => $message];
    if ($field !== null) {
        $body['field'] = $field;
    }
    json_out($body, $status);
}

set_exception_handler(function (Throwable $e): void {
    error_log('[skinshade] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    json_error('Terjadi kesalahan pada server.', 500);
});

// ---------------------------------------------------------------- CORS
function handle_cors(): void
{
    header('Content-Type: application/json; charset=utf-8');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && in_array($origin, ALLOWED_ORIGINS, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Max-Age: 600');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

/** Panggil di awal setiap endpoint. */
function init_endpoint(string $method): void
{
    handle_cors();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        json_error('Metode tidak diizinkan.', 405);
    }
}

function json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '' || strlen($raw) > 65536) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ---------------------------------------------------------------- Database
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function now_db(): string
{
    return gmdate('Y-m-d H:i:s');
}

function to_iso(string $dbTime): string
{
    return str_replace(' ', 'T', $dbTime) . 'Z';
}

// ---------------------------------------------------------------- Rate limit
function rate_limit(string $action): void
{
    $pdo = db();
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
    $now = time();

    $pdo->prepare('DELETE FROM rate_limits WHERE created_at < ?')->execute([$now - RATE_LIMIT_WINDOW]);

    $stmt = $pdo->prepare('SELECT COUNT(*) AS n FROM rate_limits WHERE ip = ? AND action = ? AND created_at >= ?');
    $stmt->execute([$ip, $action, $now - RATE_LIMIT_WINDOW]);
    if ((int) $stmt->fetch()['n'] >= RATE_LIMIT_MAX) {
        json_error('Terlalu banyak percobaan. Coba lagi beberapa menit lagi.', 429);
    }
    $pdo->prepare('INSERT INTO rate_limits (ip, action, created_at) VALUES (?, ?, ?)')->execute([$ip, $action, $now]);
}

// ---------------------------------------------------------------- Token login (JWT HS256)
function b64url_encode(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function b64url_decode(string $s): string|false
{
    return base64_decode(strtr($s, '-_', '+/'), true);
}

function make_token(int $userId): string
{
    $now = time();
    $head = b64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $body = b64url_encode(json_encode(['sub' => (string) $userId, 'iat' => $now, 'exp' => $now + TOKEN_HOURS * 3600]));
    $sig = b64url_encode(hash_hmac('sha256', "$head.$body", SECRET_KEY, true));
    return "$head.$body.$sig";
}

function verify_token(string $token): ?int
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    [$head, $body, $sig] = $parts;
    $expected = b64url_encode(hash_hmac('sha256', "$head.$body", SECRET_KEY, true));
    if (!hash_equals($expected, $sig)) {
        return null;
    }
    $h = json_decode((string) b64url_decode($head), true);
    $p = json_decode((string) b64url_decode($body), true);
    if (!is_array($h) || ($h['alg'] ?? '') !== 'HS256' || !is_array($p)) {
        return null;
    }
    if (!isset($p['exp'], $p['sub']) || (int) $p['exp'] < time() || !ctype_digit((string) $p['sub'])) {
        return null;
    }
    return (int) $p['sub'];
}

function bearer_token(): ?string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
    if ($h === null && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower((string) $k) === 'authorization') {
                $h = $v;
            }
        }
    }
    if (is_string($h) && preg_match('/^Bearer\s+(.+)$/i', $h, $m)) {
        return trim($m[1]);
    }
    return null;
}

/** Kembalikan baris user dari token, atau null bila tidak ada / tidak valid. */
function current_user(): ?array
{
    $token = bearer_token();
    if ($token === null) {
        return null;
    }
    $uid = verify_token($token);
    if ($uid === null) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email FROM users WHERE id = ?');
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_user(): array
{
    $user = current_user();
    if ($user === null) {
        json_error('Sesi tidak valid atau sudah berakhir. Silakan masuk lagi.', 401);
    }
    return $user;
}

function public_user(array $row): array
{
    return ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email']];
}
