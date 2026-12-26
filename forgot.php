<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? null;
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';

    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
    } elseif (!valid_email($email)) {
        $error = 'اكتب بريدًا إلكترونيًا صحيحًا.';
    } elseif ((int) ($_SESSION['reset_request_at'] ?? 0) > time() - 60) {
        $notice = 'إذا كان البريد مرتبطًا بحساب، فسيصله رابط صالح لمدة 30 دقيقة.';
    } else {
        $_SESSION['reset_request_at'] = time();
        $statement = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        $body = 'وصلنا طلب لاستعادة كلمة المرور. إذا كان البريد مرتبطًا بحساب، استخدم الرابط المرفق خلال 30 دقيقة.';
        $tokenHash = null;
        $shouldSend = true;
        $appUrl = rtrim((string) (getenv('NASAQ_APP_URL') ?: 'http://localhost/nasaq-academy'), '/');

        if (filter_var($appUrl, FILTER_VALIDATE_URL) === false) {
            $error = 'إعداد رابط الموقع NASAQ_APP_URL غير صالح.';
        }

        if ($error === '') {
            if ($user !== false) {
                $statement = $pdo->prepare(
                    'SELECT id FROM password_reset_tokens
                     WHERE user_id = :user_id AND created_at >= CURRENT_TIMESTAMP - INTERVAL 5 MINUTE
                     LIMIT 1'
                );
                $statement->execute(['user_id' => $user['id']]);
                if ($statement->fetch() === false) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $statement = $pdo->prepare(
                        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                         VALUES (:user_id, :token_hash, CURRENT_TIMESTAMP + INTERVAL 30 MINUTE)'
                    );
                    $statement->execute(['user_id' => $user['id'], 'token_hash' => $tokenHash]);
                    $body .= "\n\n" . $appUrl . '/reset_password.php?token=' . rawurlencode($token);
                } else {
                    $shouldSend = false;
                }
            }

            $from = getenv('NASAQ_MAIL_FROM') ?: 'noreply@localhost';
            if (!valid_email($from)) {
                $from = 'noreply@localhost';
            }
            $sent = !$shouldSend || @mail($email, 'استعادة كلمة المرور - أكاديمية نسق', $body, 'From: ' . $from);
            if (!$sent) {
                if ($tokenHash !== null) {
                    $statement = $pdo->prepare(
                        'DELETE FROM password_reset_tokens WHERE token_hash = :token_hash'
                    );
                    $statement->execute(['token_hash' => $tokenHash]);
                }
                $error = 'تعذر إرسال البريد الآن. اضبط خدمة البريد على الخادم ثم حاول مرة أخرى.';
            } else {
                $notice = 'إذا كان البريد مرتبطًا بحساب، فسيصله رابط صالح لمدة 30 دقيقة.';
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
    <title>استعادة كلمة المرور – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="forgot">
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
    <!-- محتوى صفحة: استعادة كلمة المرور -->
    <main id="app">
      <h2>استعادة كلمة المرور</h2>
      <p>إرسال الرابط يتطلب تهيئة خدمة البريد على الخادم.</p>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($notice !== ''): ?><p class="box" role="status"><?= e($notice) ?></p><?php endif; ?>
      <form class="box" method="post" action="forgot.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
        <label>البريد<input type="email" name="email" maxlength="254" required /></label
        ><button class="btn" type="submit">أرسل الرابط</button>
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
