USE universite_sinav;
CREATE TABLE IF NOT EXISTS test_booklet_settings(exam_id BIGINT UNSIGNED PRIMARY KEY,books_json LONGTEXT NOT NULL,FOREIGN KEY(exam_id) REFERENCES exams(id));
ALTER TABLE test_analyses ADD COLUMN IF NOT EXISTS booklets_json LONGTEXT NOT NULL DEFAULT '{}';
ALTER TABLE test_analysis_rows ADD COLUMN IF NOT EXISTS booklet VARCHAR(10) NULL,ADD COLUMN IF NOT EXISTS booklet_status ENUM('valid','missing','unknown') NOT NULL DEFAULT 'valid',ADD COLUMN IF NOT EXISTS raw_answers_json LONGTEXT NULL;