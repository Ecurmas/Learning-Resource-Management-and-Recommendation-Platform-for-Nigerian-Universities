USE student_support;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  external_student_id VARCHAR(120) NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_external_student_id (external_student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO resources (title, course, type, link, description, keywords, department, level, learning_style, difficulty, is_active)
SELECT 'Data Structures Practice Set', 'CSC201', 'PDF', 'https://opendsa-server.cs.vt.edu/ODSA/Books/Everything/html/', 'Practice-focused data structures material covering linked lists, stacks, queues, trees, and algorithms.', 'data structures,linked lists,trees,stacks,queues,algorithms,csc201,exam_preparation,practice', 'Computer Science', '200', 'practice', 'intermediate', 1
WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'Data Structures Practice Set');
