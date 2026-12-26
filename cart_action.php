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
$loadCart = static function (PDO $pdo, int $userId): array {
    $statement = $pdo->prepare(
        'SELECT course_id FROM cart_items WHERE user_id = :user_id ORDER BY added_at, course_id'
    );
    $statement->execute(['user_id' => $userId]);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
};

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $respond(['cart' => $loadCart($pdo, (int) $currentUser['id'])]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(['error' => 'طريقة الطلب غير مدعومة.'], 405);
}
if (!csrf_is_valid()) {
    $respond(['error' => 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.'], 400);
}

$action = $_POST['action'] ?? null;
$courseIdInput = $_POST['course_id'] ?? null;
$courseId = is_string($courseIdInput) ? filter_var($courseIdInput, FILTER_VALIDATE_INT) : false;
if (!is_string($action) || !in_array($action, ['add', 'remove'], true) || $courseId === false || $courseId < 1) {
    $respond(['error' => 'بيانات العربة غير صالحة.'], 422);
}

if ($action === 'add') {
    $statement = $pdo->prepare('SELECT id FROM courses WHERE id = :course_id');
    $statement->execute(['course_id' => $courseId]);
    if ($statement->fetch() === false) {
        $respond(['error' => 'الدورة غير موجودة.'], 404);
    }

    $statement = $pdo->prepare(
        'SELECT course_id FROM enrollments WHERE user_id = :user_id AND course_id = :course_id'
    );
    $statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
    if ($statement->fetch() !== false) {
        $respond(['error' => 'أنت مسجل بالفعل في هذه الدورة.'], 409);
    }

    $statement = $pdo->prepare(
        'INSERT IGNORE INTO cart_items (user_id, course_id) VALUES (:user_id, :course_id)'
    );
    $statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
} else {
    $statement = $pdo->prepare(
        'DELETE FROM cart_items WHERE user_id = :user_id AND course_id = :course_id'
    );
    $statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
}

$respond(['cart' => $loadCart($pdo, (int) $currentUser['id'])]);
