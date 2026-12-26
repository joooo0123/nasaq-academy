<?php
require_once __DIR__ . '/includes/bootstrap.php';
$notice = $_SESSION['courses_notice'] ?? '';
unset($_SESSION['courses_notice']);
$statement = $pdo->prepare(
    'SELECT c.id, c.title, c.category, COUNT(lp.lesson_id) AS completed_lessons
     FROM courses c
     LEFT JOIN learning_progress lp
       ON lp.course_id = c.id AND lp.user_id = :progress_user_id
     WHERE EXISTS (
       SELECT 1 FROM enrollments e WHERE e.user_id = :enrolled_user_id AND e.course_id = c.id
     ) OR lp.user_id = :started_user_id
     GROUP BY c.id, c.title, c.category
     ORDER BY c.title'
);
$statement->execute([
    'progress_user_id' => $currentUser['id'],
    'enrolled_user_id' => $currentUser['id'],
    'started_user_id' => $currentUser['id'],
]);
$myCourses = $statement->fetchAll();
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>دوراتي – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="my-courses">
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
    <!-- محتوى صفحة: دوراتي -->
    <main id="app">
      <h2>دوراتي</h2>
      <?php if ($notice !== ''): ?><p class="box" role="status"><?= e($notice) ?></p><?php endif; ?>
      <div class="grid">
        <?php foreach ($myCourses as $course): ?>
          <?php $percent = (int) round(min(6, (int) $course['completed_lessons']) / 6 * 100); ?>
          <a class="card tilt" href="lesson.php?id=<?= (int) $course['id'] ?>">
            <div class="art" style="--h: <?= ((int) $course['id'] * 73) % 360 ?>"><i></i><i></i></div>
            <h3><?= e($course['title']) ?></h3>
            <div class="bar"><b style="width: <?= $percent ?>%"></b></div>
            <p class="m"><?= $percent ?>٪ مكتمل</p>
          </a>
        <?php endforeach; ?>
        <?php if ($myCourses === []): ?><p>سجّل في دورة لتظهر هنا.</p><?php endif; ?>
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
