<?php
require_once __DIR__ . '/includes/bootstrap.php';
$courseId = filter_var($_GET['course_id'] ?? $_POST['course_id'] ?? '1', FILTER_VALIDATE_INT);
$courseId = $courseId !== false && $courseId > 0 ? $courseId : 1;
$statement = $pdo->prepare('SELECT id, title FROM courses WHERE id = :id');
$statement->execute(['id' => $courseId]);
$quizCourse = $statement->fetch();
if ($quizCourse === false) {
    http_response_code(404);
    exit('الدورة غير موجودة.');
}
$statement = $pdo->prepare('SELECT 1 FROM enrollments WHERE user_id = :user_id AND course_id = :course_id');
$statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
if ($statement->fetch() === false) {
    http_response_code(403);
    exit('يجب التسجيل في الدورة لفتح الاختبار.');
}
$statement = $pdo->prepare(
    'SELECT COUNT(DISTINCT lesson_id) FROM learning_progress
     WHERE user_id = :user_id AND course_id = :course_id'
);
$statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
$completedLessons = (int) $statement->fetchColumn();
$quizLocked = $completedLessons < 6;
$statement = $pdo->prepare('SELECT id, title, passing_score FROM quizzes WHERE course_id = :course_id');
$statement->execute(['course_id' => $courseId]);
$quiz = $statement->fetch();
$error = '';
$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $quiz !== false && !$quizLocked) {
    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب.';
    } else {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM learning_progress WHERE user_id = :user_id AND course_id = :course_id'
        );
        $statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
        $completed = (int) $statement->fetchColumn();
        if ($completed < 6) {
            $error = 'أكمل الدروس الستة قبل البدء في الاختبار.';
        } else {
            $statement = $pdo->prepare(
                'SELECT q.id, q.question,
                        o.id AS option_id, o.option_text, o.is_correct
                 FROM quiz_questions q
                 JOIN quiz_options o ON o.question_id = q.id
                 WHERE q.quiz_id = :quiz_id
                 ORDER BY q.position, o.id'
            );
            $statement->execute(['quiz_id' => $quiz['id']]);
            $rows = $statement->fetchAll();
            $questions = [];
            foreach ($rows as $row) {
                $questions[$row['id']]['question'] = $row['question'];
                $questions[$row['id']]['options'][$row['option_id']] = (bool) $row['is_correct'];
            }
            $correct = 0;
            foreach ($questions as $questionId => $question) {
                $answer = filter_var($_POST['answer_' . $questionId] ?? null, FILTER_VALIDATE_INT);
                if ($answer !== false && isset($question['options'][$answer]) && $question['options'][$answer]) {
                    $correct++;
                }
            }
            $score = count($questions) > 0 ? (int) round($correct / count($questions) * 100) : 0;
            $passed = $score >= (int) $quiz['passing_score'] ? 1 : 0;
            $statement = $pdo->prepare(
                'INSERT INTO quiz_attempts (user_id, quiz_id, score, passed) VALUES (:user_id, :quiz_id, :score, :passed)'
            );
            $statement->execute([
                'user_id' => $currentUser['id'],
                'quiz_id' => $quiz['id'],
                'score' => $score,
                'passed' => $passed,
            ]);
            $result = ['score' => $score, 'passed' => $passed];
        }
    }
}
$questions = [];
if ($quiz !== false) {
    $statement = $pdo->prepare(
        'SELECT q.id, q.question, o.id AS option_id, o.option_text
         FROM quiz_questions q
         JOIN quiz_options o ON o.question_id = q.id
         WHERE q.quiz_id = :quiz_id
         ORDER BY q.position, o.id'
    );
    $statement->execute(['quiz_id' => $quiz['id']]);
    foreach ($statement->fetchAll() as $row) {
        $questions[$row['id']]['question'] = $row['question'];
        $questions[$row['id']]['options'][] = ['id' => (int) $row['option_id'], 'text' => $row['option_text']];
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>اختبار – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="quiz">
    <header>
      <a class="logo" href="index.php">نَسَق</a>
      <nav id="nav">
        <a href="index.php">الرئيسية</a><a href="courses.php">الدورات</a
        ><a href="instructors.php">المدرسون</a
        ><a href="pricing.php">الأسعار</a><a href="blog.php">المدونة</a
        ><a href="dashboard.php">لوحتي</a><a href="cart.php">العربة</a>
      </nav>
      <?php if ($currentUser !== null): ?><form action="logout.php" method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><button class="btn o" type="submit">خروج</button></form><?php else: ?><a class="btn o" href="login.php">دخول</a><?php endif; ?>
    </header>
    <!-- محتوى صفحة: اختبار -->
    <main id="app">
      <h2><?= e($quiz !== false ? $quiz['title'] : 'اختبار الدورة') ?></h2>
      <p>الدورة: <?= e($quizCourse['title']) ?></p>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($result !== null): ?>
        <div class="box" role="status">
          <h3>نتيجتك: <?= (int) $result['score'] ?>٪</h3>
          <p><?= $result['passed'] ? 'اجتزت الاختبار وربطت الشهادة بالدورة.' : 'لم تحقق درجة النجاح. أكمل المراجعة وحاول مرة أخرى.' ?></p>
          <a class="btn g" href="certificates.php">الشهادات</a>
        </div>
      <?php elseif ($quizLocked): ?>
        <p class="box" role="alert">أكمل الدروس الستة أولًا لفتح الاختبار. أكملت <?= $completedLessons ?> من 6 دروس.</p>
        <a class="btn g" href="lesson.php?id=<?= (int) $courseId ?>">العودة إلى الدروس</a>
      <?php elseif ($quiz === false): ?>
        <p class="box">لا يوجد اختبار مسجل لهذه الدورة بعد.</p>
      <?php else: ?>
        <form class="box" method="post" action="quiz.php?course_id=<?= (int) $courseId ?>">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
          <input type="hidden" name="course_id" value="<?= (int) $courseId ?>" />
          <?php foreach ($questions as $questionId => $question): ?>
            <fieldset>
              <legend><?= e($question['question']) ?></legend>
              <?php foreach ($question['options'] as $option): ?>
                <label><input type="radio" name="answer_<?= (int) $questionId ?>" value="<?= (int) $option['id'] ?>" required /> <?= e($option['text']) ?></label>
              <?php endforeach; ?>
            </fieldset>
          <?php endforeach; ?>
          <button class="btn g" type="submit">إرسال الاختبار</button>
        </form>
      <?php endif; ?>
    </main>
    <footer>
      <a href="index.php">الرئيسية</a><a href="courses.php">الدورات</a
      ><a href="categories.php">التصنيفات</a
      ><a href="instructors.php">المدرسون</a><a href="pricing.php">الأسعار</a
      ><a href="about.php">من نحن</a><a href="contact.php">تواصل</a
      ><a href="faq.php">الأسئلة</a><a href="blog.php">المدونة</a
      ><?php if ($currentUser === null): ?><a href="login.php">دخول</a><?php endif; ?><?php if ($currentUser === null): ?><a href="register.php">تسجيل</a><?php endif; ?>
      ><?php if ($currentUser === null): ?><a href="forgot.php">استعادة كلمة المرور</a><?php endif; ?>
      ><a href="dashboard.php">لوحتي</a><a href="my-courses.php">دوراتي</a

      ><a href="certificates.php">الشهادات</a><a href="schedule.php">الجدول</a
      ><a href="messages.php">الرسائل</a><a href="settings.php">الإعدادات</a
      ><a href="cart.php">العربة</a><a href="checkout.php">الدفع</a>
    </footer>
    <div id="toast" role="status"></div>
    <script src="assets/data.js"></script>
    <script src="assets/app.js"></script>
  </body>
</html>
