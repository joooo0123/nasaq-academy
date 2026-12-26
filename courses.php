<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';
$selectedCategory = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>الدورات – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="courses" data-category="<?= e($selectedCategory) ?>">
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
    <!-- محتوى صفحة: الدورات -->
    <main id="app">
      <h2>كل الدورات</h2>
      <p>ابحث أو صفِّ حسب التصنيف.</p>
      <div class="row">
        <input
          id="q"
          placeholder="ابحث عن دورة"
          style="max-width: 300px"
        ><select id="cat" style="max-width: 200px">
          <option value="">كل التصنيفات</option>
          <option>برمجة</option>
          <option>تصميم</option>
          <option>بيانات</option>
          <option>ذكاء اصطناعي</option>
          <option>لغات</option>
          <option>أعمال</option>
        </select>
      </div>
      <div class="grid" id="list">
        <a class="card tilt" href="course.php?id=1"
          ><div class="art" style="--h: 250"><i></i><i></i></div>
          <span class="tag">برمجة</span>
          <h3>أساسيات البرمجة بلغة Python</h3>
          <p class="m">د. سلمى حداد · 18 ساعة</p>
          <div class="row sp"><b>$49</b><span>★ 4.8</span></div></a
        ><a class="card tilt" href="course.php?id=2"
          ><div class="art" style="--h: 330"><i></i><i></i></div>
          <span class="tag">تصميم</span>
          <h3>تصميم واجهات المستخدم</h3>
          <p class="m">كريم الفاسي · 22 ساعة</p>
          <div class="row sp"><b>$59</b><span>★ 4.7</span></div></a
        ><a class="card tilt" href="course.php?id=3"
          ><div class="art" style="--h: 170"><i></i><i></i></div>
          <span class="tag">بيانات</span>
          <h3>تحليل البيانات بـ Pandas</h3>
          <p class="m">د. ياسر منصور · 26 ساعة</p>
          <div class="row sp"><b>$69</b><span>★ 4.9</span></div></a
        ><a class="card tilt" href="course.php?id=4"
          ><div class="art" style="--h: 290"><i></i><i></i></div>
          <span class="tag">ذكاء اصطناعي</span>
          <h3>الذكاء الاصطناعي من الصفر</h3>
          <p class="m">د. ياسر منصور · 34 ساعة</p>
          <div class="row sp"><b>$89</b><span>★ 4.8</span></div></a
        ><a class="card tilt" href="course.php?id=5"
          ><div class="art" style="--h: 30"><i></i><i></i></div>
          <span class="tag">لغات</span>
          <h3>اللغة الإنجليزية للأعمال</h3>
          <p class="m">ليلى عبد الله · 14 ساعة</p>
          <div class="row sp"><b>$39</b><span>★ 4.6</span></div></a
        ><a class="card tilt" href="course.php?id=6"
          ><div class="art" style="--h: 200"><i></i><i></i></div>
          <span class="tag">أعمال</span>
          <h3>التسويق الرقمي</h3>
          <p class="m">ليلى عبد الله · 16 ساعة</p>
          <div class="row sp"><b>$45</b><span>★ 4.5</span></div></a
        ><a class="card tilt" href="course.php?id=7"
          ><div class="art" style="--h: 140"><i></i><i></i></div>
          <span class="tag">برمجة</span>
          <h3>تطوير تطبيقات الويب</h3>
          <p class="m">د. سلمى حداد · 40 ساعة</p>
          <div class="row sp"><b>$79</b><span>★ 4.9</span></div></a
        ><a class="card tilt" href="course.php?id=8"
          ><div class="art" style="--h: 60"><i></i><i></i></div>
          <span class="tag">تصميم</span>
          <h3>أساسيات الرسم ثلاثي الأبعاد</h3>
          <p class="m">كريم الفاسي · 28 ساعة</p>
          <div class="row sp"><b>$65</b><span>★ 4.7</span></div></a
        >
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
    <?= catalog_script($pdo) ?>
    <script src="assets/data.js"></script>
    <script src="assets/app.js"></script>
  </body>
</html>
