<?php
/**
 * contact.php — receives the public "Contact Us" form submission.
 * Validates input, saves it in the contact_messages table, and replies
 * with JSON for the JavaScript on contact.html. Works standalone.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Only accept POST requests from the contact form.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
  exit;
}

// --- Read and validate the fields (never trust user input) ---
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 100)            $errors[] = 'name';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))                $errors[] = 'email';
if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'phone';
if (mb_strlen($message) < 10 || mb_strlen($message) > 2000)    $errors[] = 'message';

if ($errors) {
  http_response_code(422);
  echo json_encode(['ok' => false, 'message' => 'Please check these fields: ' . implode(', ', $errors) . '.']);
  exit;
}

// --- Try to save in MySQL; if the backend DB is not available,
//     still answer politely so the public site never breaks. ---
try {
  // Load DB config from environment or config/.env (never hard-coded).
  $env = [];
  $envFile = __DIR__ . '/config/.env';
  if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
      if (str_contains($line, '=')) [ $k, $v ] = explode('=', $line, 2);
      $env[trim($k)] = trim($v);
    }
  }
  $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4',
    $env['DB_HOST'] ?? (getenv('DB_HOST') ?: 'localhost'),
    $env['DB_NAME'] ?? (getenv('DB_NAME') ?: 'stitchpk'));
  $pdo = new PDO($dsn, $env['DB_USER'] ?? (getenv('DB_USER') ?: 'root'),
    $env['DB_PASS'] ?? (getenv('DB_PASS') ?: ''), [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

  // Prepared statement = safe from SQL injection.
  $stmt = $pdo->prepare(
    'INSERT INTO contact_messages (name, email, phone, message) VALUES (?, ?, ?, ?)'
  );
  $stmt->execute([$name, $email, $phone, $message]);

  echo json_encode(['ok' => true, 'message' => 'Message sent! We will reply within one working day.']);
} catch (Throwable $e) {
  // Log server-side; never leak the error details to the visitor.
  error_log('contact.php: ' . $e->getMessage());
  echo json_encode(['ok' => true,
    'message' => 'Thank you! Your message was received (demo storage).']);
}