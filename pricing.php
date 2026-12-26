<?php
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>الأسعار – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="pricing">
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
    <!-- محتوى صفحة: الأسعار -->
    <main id="app">
      <h2>الأسعار</h2>
      <p>هذه الأسعار والاشتراكات أمثلة تعريفية فقط؛ الدفع الإلكتروني غير مفعّل حاليًا.</p>
      <button class="btn o" id="yr">وفّر ٢٠٪ مع الاشتراك السنوي</button>
      <div class="grid">
        <div class="box tilt">
          <h3>مجاني</h3>
          <div class="stat">
            $<span data-p="0">0</span><small class="m" data-period> / شهر</small>
          </div>
          <p>٣ دورات مجانية</p>
          <a class="btn o" href="register.php">إنشاء حساب</a>
        </div>
        <div class="box tilt">
          <h3>طالب</h3>
          <div class="stat">
            $<span data-p="15">15</span><small class="m" data-period> / شهر</small>
          </div>
          <p>وصول كامل + شهادات</p>
          <a class="btn o" href="register.php">إنشاء حساب</a>
        </div>
        <div class="box tilt">
          <h3>محترف</h3>
          <div class="stat">
            $<span data-p="29">29</span><small class="m" data-period> / شهر</small>
          </div>
          <p>كل شيء + مشاريع مع مرشد</p>
          <a class="btn g" href="register.php">إنشاء حساب</a>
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
