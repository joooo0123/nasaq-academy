<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) {
    http_response_code(400);
    exit('طلب تحديث التقدم غير صالح.');
}

$courseIdInput = $_POST['course_id'] ?? null;
$lessonIdInput = $_POST['lesson_id'] ?? null;
$courseId = is_string($courseIdInput) ? filter_var($courseIdInput, FILTER_VALIDATE_INT) : false;
$lessonId = is_string($lessonIdInput) ? filter_var($lessonIdInput, FILTER_VALIDATE_INT) : false;
$completed = $_POST['completed'] ?? null;

if (
    $courseId === false || $courseId < 1
    || $lessonId === false || $lessonId < 1 || $lessonId > 6
    || !is_string($completed) || !in_array($completed, ['0', '1'], true)
) {
    http_response_code(422);
    exit('بيانات الدرس غير صالحة.');
}

$statement = $pdo->prepare('SELECT id FROM courses WHERE id = :id');
$statement->execute(['id' => $courseId]);
if ($statement->fetch() === false) {
    http_response_code(404);
    exit('الدورة غير موجودة.');
}
$statement = $pdo->prepare(
    'SELECT 1 FROM enrollments WHERE user_id = :user_id AND course_id = :course_id'
);
$statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
if ($statement->fetch() === false) {
    http_response_code(403);
    exit('يجب التسجيل في هذه الدورة لتحديث التقدم.');
}

if ($completed === '1') {
    $statement = $pdo->prepare(
        'INSERT INTO learning_progress (user_id, course_id, lesson_id)
         VALUES (:user_id, :course_id, :lesson_id)
         ON DUPLICATE KEY UPDATE completed_at = CURRENT_TIMESTAMP'
    );
} else {
    $statement = $pdo->prepare(
        'DELETE FROM learning_progress
         WHERE user_id = :user_id AND course_id = :course_id AND lesson_id = :lesson_id'
    );
}
$statement->execute([
    'user_id' => $currentUser['id'],
    'course_id' => $courseId,
    'lesson_id' => $lessonId,
]);

http_response_code(204);
