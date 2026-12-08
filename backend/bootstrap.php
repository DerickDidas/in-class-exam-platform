<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}
require_once __DIR__ . '/db.php';

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function text_length(string $value): int { $count = preg_match_all('/./us', $value); return $count === false ? strlen($value) : $count; }
function app_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        $projectRoot = realpath(dirname(__DIR__));
        $documentRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $base = '';
        if ($projectRoot && $documentRoot) {
            $rootPrefix = rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (strncasecmp($projectRoot, $rootPrefix, strlen($rootPrefix)) === 0) {
                $base = '/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($projectRoot, strlen($rootPrefix)));
            }
        }
        $base = rtrim($base, '/');
    }
    return $base . '/' . ltrim($path, '/');
}
function redirect(string $location): never { header('Location: ' . $location, true, 303); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) { http_response_code(400); exit('Invalid form token. Reload the page and try again.'); }
}
function require_login(): void {
    if (empty($_SESSION['user_id'])) redirect(app_url('/login.php'));
    global $pdo;
    $stmt = $pdo->prepare('SELECT name,role,active,auth_version,password_reset_required FROM users WHERE id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !(bool)$user['active']) { $_SESSION = []; session_destroy(); redirect(app_url('/login.php')); }
    if (!isset($_SESSION['auth_version']) || (int)$_SESSION['auth_version'] !== (int)$user['auth_version']) { $_SESSION = []; session_destroy(); redirect(app_url('/login.php')); }
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['password_reset_required'] = (bool)$user['password_reset_required'];
    if ($_SESSION['password_reset_required'] && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['password.php','logout.php'], true)) redirect(app_url('/account/password.php'));
}
function require_role(string ...$roles): void {
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) { http_response_code(403); exit('You do not have permission to view this page.'); }
}
function page_start(string $title): void {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($title) . ' · Exam Platform</title><link rel="icon" type="image/svg+xml" href="' . h(app_url('/frontend/favicon.svg')) . '"><link rel="stylesheet" href="' . h(app_url('/frontend/style.css')) . '"><link rel="stylesheet" href="' . h(app_url('/frontend/theme.css?v=3')) . '"><script src="' . h(app_url('/frontend/app.js')) . '" defer></script></head><body><header class="topbar"><a class="brand" href="' . h(app_url('/dashboard.php')) . '"><span class="brand-symbol" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 8.5 16 4l11 4.5v14L16 27 5 22.5z"/><path d="M5 8.5 16 13l11-4.5M16 13v14M10 6.2l11 4.6"/></svg></span><span class="brand-copy"><strong>EXAMFLOW</strong><small>IN-CLASS ASSESSMENTS</small></span></a>';
    if (!empty($_SESSION['user_id'])) echo '<div class="topbar-user"><span>' . h($_SESSION['user_name'] ?? '') . ' · ' . h($_SESSION['role'] ?? '') . '</span><a class="account-link" href="' . h(app_url('/account/password.php')) . '">Account</a><button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark theme" aria-pressed="false"><span data-theme-icon aria-hidden="true">☾</span><span data-theme-label>Dark mode</span></button><form method="post" action="' . h(app_url('/logout.php')) . '"><input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '"><button class="link-button">Sign out</button></form></div>';
    else echo '<div class="topbar-user"><button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark theme" aria-pressed="false"><span data-theme-icon aria-hidden="true">☾</span><span data-theme-label>Dark mode</span></button></div>';
    echo '</header><main class="container"><h1>' . h($title) . '</h1>';
}
function page_end(): void { echo '</main></body></html>'; }
function flash(string $message, string $kind = 'success'): void { $_SESSION['flash'] = ['message' => $message, 'kind' => $kind]; }
function show_flash(): void {
    if (!empty($_SESSION['flash'])) { $item = $_SESSION['flash']; unset($_SESSION['flash']); echo '<p class="notice ' . h($item['kind']) . '">' . h($item['message']) . '</p>'; }
}
function now_utc(): DateTimeImmutable { return new DateTimeImmutable('now', new DateTimeZone('UTC')); }
function db_datetime(DateTimeInterface $date): string { return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'); }
function local_time_tag(string $utc): string {
    $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return '<time class="local-time" datetime="' . h($date->format('Y-m-d\TH:i:s\Z')) . '">' . h($date->format('Y-m-d H:i')) . ' UTC</time>';
}
function audit_event(PDO $pdo, int $actorId, string $action, ?int $examId = null, ?int $subjectUserId = null, ?string $details = null): void {
    $stmt = $pdo->prepare('INSERT INTO audit_log (actor_user_id,subject_user_id,exam_id,action,details) VALUES (?,?,?,?,?)');
    $stmt->execute([$actorId,$subjectUserId,$examId,$action,$details]);
}
