CREATE TABLE IF NOT EXISTS exam_report_submissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  exam_id BIGINT UNSIGNED NOT NULL,
  version INT UNSIGNED NOT NULL,
  status ENUM('sent','revision_requested') NOT NULL DEFAULT 'sent',
  snapshot_json LONGTEXT NOT NULL,
  source_sha256 CHAR(64) NOT NULL,
  sent_by BIGINT UNSIGNED NOT NULL,
  sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_by BIGINT UNSIGNED NULL,
  review_note VARCHAR(1000) NULL,
  reviewed_at TIMESTAMP NULL,
  UNIQUE KEY uq_exam_report_version (exam_id,version),
  KEY idx_report_status (status,sent_at),
  CONSTRAINT fk_report_exam FOREIGN KEY (exam_id) REFERENCES exams(id),
  CONSTRAINT fk_report_sender FOREIGN KEY (sent_by) REFERENCES user_accounts(id),
  CONSTRAINT fk_report_reviewer FOREIGN KEY (reviewed_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
