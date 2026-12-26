<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) {
    http_response_code(400);
    exit('طلب تحديث الجلسة غير صالح.');
}

$statement = $pdo->prepare('UPDATE users SET last_seen_at = CURRENT_TIMESTAMP WHERE id = :id');
$statement->execute(['id' => $currentUser['id']]);

http_response_code(204);
