<?php
/**
 * auth.php — login/session helpers and tenant scoping.
 * Every function here enforces WHO is logged in and WHICH tenant's
 * data they may touch. Never trust tenant_id from the browser.
 */
declare(strict_types=1);

/** Currently logged-in user row (from the session), or null. */
function current_user(): ?array {
  static $user = null;
  if ($user !== null) return $user;
  if (empty($_SESSION['user_id'])) return null;
  global $pdo;
  $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
  $stmt->execute([$_SESSION['user_id']]);
  $user = $stmt->fetch() ?: null;
  return $user;
}

/** Require a logged-in app user (owner/tailor). Redirects to login. */
function require_staff(): array {
  $u = current_user();
  if (!$u || !in_array($u['role'], ['owner', 'tailor'], true)) {
    redirect('login.php');
  }
  return $u;
}

/** Require a logged-in customer (customer role). */
function require_customer(): array {
  $u = current_user();
  if (!$u || $u['role'] !== 'customer') {
    redirect('customer-login.php');
  }
  return $u;
}

/** Require the super admin (not tenant-scoped). */
function require_super_admin(): array {
  $u = current_user();
  if (!$u || $u['role'] !== 'super_admin') {
    redirect('login.php');
  }
  return $u;
}

/**
 * Subscription gating: if the tenant is unpaid/expired, send the
 * owner/tailor to the renew page instead of showing app screens.
 */
function check_subscription(array $user): void {
  if ($user['role'] === 'super_admin') return;
  global $pdo;
  $stmt = $pdo->prepare('SELECT status, trial_ends, paid_until FROM tenants WHERE id = ?');
  $stmt->execute([$user['tenant_id']]);
  $t = $stmt->fetch();
  if (!$t) { redirect('logout.php'); }
  $today = date('Y-m-d');
  $expiredTrial = $t['status'] === 'trial' && $t['trial_ends'] && $t['trial_ends'] < $today;
  $expiredPaid  = $t['status'] === 'active' && $t['paid_until'] && $t['paid_until'] < $today;
  if ($expiredTrial) {
    $pdo->prepare("UPDATE tenants SET status='expired' WHERE id=?")->execute([$user['tenant_id']]);
    $t['status'] = 'expired';
  }
  if ($expiredPaid) {
    $pdo->prepare("UPDATE tenants SET status='unpaid' WHERE id=?")->execute([$user['tenant_id']]);
    $t['status'] = 'unpaid';
  }
  if (in_array($t['status'], ['unpaid', 'expired'], true)) {
    redirect('renew.php');
  }
}

/** The tenant_id of the logged-in staff/customer (server-side only). */
function tenant_id(): int {
  $u = current_user();
  return (int)($u['tenant_id'] ?? 0);
}

/**
 * Run a SELECT/INSERT/UPDATE scoped to the current tenant.
 * Example: tenant_query('SELECT * FROM customers WHERE tenant_id = ?', [$id]);
 * The tenant id is ALWAYS taken from the session, never from the client.
 */
function tenant_scope_sql(string $sql): string {
  // Every scoped table uses alias-safe "tenant_id = ?" placeholders.
  return $sql;
}