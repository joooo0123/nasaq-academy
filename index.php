<?php
require_once __DIR__ . '/includes/bootstrap.php';
$featuredCourses = $pdo->query(
    'SELECT c.id, c.title, c.category, c.price, c.hours, c.rating, i.name AS instructor_name
     FROM courses c JOIN instructors i ON i.id = c.instructor_id
     ORDER BY c.id DESC LIMIT 3'
)->fetchAll();
$siteStats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
       (SELECT COUNT(*) FROM courses) AS courses,
       (SELECT COUNT(*) FROM instructors) AS instructors"
)->fetch();
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>الرئيسية – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="home">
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
    <!-- محتوى صفحة: الرئيسية -->
    <main id="app">
      <section class="hero">
        <div>
          <h1>تعلّم بالطريقة التي تراها وتلمسها</h1>
          <p>
            دورات تفاعلية في البرمجة والتصميم والبيانات، يقدمها مدرسون من أرض
            الواقع. ابدأ اليوم وتابع تقدمك لحظة بلحظة.
          </p>
          <div class="row">
            <a class="btn g" href="courses.php">استكشف الدورات</a
            ><?php if ($currentUser === null): ?><a class="btn o" href="register.php">أنشئ حسابًا مجانيًا</a><?php else: ?><a class="btn o" href="dashboard.php">لوحتي</a><?php endif; ?>
          </div>
        </div>
        <canvas id="cv" aria-label="مجسم ثلاثي الأبعاد تفاعلي"></canvas>
      </section>
      <h2>أحدث الدورات</h2>
      <div class="grid">
        <?php foreach ($featuredCourses as $course): ?>
          <a class="card tilt" href="course.php?id=<?= (int) $course['id'] ?>">
            <div class="art" style="--h: <?= ((int) $course['id'] * 73) % 360 ?>"><i></i><i></i></div>
            <span class="tag"><?= e($course['category']) ?></span>
            <h3><?= e($course['title']) ?></h3>
            <p class="m"><?= e($course['instructor_name']) ?> · <?= (int) $course['hours'] ?> ساعة</p>
            <div class="row sp"><b>$<?= e((string) $course['price']) ?></b><span>★ <?= e((string) $course['rating']) ?></span></div>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="grid">
        <div class="box">
          <div class="stat" data-n="<?= (int) $siteStats['students'] ?>">0</div>
          طالب مسجل
        </div>
        <div class="box">
          <div class="stat" data-n="<?= (int) $siteStats['courses'] ?>">0</div>
          دورة
        </div>
        <div class="box">
          <div class="stat" data-n="<?= (int) $siteStats['instructors'] ?>">0</div>
          مدرسًا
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
