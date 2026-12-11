CREATE TABLE IF NOT EXISTS exam_improvement_reviews (
  exam_id BIGINT UNSIGNED NOT NULL,
  question_number INT NOT NULL,
  decision ENUM('accepted','edited','custom') NOT NULL,
  suggestion_json LONGTEXT NULL,
  teacher_text TEXT NOT NULL,
  updated_by BIGINT UNSIGNED NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (exam_id, question_number),
  CONSTRAINT fk_improvement_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
