<?php
/**
 * signup.php — public sign-up. Creates a tenant (the shop) plus an
 * owner user, then logs the owner in. Starts a 14-day free trial.
 */
declare(strict_types=1);
require __DIR__ . '/php/init.php';

$errors = [];
$values = ['shop' => '', 'owner_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  foreach ($values as $k => $v) { $values[$k] = trim($_POST[$k] ?? ''); }
  $password = $_POST['password'] ?? '';

  // --- Server-side validation (never trust the browser) ---
  if (mb_strlen($values['shop']) < 2)       $errors['shop'] = 'Please enter your shop name.';
  if (mb_strlen($values['owner_name']) < 2) $errors['owner_name'] = 'Please enter the owner name.';
  if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email.';
  if (!valid_phone($values['phone']))       $errors['phone'] = 'Please enter a valid phone number.';
  if (strlen($password) < 8)                $errors['password'] = 'Password must be at least 8 characters.';

  if (!$errors) {
    // Email must be unique across the whole platform.
    $stmt = $pdo->prepare('SELECT id FROM tenants WHERE email = ?');
    $stmt->execute([$values['email']]);
    if ($stmt->fetch()) {
      $errors['email'] = 'This email is already registered. Try logging in.';
    } else {
      $pdo->beginTransaction();
      try {
        // 1) Create the tenant with a 14-day trial.
        $pdo->prepare('INSERT INTO tenants (name, owner_name, email, phone, password_hash, status, trial_ends)
                       VALUES (?, ?, ?, ?, ?, "trial", DATE_ADD(CURDATE(), INTERVAL 14 DAY))')
            ->execute([$values['shop'], $values['owner_name'], $values['email'], $values['phone'],
                       password_hash($password, PASSWORD_BCRYPT)]);
        $tenantId = (int)$pdo->lastInsertId();
        // 2) Create the owner user for that tenant.
        $pdo->prepare('INSERT INTO users (tenant_id, role, name, email, phone, password_hash)
                       VALUES (?, "owner", ?, ?, ?, ?)')
            ->execute([$tenantId, $values['owner_name'], $values['email'], $values['phone'],
                       password_hash($password, PASSWORD_BCRYPT)]);
        $pdo->commit();
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        flash_set('ok', 'Welcome to StitchPK! Your 14-day free trial has started.');
        redirect('dashboard.php');
      } catch (Throwable $ex) {
        $pdo->rollBack();
        error_log('signup: ' . $ex->getMessage());
        $errors['general'] = 'Sorry, something went wrong. Please try again.';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up — StitchPK</title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <h1>Create your shop account</h1>
    <p class="auth-alt" style="margin-top:0">14-day free trial · PKR 6,000/month after</p>
    <?= flash_get() ?>
    <?php if (!empty($errors['general'])): ?><div class="alert err" role="alert"><?= e($errors['general']) ?></div><?php endif; ?>
    <form method="post" class="form" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="shop">Shop name *</label>
        <input id="shop" name="shop" required maxlength="120" value="<?= e($values['shop']) ?>" <?= isset($errors['shop']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['shop'])): ?><p class="field-error"><?= e($errors['shop']) ?></p><?php endif; ?>
      </div>
      <div class="field">
        <label for="owner_name">Owner name *</label>
        <input id="owner_name" name="owner_name" required maxlength="120" value="<?= e($values['owner_name']) ?>" <?= isset($errors['owner_name']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['owner_name'])): ?><p class="field-error"><?= e($errors['owner_name']) ?></p><?php endif; ?>
      </div>
      <div class="field">
        <label for="email">Email *</label>
        <input id="email" name="email" type="email" required maxlength="150" value="<?= e($values['email']) ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
      </div>
      <div class="field">
        <label for="phone">Phone *</label>
        <input id="phone" name="phone" type="tel" required maxlength="20" value="<?= e($values['phone']) ?>" <?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
      </div>
      <div class="field">
        <label for="password">Password * (min 8 characters)</label>
        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Start free trial</button>
    </form>
    <p class="auth-alt">Already have an account? <a href="login.php">Login</a></p>
  </div>
</div>
</body>
</html>