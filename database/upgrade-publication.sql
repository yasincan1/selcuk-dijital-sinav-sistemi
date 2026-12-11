USE universite_sinav;
CREATE TABLE IF NOT EXISTS published_result_totals (
 result_id BIGINT UNSIGNED PRIMARY KEY,
 total_points DECIMAL(6,2) NOT NULL CHECK(total_points BETWEEN 0 AND 100),
 published_by BIGINT UNSIGNED NOT NULL,
 published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 source_analysis_id BIGINT UNSIGNED NULL,
 source_row_id BIGINT UNSIGNED NULL,
 FOREIGN KEY(result_id) REFERENCES exam_results(id),
 FOREIGN KEY(published_by) REFERENCES user_accounts(id),
 FOREIGN KEY(source_analysis_id) REFERENCES test_analyses(id),
 FOREIGN KEY(source_row_id) REFERENCES test_analysis_rows(id)
);
CREATE OR REPLACE VIEW result_totals AS
 SELECT r.id,r.exam_id,r.student_id,r.status,COALESCE(p.total_points,SUM(s.points),0) total_points
 FROM exam_results r LEFT JOIN question_scores s ON s.result_id=r.id
 LEFT JOIN published_result_totals p ON p.result_id=r.id
 GROUP BY r.id,r.exam_id,r.student_id,r.status,p.total_points;