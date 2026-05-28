CREATE DATABASE IF NOT EXISTS student_support
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE student_support;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student', 'staff', 'admin') NOT NULL DEFAULT 'student',
  external_student_id VARCHAR(120) NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_external_student_id (external_student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chatbot_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  session_id BIGINT UNSIGNED NULL,
  message TEXT NOT NULL,
  response TEXT NOT NULL,
  keywords JSON NOT NULL,
  support_category VARCHAR(80) NULL,
  urgency ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  support_challenges JSON NULL,
  profile_snapshot JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_chatbot_logs_user_created (user_id, created_at),
  INDEX idx_chatbot_logs_session_created (session_id, created_at),
  INDEX idx_chatbot_logs_category (support_category),
  INDEX idx_chatbot_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversation_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL DEFAULT 'New chat',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_conversation_sessions_user_updated (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  full_name VARCHAR(120) NULL,
  department VARCHAR(120) NULL,
  level VARCHAR(30) NULL,
  current_courses JSON NOT NULL,
  academic_goals TEXT NULL,
  learning_style VARCHAR(50) NULL,
  preferred_resource_types JSON NOT NULL,
  support_needs JSON NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_student_profiles_department_level (department, level),
  INDEX idx_student_profiles_learning_style (learning_style),
  CONSTRAINT fk_student_profiles_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS academic_challenges (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  category VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL,
  urgency ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  keywords JSON NULL,
  status ENUM('open', 'in_progress', 'resolved') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_academic_challenges_user_created (user_id, created_at),
  INDEX idx_academic_challenges_category (category),
  INDEX idx_academic_challenges_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  course VARCHAR(30) NOT NULL,
  type ENUM('PDF', 'VIDEO', 'LINK') NOT NULL,
  link VARCHAR(500) NOT NULL,
  description TEXT NULL,
  keywords VARCHAR(500) NULL,
  department VARCHAR(120) NULL,
  level VARCHAR(30) NULL,
  learning_style VARCHAR(50) NULL,
  difficulty VARCHAR(30) NULL,
  owner_id BIGINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_resources_course (course),
  INDEX idx_resources_department_level (department, level),
  INDEX idx_resources_learning_style (learning_style),
  INDEX idx_resources_owner (owner_id),
  INDEX idx_resources_type (type),
  INDEX idx_resources_active (is_active),
  FULLTEXT KEY ft_resources_search (title, course, description, keywords, department, level, learning_style)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS recommendations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  resource_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_recommendations_user_created (user_id, created_at),
  CONSTRAINT fk_recommendations_resource
    FOREIGN KEY (resource_id) REFERENCES resources(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO resources (title, course, type, link, description, keywords, department, level, learning_style, difficulty, is_active)
VALUES
  ('Calculus Lecture Notes', 'MTH101', 'PDF', 'https://ocw.mit.edu/courses/18-01sc-single-variable-calculus-fall-2010/', 'Single-variable calculus notes, worked examples, and practice material.', 'calculus,limits,derivatives,integration,exam,mth101,exam_preparation', 'Mathematics', '100', 'reading', 'beginner', 1),
  ('Introduction to Programming Practice', 'CSC101', 'VIDEO', 'https://www.freecodecamp.org/learn/', 'Beginner-friendly programming lessons and exercises.', 'programming,python,logic,variables,csc101,practice', 'Computer Science', '100', 'visual', 'beginner', 1),
  ('Academic Writing Guide', 'GST101', 'LINK', 'https://owl.purdue.edu/owl/general_writing/index.html', 'Writing, citation, and essay structure support.', 'writing,essay,citation,research,gst101,academic_writing', 'General Studies', '100', 'reading', 'beginner', 1),
  ('Study Planning and Time Management', 'GST102', 'LINK', 'https://learningcenter.unc.edu/tips-and-tools/studying-101-study-smarter-not-harder/', 'Study scheduling, revision routines, and workload management guidance.', 'study_skills,time_management,revision,workload,planning', 'General Studies', 'all', 'reading', 'beginner', 1),
  ('Research Project Starter Guide', 'GST301', 'LINK', 'https://owl.purdue.edu/owl/research_and_citation/conducting_research/index.html', 'Research topic selection, source evaluation, and citation support.', 'project_research,research,proposal,citation,final year', 'General Studies', '300', 'reading', 'intermediate', 1),
  ('Data Structures Practice Set', 'CSC201', 'PDF', 'https://opendsa-server.cs.vt.edu/ODSA/Books/Everything/html/', 'Practice-focused data structures material covering linked lists, stacks, queues, trees, and algorithms.', 'data structures,linked lists,trees,stacks,queues,algorithms,csc201,exam_preparation,practice', 'Computer Science', '200', 'practice', 'intermediate', 1);
