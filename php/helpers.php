<?php
/**
 * helpers.php — small reusable functions: escaping, CSRF tokens,
 * flash messages and money formatting. Used by every app page.
 */
declare(strict_types=1);

/** Escape output to prevent XSS. Always use this when printing user data. */
function e(?string $value): string {
  return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Get (or create) the CSRF token stored in the session. */
function csrf_token(): string {
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf'];
}

/** Hidden input to drop inside every <form method="post">. */
function csrf_field(): string {
  return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Verify the CSRF token on POST requests; stop the request if invalid. */
function csrf_check(): void {
  $sent = $_POST['csrf'] ?? '';
  if (!hash_equals(csrf_token(), (string)$sent)) {
    http_response_code(419);
    exit('Security check failed. Please go back and try the form again.');
  }
}

/** Store a one-time message in the session (success or error). */
function flash_set(string $type, string $msg): void {
  $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/** Read and clear the flash message; returns HTML or ''. */
function flash_get(): string {
  if (empty($_SESSION['flash'])) return '';
  $f = $_SESSION['flash'];
  unset($_SESSION['flash']);
  $class = $f['type'] === 'error' ? 'alert err' : 'alert ok';
  return '<div class="' . $class . '" role="alert">' . e($f['msg']) . '</div>';
}

/** Format a PKR amount, e.g. "Rs 3,500". */
function money(float|int|string $n): string {
  return 'Rs ' . number_format((float)$n, 0);
}

/** True when the request came from HTMX (used to return fragments). */
function is_htmx(): bool {
  return ($_SERVER['HTTP_HX_REQUEST'] ?? '') === 'true';
}

/** Redirect helper with relative paths only. */
function redirect(string $path): never {
  header('Location: ' . $path);
  exit;
}

/** Basic phone validation for Pakistan-style numbers. */
function valid_phone(string $p): bool {
  return (bool)preg_match('/^[0-9+\-\s]{7,20}$/', $p);
}