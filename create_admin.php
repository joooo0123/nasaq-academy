<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/includes/database.php';

$name = trim($argv[1] ?? '');
$email = strtolower(trim($argv[2] ?? ''));
$password = getenv('NASAQ_ADMIN_PASSWORD');

if (
    $name === ''
    || strlen($name) > 100
    || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    || !is_string($password)
) {
    fwrite(STDERR, "Usage: set NASAQ_ADMIN_PASSWORD, then run php create_admin.php \"Admin name\" admin@example.com\n");
    exit(1);
}

if (strlen($password) < 8 || strlen($password) > 72
    || !preg_match('/[a-z]/', $password)
    || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^a-zA-Z0-9\s]/', $password)
    || preg_match('/[<>]|javascript\s*:/i', $password)
) {
    fwrite(STDERR, "Password must be 8-72 characters and include lowercase, uppercase, a number, and a symbol; HTML is not allowed.\n");
    exit(1);
}

$pdo = database_connection();
$statement = $pdo->prepare(
    "INSERT INTO users (full_name, email, password_hash, role)
     VALUES (:name, :email, :password_hash, 'admin')
     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash), role = 'admin'"
);
$statement->execute([
    'name' => $name,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
]);

fwrite(STDOUT, "Admin account created or updated: {$email}\n");
