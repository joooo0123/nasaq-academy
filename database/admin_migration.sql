USE nasaq_academy;

ALTER TABLE users
  ADD COLUMN role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  ADD COLUMN last_login_at DATETIME NULL,
  ADD COLUMN last_seen_at DATETIME NULL;

ALTER TABLE courses
  ADD COLUMN video_url VARCHAR(500) NULL;

ALTER TABLE articles
  MODIFY COLUMN body MEDIUMTEXT NOT NULL;
