USE nasaq_academy;

ALTER TABLE users ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 1;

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

INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
SELECT id, 1, 'مقدمة ونظرة عامة', video_url FROM courses;
INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
SELECT id, 2, 'إعداد بيئة العمل', video_url FROM courses;
INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
SELECT id, 3, 'المفاهيم الأساسية', video_url FROM courses;
INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
SELECT id, 4, 'تطبيق عملي', video_url FROM courses;
INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
SELECT id, 5, 'مشروع مصغّر', video_url FROM courses;
INSERT IGNORE INTO course_lessons (course_id, position, title, video_url)
SELECT id, 6, 'مراجعة نهائية', video_url FROM courses;

INSERT IGNORE INTO quizzes (course_id, title, passing_score)
SELECT id, CONCAT('اختبار: ', title), 60 FROM courses;

INSERT IGNORE INTO quiz_questions (quiz_id, position, question)
SELECT q.id, 1, 'ما الهدف الأساسي من المقرر؟' FROM quizzes q;
INSERT IGNORE INTO quiz_questions (quiz_id, position, question)
SELECT q.id, 2, 'لماذا نستخدم التخطيط المنظم؟' FROM quizzes q;
INSERT IGNORE INTO quiz_questions (quiz_id, position, question)
SELECT q.id, 3, 'ماذا يعني إكمال الدرس بنجاح؟' FROM quizzes q;

INSERT IGNORE INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.id, 'تعلم مهارة مرتبطة بالدورة', 1 FROM quiz_questions qq WHERE qq.position = 1;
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
