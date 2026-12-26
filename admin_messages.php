<?php
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');

$respond = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    );
    exit;
};

if (($currentUser['role'] ?? null) !== 'admin') {
    $respond(['error' => 'هذه الصفحة متاحة للإدارة فقط.'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $respond(['error' => 'طريقة الطلب غير مدعومة.'], 405);
}

$statement = $pdo->query(
    'SELECT recent.id, recent.user_id, u.full_name, u.email,
            recent.sender_role, recent.message, recent.created_at
     FROM (
       SELECT id, user_id, sender_role, message, created_at
       FROM chat_messages
       ORDER BY id DESC
       LIMIT 500
     ) AS recent
     JOIN users u ON u.id = recent.user_id
     ORDER BY recent.id'
);

$messages = $statement->fetchAll();
$contactMessages = $pdo->query(
    'SELECT m.id, m.user_id, u.full_name, u.email, m.subject, m.message, m.created_at
     FROM contact_messages m
     JOIN users u ON u.id = m.user_id
     ORDER BY m.id DESC
     LIMIT 100'
)->fetchAll();

$respond([
    'messages' => $messages,
    'contact_messages' => $contactMessages,
]);
