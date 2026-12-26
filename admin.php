<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/catalog.php';
require_admin($currentUser);

$error = '';
$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        http_response_code(400);
        $error = 'انتهت صلاحية الطلب. حدّث الصفحة وحاول مرة أخرى.';
    } elseif (!is_string($action)) {
        http_response_code(400);
        $error = 'الطلب غير صالح.';
    } else {
        try {
            if ($action === 'save_course') {
                $idInput = $_POST['course_id'] ?? '0';
                $id = filter_var($idInput, FILTER_VALIDATE_INT);
                $title = trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : '');
                $category = trim(is_string($_POST['category'] ?? null) ? $_POST['category'] : '');
                $level = trim(is_string($_POST['level'] ?? null) ? $_POST['level'] : '');
                $videoUrl = trim(is_string($_POST['video_url'] ?? null) ? $_POST['video_url'] : '');
                $instructorId = filter_var($_POST['instructor_id'] ?? null, FILTER_VALIDATE_INT);
                $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
                $hours = filter_var($_POST['hours'] ?? null, FILTER_VALIDATE_INT);
                $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_FLOAT);

                if (
                    $id === false || $id < 0
                    || !preg_match('/\A.{2,200}\z/us', $title)
                    || !preg_match('/\A.{1,100}\z/us', $category)
                    || !preg_match('/\A.{1,50}\z/us', $level)
                    || $instructorId === false
                    || $price === false || $price < 0 || $price > 99999999
                    || $hours === false || $hours < 0 || $hours > 65535
                    || $rating === false || $rating < 0 || $rating > 5
                    || strlen($videoUrl) > 500
                    || ($videoUrl !== '' && video_embed_url($videoUrl) === null)
                ) {
                    throw new InvalidArgumentException('تحقق من بيانات الدورة ورابط الفيديو؛ الرابط المقبول YouTube أو Vimeo أو MP4 آمن.');
                }

                $statement = $pdo->prepare('SELECT id FROM instructors WHERE id = :id');
                $statement->execute(['id' => $instructorId]);
                if ($statement->fetch() === false) {
                    throw new InvalidArgumentException('اختر مدرسًا موجودًا.');
                }

                $values = [
                    'title' => $title,
                    'category' => $category,
                    'instructor_id' => $instructorId,
                    'price' => $price,
                    'level' => $level,
                    'hours' => $hours,
                    'rating' => $rating,
                    'video_url' => $videoUrl !== '' ? $videoUrl : null,
                ];
                $isNewCourse = $id === 0;
                if ($id === 0) {
                    $statement = $pdo->prepare(
                        'INSERT INTO courses (title, category, instructor_id, price, level, hours, rating, video_url)
                         VALUES (:title, :category, :instructor_id, :price, :level, :hours, :rating, :video_url)'
                    );
                    $statement->execute($values);
                    $id = (int) $pdo->lastInsertId();
                    $lessonTitles = ['مقدمة ونظرة عامة', 'إعداد بيئة العمل', 'المفاهيم الأساسية', 'تطبيق عملي', 'مشروع مصغّر', 'مراجعة نهائية'];
                    $lessonStatement = $pdo->prepare(
                        'INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
                         VALUES (:course_id, :position, :title, :video_url)'
                    );
                    foreach ($lessonTitles as $position => $lessonTitle) {
                        $lessonStatement->execute([
                            'course_id' => $id,
                            'position' => $position + 1,
                            'title' => $lessonTitle,
                            'video_url' => $values['video_url'],
                        ]);
                    }
                    $pdo->prepare(
                        'INSERT IGNORE INTO quizzes (course_id, title, passing_score)
                         VALUES (:course_id, :title, 60)'
                    )->execute([
                        'course_id' => $id,
                        'title' => 'اختبار: ' . $title,
                    ]);
                    $quizId = (int) $pdo->lastInsertId();
                    $questionTexts = [
                        'ما الهدف الأساسي من المقرر؟',
                        'لماذا نستخدم التخطيط المنظم؟',
                        'ماذا يعني إكمال الدرس بنجاح؟',
                    ];
                    $optionsByQuestion = [
                        ['تعلم مهارة مرتبطة بالدورة', 'تخطي المادة', 'تغيير حساب المستخدم'],
                        ['لجعل العمل أوضح وأسهل للصيانة', 'لإبطاء التعلم', 'لحذف النتائج'],
                        ['إكمال أنشطة الدرس وفهمها', 'فتح الصفحة فقط', 'تسجيل الخروج'],
                    ];
                    $questionStatement = $pdo->prepare(
                        'INSERT INTO quiz_questions (quiz_id, position, question)
                         VALUES (:quiz_id, :position, :question)'
                    );
                    $optionStatement = $pdo->prepare(
                        'INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
                         VALUES (:question_id, :option_text, :is_correct)'
                    );
                    foreach ($questionTexts as $position => $questionText) {
                        $questionStatement->execute([
                            'quiz_id' => $quizId,
                            'position' => $position + 1,
                            'question' => $questionText,
                        ]);
                        $questionId = (int) $pdo->lastInsertId();
                        foreach ($optionsByQuestion[$position] as $optionIndex => $optionText) {
                            $optionStatement->execute([
                                'question_id' => $questionId,
                                'option_text' => $optionText,
                                'is_correct' => $optionIndex === 0 ? 1 : 0,
                            ]);
                        }
                    }
                } else {
                    $values['id'] = $id;
                    $statement = $pdo->prepare(
                        'UPDATE courses SET title = :title, category = :category, instructor_id = :instructor_id,
                         price = :price, level = :level, hours = :hours, rating = :rating, video_url = :video_url
                         WHERE id = :id'
                    );
                    $statement->execute($values);
                }
                $notice = $isNewCourse ? 'تمت إضافة الدورة.' : 'تم حفظ تعديلات الدورة.';
            } elseif ($action === 'delete_course') {
                $id = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new InvalidArgumentException('الدورة المطلوبة غير صالحة.');
                }
                $statement = $pdo->prepare(
                    'SELECT COUNT(*) FROM enrollments WHERE course_id = :id'
                );
                $statement->execute(['id' => $id]);
                if ((int) $statement->fetchColumn() > 0) {
                    throw new InvalidArgumentException('لا يمكن حذف الدورة لوجود طلاب مسجلين فيها.');
                }
                $statement = $pdo->prepare('DELETE FROM courses WHERE id = :id');
                $statement->execute(['id' => $id]);
                $notice = 'تم حذف الدورة.';
            } elseif ($action === 'save_instructor') {
                $id = filter_var($_POST['instructor_id'] ?? '0', FILTER_VALIDATE_INT);
                $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
                $specialty = trim(is_string($_POST['specialty'] ?? null) ? $_POST['specialty'] : '');
                if (
                    $id === false || $id < 0
                    || !preg_match('/\A.{2,150}\z/us', $name)
                    || !preg_match('/\A.{2,150}\z/us', $specialty)
                ) {
                    throw new InvalidArgumentException('تحقق من اسم المدرس وتخصصه.');
                }
                if ($id === 0) {
                    $statement = $pdo->prepare('INSERT INTO instructors (name, specialty) VALUES (:name, :specialty)');
                } else {
                    $statement = $pdo->prepare('UPDATE instructors SET name = :name, specialty = :specialty WHERE id = :id');
                }
                $values = ['name' => $name, 'specialty' => $specialty];
                if ($id > 0) $values['id'] = $id;
                $statement->execute($values);
                $notice = $id === 0 ? 'تمت إضافة المدرس.' : 'تم حفظ بيانات المدرس.';
            } elseif ($action === 'delete_instructor') {
                $id = filter_var($_POST['instructor_id'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new InvalidArgumentException('المدرس المطلوب غير صالح.');
                }
                $statement = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE instructor_id = :id');
                $statement->execute(['id' => $id]);
                if ((int) $statement->fetchColumn() > 0) {
                    throw new InvalidArgumentException('لا يمكن حذف مدرس مرتبط بدورات. عدل الدورات أولًا.');
                }
                $statement = $pdo->prepare('DELETE FROM instructors WHERE id = :id');
                $statement->execute(['id' => $id]);
                $notice = 'تم حذف المدرس.';
            } elseif ($action === 'save_article') {
                $id = filter_var($_POST['article_id'] ?? '0', FILTER_VALIDATE_INT);
                $title = trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : '');
                $summary = trim(is_string($_POST['summary'] ?? null) ? $_POST['summary'] : '');
                $body = trim(is_string($_POST['body'] ?? null) ? $_POST['body'] : '');
                if (
                    $id === false || $id < 0
                    || !preg_match('/\A.{2,200}\z/us', $title)
                    || !preg_match('/\A.{1,500}\z/us', $summary)
                    || !preg_match('/\A.{1,20000}\z/us', $body)
                ) {
                    throw new InvalidArgumentException('تحقق من عنوان المقال والملخص والمحتوى.');
                }

                if ($id === 0) {
                    $statement = $pdo->prepare(
                        'INSERT INTO articles (title, summary, body) VALUES (:title, :summary, :body)'
                    );
                } else {
                    $statement = $pdo->prepare(
                        'UPDATE articles SET title = :title, summary = :summary, body = :body WHERE id = :id'
                    );
                }
                $values = ['title' => $title, 'summary' => $summary, 'body' => $body];
                if ($id > 0) {
                    $values['id'] = $id;
                }
                $statement->execute($values);
                $notice = $id === 0 ? 'تمت إضافة المقال.' : 'تم حفظ تعديلات المقال.';
            } elseif ($action === 'delete_article') {
                $id = filter_var($_POST['article_id'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new InvalidArgumentException('المقال المطلوب غير صالح.');
                }
                $statement = $pdo->prepare('DELETE FROM articles WHERE id = :id');
                $statement->execute(['id' => $id]);
                $notice = 'تم حذف المقال.';
            } elseif ($action === 'delete_user') {
                $id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1 || $id === (int) $currentUser['id']) {
                    throw new InvalidArgumentException('لا يمكن حذف هذا الحساب.');
                }
                $statement = $pdo->prepare(
                    "DELETE FROM users WHERE id = :id AND role = 'student'"
                );
                $statement->execute(['id' => $id]);
                if ($statement->rowCount() !== 1) {
                    throw new InvalidArgumentException('الحساب غير موجود أو لا يمكن حذفه.');
                }
                $notice = 'تم حذف الحساب.';
            } elseif ($action === 'delete_contact_message') {
                $id = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new InvalidArgumentException('الرسالة المطلوبة غير صالحة.');
                }
                $statement = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
                $statement->execute(['id' => $id]);
                $notice = 'تم حذف رسالة التواصل.';
            } elseif ($action === 'reply_chat') {
                $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
                $message = trim(is_string($_POST['message'] ?? null) ? $_POST['message'] : '');
                if (
                    $userId === false || $userId < 1
                    || !valid_utf8($message)
                    || preg_match('/\A.{1,2000}\z/us', $message) !== 1
                ) {
                    throw new InvalidArgumentException('اكتب ردًا صحيحًا من حرف إلى 2000 حرف.');
                }
                $statement = $pdo->prepare(
                    "SELECT id FROM users WHERE id = :id AND role = 'student'"
                );
                $statement->execute(['id' => $userId]);
                if ($statement->fetch() === false) {
                    throw new InvalidArgumentException('حساب الطالب غير موجود.');
                }
                $statement = $pdo->prepare(
                    "INSERT INTO chat_messages (user_id, sender_role, message)
                     VALUES (:user_id, 'admin', :message)"
                );
                $statement->execute(['user_id' => $userId, 'message' => $message]);
                $notice = 'تم إرسال الرد إلى حساب الطالب.';
            } elseif ($action === 'reply_contact_message') {
                $id = filter_var($_POST['contact_message_id'] ?? null, FILTER_VALIDATE_INT);
                $message = trim(is_string($_POST['message'] ?? null) ? $_POST['message'] : '');
                if (
                    $id === false || $id < 1
                    || !valid_utf8($message)
                    || preg_match('/\A.{1,2000}\z/us', $message) !== 1
                ) {
                    throw new InvalidArgumentException('اكتب ردًا صحيحًا من حرف إلى 2000 حرف.');
                }
                $statement = $pdo->prepare(
                    'SELECT user_id FROM contact_messages WHERE id = :id'
                );
                $statement->execute(['id' => $id]);
                $contactMessage = $statement->fetch();
                if ($contactMessage === false) {
                    throw new InvalidArgumentException('رسالة التواصل المطلوبة غير موجودة.');
                }
                $statement = $pdo->prepare(
                    "INSERT INTO chat_messages (user_id, sender_role, message)
                     VALUES (:user_id, 'admin', :message)"
                );
                $statement->execute([
                    'user_id' => $contactMessage['user_id'],
                    'message' => $message,
                ]);
                $notice = 'تم إرسال الرد وسيظهر في صفحة رسائل المستخدم.';
            } else {
                http_response_code(400);
                $error = 'الإجراء المطلوب غير معروف.';
            }
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'لا يمكن حذف هذه الدورة لوجود تسجيلات مرتبطة بها.';
            } else {
                throw $exception;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $notice !== '') {
    $_SESSION['admin_notice'] = $notice;
    header('Location: admin.php');
    exit;
}

$courses = $pdo->query(
    'SELECT c.*, i.name AS instructor_name FROM courses c JOIN instructors i ON i.id = c.instructor_id ORDER BY c.id'
)->fetchAll();
$instructors = $pdo->query('SELECT id, name, specialty FROM instructors ORDER BY name')->fetchAll();
$articles = $pdo->query('SELECT id, title, summary, body FROM articles ORDER BY id DESC')->fetchAll();
$users = $pdo->query(
    "SELECT id, full_name, email, role, created_at, last_login_at,
            (last_seen_at >= CURRENT_TIMESTAMP - INTERVAL 5 MINUTE) AS online
     FROM users ORDER BY created_at DESC"
)->fetchAll();
$adminStats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
       (SELECT COUNT(*) FROM courses) AS courses,
       (SELECT COUNT(*) FROM instructors) AS instructors,
       (SELECT COUNT(*) FROM articles) AS articles"
)->fetch();
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>لوحة الإدارة – أكاديمية نَسَق</title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body>
    <header>
      <a class="logo" href="index.php">نَسَق</a>
      <nav><a href="index.php">الموقع</a><a href="#courses">الدورات والفيديوهات</a><a href="#instructors">المدرسون</a><a href="#articles">المقالات</a><a href="#users">الحسابات</a><a href="#messages">الرسائل</a></nav>
      <form action="logout.php" method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><button class="btn o" type="submit">خروج</button></form>
    </header>
    <main>
      <h1>لوحة الإدارة</h1>
      <p>مرحبًا <?= e($currentUser['full_name']) ?>؛ التغييرات هنا تظهر على الموقع مباشرة.</p>
      <div class="grid">
        <div class="box"><div class="stat" id="admin-user-count"><?= (int) $adminStats['students'] ?></div>حساب طالب</div>
        <div class="box"><div class="stat" id="admin-course-count"><?= (int) $adminStats['courses'] ?></div>دورة منشورة</div>
        <div class="box"><div class="stat" id="admin-instructor-count"><?= (int) $adminStats['instructors'] ?></div>مدرس</div>
        <div class="box"><div class="stat" id="admin-article-count"><?= (int) $adminStats['articles'] ?></div>مقال</div>
      </div>
      <?php if ($error !== ''): ?><p class="box admin-error" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($notice !== ''): ?><p class="box admin-success" role="status"><?= e($notice) ?></p><?php endif; ?>

      <section id="courses" class="admin-section">
        <h2>إضافة دورة</h2>
        <form class="box admin-form" method="post">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="save_course" /><input type="hidden" name="course_id" value="0" />
          <label>اسم الدورة<input name="title" maxlength="200" required /></label>
          <label>التصنيف<input name="category" maxlength="100" required /></label>
          <label>المدرس<select name="instructor_id" required><?php foreach ($instructors as $instructor): ?><option value="<?= (int) $instructor['id'] ?>"><?= e($instructor['name']) ?></option><?php endforeach; ?></select></label>
          <label>السعر<input name="price" type="number" min="0" step="0.01" required /></label>
          <label>المستوى<input name="level" maxlength="50" required /></label>
          <label>الساعات<input name="hours" type="number" min="0" max="65535" required /></label>
          <label>التقييم<input name="rating" type="number" min="0" max="5" step="0.1" value="0" required /></label>
          <label>رابط فيديو YouTube أو Vimeo أو MP4<input name="video_url" type="url" maxlength="500" placeholder="https://..." /></label>
          <button class="btn g" type="submit">إضافة الدورة</button>
        </form>
        <h2>الدورات الحالية</h2>
        <?php foreach ($courses as $course): ?>
          <form class="box admin-form admin-record" method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="save_course" /><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>" />
            <label>اسم الدورة<input name="title" maxlength="200" value="<?= e($course['title']) ?>" required /></label>
            <label>التصنيف<input name="category" maxlength="100" value="<?= e($course['category']) ?>" required /></label>
            <label>المدرس<select name="instructor_id"><?php foreach ($instructors as $instructor): ?><option value="<?= (int) $instructor['id'] ?>" <?= (int) $instructor['id'] === (int) $course['instructor_id'] ? 'selected' : '' ?>><?= e($instructor['name']) ?></option><?php endforeach; ?></select></label>
            <label>السعر<input name="price" type="number" min="0" step="0.01" value="<?= e((string) $course['price']) ?>" required /></label>
            <label>المستوى<input name="level" maxlength="50" value="<?= e($course['level']) ?>" required /></label>
            <label>الساعات<input name="hours" type="number" min="0" max="65535" value="<?= (int) $course['hours'] ?>" required /></label>
            <label>التقييم<input name="rating" type="number" min="0" max="5" step="0.1" value="<?= e((string) $course['rating']) ?>" required /></label>
            <label>رابط الفيديو<input name="video_url" type="url" maxlength="500" value="<?= e($course['video_url'] ?? '') ?>" /></label>
            <button class="btn" type="submit">حفظ التعديلات</button>
          </form>
          <form method="post" class="inline-form admin-delete" onsubmit="return confirm('حذف الدورة؟ قد يؤدي ذلك إلى حذف تسجيلات مرتبطة بها.');">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="delete_course" /><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>" />
            <button class="btn o" type="submit">حذف: <?= e($course['title']) ?></button>
          </form>
        <?php endforeach; ?>
      </section>

      <section id="instructors" class="admin-section">
        <h2>إدارة المدرسين</h2>
        <form class="box admin-form" method="post">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
          <input type="hidden" name="action" value="save_instructor" />
          <input type="hidden" name="instructor_id" value="0" />
          <label>اسم المدرس<input name="name" maxlength="150" required /></label>
          <label>التخصص<input name="specialty" maxlength="150" required /></label>
          <button class="btn g" type="submit">إضافة المدرس</button>
        </form>
        <?php foreach ($instructors as $instructor): ?>
          <form class="box admin-form admin-record" method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
            <input type="hidden" name="action" value="save_instructor" />
            <input type="hidden" name="instructor_id" value="<?= (int) $instructor['id'] ?>" />
            <label>اسم المدرس<input name="name" maxlength="150" value="<?= e($instructor['name']) ?>" required /></label>
            <label>التخصص<input name="specialty" maxlength="150" value="<?= e($instructor['specialty']) ?>" required /></label>
            <button class="btn" type="submit">حفظ بيانات المدرس</button>
          </form>
          <form method="post" class="inline-form" onsubmit="return confirm('حذف المدرس؟');">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
            <input type="hidden" name="action" value="delete_instructor" />
            <input type="hidden" name="instructor_id" value="<?= (int) $instructor['id'] ?>" />
            <button class="btn o" type="submit">حذف: <?= e($instructor['name']) ?></button>
          </form>
        <?php endforeach; ?>
      </section>

      <section id="articles" class="admin-section">
        <h2>إضافة مقال</h2>
        <form class="box admin-form" method="post">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="save_article" /><input type="hidden" name="article_id" value="0" />
          <label>عنوان المقال<input name="title" maxlength="200" required /></label>
          <label>الملخص<input name="summary" maxlength="500" required /></label>
          <label>المحتوى<textarea name="body" maxlength="20000" rows="6" required></textarea></label>
          <button class="btn g" type="submit">إضافة المقال</button>
        </form>
        <?php foreach ($articles as $article): ?>
          <form class="box admin-form admin-record" method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="save_article" /><input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>" />
            <label>عنوان المقال<input name="title" maxlength="200" value="<?= e($article['title']) ?>" required /></label>
            <label>الملخص<input name="summary" maxlength="500" value="<?= e($article['summary']) ?>" required /></label>
            <label>المحتوى<textarea name="body" maxlength="20000" rows="6" required><?= e($article['body']) ?></textarea></label>
            <button class="btn" type="submit">حفظ المقال</button>
          </form>
          <form method="post" class="inline-form admin-delete" onsubmit="return confirm('حذف المقال؟');">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="delete_article" /><input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>" />
            <button class="btn o" type="submit">حذف: <?= e($article['title']) ?></button>
          </form>
        <?php endforeach; ?>
      </section>

      <section id="users" class="admin-section">
        <h2>الحسابات وآخر دخول</h2>
        <p>تتحدث حالة الاتصال تلقائيًا كل 15 ثانية. الحسابات الجديدة وآخر دخول تُسجل تلقائيًا.</p>
        <p id="users-error" class="admin-error" role="alert"></p>
        <div class="box admin-table-wrap">
          <table id="admin-users" data-csrf="<?= csrf_token() ?>">
            <thead><tr><th>الاسم</th><th>البريد</th><th>الصلاحية</th><th>الحالة / آخر دخول</th><th>إجراء</th></tr></thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td><?= e($user['full_name']) ?></td><td><?= e($user['email']) ?></td>
                  <td><?= $user['role'] === 'admin' ? 'مدير' : 'طالب' ?></td>
                  <td><?= (bool) $user['online'] ? 'متصل الآن' : e($user['last_login_at'] ?? 'لم يسجل الدخول') ?></td>
                  <td><?php if ($user['role'] === 'student'): ?><form method="post" class="inline-form" onsubmit="return confirm('حذف الحساب نهائيًا؟');"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" /><input type="hidden" name="action" value="delete_user" /><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>" /><button class="btn o" type="submit">حذف</button></form><?php else: ?>—<?php endif; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section id="messages" class="admin-section">
        <h2>رسائل الدعم</h2>
        <div id="admin-chat-inbox" data-csrf="<?= csrf_token() ?>">
          <p>جار تحميل الرسائل...</p>
        </div>
        <p id="admin-messages-error" role="alert"></p>

        <h2>رسائل نموذج التواصل</h2>
        <div id="admin-contact-inbox" data-csrf="<?= csrf_token() ?>">
          <p>جار تحميل الرسائل...</p>
        </div>
      </section>
    </main>
    <script src="assets/admin.js" defer></script>
  </body>
</html>
