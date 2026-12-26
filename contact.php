<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$notice = $_SESSION['contact_notice'] ?? '';
unset($_SESSION['contact_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameInput = $_POST['name'] ?? null;
    $emailInput = $_POST['email'] ?? null;
    $messageInput = $_POST['message'] ?? null;
    $name = is_string($nameInput) ? trim($nameInput) : '';
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $message = is_string($messageInput) ? trim($messageInput) : '';

    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
    } elseif (
        !valid_utf8($name)
        || strlen($name) > 400
        || preg_match('/\A[\p{L}\p{M}]+(?:[ \'-][\p{L}\p{M}]+)*\z/u', $name) !== 1
        || preg_match('/\A.{2,100}\z/us', $name) !== 1
    ) {
        $error = 'اكتب اسمًا صحيحًا من حرفين إلى 100 حرف.';
    } elseif (!valid_email($email)) {
        $error = 'اكتب بريدًا إلكترونيًا صحيحًا.';
    } elseif (!valid_utf8($message) || preg_match('/\A.{5,5000}\z/us', $message) !== 1) {
        $error = 'اكتب رسالة من 5 إلى 5000 حرف.';
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO contact_messages (user_id, subject, message)
             VALUES (:user_id, :subject, :message)'
        );
        $statement->execute([
            'user_id' => $currentUser['id'],
            'subject' => 'رسالة تواصل: ' . $name,
            'message' => 'البريد الإلكتروني: ' . $email . "\n\n" . $message,
        ]);
        $_SESSION['contact_notice'] = 'تم حفظ رسالتك، وسيتمكن فريق الإدارة من مراجعتها.';
        header('Location: contact.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>تواصل – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="contact">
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
    <!-- محتوى صفحة: تواصل -->
    <main id="app">
      <h2>تواصل معنا</h2>
      <p>نرد خلال يوم عمل.</p>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($notice !== ''): ?><p class="box" role="status"><?= e($notice) ?></p><?php endif; ?>
      <form class="box" method="post" action="contact.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
        <label>الاسم<input type="text" name="name" maxlength="100" required /></label
        ><label>البريد<input type="email" name="email" maxlength="254" required /></label
        ><label>رسالتك<textarea name="message" maxlength="5000" rows="5" required></textarea></label
        ><button class="btn" type="submit">أرسل الرسالة</button>
      </form>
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
