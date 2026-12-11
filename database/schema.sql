CREATE DATABASE IF NOT EXISTS universite_sinav CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE universite_sinav;

CREATE TABLE teachers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE students (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 student_number VARCHAR(30) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE academic_terms (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 academic_year VARCHAR(9) NOT NULL,
 semester ENUM('fall','spring','summer') NOT NULL,
 UNIQUE(academic_year, semester)
);
CREATE TABLE courses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(30) NOT NULL UNIQUE,
 name VARCHAR(190) NOT NULL
);
CREATE TABLE course_offerings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 course_id BIGINT UNSIGNED NOT NULL,
 term_id BIGINT UNSIGNED NOT NULL,
 teacher_id BIGINT UNSIGNED NOT NULL,
 section VARCHAR(30) NOT NULL DEFAULT 'A',
 status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
 UNIQUE(course_id,term_id,section),
 FOREIGN KEY(course_id) REFERENCES courses(id),
 FOREIGN KEY(term_id) REFERENCES academic_terms(id),
 FOREIGN KEY(teacher_id) REFERENCES teachers(id)
);
CREATE TABLE enrollments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 offering_id BIGINT UNSIGNED NOT NULL,
 student_id BIGINT UNSIGNED NOT NULL,
 UNIQUE(offering_id,student_id),
 FOREIGN KEY(offering_id) REFERENCES course_offerings(id),
 FOREIGN KEY(student_id) REFERENCES students(id)
);
CREATE TABLE exams (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 offering_id BIGINT UNSIGNED NOT NULL,
 exam_type ENUM('midterm','final','resit','project','homework','practical','quiz') NOT NULL,
 format ENUM('written','test','mixed') NOT NULL,
 status ENUM('saved','published') NOT NULL DEFAULT 'saved',
 exam_date DATETIME NULL,
 UNIQUE(offering_id,exam_type),
 UNIQUE(id,offering_id),
 FOREIGN KEY(offering_id) REFERENCES course_offerings(id)
);
CREATE TABLE exam_questions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 exam_id BIGINT UNSIGNED NOT NULL,
 question_number SMALLINT UNSIGNED NOT NULL,
 max_points DECIMAL(6,2) NOT NULL CHECK(max_points > 0 AND max_points <= 100),
 UNIQUE(exam_id,question_number),
 UNIQUE(id,exam_id),
 FOREIGN KEY(exam_id) REFERENCES exams(id)
);
CREATE TABLE import_batches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 offering_id BIGINT UNSIGNED NOT NULL,
 exam_id BIGINT UNSIGNED NULL,
 uploaded_by BIGINT UNSIGNED NOT NULL,
 file_type ENUM('class_list','scores') NOT NULL,
 original_filename VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(offering_id) REFERENCES course_offerings(id),
 FOREIGN KEY(exam_id,offering_id) REFERENCES exams(id,offering_id),
 FOREIGN KEY(uploaded_by) REFERENCES teachers(id),
 CHECK((file_type='class_list' AND exam_id IS NULL) OR (file_type='scores' AND exam_id IS NOT NULL))
);
CREATE TABLE import_rows (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 batch_id BIGINT UNSIGNED NOT NULL,
 line_number INT UNSIGNED NOT NULL,
 raw_line TEXT NOT NULL,
 student_number VARCHAR(30) NULL,
 student_name VARCHAR(150) NULL,
 match_status ENUM('pending','exact','review','unmatched','manual','rejected') NOT NULL DEFAULT 'pending',
 candidate_student_id BIGINT UNSIGNED NULL,
 matched_student_id BIGINT UNSIGNED NULL,
 match_reason VARCHAR(255) NULL,
 resolved_by BIGINT UNSIGNED NULL,
 resolved_at DATETIME NULL,
 UNIQUE(batch_id,line_number),
 FOREIGN KEY(batch_id) REFERENCES import_batches(id),
 FOREIGN KEY(candidate_student_id) REFERENCES students(id),
 FOREIGN KEY(matched_student_id) REFERENCES students(id),
 FOREIGN KEY(resolved_by) REFERENCES teachers(id)
);
CREATE TABLE import_row_scores (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 row_id BIGINT UNSIGNED NOT NULL,
 question_number SMALLINT UNSIGNED NOT NULL,
 raw_score VARCHAR(50) NOT NULL,
 parsed_score DECIMAL(6,2) NULL,
 UNIQUE(row_id,question_number),
 FOREIGN KEY(row_id) REFERENCES import_rows(id)
);
CREATE TABLE exam_results (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 exam_id BIGINT UNSIGNED NOT NULL,
 offering_id BIGINT UNSIGNED NOT NULL,
 student_id BIGINT UNSIGNED NOT NULL,
 source_row_id BIGINT UNSIGNED NULL,
 status ENUM('draft','approved') NOT NULL DEFAULT 'draft',
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE(exam_id,student_id),
 UNIQUE(id,exam_id),
 FOREIGN KEY(exam_id,offering_id) REFERENCES exams(id,offering_id),
 FOREIGN KEY(offering_id,student_id) REFERENCES enrollments(offering_id,student_id),
 FOREIGN KEY(source_row_id) REFERENCES import_rows(id)
);
CREATE TABLE question_scores (
 result_id BIGINT UNSIGNED NOT NULL,
 question_id BIGINT UNSIGNED NOT NULL,
 exam_id BIGINT UNSIGNED NOT NULL,
 points DECIMAL(6,2) NOT NULL CHECK(points >= 0 AND points <= 100),
 PRIMARY KEY(result_id,question_id),
 FOREIGN KEY(result_id,exam_id) REFERENCES exam_results(id,exam_id),
 FOREIGN KEY(question_id,exam_id) REFERENCES exam_questions(id,exam_id)
);
CREATE VIEW result_totals AS
 SELECT r.id,r.exam_id,r.student_id,r.status,COALESCE(SUM(s.points),0) AS total_points
 FROM exam_results r LEFT JOIN question_scores s ON s.result_id=r.id
 GROUP BY r.id,r.exam_id,r.student_id,r.status;
CREATE VIEW offering_exam_requirements AS
 SELECT o.id AS offering_id,
 MAX(CASE WHEN e.exam_type='midterm' THEN 1 ELSE 0 END) AS has_midterm,
 MAX(CASE WHEN e.exam_type='final' THEN 1 ELSE 0 END) AS has_final,
 CASE WHEN COUNT(DISTINCT CASE WHEN e.exam_type IN ('midterm','final') THEN e.exam_type END)=2 THEN 1 ELSE 0 END AS requirements_met
 FROM course_offerings o LEFT JOIN exams e ON e.offering_id=o.id GROUP BY o.id;

DELIMITER $$
CREATE TRIGGER validate_score_insert BEFORE INSERT ON question_scores FOR EACH ROW
BEGIN
 IF NEW.points > (SELECT max_points FROM exam_questions WHERE id=NEW.question_id) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Question score exceeds maximum points';
 END IF;
END$$
CREATE TRIGGER validate_score_update BEFORE UPDATE ON question_scores FOR EACH ROW
BEGIN
 IF NEW.points > (SELECT max_points FROM exam_questions WHERE id=NEW.question_id) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Question score exceeds maximum points';
 END IF;
END$$
CREATE TRIGGER validate_offering_archive BEFORE UPDATE ON course_offerings FOR EACH ROW
BEGIN
 IF NEW.status='archived' AND (SELECT COUNT(*) FROM exams WHERE offering_id=NEW.id AND exam_type IN ('midterm','final')) < 2 THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Midterm and final are required before archiving';
 END IF;
END$$
DELIMITER ;
