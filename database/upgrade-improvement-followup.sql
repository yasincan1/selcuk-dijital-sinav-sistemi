CREATE TABLE IF NOT EXISTS improvement_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_exam_id BIGINT UNSIGNED NOT NULL,
  source_question_number INT NOT NULL,
  source_offering_id BIGINT UNSIGNED NOT NULL,
  action_text TEXT NOT NULL,
  baseline_rate DECIMAL(5,2) NULL,
  outcome_codes_json TEXT NOT NULL,
  source_review_json LONGTEXT NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_improvement_source (source_exam_id,source_question_number),
  KEY idx_improvement_offering (source_offering_id),
  CONSTRAINT fk_improvement_action_exam FOREIGN KEY (source_exam_id) REFERENCES exams(id) ON DELETE CASCADE,
  CONSTRAINT fk_improvement_action_offering FOREIGN KEY (source_offering_id) REFERENCES course_offerings(id) ON DELETE CASCADE,
  CONSTRAINT fk_improvement_action_creator FOREIGN KEY (created_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS improvement_effects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action_id BIGINT UNSIGNED NOT NULL,
  followup_offering_id BIGINT UNSIGNED NOT NULL,
  observed_rate DECIMAL(5,2) NULL,
  assessment ENUM('improved','unchanged','declined','inconclusive') NOT NULL,
  evidence TEXT NOT NULL,
  updated_by BIGINT UNSIGNED NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_improvement_followup (action_id,followup_offering_id),
  KEY idx_improvement_effect_offering (followup_offering_id),
  CONSTRAINT fk_improvement_effect_action FOREIGN KEY (action_id) REFERENCES improvement_actions(id) ON DELETE CASCADE,
  CONSTRAINT fk_improvement_effect_offering FOREIGN KEY (followup_offering_id) REFERENCES course_offerings(id) ON DELETE CASCADE,
  CONSTRAINT fk_improvement_effect_editor FOREIGN KEY (updated_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
