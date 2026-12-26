<?php
require_once __DIR__ . '/includes/bootstrap.php';
$statement = $pdo->prepare(
    'SELECT c.id, c.title
     FROM courses c
     JOIN enrollments e ON e.course_id = c.id AND e.user_id = :user_id
     JOIN quizzes q ON q.course_id = c.id
     JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.user_id = :attempt_user_id AND qa.passed = 1
     WHERE (
       SELECT COUNT(DISTINCT lp.lesson_id)
       FROM learning_progress lp
       WHERE lp.course_id = c.id AND lp.user_id = :progress_user_id
     ) >= 6
     GROUP BY c.id, c.title
     ORDER BY c.title'
);
$statement->execute([
    'user_id' => $currentUser['id'],
    'attempt_user_id' => $currentUser['id'],
    'progress_user_id' => $currentUser['id'],
]);
$certificates = $statement->fetchAll();
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>الشهادات – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="certificates">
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
    <!-- محتوى صفحة: الشهادات -->
    <main id="app">
      <h2>شهاداتي</h2>
      <p>تظهر الشهادة بعد إكمال دروس الدورة الستة.</p>
      <div class="grid">
        <?php foreach ($certificates as $certificate): ?>
          <div class="cert tilt">
            <div>
              <p>شهادة إتمام</p>
              <h2><?= e($currentUser['full_name']) ?></h2>
              <h3><?= e($certificate['title']) ?></h3>
              <p>أُنجزت بنجاح · أكاديمية نَسَق</p>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if ($certificates === []): ?><p>لا توجد شهادات بعد. أكمل دروس إحدى الدورات للحصول على شهادة.</p><?php endif; ?>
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
