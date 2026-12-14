<?php
/**
 * init.php — shared bootstrap included at the top of every app page.
 * Starts a secure session, connects to MySQL, loads helpers and auth.
 */
declare(strict_types=1);

// ----- Secure session cookie (HttpOnly so JavaScript cannot read it) -----
if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']), // true on https
  ]);
  session_start();
}

// ----- Load config/.env into $CONFIG (never hard-code credentials) -----
$CONFIG = [];
$envFile = dirname(__DIR__) . '/config/.env';
if (is_file($envFile)) {
  foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    $CONFIG[trim($k)] = trim($v);
  }
}
$CONFIG['DB_HOST'] ??= getenv('DB_HOST') ?: 'localhost';
$CONFIG['DB_NAME'] ??= getenv('DB_NAME') ?: 'stitchpk';
$CONFIG['DB_USER'] ??= getenv('DB_USER') ?: 'root';
$CONFIG['DB_PASS'] ??= getenv('DB_PASS') ?: '';

// ----- Database connection (PDO with real prepared statements) -----
try {
  $pdo = new PDO(
    "mysql:host={$CONFIG['DB_HOST']};dbname={$CONFIG['DB_NAME']};charset=utf8mb4",
    $CONFIG['DB_USER'],
    $CONFIG['DB_PASS'],
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ]
  );
} catch (PDOException $e) {
  http_response_code(500);
  error_log('DB connection failed: ' . $e->getMessage());
  exit('Database connection failed. Check config/.env and that MySQL is running.');
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';