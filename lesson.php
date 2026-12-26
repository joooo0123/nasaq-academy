<?php
require_once __DIR__ . '/includes/bootstrap.php';
$courseId = filter_var($_GET['id'] ?? '1', FILTER_VALIDATE_INT);
if ($courseId === false || $courseId < 1) {
    http_response_code(404);
    exit('الدورة غير موجودة.');
}
$statement = $pdo->prepare('SELECT id, title, video_url FROM courses WHERE id = :id');
$statement->execute(['id' => $courseId]);
$lessonCourse = $statement->fetch();
if ($lessonCourse === false) {
    http_response_code(404);
    exit('الدورة غير موجودة.');
}
$statement = $pdo->prepare(
    'SELECT 1 FROM enrollments WHERE user_id = :user_id AND course_id = :course_id'
);
$statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
if ($statement->fetch() === false) {
    http_response_code(403);
    exit('يجب التسجيل في هذه الدورة لفتح الدروس.');
}
$statement = $pdo->prepare(
    'SELECT lesson_id FROM learning_progress WHERE user_id = :user_id AND course_id = :course_id'
);
$statement->execute(['user_id' => $currentUser['id'], 'course_id' => $courseId]);
$completedLessonIds = array_map(
    static fn(array $row): int => (int) $row['lesson_id'] - 1,
    $statement->fetchAll()
);
require_once __DIR__ . '/includes/catalog.php';
$statement = $pdo->prepare(
    'SELECT id, position, title, video_url
     FROM course_lessons
     WHERE course_id = :course_id
     ORDER BY position'
);
$statement->execute(['course_id' => $courseId]);
$courseLessons = $statement->fetchAll();
if ($courseLessons === []) {
    $courseLessons = [[
        'id' => 1,
        'position' => 1,
        'title' => 'الدرس الأول',
        'video_url' => $lessonCourse['video_url'],
    ]];
}
$activeLessonIndex = filter_var($_GET['lesson'] ?? '1', FILTER_VALIDATE_INT);
if ($activeLessonIndex === false || $activeLessonIndex < 1 || $activeLessonIndex > count($courseLessons)) {
    $activeLessonIndex = 1;
}
$activeLesson = $courseLessons[$activeLessonIndex - 1];
$playerUrl = video_embed_url($activeLesson['video_url'] ?: $lessonCourse['video_url']);
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>الدرس – أكاديمية نَسَق</title>
    <link
      href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600&family=Reem+Kufi:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/style.css" />
  </head>
  <body data-page="lesson" data-course-id="<?= (int) $courseId ?>">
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
    <!-- محتوى صفحة: الدرس -->
    <main id="app">
      <div class="two">
        <div class="box">
          <?php if ($playerUrl !== null): ?>
            <?php if (str_ends_with(strtolower($playerUrl), '.mp4')): ?>
              <video class="course-video" controls src="<?= e($playerUrl) ?>"></video>
            <?php else: ?>
              <iframe class="course-video" src="<?= e($playerUrl) ?>" title="فيديو الدورة: <?= e($lessonCourse['title']) ?>" allowfullscreen loading="lazy"></iframe>
            <?php endif; ?>
          <?php else: ?>
          <div class="scene">
            <div class="cube">
              <div>نَ</div>
              <div>سَ</div>
              <div>قْ</div>
              <div>١</div>
              <div>٢</div>
              <div>٣</div>
            </div>
          </div>
          <?php endif; ?>
          <h3 id="lt"><?= e($activeLesson['title']) ?></h3>
          <p><?= e($lessonCourse['title']) ?></p>
          <div class="bar"><b id="pb" style="width: 0%"></b></div>
        </div>
        <div class="box">
          <h3>الدروس</h3>
          <?php foreach ($courseLessons as $index => $lesson): ?>
            <div class="lesson-row">
              <a class="opt lesson-open<?= $index + 1 === $activeLessonIndex ? ' ok' : '' ?>" href="lesson.php?id=<?= (int) $courseId ?>&amp;lesson=<?= $index + 1 ?>"><?= e($lesson['title']) ?></a>
              <button class="btn o lesson-complete" type="button" data-complete="<?= $index ?>">
                <?= in_array($index, $completedLessonIds, true) ? 'إلغاء الإكمال' : 'إكمال الدرس' ?>
              </button>
            </div>
          <?php endforeach; ?>
          <a class="btn g" href="quiz.php?course_id=<?= (int) $courseId ?>">اختبار الوحدة</a>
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
    <script>window.LESSON_PROGRESS = <?= json_encode($completedLessonIds, JSON_THROW_ON_ERROR) ?>;</script>
    <script>window.LESSON_TITLES = <?= json_encode(array_column($courseLessons, 'title'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;</script>
    <script>window.ACTIVE_LESSON_TITLE = <?= json_encode($activeLesson['title'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;</script>
    <script src="assets/data.js"></script>
    <script src="assets/app.js"></script>
  </body>
</html>
