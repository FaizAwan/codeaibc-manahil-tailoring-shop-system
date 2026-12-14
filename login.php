<?php
/**
 * login.php — staff login for shop owners and tailors.
 * Verifies the bcrypt password and stores the user id in the session.
 */
declare(strict_types=1);
require __DIR__ . '/php/init.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND role IN ("owner","tailor")');
  $stmt->execute([$email]);
  $user = $stmt->fetch();

  if ($user && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    redirect('dashboard.php');
  } else {
    $error = 'Wrong email or password. Please try again.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Login — StitchPK</title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <h1>Staff login</h1>
    <p class="auth-alt" style="margin-top:0">For shop owners and tailors</p>
    <?= flash_get() ?>
    <?php if ($error): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="email">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary btn-block" type="submit">Login</button>
    </form>
    <p class="auth-alt">Customer? <a href="customer-login.php">Check your order status</a><br>
    New shop? <a href="signup.php">Create an account</a></p>
  </div>
</div>
</body>
</html>