<?php
declare(strict_types=1);

function loadEnvFile(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

loadEnvFile(__DIR__ . '/.env');

function envVal(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val === false || $val === '') {
        return $default;
    }
    return (string)$val;
}

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = envVal('DB_HOST', 'localhost');
    $port = envVal('DB_PORT', '3306');
    $db   = envVal('DB_NAME', 'product_inventory_db');
    $user = envVal('DB_USER', 'root');
    $pass = envVal('DB_PASS', '');

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('inv_session');
    session_start();

    $secret = envVal('SESSION_SECRET', '');
    if ($secret !== '' && !empty($_SESSION['admin_id'])) {
        $payload = (string)$_SESSION['admin_id'] . '|' . (string)($_SESSION['admin_username'] ?? '');
        $expectedSig = hash_hmac('sha256', $payload, $secret);
        $currentSig = (string)($_SESSION['session_sig'] ?? '');
        if (!hash_equals($expectedSig, $currentSig)) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
    }
}

function setSignedSessionAdmin(int $adminId, string $username): void
{
    startSecureSession();
    session_regenerate_id(true);

    $secret = envVal('SESSION_SECRET', '');
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_username'] = $username;
    $_SESSION['session_sig'] = $secret !== ''
        ? hash_hmac('sha256', $adminId . '|' . $username, $secret)
        : '';
}

function isAdminLoggedIn(): bool
{
    startSecureSession();
    if (empty($_SESSION['admin_id'])) {
        return false;
    }

    $secret = envVal('SESSION_SECRET', '');
    if ($secret !== '') {
        $payload = (string)$_SESSION['admin_id'] . '|' . (string)($_SESSION['admin_username'] ?? '');
        $expectedSig = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expectedSig, (string)($_SESSION['session_sig'] ?? ''));
    }

    return true;
}

function requireJsonAuth(): void
{
    if (!isAdminLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
}