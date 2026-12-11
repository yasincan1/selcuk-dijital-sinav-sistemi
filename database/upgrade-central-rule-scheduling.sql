ALTER TABLE optical_template_versions ADD COLUMN IF NOT EXISTS term_id BIGINT UNSIGNED NULL,ADD COLUMN IF NOT EXISTS effective_at DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00';
UPDATE optical_template_versions SET effective_at=created_at WHERE effective_at='1970-01-01 00:00:00';
ALTER TABLE offering_rule_snapshots ADD COLUMN IF NOT EXISTS rule_version_id INT UNSIGNED NULL,ADD COLUMN IF NOT EXISTS term_id BIGINT UNSIGNED NULL,ADD COLUMN IF NOT EXISTS effective_at DATETIME NULL;
UPDATE offering_rule_snapshots s JOIN course_offerings o ON o.id=s.offering_id SET s.term_id=o.term_id WHERE s.term_id IS NULL;
ALTER TABLE analysis_template_snapshots ADD COLUMN IF NOT EXISTS term_id BIGINT UNSIGNED NULL,ADD COLUMN IF NOT EXISTS effective_at DATETIME NULL;
