USE universite_sinav;
CREATE TABLE IF NOT EXISTS exam_outcome_versions (
 exam_id BIGINT UNSIGNED PRIMARY KEY,
 version_id BIGINT UNSIGNED NOT NULL,
 snapshot_json LONGTEXT NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(exam_id) REFERENCES exams(id),
 FOREIGN KEY(version_id) REFERENCES bologna_versions(id),
 FOREIGN KEY(created_by) REFERENCES user_accounts(id)
);
CREATE TABLE IF NOT EXISTS question_outcome_links (
 exam_id BIGINT UNSIGNED NOT NULL,
 question_number SMALLINT UNSIGNED NOT NULL,
 outcome_id BIGINT UNSIGNED NOT NULL,
 share_basis SMALLINT UNSIGNED NOT NULL,
 relation_type ENUM('primary','secondary') NOT NULL,
 PRIMARY KEY(exam_id,question_number,outcome_id),
 FOREIGN KEY(exam_id) REFERENCES exam_outcome_versions(exam_id),
 FOREIGN KEY(outcome_id) REFERENCES learning_outcomes(id),
 CHECK(share_basis>0 AND share_basis<=10000)
);
