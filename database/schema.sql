CREATE DATABASE IF NOT EXISTS nasaq_academy
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE nasaq_academy;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  last_seen_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS instructors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  specialty VARCHAR(150) NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(100) NOT NULL,
  instructor_id BIGINT UNSIGNED NOT NULL,
  price DECIMAL(10, 2) NOT NULL,
  level VARCHAR(50) NOT NULL,
  hours SMALLINT UNSIGNED NOT NULL,
  rating DECIMAL(2, 1) NOT NULL,
  student_count INT UNSIGNED NOT NULL DEFAULT 0,
  video_url VARCHAR(500) NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_courses_instructor FOREIGN KEY (instructor_id) REFERENCES instructors (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS articles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(200) NOT NULL,
  summary VARCHAR(500) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS enrollments (
  user_id BIGINT UNSIGNED NOT NULL,
  course_id BIGINT UNSIGNED NOT NULL,
  enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT fk_enrollments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_enrollments_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
  user_id BIGINT UNSIGNED NOT NULL,
  course_id BIGINT UNSIGNED NOT NULL,
  added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chat_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  sender_role ENUM('student', 'admin') NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_chat_user_created (user_id, created_at),
  CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_password_reset_token_hash (token_hash),
  KEY idx_password_reset_user_created (user_id, created_at),
  CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(254) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_attempt_email_time (email, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS learning_progress (
  user_id BIGINT UNSIGNED NOT NULL,
  course_id BIGINT UNSIGNED NOT NULL,
  lesson_id SMALLINT UNSIGNED NOT NULL,
  completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, course_id, lesson_id),
  CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_progress_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_lessons (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  course_id BIGINT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  video_url VARCHAR(500) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_course_lesson_position (course_id, position),
  CONSTRAINT fk_lesson_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quizzes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  course_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  passing_score TINYINT UNSIGNED NOT NULL DEFAULT 60,
  PRIMARY KEY (id),
  UNIQUE KEY uq_quiz_course (course_id),
  CONSTRAINT fk_quiz_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_questions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quiz_id BIGINT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  question VARCHAR(500) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_quiz_question_position (quiz_id, position),
  CONSTRAINT fk_question_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_options (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  question_id BIGINT UNSIGNED NOT NULL,
  option_text VARCHAR(300) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_quiz_option (question_id, option_text),
  CONSTRAINT fk_option_question FOREIGN KEY (question_id) REFERENCES quiz_questions (id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE quiz_options ADD UNIQUE KEY IF NOT EXISTS uq_quiz_option (question_id, option_text);

CREATE TABLE IF NOT EXISTS quiz_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  quiz_id BIGINT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  passed TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_quiz_attempt_user (user_id, quiz_id, passed),
  CONSTRAINT fk_attempt_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_attempt_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO instructors (id, name, specialty) VALUES
  (1, 'د. سلمى حداد', 'مهندسة برمجيات'),
  (2, 'كريم الفاسي', 'مصمم منتجات'),
  (3, 'د. ياسر منصور', 'عالم بيانات'),
  (4, 'ليلى عبد الله', 'مدربة لغات وأعمال')
ON DUPLICATE KEY UPDATE name = VALUES(name), specialty = VALUES(specialty);

INSERT INTO courses (id, title, category, instructor_id, price, level, hours, rating, student_count) VALUES
  (1, 'أساسيات البرمجة بلغة Python', 'برمجة', 1, 49, 'مبتدئ', 18, 4.8, 250),
  (2, 'تصميم واجهات المستخدم', 'تصميم', 2, 59, 'متوسط', 22, 4.7, 330),
  (3, 'تحليل البيانات بـ Pandas', 'بيانات', 3, 69, 'متوسط', 26, 4.9, 170),
  (4, 'الذكاء الاصطناعي من الصفر', 'ذكاء اصطناعي', 3, 89, 'متقدم', 34, 4.8, 290),
  (5, 'اللغة الإنجليزية للأعمال', 'لغات', 4, 39, 'مبتدئ', 14, 4.6, 30),
  (6, 'التسويق الرقمي', 'أعمال', 4, 45, 'مبتدئ', 16, 4.5, 200),
  (7, 'تطوير تطبيقات الويب', 'برمجة', 1, 79, 'متوسط', 40, 4.9, 140),
  (8, 'أساسيات الرسم ثلاثي الأبعاد', 'تصميم', 2, 65, 'متقدم', 28, 4.7, 60)
ON DUPLICATE KEY UPDATE
  title = VALUES(title),
  category = VALUES(category),
  instructor_id = VALUES(instructor_id),
  price = VALUES(price),
  level = VALUES(level),
  hours = VALUES(hours),
  rating = VALUES(rating),
  student_count = VALUES(student_count);

INSERT INTO course_lessons (course_id, position, title, video_url)
SELECT id, 1, 'مقدمة ونظرة عامة', video_url FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title);
INSERT INTO course_lessons (course_id, position, title, video_url)
SELECT id, 2, 'إعداد بيئة العمل', video_url FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title);
INSERT INTO course_lessons (course_id, position, title, video_url)
SELECT id, 3, 'المفاهيم الأساسية', video_url FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title);
INSERT INTO course_lessons (course_id, position, title, video_url)
SELECT id, 4, 'تطبيق عملي', video_url FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title);
INSERT INTO course_lessons (course_id, position, title, video_url)
SELECT id, 5, 'مشروع مصغّر', video_url FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title);
INSERT INTO course_lessons (course_id, position, title, video_url)
SELECT id, 6, 'مراجعة نهائية', video_url FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO quizzes (course_id, title, passing_score)
SELECT id, CONCAT('اختبار: ', title), 60 FROM courses
ON DUPLICATE KEY UPDATE title = VALUES(title), passing_score = VALUES(passing_score);

INSERT INTO quiz_questions (quiz_id, position, question)
SELECT q.id, 1, 'ما الهدف الأساسي من المقرر؟' FROM quizzes q
ON DUPLICATE KEY UPDATE question = VALUES(question);
INSERT INTO quiz_questions (quiz_id, position, question)
SELECT q.id, 2, 'لماذا نستخدم التصميم المنظم؟' FROM quizzes q
ON DUPLICATE KEY UPDATE question = VALUES(question);
INSERT INTO quiz_questions (quiz_id, position, question)
SELECT q.id, 3, 'ماذا يعني إكمال الدرس بنجاح؟' FROM quizzes q
ON DUPLICATE KEY UPDATE question = VALUES(question);

INSERT INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'تعلم مهارة مرتبطة بالدورة', 1 FROM quiz_questions qq WHERE qq.position = 1
ON DUPLICATE KEY UPDATE option_text = VALUES(option_text);
INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'تخطي المادة', 0 FROM quiz_questions qq WHERE qq.position = 1;
INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'تغيير حساب المستخدم', 0 FROM quiz_questions qq WHERE qq.position = 1;

INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'لجعل العمل أوضح وأسهل للصيانة', 1 FROM quiz_questions qq WHERE qq.position = 2;
INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'لإبطاء التعلم', 0 FROM quiz_questions qq WHERE qq.position = 2;
INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'لحذف النتائج', 0 FROM quiz_questions qq WHERE qq.position = 2;

INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'إكمال أنشطة الدرس وفهمها', 1 FROM quiz_questions qq WHERE qq.position = 3;
INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'فتح الصفحة فقط', 0 FROM quiz_questions qq WHERE qq.position = 3;
INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'تسجيل الخروج', 0 FROM quiz_questions qq WHERE qq.position = 3;

INSERT INTO articles (id, title, summary, body) VALUES
  (1, 'كيف تذاكر بذكاء؟', 'تقنيات مثبتة للتركيز والاستيعاب.', 'ابدأ بتقسيم المادة إلى أجزاء قصيرة، راجعها بعد التعلم مباشرة، واستخدم الاسترجاع النشط بدل إعادة القراءة فقط. خصص فترات هادئة لمدة 25 إلى 40 دقيقة، ثم خذ استراحة قصيرة، وراجع ما تعلمته بعد يوم وبعد أسبوع.'),
  (2, 'مستقبل التعلم عن بُعد', 'أين يتجه التعليم الرقمي في السنوات القادمة.', 'يتجه التعلم عن بُعد إلى مسارات شخصية وتمارين تفاعلية ومشاريع عملية. يسمح التقدم الذاتي للمتعلمين بالعودة إلى الدروس ومتابعة تقدمهم، بينما تساعد المحادثة والمراجعات والاختبارات القصيرة على رفع جودة الاستيعاب.'),
  (3, 'من أين تبدأ في البرمجة؟', 'خطة بسيطة للمبتدئين خلال ٩٠ يومًا.', 'خلال الشهر الأول تعلم أساسيات المتغيرات وأنواع البيانات والجمل الشرطية والحلقات. في الشهر الثاني أنشئ برامج صغيرة وادرس الدوال والقوائم والملفات. في الشهر الثالث اعمل مشروعًا كاملًا صغيرًا وراجعه، ثم تعلم Git وشارك عملك في معرض بسيط.')
ON DUPLICATE KEY UPDATE title = VALUES(title), summary = VALUES(summary), body = VALUES(body);
