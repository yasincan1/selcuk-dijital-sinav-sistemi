USE universite_sinav;
ALTER TABLE teachers ADD COLUMN IF NOT EXISTS directory_status ENUM('active','legacy') NOT NULL DEFAULT 'active';
ALTER TABLE teachers ADD COLUMN IF NOT EXISTS source_url VARCHAR(500) NULL;
ALTER TABLE teachers ADD COLUMN IF NOT EXISTS source_checked_at DATE NULL;
