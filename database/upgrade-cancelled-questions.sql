USE universite_sinav;
ALTER TABLE test_analyses ADD COLUMN IF NOT EXISTS cancelled_json TEXT NOT NULL DEFAULT '[]', ADD COLUMN IF NOT EXISTS cancellation_policy ENUM('full','rescale') NOT NULL DEFAULT 'full';
ALTER TABLE test_analysis_rows ADD COLUMN IF NOT EXISTS cancelled_count SMALLINT UNSIGNED NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS test_cancellation_settings(exam_id BIGINT UNSIGNED PRIMARY KEY,cancelled_json TEXT NOT NULL,policy ENUM('full','rescale') NOT NULL,FOREIGN KEY(exam_id) REFERENCES exams(id));