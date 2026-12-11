USE universite_sinav;

CREATE TABLE IF NOT EXISTS question_bank_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 course_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL,
 body TEXT NOT NULL,
 question_type ENUM('test','written') NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(course_id,id),
 FOREIGN KEY(course_id) REFERENCES courses(id),
 FOREIGN KEY(created_by) REFERENCES user_accounts(id)
);

CREATE TABLE IF NOT EXISTS question_bank_uses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 item_id BIGINT UNSIGNED NOT NULL,
 exam_id BIGINT UNSIGNED NOT NULL,
 question_number SMALLINT UNSIGNED NOT NULL,
 linked_by BIGINT UNSIGNED NOT NULL,
 linked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(exam_id,question_number),
 INDEX(item_id,exam_id),
 FOREIGN KEY(item_id) REFERENCES question_bank_items(id),
 FOREIGN KEY(exam_id) REFERENCES exams(id) ON DELETE CASCADE,
 FOREIGN KEY(linked_by) REFERENCES user_accounts(id)
);
