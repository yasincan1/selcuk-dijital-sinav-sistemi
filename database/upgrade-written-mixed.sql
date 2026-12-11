USE universite_sinav;
ALTER TABLE exams MODIFY format ENUM('written','test','mixed') NOT NULL;
CREATE TABLE IF NOT EXISTS question_details (
 question_id BIGINT UNSIGNED PRIMARY KEY,
 question_type ENUM('written','test') NOT NULL,
 prompt TEXT NOT NULL,
 correct_answer CHAR(1) NULL,
 FOREIGN KEY(question_id) REFERENCES exam_questions(id),
 CHECK((question_type='written' AND correct_answer IS NULL) OR (question_type='test' AND correct_answer IN ('A','B','C','D','E')))
);
CREATE TABLE IF NOT EXISTS result_revisions (
 result_id BIGINT UNSIGNED PRIMARY KEY,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 updated_by BIGINT UNSIGNED NOT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(result_id) REFERENCES exam_results(id),
 FOREIGN KEY(updated_by) REFERENCES user_accounts(id)
);
CREATE TABLE IF NOT EXISTS structured_answers (
 result_id BIGINT UNSIGNED NOT NULL,
 question_id BIGINT UNSIGNED NOT NULL,
 answer CHAR(1) NULL,
 PRIMARY KEY(result_id,question_id),
 FOREIGN KEY(result_id) REFERENCES exam_results(id),
 FOREIGN KEY(question_id) REFERENCES exam_questions(id)
);