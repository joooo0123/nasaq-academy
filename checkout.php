<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
    } else {
        $statement = $pdo->prepare(
            'SELECT ci.course_id FROM cart_items ci
             JOIN courses c ON c.id = ci.course_id
             WHERE ci.user_id = :user_id ORDER BY ci.course_id'
        );
        $statement->execute(['user_id' => $currentUser['id']]);
        $courseIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));

        if ($courseIds === []) {
            http_response_code(422);
            $error = 'العربة فارغة. أضف دورة قبل تأكيد التسجيل.';
        } else {
            $pdo->beginTransaction();
            try {
                $enroll = $pdo->prepare(
                    'INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (:user_id, :course_id)'
                );
                foreach ($courseIds as $courseId) {
                    $enroll->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
                }
                $statement = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id');
                $statement->execute(['user_id' => $currentUser['id']]);
                $pdo->commit();
                $_SESSION['courses_notice'] = 'تم تسجيل الدورات في حسابك. لم يتم تحصيل أي مبلغ؛ بوابة الدفع غير مفعلة.';
                header('Location: my-courses.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }
    }
}

$statement = $pdo->prepare(
    'SELECT c.id, c.title, c.price FROM cart_items ci
     JOIN courses c ON c.id = ci.course_id
     WHERE ci.user_id = :user_id ORDER BY ci.added_at, c.id'
);
$statement->execute(['user_id' => $currentUser['id']]);
$checkoutCourses = $statement->fetchAll();
$total = array_sum(array_map(static fn(array $course): float => (float) $course['price'], $checkoutCourses));
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>تأكيد التسجيل – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="checkout">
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
    <!-- محتوى صفحة: الدفع -->
    <main id="app">
      <h2>تأكيد التسجيل</h2>
      <p>هذه خطوة تسجيل تجريبية تحفظ الدورات في حسابك فقط؛ لا يتم إدخال بيانات بطاقة أو تحصيل أموال.</p>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($checkoutCourses !== []): ?>
        <div class="box">
          <table>
            <thead><tr><th>الدورة</th><th>السعر المعروض</th></tr></thead>
            <tbody>
              <?php foreach ($checkoutCourses as $course): ?>
                <tr><td><?= e($course['title']) ?></td><td>$<?= e((string) $course['price']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th>الإجمالي المعروض</th><th>$<?= number_format($total, 2) ?></th></tr></tfoot>
          </table>
        </div>
        <form class="box" method="post" action="checkout.php">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
          <button class="btn g" type="submit">تأكيد التسجيل التجريبي</button>
        </form>
      <?php else: ?>
        <p class="box">العربة فارغة. <a href="courses.php">تصفّح الدورات</a></p>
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
