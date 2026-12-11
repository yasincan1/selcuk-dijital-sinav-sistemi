USE universite_sinav;
ALTER TABLE test_exam_settings ADD COLUMN IF NOT EXISTS double_policy ENUM('zero','review') NOT NULL DEFAULT 'zero';
ALTER TABLE test_analyses ADD COLUMN IF NOT EXISTS double_policy ENUM('zero','review') NOT NULL DEFAULT 'zero';
ALTER TABLE test_analysis_rows ADD COLUMN IF NOT EXISTS double_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,ADD COLUMN IF NOT EXISTS scan_answers_json LONGTEXT NULL;