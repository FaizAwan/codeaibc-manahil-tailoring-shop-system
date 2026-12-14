<?php
/**
 * layout.php — shared app shell: sidebar navigation + header + footer.
 * The menu changes per role (owner sees everything, tailor sees orders,
 * customer sees a read-only view).
 */
declare(strict_types=1);

function app_header(string $title, array $user): void {
  $role = $user['role'];
  $isCustomer = $role === 'customer';
  $isSuper = $role === 'super_admin';
  ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> — StitchPK</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="images/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/app.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/htmx/1.9.12/htmx.min.js" defer></script>
<script src="js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <p class="brand side-brand">
      <svg width="26" height="26" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect x="1" y="1" width="30" height="30" rx="9" fill="currentColor" opacity=".18"/><path d="M9 23.5 22.5 9" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/><circle cx="22" cy="10" r="1.7" stroke="currentColor" stroke-width="1.5"/><path d="M20.6 12.2C14.5 14 11 17.5 10.4 23" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-dasharray="1.5 3.5"/></svg>
      StitchPK
    </p>
    <nav aria-label="App navigation">
      <?php if ($isSuper): ?>
        <a href="superadmin.php" data-nav>Super Admin Panel</a>
        <a href="logout.php" data-nav>Logout</a>
      <?php elseif ($isCustomer): ?>
        <a href="dashboard.php" data-nav>My Orders</a>
        <a href="logout.php" data-nav>Logout</a>
      <?php else: ?>
        <a href="dashboard.php" data-nav>Dashboard</a>
        <a href="customers.php" data-nav>Customers</a>
        <a href="measurements.php" data-nav>Measurements</a>
        <a href="orders.php" data-nav>Orders</a>
        <a href="payments.php" data-nav>Payments</a>
        <a href="report.php" data-nav>Reports</a>
        <?php if ($role === 'owner'): ?>
          <a href="pay.php" data-nav>Subscription</a>
        <?php endif; ?>
        <a href="logout.php" data-nav>Logout</a>
      <?php endif; ?>
    </nav>
  </aside>
  <div class="app-main">
    <header class="app-topbar">
      <button class="nav-toggle" id="sideToggle" aria-expanded="false" aria-controls="sidebar" aria-label="Toggle menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      </button>
      <h1 class="page-title"><?= e($title) ?></h1>
      <span class="user-chip"><?= e($user['name']) ?> · <?= e(ucfirst($role)) ?></span>
    </header>
    <main id="main" class="app-content">
  <?php
}

function app_footer(): void {
  ?>
    </main>
  </div>
</div>
</body>
</html>
  <?php
}