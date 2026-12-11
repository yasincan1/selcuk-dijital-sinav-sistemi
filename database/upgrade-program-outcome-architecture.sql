USE universite_sinav;

ALTER TABLE bologna_versions ADD UNIQUE KEY IF NOT EXISTS uq_bologna_version_department (id,department_id);
ALTER TABLE learning_outcomes ADD UNIQUE KEY IF NOT EXISTS uq_learning_outcome_version (id,version_id);
ALTER TABLE exam_outcome_versions ADD UNIQUE KEY IF NOT EXISTS uq_exam_course_outcome_version (exam_id,version_id);

CREATE TABLE IF NOT EXISTS program_outcome_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id BIGINT UNSIGNED NOT NULL,
  revision INT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_program_version_revision (department_id,revision),
  UNIQUE KEY uq_program_version_department (id,department_id),
  CONSTRAINT fk_program_version_department FOREIGN KEY (department_id) REFERENCES departments(id),
  CONSTRAINT fk_program_version_creator FOREIGN KEY (created_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS program_outcomes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  description TEXT NOT NULL,
  UNIQUE KEY uq_program_outcome_code (version_id,code),
  UNIQUE KEY uq_program_outcome_version (id,version_id),
  CONSTRAINT fk_program_outcome_version FOREIGN KEY (version_id) REFERENCES program_outcome_versions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS course_program_outcome_maps (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id BIGINT UNSIGNED NOT NULL,
  course_version_id BIGINT UNSIGNED NOT NULL,
  program_version_id BIGINT UNSIGNED NOT NULL,
  revision INT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_program_map_revision (course_version_id,program_version_id,revision),
  UNIQUE KEY uq_course_program_map_versions (id,course_version_id,program_version_id),
  CONSTRAINT fk_map_course_department FOREIGN KEY (course_version_id,department_id) REFERENCES bologna_versions(id,department_id),
  CONSTRAINT fk_map_program_department FOREIGN KEY (program_version_id,department_id) REFERENCES program_outcome_versions(id,department_id),
  CONSTRAINT fk_map_creator FOREIGN KEY (created_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS course_program_outcome_links (
  map_id BIGINT UNSIGNED NOT NULL,
  course_version_id BIGINT UNSIGNED NOT NULL,
  program_version_id BIGINT UNSIGNED NOT NULL,
  course_outcome_id BIGINT UNSIGNED NOT NULL,
  program_outcome_id BIGINT UNSIGNED NOT NULL,
  share_basis SMALLINT UNSIGNED NOT NULL,
  relation_type ENUM('primary','secondary') NOT NULL,
  PRIMARY KEY (map_id,course_outcome_id,program_outcome_id),
  CONSTRAINT fk_program_link_map FOREIGN KEY (map_id,course_version_id,program_version_id) REFERENCES course_program_outcome_maps(id,course_version_id,program_version_id),
  CONSTRAINT fk_program_link_course_outcome FOREIGN KEY (course_outcome_id,course_version_id) REFERENCES learning_outcomes(id,version_id),
  CONSTRAINT fk_program_link_program_outcome FOREIGN KEY (program_outcome_id,program_version_id) REFERENCES program_outcomes(id,version_id),
  CONSTRAINT chk_program_link_share CHECK (share_basis BETWEEN 1 AND 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exam_program_outcome_bindings (
  exam_id BIGINT UNSIGNED PRIMARY KEY,
  map_id BIGINT UNSIGNED NOT NULL,
  course_version_id BIGINT UNSIGNED NOT NULL,
  program_version_id BIGINT UNSIGNED NOT NULL,
  snapshot_json LONGTEXT NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_exam_program_course_version FOREIGN KEY (exam_id,course_version_id) REFERENCES exam_outcome_versions(exam_id,version_id),
  CONSTRAINT fk_exam_program_map FOREIGN KEY (map_id,course_version_id,program_version_id) REFERENCES course_program_outcome_maps(id,course_version_id,program_version_id),
  CONSTRAINT fk_exam_program_creator FOREIGN KEY (created_by) REFERENCES user_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
