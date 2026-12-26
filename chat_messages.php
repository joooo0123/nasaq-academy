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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageInput = $_POST['message'] ?? null;
    $message = is_string($messageInput) ? trim($messageInput) : '';
    if (!csrf_is_valid()) {
        $respond(['error' => 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.'], 400);
    }
    if (!valid_utf8($message) || preg_match('/\A.{1,2000}\z/us', $message) !== 1) {
        $respond(['error' => 'اكتب رسالة من حرف واحد إلى 2000 حرف.'], 422);
    }

    $statement = $pdo->prepare(
        "INSERT INTO chat_messages (user_id, sender_role, message)
         VALUES (:user_id, 'student', :message)"
    );
    $statement->execute(['user_id' => $currentUser['id'], 'message' => $message]);
} elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $respond(['error' => 'طريقة الطلب غير مدعومة.'], 405);
}

$statement = $pdo->prepare(
    'SELECT sender_role, message, created_at FROM (
       SELECT id, sender_role, message, created_at
       FROM chat_messages WHERE user_id = :user_id
       ORDER BY id DESC LIMIT 100
     ) AS recent_messages ORDER BY id'
);
$statement->execute(['user_id' => $currentUser['id']]);
$respond(['messages' => $statement->fetchAll()]);
