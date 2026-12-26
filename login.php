<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
    } elseif (!valid_email($email) || $password === '' || password_has_markup($password)) {
        $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
    } else {
        $pdo->prepare(
            'DELETE FROM login_attempts
             WHERE attempted_at < CURRENT_TIMESTAMP - INTERVAL 15 MINUTE'
        )->execute();
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :email
               AND attempted_at >= CURRENT_TIMESTAMP - INTERVAL 15 MINUTE'
        );
        $statement->execute(['email' => $email]);
        $failedAttempts = (int) $statement->fetchColumn();

        if ($failedAttempts >= 5) {
            $error = 'تم تجاوز عدد محاولات الدخول. حاول مرة أخرى بعد 15 دقيقة.';
        } else {
        $statement = $pdo->prepare('SELECT id, password_hash, session_version FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if ($user === false || !password_verify($password, $user['password_hash'])) {
            $statement = $pdo->prepare(
                'INSERT INTO login_attempts (email) VALUES (:email)'
            );
            $statement->execute(['email' => $email]);
            $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
        } else {
            $statement = $pdo->prepare('DELETE FROM login_attempts WHERE email = :email');
            $statement->execute(['email' => $email]);
            $statement = $pdo->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP, last_seen_at = CURRENT_TIMESTAMP WHERE id = :id');
            $statement->execute(['id' => $user['id']]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['session_version'] = (int) $user['session_version'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: dashboard.php');
            exit;
        }
        }
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>دخول – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="login">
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
    <!-- محتوى صفحة: دخول -->
    <main id="app">
      <h2>تسجيل الدخول</h2>
      <p></p>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <form class="box" method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
        <label>البريد<input type="email" name="email" maxlength="254" autocomplete="email" required /></label
        ><label
          >كلمة المرور<input type="password" name="password" maxlength="72" autocomplete="current-password" required /></label
        ><button class="btn">دخول</button>
      </form>
      <p>
        <a href="register.php">حساب جديد</a>
      </p>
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
