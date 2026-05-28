USE student_support;

ALTER TABLE users
  MODIFY role ENUM('student', 'staff', 'admin') NOT NULL DEFAULT 'student';

CREATE TABLE IF NOT EXISTS conversation_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL DEFAULT 'New chat',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_conversation_sessions_user_updated (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE chatbot_logs
  ADD COLUMN IF NOT EXISTS session_id BIGINT UNSIGNED NULL AFTER user_id,
  ADD INDEX IF NOT EXISTS idx_chatbot_logs_session_created (session_id, created_at);

ALTER TABLE resources
  ADD COLUMN IF NOT EXISTS owner_id BIGINT UNSIGNED NULL AFTER difficulty,
  ADD INDEX IF NOT EXISTS idx_resources_owner (owner_id);

CREATE TABLE IF NOT EXISTS knowledge_base (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(80) NOT NULL,
  course VARCHAR(30) NULL,
  audience VARCHAR(80) NULL,
  question_patterns TEXT NULL,
  approved_answer TEXT NOT NULL,
  keywords VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_knowledge_category (category),
  INDEX idx_knowledge_course (course),
  INDEX idx_knowledge_created_by (created_by),
  INDEX idx_knowledge_active (is_active),
  FULLTEXT KEY ft_knowledge_search (title, category, course, question_patterns, approved_answer, keywords)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO knowledge_base
  (title, category, course, audience, question_patterns, approved_answer, keywords, created_by, is_active)
SELECT
  'How to make school fee payment',
  'school_fees',
  '',
  'students',
  'How do I pay school fees?
School fee payment
AAUA school fees payment',
  'To make school fee payment, follow the official university payment route provided by Adekunle Ajasin University.

1. Log in to the official student portal with your matriculation/application details.
2. Open the payments or fees section.
3. Generate the correct payment invoice for the current session/semester.
4. Confirm your name, matric number, level, programme, and amount before payment.
5. Pay only through the approved portal/payment gateway.
6. Download or print your receipt after successful payment.

If any amount or biodata looks wrong, stop and contact the bursary/student accounts unit or your department before paying.',
  'school fees,payment,aaua,student portal,bursary,receipt',
  NULL,
  1
WHERE NOT EXISTS (SELECT 1 FROM knowledge_base WHERE title = 'How to make school fee payment');
