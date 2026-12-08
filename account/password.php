<?php
require __DIR__ . '/../backend/bootstrap.php';
require_login();

$profileStmt = $pdo->prepare('SELECT name,email,role,active,created_at FROM users WHERE id=?');
$profileStmt->execute([$_SESSION['user_id']]);
$profile = $profileStmt->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Account not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $password = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    if (strlen($password) < 10) {
        $error = 'Use a new password with at least 10 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The new password and confirmation do not match.';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT password_hash,auth_version FROM users WHERE id=? FOR UPDATE');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($current, $user['password_hash'])) {
                $pdo->rollBack();
                $error = 'Current password is incorrect.';
            } elseif (password_verify($password, $user['password_hash'])) {
                $pdo->rollBack();
                $error = 'Choose a new password that differs from your current password.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET password_hash=?,password_reset_required=0,auth_version=auth_version+1 WHERE id=?');
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $_SESSION['user_id']]);
                audit_event($pdo, (int)$_SESSION['user_id'], 'PASSWORD_CHANGED', null, (int)$_SESSION['user_id'], 'User changed their password');
                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION['auth_version'] = (int)$user['auth_version'] + 1;
                $_SESSION['password_reset_required'] = false;
                flash('Password updated. Other signed-in sessions have been logged out.');
                redirect(app_url('/dashboard.php'));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Could not update the password. Please try again.';
        }
    }
}

page_start('My account');
show_flash();
?>
<p class="account-intro">Your profile and sign-in security.</p>
<?php if ($_SESSION['password_reset_required']): ?>
  <p class="notice warning">An administrator set a temporary password for your account. Choose a new password to continue.</p>
<?php endif; ?>
<?php if ($error): ?><p class="notice error"><?=h($error)?></p><?php endif; ?>

<div class="account-layout">
  <section class="card account-profile" aria-labelledby="profile-heading">
    <div class="account-avatar" aria-hidden="true">
      <svg width="38" height="38" viewBox="0 0 48 48" fill="none" stroke="#377b67" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="24" cy="17" r="8"/><path d="M9 41c1.5-8 7-12 15-12s13.5 4 15 12"/></svg>
    </div>
    <p class="account-kicker">PROFILE</p>
    <h2 id="profile-heading"><?=h($profile['name'])?></h2>
    <span class="account-role"><?=h(ucfirst(strtolower($profile['role'])))?></span>
    <dl class="account-details">
      <div><dt>Email</dt><dd><?=h($profile['email'])?></dd></div>
      <div><dt>Account status</dt><dd><span class="account-status"><i></i><?=((bool)$profile['active'])?'Active':'Inactive'?></span></dd></div>
      <div><dt>Member since</dt><dd><?=local_time_tag($profile['created_at'])?></dd></div>
    </dl>
  </section>

  <section class="card account-security" aria-labelledby="security-heading">
    <div class="account-section-heading">
      <span class="security-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#377b67" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></svg></span>
      <div><p class="account-kicker">SIGN-IN SECURITY</p><h2 id="security-heading">Change password</h2></div>
    </div>
    <p class="muted">Choose a password with at least 10 characters. Changing it signs out your other active sessions.</p>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
      <label for="current-password">Current or temporary password</label>
      <div class="password-control"><input id="current-password" name="current_password" type="password" required autocomplete="current-password"><label class="show-password"><input type="checkbox" data-password-toggle="current-password"> Show</label></div>
      <label for="new-password">New password</label>
      <div class="password-control"><input id="new-password" name="new_password" type="password" minlength="10" required autocomplete="new-password"><label class="show-password"><input type="checkbox" data-password-toggle="new-password"> Show</label></div>
      <label for="confirm-password">Confirm new password</label>
      <div class="password-control"><input id="confirm-password" name="confirm_password" type="password" minlength="10" required autocomplete="new-password"><label class="show-password"><input type="checkbox" data-password-toggle="confirm-password"> Show</label></div>
      <button type="submit">Update password</button>
    </form>
  </section>
</div>
<?php page_end(); ?>
