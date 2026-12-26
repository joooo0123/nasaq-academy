<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

$pdo = database_connection();
$currentUser = null;

if (isset($_SESSION['user_id'])) {
    $statement = $pdo->prepare('SELECT id, full_name, email, role, session_version FROM users WHERE id = :id');
    $statement->execute(['id' => $_SESSION['user_id']]);
    $currentUser = $statement->fetch() ?: null;

    if (
        $currentUser === null
        || (int) ($_SESSION['session_version'] ?? 0) !== (int) $currentUser['session_version']
    ) {
        $currentUser = null;
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $statement = $pdo->prepare('UPDATE users SET last_seen_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute(['id' => $currentUser['id']]);
    }
}

$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$publicPages = ['index.php', 'login.php', 'register.php', 'forgot.php', 'reset_password.php'];
$authPages = ['login.php', 'register.php', 'forgot.php'];

if ($currentUser !== null && in_array($currentPage, $authPages, true)) {
    header('Location: dashboard.php');
    exit;
}

if ($currentUser === null && !in_array($currentPage, $publicPages, true)) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    return e($_SESSION['csrf_token']);
}

function csrf_is_valid(): bool
{
    $provided = $_POST['csrf_token'] ?? '';

    return is_string($provided)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $provided);
}

function valid_utf8(string $value): bool
{
    return preg_match('//u', $value) === 1;
}

function valid_email(string $email): bool
{
    return valid_utf8($email)
        && strlen($email) <= 254
        && !preg_match('/[<>]/', $email)
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function password_has_markup(string $password): bool
{
    return preg_match('/[<>]/', $password) === 1
        || preg_match('/javascript\s*:/i', $password) === 1;
}

function password_error(string $password): ?string
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        return 'يجب أن تكون كلمة المرور بين 8 و72 حرفًا.';
    }

    if (!valid_utf8($password)) {
        return 'كلمة المرور تحتوي على أحرف غير صالحة.';
    }

    if (password_has_markup($password)) {
        return 'لا يمكن أن تحتوي كلمة المرور على وسوم HTML أو JavaScript.';
    }

    if (
        !preg_match('/\p{Ll}/u', $password)
        || !preg_match('/\p{Lu}/u', $password)
        || !preg_match('/\p{N}/u', $password)
        || !preg_match('/[^\p{L}\p{N}\s]/u', $password)
    ) {
        return 'استخدم حرفًا كبيرًا وصغيرًا ورقمًا ورمزًا واحدًا على الأقل.';
    }

    return null;
}

function require_admin(array $user): void
{
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('هذه الصفحة متاحة للمدير فقط.');
    }
}
