<?php
require __DIR__ . '/backend/bootstrap.php';
if (!empty($_SESSION['user_id'])) redirect(app_url('/dashboard.php'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id,name,email,password_hash,role,auth_version,password_reset_required FROM users WHERE email=? AND active=1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['auth_version'] = (int)$user['auth_version'];
        $_SESSION['password_reset_required'] = (bool)$user['password_reset_required'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        redirect(app_url($user['password_reset_required'] ? '/account/password.php' : '/dashboard.php'));
    }
    $error = 'Email or password is incorrect.';
}
page_start('Sign in');
?>
<section class="card narrow">
  <p><a href="<?=h(app_url('/index.php'))?>">← Back to home</a></p>
  <p>Sign in to access your assigned exam tools.</p>
  <?php if ($error): ?><p class="notice error"><?=h($error)?></p><?php endif; ?>
  <form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="190" required autocomplete="username"><label for="password">Password</label><div class="password-control"><input id="password" name="password" type="password" required autocomplete="current-password"><label class="show-password"><input type="checkbox" data-password-toggle="password"> Show password</label></div><button type="submit">Sign in</button></form>
  <p class="muted">Accounts are created by the platform administrator.</p>
</section>
<?php page_end(); ?>
