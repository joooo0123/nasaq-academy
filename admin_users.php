<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_admin($currentUser);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');

$statement = $pdo->query(
    "SELECT id, full_name, email, role, created_at, last_login_at,
            (last_seen_at >= CURRENT_TIMESTAMP - INTERVAL 5 MINUTE) AS online
     FROM users ORDER BY created_at DESC"
);
$users = $statement->fetchAll();
foreach ($users as &$user) {
    $user['online'] = (bool) $user['online'];
}
unset($user);
$stats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
       (SELECT COUNT(*) FROM courses) AS courses,
       (SELECT COUNT(*) FROM instructors) AS instructors,
       (SELECT COUNT(*) FROM articles) AS articles"
)->fetch();

echo json_encode(
    ['users' => $users, 'stats' => $stats],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
