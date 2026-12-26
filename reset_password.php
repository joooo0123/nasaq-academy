<?php
require_once __DIR__ . '/includes/bootstrap.php';

$tokenInput = $_GET['token'] ?? '';
$token = is_string($tokenInput) ? $tokenInput : '';
$tokenHash = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1 ? hash('sha256', $token) : '';
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['token'] ?? '';
    $passwordInput = $_POST['password'] ?? null;
    $password = is_string($passwordInput) ? $passwordInput : '';
    $token = is_string($postedToken) ? $postedToken : '';
    $tokenHash = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1 ? hash('sha256', $token) : '';
    $passwordMessage = password_error($password);

    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
    } elseif ($tokenHash === '') {
        $error = 'رابط الاستعادة غير صالح أو منتهي الصلاحية.';
    } elseif ($passwordMessage !== null) {
        $error = $passwordMessage;
    } else {
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                'SELECT user_id FROM password_reset_tokens
                 WHERE token_hash = :token_hash AND expires_at > CURRENT_TIMESTAMP
                 FOR UPDATE'
            );
            $statement->execute(['token_hash' => $tokenHash]);
            $reset = $statement->fetch();
            if ($reset === false) {
                $pdo->rollBack();
                $error = 'رابط الاستعادة غير صالح أو منتهي الصلاحية.';
            } else {
                $statement = $pdo->prepare(
                    'UPDATE users
                     SET password_hash = :password_hash, session_version = session_version + 1
                     WHERE id = :user_id'
                );
                $statement->execute([
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'user_id' => $reset['user_id'],
                ]);
                $statement = $pdo->prepare(
                    'DELETE FROM password_reset_tokens WHERE user_id = :user_id'
                );
                $statement->execute(['user_id' => $reset['user_id']]);
                $pdo->commit();
                $notice = 'تم تغيير كلمة المرور. يمكنك تسجيل الدخول الآن.';
                $tokenHash = '';
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}

if ($tokenHash !== '' && $notice === '') {
    $statement = $pdo->prepare(
        'SELECT id FROM password_reset_tokens
         WHERE token_hash = :token_hash AND expires_at > CURRENT_TIMESTAMP'
    );
    $statement->execute(['token_hash' => $tokenHash]);
    if ($statement->fetch() === false) {
        $tokenHash = '';
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>تعيين كلمة المرور – أكاديمية نَسَق</title>
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body>
    <header><a class="logo" href="index.php">نَسَق</a></header>
    <main id="app">
      <h2>تعيين كلمة مرور جديدة</h2>
      <?php if ($error !== ''): ?><p class="box" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($notice !== ''): ?><p class="box" role="status"><?= e($notice) ?></p><a class="btn g" href="login.php">تسجيل الدخول</a>
      <?php elseif ($tokenHash !== ''): ?>
        <form class="box" method="post" action="reset_password.php">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
          <input type="hidden" name="token" value="<?= e($token) ?>" />
          <label>كلمة المرور الجديدة<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required /></label>
          <p>استخدم حرفًا كبيرًا وصغيرًا ورقمًا ورمزًا.</p>
          <button class="btn g" type="submit">حفظ كلمة المرور</button>
        </form>
      <?php else: ?>
        <p>رابط الاستعادة غير صالح أو منتهي الصلاحية.</p>
        <a class="btn o" href="forgot.php">طلب رابط جديد</a>
      <?php endif; ?>
    </main>
  </body>
</html>
