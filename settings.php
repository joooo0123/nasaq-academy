<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$notice = $_SESSION['settings_notice'] ?? '';
unset($_SESSION['settings_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save_profile';
    if (!is_string($action) || $action === 'change_password') {
        if (!csrf_is_valid()) {
            http_response_code(400);
            $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
        } elseif ($action !== 'change_password') {
            http_response_code(400);
            $error = 'الإجراء غير صالح.';
        } else {
            $currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
            $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
            $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
            $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
            $statement->execute(['id' => $currentUser['id']]);
            $account = $statement->fetch();
            $passwordMessage = password_error($newPassword);
            if ($account === false || !password_verify($currentPassword, $account['password_hash'])) {
                $error = 'كلمة المرور الحالية غير صحيحة.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'كلمتا المرور الجديدتان غير متطابقتين.';
            } elseif ($passwordMessage !== null) {
                $error = $passwordMessage;
            } else {
                $statement = $pdo->prepare(
                    'UPDATE users
                     SET password_hash = :password_hash, session_version = session_version + 1
                     WHERE id = :id'
                );
                $statement->execute([
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => $currentUser['id'],
                ]);
                $statement = $pdo->prepare('SELECT session_version FROM users WHERE id = :id');
                $statement->execute(['id' => $currentUser['id']]);
                $_SESSION['session_version'] = (int) $statement->fetchColumn();
                $_SESSION['settings_notice'] = 'تم تغيير كلمة المرور بنجاح.';
                header('Location: settings.php');
                exit;
            }
        }
    } else {
    $nameInput = $_POST['full_name'] ?? null;
    $emailInput = $_POST['email'] ?? null;
    $name = is_string($nameInput) ? trim($nameInput) : '';
    $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';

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
    } else {
        $statement = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id');
        $statement->execute(['email' => $email, 'id' => $currentUser['id']]);
        if ($statement->fetch() !== false) {
            $error = 'هذا البريد مرتبط بحساب آخر.';
        } else {
            $statement = $pdo->prepare(
                'UPDATE users SET full_name = :full_name, email = :email WHERE id = :id'
            );
            $statement->execute([
                'full_name' => $name,
                'email' => $email,
                'id' => $currentUser['id'],
            ]);
            $_SESSION['settings_notice'] = 'تم حفظ بيانات الحساب.';
            header('Location: settings.php');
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
    <title>الإعدادات – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="settings">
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
    <!-- محتوى صفحة: الإعدادات -->
    <main id="app">
      <h2>الإعدادات</h2>
      <p></p>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($notice !== ''): ?><p class="box" role="status"><?= e($notice) ?></p><?php endif; ?>
      <form class="box" method="post" action="settings.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
        <input type="hidden" name="action" value="save_profile" />
        <label>الاسم<input type="text" name="full_name" maxlength="100" value="<?= e($currentUser['full_name']) ?>" required /></label
        ><label>البريد<input type="email" name="email" maxlength="254" value="<?= e($currentUser['email']) ?>" required /></label
        ><button class="btn" type="submit">حفظ التغييرات</button>
      </form>
      <h2>تغيير كلمة المرور</h2>
      <form class="box" method="post" action="settings.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
        <input type="hidden" name="action" value="change_password" />
        <label>كلمة المرور الحالية<input type="password" name="current_password" maxlength="72" autocomplete="current-password" required /></label>
        <label>كلمة المرور الجديدة<input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required /></label>
        <label>تأكيد كلمة المرور الجديدة<input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required /></label>
        <p>8 أحرف على الأقل، حرف كبير وصغير ورقم ورمز؛ يمنع إدخال وسوم HTML.</p>
        <button class="btn" type="submit">تغيير كلمة المرور</button>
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
