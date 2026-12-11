USE universite_sinav;
CREATE TABLE IF NOT EXISTS exam_improvement_ai_drafts (
 exam_id BIGINT UNSIGNED PRIMARY KEY,
 analysis_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 model_name VARCHAR(120) NOT NULL,
 evidence_json LONGTEXT NOT NULL,
 suggestions_json LONGTEXT NOT NULL,
 generated_by BIGINT UNSIGNED NOT NULL,
 generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(exam_id) REFERENCES exams(id) ON DELETE CASCADE,
 FOREIGN KEY(generated_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
