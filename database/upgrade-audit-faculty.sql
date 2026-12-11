DELIMITER //
CREATE OR REPLACE TRIGGER audit_log_faculty BEFORE INSERT ON audit_log FOR EACH ROW
BEGIN
 DECLARE resolved BIGINT UNSIGNED DEFAULT NULL;
 IF NEW.faculty_id IS NULL THEN
  IF NEW.entity_type='department' THEN SELECT faculty_id INTO resolved FROM departments WHERE id=NEW.entity_id LIMIT 1;
  ELSEIF NEW.entity_type IN ('exam','exam_result','test_analysis','offering','enrollment') THEN
   SELECT MIN(d.faculty_id) INTO resolved FROM departments d JOIN course_departments cd ON cd.department_id=d.id JOIN course_offerings o ON o.course_id=cd.course_id WHERE
   (NEW.entity_type='offering' AND o.id=NEW.entity_id) OR
   (NEW.entity_type='exam' AND o.id=(SELECT offering_id FROM exams WHERE id=NEW.entity_id)) OR
   (NEW.entity_type='exam_result' AND o.id=(SELECT offering_id FROM exam_results WHERE id=NEW.entity_id)) OR
   (NEW.entity_type='test_analysis' AND o.id=(SELECT e.offering_id FROM exams e JOIN test_analyses a ON a.exam_id=e.id WHERE a.id=NEW.entity_id)) OR
   (NEW.entity_type='enrollment' AND o.id=(SELECT offering_id FROM enrollments WHERE id=NEW.entity_id));
  ELSEIF NEW.entity_type IN ('course','courses') THEN SELECT MIN(d.faculty_id) INTO resolved FROM departments d JOIN course_departments cd ON cd.department_id=d.id WHERE cd.course_id=NEW.entity_id;
  ELSEIF NEW.entity_type='bologna_version' THEN SELECT d.faculty_id INTO resolved FROM bologna_versions v JOIN departments d ON d.id=v.department_id WHERE v.id=NEW.entity_id LIMIT 1;
  ELSEIF NEW.entity_type='dean_rule' THEN SELECT faculty_id INTO resolved FROM dean_rules WHERE id=NEW.entity_id LIMIT 1;
  ELSEIF NEW.entity_type='optical_template' THEN SELECT faculty_id INTO resolved FROM optical_template_versions WHERE id=NEW.entity_id LIMIT 1;
  END IF;
  IF resolved IS NULL THEN SELECT IF(COUNT(DISTINCT faculty_id)=1,MIN(faculty_id),NULL) INTO resolved FROM account_faculty_scope WHERE account_id=NEW.actor_id; END IF;
  SET NEW.faculty_id=resolved;
 END IF;
END//
DELIMITER ;
