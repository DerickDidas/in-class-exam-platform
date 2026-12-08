<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../backend/db.php';
$name = trim($argv[1] ?? '');
$email = trim($argv[2] ?? '');
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php tools/create-admin.php \"Administrator Name\" admin@example.test\n"); exit(2); }
$count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='ADMIN'")->fetchColumn();
if ($count > 0) { fwrite(STDERR, "An administrator already exists. Create further accounts from the admin page.\n"); exit(1); }
$password = bin2hex(random_bytes(9));
$stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'ADMIN')");
try { $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]); }
catch (PDOException $e) { fwrite(STDERR, "Could not create administrator. The email may already exist.\n"); exit(1); }
echo "Administrator created. Sign in with:\nEmail: {$email}\nTemporary password: {$password}\nChange or securely store this password after first sign-in.\n";
