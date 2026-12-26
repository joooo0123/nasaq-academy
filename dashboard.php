<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (($currentUser['role'] ?? '') === 'admin') {
    header('Location: admin.php');
    exit;
}

$userId = (int) $currentUser['id'];
$statement = $pdo->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id = :user_id');
$statement->execute(['user_id' => $userId]);
$enrolledCourses = (int) $statement->fetchColumn();

$statement = $pdo->prepare('SELECT COUNT(*) FROM learning_progress WHERE user_id = :user_id');
$statement->execute(['user_id' => $userId]);
$completedLessons = (int) $statement->fetchColumn();

$statement = $pdo->prepare(
    'SELECT COUNT(*) FROM (
       SELECT c.id AS course_id
       FROM courses c
       JOIN quizzes q ON q.course_id = c.id
       JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.user_id = :attempt_user_id AND qa.passed = 1
       JOIN learning_progress lp ON lp.course_id = c.id AND lp.user_id = :progress_user_id
       GROUP BY c.id
       HAVING COUNT(DISTINCT lp.lesson_id) >= 6
     ) AS completed_courses'
);
$statement->execute([
    'attempt_user_id' => $userId,
    'progress_user_id' => $userId,
]);
$certificates = (int) $statement->fetchColumn();

$week = [];
$today = new DateTimeImmutable('today');
for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
    $week[$today->modify("-{$daysAgo} days")->format('Y-m-d')] = 0;
}
$statement = $pdo->prepare(
    'SELECT DATE(completed_at) AS progress_date, COUNT(*) AS completed
     FROM learning_progress
     WHERE user_id = :user_id AND completed_at >= CURRENT_DATE - INTERVAL 6 DAY
     GROUP BY DATE(completed_at)'
);
$statement->execute(['user_id' => $userId]);
foreach ($statement->fetchAll() as $day) {
    $date = (string) $day['progress_date'];
    if (array_key_exists($date, $week)) {
        $week[$date] = (int) $day['completed'];
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>لوحتي – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="dashboard">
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
    <!-- محتوى صفحة: لوحتي -->
    <main id="app">
      <h2>لوحتي</h2>
      <p>أهلًا بعودتك.</p>
      <div class="grid">
        <div class="box">
          <div class="stat"><?= $enrolledCourses ?></div>
          دورات مسجل بها
        </div>
        <div class="box">
          <div class="stat"><?= $completedLessons ?></div>
          دروس مكتملة
        </div>
        <div class="box">
          <div class="stat"><?= $certificates ?></div>
          شهادات
        </div>
      </div>
      <div class="box" style="margin-top: 1.4rem">
        <h3>الدروس المكتملة خلال آخر 7 أيام</h3>
        <div class="bars" id="bars">
          <?php foreach ($week as $date => $completed): ?>
            <b data-v="<?= $completed ?>" title="<?= e($date) ?>: <?= $completed ?> درس مكتمل"></b>
          <?php endforeach; ?>
        </div>
      </div>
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
