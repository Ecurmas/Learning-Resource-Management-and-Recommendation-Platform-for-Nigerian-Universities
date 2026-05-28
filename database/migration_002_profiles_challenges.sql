USE student_support;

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
  INDEX idx_student_profiles_learning_style (learning_style)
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

ALTER TABLE chatbot_logs
  ADD COLUMN IF NOT EXISTS support_category VARCHAR(80) NULL AFTER keywords,
  ADD COLUMN IF NOT EXISTS urgency ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium' AFTER support_category,
  ADD COLUMN IF NOT EXISTS support_challenges JSON NULL AFTER urgency,
  ADD COLUMN IF NOT EXISTS profile_snapshot JSON NULL AFTER support_challenges,
  ADD INDEX IF NOT EXISTS idx_chatbot_logs_category (support_category);

ALTER TABLE resources
  ADD COLUMN IF NOT EXISTS department VARCHAR(120) NULL AFTER keywords,
  ADD COLUMN IF NOT EXISTS level VARCHAR(30) NULL AFTER department,
  ADD COLUMN IF NOT EXISTS learning_style VARCHAR(50) NULL AFTER level,
  ADD COLUMN IF NOT EXISTS difficulty VARCHAR(30) NULL AFTER learning_style,
  ADD INDEX IF NOT EXISTS idx_resources_department_level (department, level),
  ADD INDEX IF NOT EXISTS idx_resources_learning_style (learning_style);

ALTER TABLE resources DROP INDEX ft_resources_search;
ALTER TABLE resources ADD FULLTEXT KEY ft_resources_search (title, course, description, keywords, department, level, learning_style);

INSERT INTO resources (title, course, type, link, description, keywords, department, level, learning_style, difficulty, is_active)
SELECT 'Study Planning and Time Management', 'GST102', 'LINK', 'https://learningcenter.unc.edu/tips-and-tools/studying-101-study-smarter-not-harder/', 'Study scheduling, revision routines, and workload management guidance.', 'study_skills,time_management,revision,workload,planning', 'General Studies', 'all', 'reading', 'beginner', 1
WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'Study Planning and Time Management');

INSERT INTO resources (title, course, type, link, description, keywords, department, level, learning_style, difficulty, is_active)
SELECT 'Research Project Starter Guide', 'GST301', 'LINK', 'https://owl.purdue.edu/owl/research_and_citation/conducting_research/index.html', 'Research topic selection, source evaluation, and citation support.', 'project_research,research,proposal,citation,final year', 'General Studies', '300', 'reading', 'intermediate', 1
WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'Research Project Starter Guide');
