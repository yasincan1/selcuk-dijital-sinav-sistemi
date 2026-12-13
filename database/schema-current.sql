-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: universite_sinav
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `academic_terms`
--

DROP TABLE IF EXISTS `academic_terms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_terms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year` varchar(9) NOT NULL,
  `semester` enum('fall','spring','summer') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_year` (`academic_year`,`semester`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `account_course_access`
--

DROP TABLE IF EXISTS `account_course_access`;
/*!50001 DROP VIEW IF EXISTS `account_course_access`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `account_course_access` AS SELECT
 1 AS `account_id`,
  1 AS `offering_id`,
  1 AS `staff_type` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `account_department_scope`
--

DROP TABLE IF EXISTS `account_department_scope`;
/*!50001 DROP VIEW IF EXISTS `account_department_scope`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `account_department_scope` AS SELECT
 1 AS `account_id`,
  1 AS `department_id` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `account_departments`
--

DROP TABLE IF EXISTS `account_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_departments` (
  `account_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`account_id`,`department_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `account_departments_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `account_departments_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `account_faculties`
--

DROP TABLE IF EXISTS `account_faculties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_faculties` (
  `account_id` bigint(20) unsigned NOT NULL,
  `faculty_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`account_id`,`faculty_id`),
  KEY `faculty_id` (`faculty_id`),
  CONSTRAINT `account_faculties_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `account_faculties_ibfk_2` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `account_faculty_scope`
--

DROP TABLE IF EXISTS `account_faculty_scope`;
/*!50001 DROP VIEW IF EXISTS `account_faculty_scope`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `account_faculty_scope` AS SELECT
 1 AS `account_id`,
  1 AS `faculty_id` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `analysis_template_snapshots`
--

DROP TABLE IF EXISTS `analysis_template_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `analysis_template_snapshots` (
  `analysis_id` int(10) unsigned NOT NULL,
  `template_id` int(10) unsigned NOT NULL,
  `config_json` longtext NOT NULL,
  `term_id` bigint(20) unsigned DEFAULT NULL,
  `effective_at` datetime DEFAULT NULL,
  PRIMARY KEY (`analysis_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `application_errors`
--

DROP TABLE IF EXISTS `application_errors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `application_errors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `error_type` varchar(80) NOT NULL,
  `request_path` varchar(255) NOT NULL,
  `message` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `assessment_history_snapshots`
--

DROP TABLE IF EXISTS `assessment_history_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_history_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `analysis_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `payload_json` longtext NOT NULL,
  `sha256` char(64) NOT NULL,
  `captured_by` bigint(20) unsigned NOT NULL,
  `reason` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `exam_id` (`exam_id`,`analysis_id`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=174 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(60) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `before_json` longtext DEFAULT NULL,
  `after_json` longtext DEFAULT NULL,
  `reason` varchar(1000) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `actor_id` (`actor_id`),
  CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2255 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = latin1 */ ;
/*!50003 SET character_set_results = latin1 */ ;
/*!50003 SET collation_connection  = latin1_swedish_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER audit_log_faculty BEFORE INSERT ON audit_log FOR EACH ROW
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
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `bologna_outcome_checks`
--

DROP TABLE IF EXISTS `bologna_outcome_checks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bologna_outcome_checks` (
  `course_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL,
  `outcome_count` int(11) NOT NULL DEFAULT 0,
  `source_url` varchar(700) NOT NULL,
  `source_sha256` char(64) DEFAULT NULL,
  `checked_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bologna_version_staff`
--

DROP TABLE IF EXISTS `bologna_version_staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bologna_version_staff` (
  `version_id` bigint(20) unsigned NOT NULL,
  `names_json` text NOT NULL,
  `fetch_status` enum('found','empty','unavailable') NOT NULL,
  `fetched_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version_id`),
  CONSTRAINT `bologna_version_staff_ibfk_1` FOREIGN KEY (`version_id`) REFERENCES `bologna_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bologna_versions`
--

DROP TABLE IF EXISTS `bologna_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bologna_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(190) NOT NULL,
  `semester` smallint(5) unsigned NOT NULL,
  `ects` decimal(5,2) NOT NULL,
  `source_url` varchar(500) NOT NULL,
  `source_reference` varchar(40) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `credit` decimal(5,2) DEFAULT NULL,
  `theory_hours` decimal(5,2) DEFAULT NULL,
  `practice_hours` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bologna_version_department` (`id`,`department_id`),
  KEY `department_id` (`department_id`),
  KEY `course_id` (`course_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `bologna_versions_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `bologna_versions_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `bologna_versions_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=371 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_credit_details`
--

DROP TABLE IF EXISTS `course_credit_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_credit_details` (
  `course_id` bigint(20) unsigned NOT NULL,
  `credits` decimal(4,1) NOT NULL CHECK (`credits` > 0),
  PRIMARY KEY (`course_id`),
  CONSTRAINT `course_credit_details_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_departments`
--

DROP TABLE IF EXISTS `course_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_departments` (
  `course_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`course_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `course_departments_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `course_departments_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_offerings`
--

DROP TABLE IF EXISTS `course_offerings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_offerings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned NOT NULL,
  `term_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `section` varchar(30) NOT NULL DEFAULT 'A',
  `status` enum('draft','active','archived') NOT NULL DEFAULT 'draft',
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_id` (`course_id`,`term_id`,`section`),
  KEY `term_id` (`term_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `course_offerings_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `course_offerings_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`),
  CONSTRAINT `course_offerings_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=189 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER validate_offering_archive BEFORE UPDATE ON course_offerings FOR EACH ROW
BEGIN
 IF NEW.status='archived' AND (SELECT COUNT(*) FROM exams WHERE offering_id=NEW.id AND exam_type IN ('midterm','final')) < 2 THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Midterm and final are required before archiving';
 END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `course_program_outcome_links`
--

DROP TABLE IF EXISTS `course_program_outcome_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_program_outcome_links` (
  `map_id` bigint(20) unsigned NOT NULL,
  `course_version_id` bigint(20) unsigned NOT NULL,
  `program_version_id` bigint(20) unsigned NOT NULL,
  `course_outcome_id` bigint(20) unsigned NOT NULL,
  `program_outcome_id` bigint(20) unsigned NOT NULL,
  `share_basis` smallint(5) unsigned NOT NULL,
  `relation_type` enum('primary','secondary') NOT NULL,
  PRIMARY KEY (`map_id`,`course_outcome_id`,`program_outcome_id`),
  KEY `fk_program_link_map` (`map_id`,`course_version_id`,`program_version_id`),
  KEY `fk_program_link_course_outcome` (`course_outcome_id`,`course_version_id`),
  KEY `fk_program_link_program_outcome` (`program_outcome_id`,`program_version_id`),
  CONSTRAINT `fk_program_link_course_outcome` FOREIGN KEY (`course_outcome_id`, `course_version_id`) REFERENCES `learning_outcomes` (`id`, `version_id`),
  CONSTRAINT `fk_program_link_map` FOREIGN KEY (`map_id`, `course_version_id`, `program_version_id`) REFERENCES `course_program_outcome_maps` (`id`, `course_version_id`, `program_version_id`),
  CONSTRAINT `fk_program_link_program_outcome` FOREIGN KEY (`program_outcome_id`, `program_version_id`) REFERENCES `program_outcomes` (`id`, `version_id`),
  CONSTRAINT `chk_program_link_share` CHECK (`share_basis` between 1 and 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_program_outcome_maps`
--

DROP TABLE IF EXISTS `course_program_outcome_maps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_program_outcome_maps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `course_version_id` bigint(20) unsigned NOT NULL,
  `program_version_id` bigint(20) unsigned NOT NULL,
  `revision` int(10) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_course_program_map_revision` (`course_version_id`,`program_version_id`,`revision`),
  UNIQUE KEY `uq_course_program_map_versions` (`id`,`course_version_id`,`program_version_id`),
  KEY `fk_map_course_department` (`course_version_id`,`department_id`),
  KEY `fk_map_program_department` (`program_version_id`,`department_id`),
  KEY `fk_map_creator` (`created_by`),
  CONSTRAINT `fk_map_course_department` FOREIGN KEY (`course_version_id`, `department_id`) REFERENCES `bologna_versions` (`id`, `department_id`),
  CONSTRAINT `fk_map_creator` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `fk_map_program_department` FOREIGN KEY (`program_version_id`, `department_id`) REFERENCES `program_outcome_versions` (`id`, `department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `course_staff`
--

DROP TABLE IF EXISTS `course_staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_staff` (
  `offering_id` bigint(20) unsigned NOT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `staff_type` enum('instructor','assistant') NOT NULL,
  `assigned_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`offering_id`,`account_id`),
  KEY `account_id` (`account_id`),
  KEY `assigned_by` (`assigned_by`),
  CONSTRAINT `course_staff_ibfk_1` FOREIGN KEY (`offering_id`) REFERENCES `course_offerings` (`id`),
  CONSTRAINT `course_staff_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `course_staff_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(190) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dean_rules`
--

DROP TABLE IF EXISTS `dean_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dean_rules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `term_id` int(10) unsigned NOT NULL,
  `effective_at` datetime NOT NULL,
  `rules_json` longtext NOT NULL,
  `actor_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `department_chairs`
--

DROP TABLE IF EXISTS `department_chairs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `department_chairs` (
  `account_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`account_id`,`department_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `department_chairs_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `department_chairs_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint(20) unsigned NOT NULL,
  `name` varchar(190) NOT NULL,
  `bologna_url` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `faculty_id` (`faculty_id`,`name`),
  CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `enrollment_grades`
--

DROP TABLE IF EXISTS `enrollment_grades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollment_grades` (
  `enrollment_id` bigint(20) unsigned NOT NULL,
  `letter_grade` varchar(3) NOT NULL,
  `grade_point` decimal(3,2) NOT NULL CHECK (`grade_point` >= 0 and `grade_point` <= 4),
  `exempt` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`enrollment_id`),
  CONSTRAINT `enrollment_grades_ibfk_1` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `enrollments`
--

DROP TABLE IF EXISTS `enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `offering_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offering_id` (`offering_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`offering_id`) REFERENCES `course_offerings` (`id`),
  CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4729 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_entry_workflows`
--

DROP TABLE IF EXISTS `exam_entry_workflows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_entry_workflows` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `stage` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `revision` int(10) unsigned NOT NULL DEFAULT 0,
  `analysis_id` bigint(20) unsigned DEFAULT NULL,
  `files_json` longtext NOT NULL,
  `ai_status` varchar(30) NOT NULL DEFAULT 'not_requested',
  `ai_proposal_json` longtext DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`exam_id`),
  KEY `created_by` (`created_by`),
  KEY `analysis_id` (`analysis_id`),
  CONSTRAINT `exam_entry_workflows_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `exam_entry_workflows_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `exam_entry_workflows_ibfk_3` FOREIGN KEY (`analysis_id`) REFERENCES `test_analyses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_improvement_ai_drafts`
--

DROP TABLE IF EXISTS `exam_improvement_ai_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_improvement_ai_drafts` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `analysis_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `model_name` varchar(120) NOT NULL,
  `evidence_json` longtext NOT NULL,
  `suggestions_json` longtext NOT NULL,
  `generated_by` bigint(20) unsigned NOT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`exam_id`),
  KEY `generated_by` (`generated_by`),
  CONSTRAINT `exam_improvement_ai_drafts_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exam_improvement_ai_drafts_ibfk_2` FOREIGN KEY (`generated_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_improvement_overview_drafts`
--

DROP TABLE IF EXISTS `exam_improvement_overview_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_improvement_overview_drafts` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `analysis_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `model_name` varchar(100) NOT NULL,
  `evidence_json` longtext NOT NULL,
  `draft_text` text NOT NULL,
  `generated_by` bigint(20) unsigned NOT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`exam_id`),
  KEY `generated_by` (`generated_by`),
  CONSTRAINT `exam_improvement_overview_drafts_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `exam_improvement_overview_drafts_ibfk_2` FOREIGN KEY (`generated_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_improvement_reviews`
--

DROP TABLE IF EXISTS `exam_improvement_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_improvement_reviews` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `question_number` int(11) NOT NULL,
  `decision` enum('accepted','edited','custom') NOT NULL,
  `suggestion_json` longtext DEFAULT NULL,
  `teacher_text` text NOT NULL,
  `updated_by` bigint(20) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`exam_id`,`question_number`),
  CONSTRAINT `fk_improvement_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_outcome_thresholds`
--

DROP TABLE IF EXISTS `exam_outcome_thresholds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_outcome_thresholds` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `threshold_basis` smallint(5) unsigned NOT NULL DEFAULT 6000,
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`exam_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `exam_outcome_thresholds_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `exam_outcome_thresholds_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`threshold_basis` <= 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_outcome_versions`
--

DROP TABLE IF EXISTS `exam_outcome_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_outcome_versions` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`exam_id`),
  UNIQUE KEY `uq_exam_course_outcome_version` (`exam_id`,`version_id`),
  KEY `version_id` (`version_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `exam_outcome_versions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `exam_outcome_versions_ibfk_2` FOREIGN KEY (`version_id`) REFERENCES `bologna_versions` (`id`),
  CONSTRAINT `exam_outcome_versions_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_program_outcome_bindings`
--

DROP TABLE IF EXISTS `exam_program_outcome_bindings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_program_outcome_bindings` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `map_id` bigint(20) unsigned NOT NULL,
  `course_version_id` bigint(20) unsigned NOT NULL,
  `program_version_id` bigint(20) unsigned NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`exam_id`),
  KEY `fk_exam_program_course_version` (`exam_id`,`course_version_id`),
  KEY `fk_exam_program_map` (`map_id`,`course_version_id`,`program_version_id`),
  KEY `fk_exam_program_creator` (`created_by`),
  CONSTRAINT `fk_exam_program_course_version` FOREIGN KEY (`exam_id`, `course_version_id`) REFERENCES `exam_outcome_versions` (`exam_id`, `version_id`),
  CONSTRAINT `fk_exam_program_creator` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `fk_exam_program_map` FOREIGN KEY (`map_id`, `course_version_id`, `program_version_id`) REFERENCES `course_program_outcome_maps` (`id`, `course_version_id`, `program_version_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_questions`
--

DROP TABLE IF EXISTS `exam_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_questions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `question_number` smallint(5) unsigned NOT NULL,
  `max_points` decimal(6,2) NOT NULL CHECK (`max_points` > 0 and `max_points` <= 100),
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_id` (`exam_id`,`question_number`),
  UNIQUE KEY `id` (`id`,`exam_id`),
  CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1171 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_report_submissions`
--

DROP TABLE IF EXISTS `exam_report_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_report_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL,
  `status` enum('sent','revision_requested') NOT NULL DEFAULT 'sent',
  `snapshot_json` longtext NOT NULL,
  `source_sha256` char(64) NOT NULL,
  `sent_by` bigint(20) unsigned NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_note` varchar(1000) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_exam_report_version` (`exam_id`,`version`),
  KEY `idx_report_status` (`status`,`sent_at`),
  KEY `fk_report_sender` (`sent_by`),
  KEY `fk_report_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_report_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `fk_report_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `fk_report_sender` FOREIGN KEY (`sent_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exam_results`
--

DROP TABLE IF EXISTS `exam_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_results` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `offering_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('draft','approved') NOT NULL DEFAULT 'draft',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `bonus_points` decimal(6,2) NOT NULL DEFAULT 0.00,
  `bonus_reason` varchar(1000) NOT NULL DEFAULT '',
  `total_only_points` decimal(7,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_id` (`exam_id`,`student_id`),
  UNIQUE KEY `id` (`id`,`exam_id`),
  KEY `exam_id_2` (`exam_id`,`offering_id`),
  KEY `offering_id` (`offering_id`,`student_id`),
  KEY `source_row_id` (`source_row_id`),
  CONSTRAINT `exam_results_ibfk_1` FOREIGN KEY (`exam_id`, `offering_id`) REFERENCES `exams` (`id`, `offering_id`),
  CONSTRAINT `exam_results_ibfk_2` FOREIGN KEY (`offering_id`, `student_id`) REFERENCES `enrollments` (`offering_id`, `student_id`),
  CONSTRAINT `exam_results_ibfk_3` FOREIGN KEY (`source_row_id`) REFERENCES `import_rows` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7198 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exams`
--

DROP TABLE IF EXISTS `exams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exams` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `offering_id` bigint(20) unsigned NOT NULL,
  `exam_type` enum('midterm','final','resit','project','homework','practical','quiz') NOT NULL,
  `format` enum('written','test','mixed') NOT NULL,
  `status` enum('saved','published') NOT NULL DEFAULT 'saved',
  `exam_date` datetime DEFAULT NULL,
  `requested_question_count` smallint(5) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offering_id` (`offering_id`,`exam_type`),
  UNIQUE KEY `id` (`id`,`offering_id`),
  CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`offering_id`) REFERENCES `course_offerings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=422 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `faculties`
--

DROP TABLE IF EXISTS `faculties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(190) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `faculty_terms`
--

DROP TABLE IF EXISTS `faculty_terms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculty_terms` (
  `faculty_id` bigint(20) unsigned NOT NULL,
  `term_id` bigint(20) unsigned NOT NULL,
  `status` enum('open','closed','archived') NOT NULL,
  PRIMARY KEY (`faculty_id`,`term_id`),
  KEY `term_id` (`term_id`),
  CONSTRAINT `faculty_terms_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`),
  CONSTRAINT `faculty_terms_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `grading_rule_versions`
--

DROP TABLE IF EXISTS `grading_rule_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grading_rule_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `term_id` bigint(20) unsigned NOT NULL,
  `effective_date` date NOT NULL,
  `midterm_weight` decimal(5,2) NOT NULL,
  `final_weight` decimal(5,2) NOT NULL,
  `pass_threshold` decimal(5,2) NOT NULL,
  `outcome_threshold` decimal(5,2) NOT NULL,
  `letters_json` longtext NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `department_id` (`department_id`),
  KEY `term_id` (`term_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `grading_rule_versions_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `grading_rule_versions_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`),
  CONSTRAINT `grading_rule_versions_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`midterm_weight` >= 0 and `final_weight` >= 0 and `midterm_weight` + `final_weight` = 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `import_batches`
--

DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `offering_id` bigint(20) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `file_type` enum('class_list','scores') NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `offering_id` (`offering_id`),
  KEY `exam_id` (`exam_id`,`offering_id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `import_batches_ibfk_1` FOREIGN KEY (`offering_id`) REFERENCES `course_offerings` (`id`),
  CONSTRAINT `import_batches_ibfk_2` FOREIGN KEY (`exam_id`, `offering_id`) REFERENCES `exams` (`id`, `offering_id`),
  CONSTRAINT `import_batches_ibfk_3` FOREIGN KEY (`uploaded_by`) REFERENCES `teachers` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`file_type` = 'class_list' and `exam_id` is null or `file_type` = 'scores' and `exam_id` is not null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `import_row_scores`
--

DROP TABLE IF EXISTS `import_row_scores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `import_row_scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `row_id` bigint(20) unsigned NOT NULL,
  `question_number` smallint(5) unsigned NOT NULL,
  `raw_score` varchar(50) NOT NULL,
  `parsed_score` decimal(6,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `row_id` (`row_id`,`question_number`),
  CONSTRAINT `import_row_scores_ibfk_1` FOREIGN KEY (`row_id`) REFERENCES `import_rows` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `import_rows`
--

DROP TABLE IF EXISTS `import_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `import_rows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` bigint(20) unsigned NOT NULL,
  `line_number` int(10) unsigned NOT NULL,
  `raw_line` text NOT NULL,
  `student_number` varchar(30) DEFAULT NULL,
  `student_name` varchar(150) DEFAULT NULL,
  `match_status` enum('pending','exact','review','unmatched','manual','rejected') NOT NULL DEFAULT 'pending',
  `candidate_student_id` bigint(20) unsigned DEFAULT NULL,
  `matched_student_id` bigint(20) unsigned DEFAULT NULL,
  `match_reason` varchar(255) DEFAULT NULL,
  `resolved_by` bigint(20) unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `batch_id` (`batch_id`,`line_number`),
  KEY `candidate_student_id` (`candidate_student_id`),
  KEY `matched_student_id` (`matched_student_id`),
  KEY `resolved_by` (`resolved_by`),
  CONSTRAINT `import_rows_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `import_batches` (`id`),
  CONSTRAINT `import_rows_ibfk_2` FOREIGN KEY (`candidate_student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `import_rows_ibfk_3` FOREIGN KEY (`matched_student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `import_rows_ibfk_4` FOREIGN KEY (`resolved_by`) REFERENCES `teachers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `improvement_actions`
--

DROP TABLE IF EXISTS `improvement_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `improvement_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_exam_id` bigint(20) unsigned NOT NULL,
  `source_question_number` int(11) NOT NULL,
  `source_offering_id` bigint(20) unsigned NOT NULL,
  `action_text` text NOT NULL,
  `baseline_rate` decimal(5,2) DEFAULT NULL,
  `outcome_codes_json` text NOT NULL,
  `source_review_json` longtext NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_improvement_source` (`source_exam_id`,`source_question_number`),
  KEY `idx_improvement_offering` (`source_offering_id`),
  KEY `fk_improvement_action_creator` (`created_by`),
  CONSTRAINT `fk_improvement_action_creator` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `fk_improvement_action_exam` FOREIGN KEY (`source_exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_improvement_action_offering` FOREIGN KEY (`source_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `improvement_effects`
--

DROP TABLE IF EXISTS `improvement_effects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `improvement_effects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `action_id` bigint(20) unsigned NOT NULL,
  `followup_offering_id` bigint(20) unsigned NOT NULL,
  `observed_rate` decimal(5,2) DEFAULT NULL,
  `assessment` enum('improved','unchanged','declined','inconclusive') NOT NULL,
  `evidence` text NOT NULL,
  `updated_by` bigint(20) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_improvement_followup` (`action_id`,`followup_offering_id`),
  KEY `idx_improvement_effect_offering` (`followup_offering_id`),
  KEY `fk_improvement_effect_editor` (`updated_by`),
  CONSTRAINT `fk_improvement_effect_action` FOREIGN KEY (`action_id`) REFERENCES `improvement_actions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_improvement_effect_editor` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `fk_improvement_effect_offering` FOREIGN KEY (`followup_offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `learning_outcomes`
--

DROP TABLE IF EXISTS `learning_outcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `learning_outcomes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version_id` bigint(20) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `version_id` (`version_id`,`code`),
  UNIQUE KEY `uq_learning_outcome_version` (`id`,`version_id`),
  CONSTRAINT `learning_outcomes_ibfk_1` FOREIGN KEY (`version_id`) REFERENCES `bologna_versions` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1646 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `offering_assessment_plans`
--

DROP TABLE IF EXISTS `offering_assessment_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `offering_assessment_plans` (
  `offering_id` bigint(20) unsigned NOT NULL,
  `weights_json` longtext NOT NULL,
  `updated_by` bigint(20) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`offering_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `offering_assessment_plans_ibfk_1` FOREIGN KEY (`offering_id`) REFERENCES `course_offerings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offering_assessment_plans_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `offering_exam_requirements`
--

DROP TABLE IF EXISTS `offering_exam_requirements`;
/*!50001 DROP VIEW IF EXISTS `offering_exam_requirements`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `offering_exam_requirements` AS SELECT
 1 AS `offering_id`,
  1 AS `has_midterm`,
  1 AS `has_final`,
  1 AS `requirements_met` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `offering_rule_snapshots`
--

DROP TABLE IF EXISTS `offering_rule_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `offering_rule_snapshots` (
  `offering_id` int(10) unsigned NOT NULL,
  `rules_json` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `rule_version_id` int(10) unsigned DEFAULT NULL,
  `term_id` bigint(20) unsigned DEFAULT NULL,
  `effective_at` datetime DEFAULT NULL,
  PRIMARY KEY (`offering_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `offering_term_status`
--

DROP TABLE IF EXISTS `offering_term_status`;
/*!50001 DROP VIEW IF EXISTS `offering_term_status`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `offering_term_status` AS SELECT
 1 AS `offering_id`,
  1 AS `status` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `optical_template_versions`
--

DROP TABLE IF EXISTS `optical_template_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `optical_template_versions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `config_json` longtext NOT NULL,
  `actor_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `faculty_id` bigint(20) unsigned DEFAULT NULL,
  `term_id` bigint(20) unsigned DEFAULT NULL,
  `effective_at` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `program_outcome_versions`
--

DROP TABLE IF EXISTS `program_outcome_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_outcome_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `revision` int(10) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_program_version_revision` (`department_id`,`revision`),
  UNIQUE KEY `uq_program_version_department` (`id`,`department_id`),
  KEY `fk_program_version_creator` (`created_by`),
  CONSTRAINT `fk_program_version_creator` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `fk_program_version_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `program_outcomes`
--

DROP TABLE IF EXISTS `program_outcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_outcomes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version_id` bigint(20) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_program_outcome_code` (`version_id`,`code`),
  UNIQUE KEY `uq_program_outcome_version` (`id`,`version_id`),
  CONSTRAINT `fk_program_outcome_version` FOREIGN KEY (`version_id`) REFERENCES `program_outcome_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `published_result_totals`
--

DROP TABLE IF EXISTS `published_result_totals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `published_result_totals` (
  `result_id` bigint(20) unsigned NOT NULL,
  `total_points` decimal(6,2) NOT NULL CHECK (`total_points` between 0 and 100),
  `published_by` bigint(20) unsigned NOT NULL,
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `source_analysis_id` bigint(20) unsigned DEFAULT NULL,
  `source_row_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`result_id`),
  KEY `published_by` (`published_by`),
  KEY `source_analysis_id` (`source_analysis_id`),
  KEY `source_row_id` (`source_row_id`),
  CONSTRAINT `published_result_totals_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `exam_results` (`id`),
  CONSTRAINT `published_result_totals_ibfk_2` FOREIGN KEY (`published_by`) REFERENCES `user_accounts` (`id`),
  CONSTRAINT `published_result_totals_ibfk_3` FOREIGN KEY (`source_analysis_id`) REFERENCES `test_analyses` (`id`),
  CONSTRAINT `published_result_totals_ibfk_4` FOREIGN KEY (`source_row_id`) REFERENCES `test_analysis_rows` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `question_bank_items`
--

DROP TABLE IF EXISTS `question_bank_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_bank_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `body` text NOT NULL,
  `question_type` enum('test','written') NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`,`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `question_bank_items_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `question_bank_items_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `question_bank_uses`
--

DROP TABLE IF EXISTS `question_bank_uses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_bank_uses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint(20) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned NOT NULL,
  `question_number` smallint(5) unsigned NOT NULL,
  `linked_by` bigint(20) unsigned NOT NULL,
  `linked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_id` (`exam_id`,`question_number`),
  KEY `item_id` (`item_id`,`exam_id`),
  KEY `linked_by` (`linked_by`),
  CONSTRAINT `question_bank_uses_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `question_bank_items` (`id`),
  CONSTRAINT `question_bank_uses_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `question_bank_uses_ibfk_3` FOREIGN KEY (`linked_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `question_details`
--

DROP TABLE IF EXISTS `question_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_details` (
  `question_id` bigint(20) unsigned NOT NULL,
  `question_type` enum('written','test') NOT NULL,
  `prompt` text NOT NULL,
  `correct_answer` varchar(9) DEFAULT NULL,
  PRIMARY KEY (`question_id`),
  CONSTRAINT `question_details_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`),
  CONSTRAINT `question_key_valid` CHECK (`question_type` = 'written' and `correct_answer` is null or `question_type` = 'test' and `correct_answer` is not null and `correct_answer` regexp '^[A-E]([|][A-E]){0,4}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `question_documents`
--

DROP TABLE IF EXISTS `question_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` char(64) NOT NULL,
  `extension` varchar(5) NOT NULL,
  `size_bytes` int(10) unsigned NOT NULL,
  `sha256` char(64) NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `extraction_json` longtext DEFAULT NULL,
  `extraction_model` varchar(128) DEFAULT NULL,
  `extraction_approved_by` bigint(20) unsigned DEFAULT NULL,
  `extraction_approved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stored_name` (`stored_name`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `exam_id` (`exam_id`,`id`),
  CONSTRAINT `question_documents_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `question_documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `question_outcome_links`
--

DROP TABLE IF EXISTS `question_outcome_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_outcome_links` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `question_number` smallint(5) unsigned NOT NULL,
  `outcome_id` bigint(20) unsigned NOT NULL,
  `share_basis` smallint(5) unsigned NOT NULL,
  `relation_type` enum('primary','secondary') NOT NULL,
  PRIMARY KEY (`exam_id`,`question_number`,`outcome_id`),
  KEY `outcome_id` (`outcome_id`),
  CONSTRAINT `question_outcome_links_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exam_outcome_versions` (`exam_id`),
  CONSTRAINT `question_outcome_links_ibfk_2` FOREIGN KEY (`outcome_id`) REFERENCES `learning_outcomes` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`share_basis` > 0 and `share_basis` <= 10000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `question_scores`
--

DROP TABLE IF EXISTS `question_scores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_scores` (
  `result_id` bigint(20) unsigned NOT NULL,
  `question_id` bigint(20) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned NOT NULL,
  `points` decimal(6,2) NOT NULL CHECK (`points` >= 0 and `points` <= 100),
  PRIMARY KEY (`result_id`,`question_id`),
  KEY `result_id` (`result_id`,`exam_id`),
  KEY `question_id` (`question_id`,`exam_id`),
  CONSTRAINT `question_scores_ibfk_1` FOREIGN KEY (`result_id`, `exam_id`) REFERENCES `exam_results` (`id`, `exam_id`),
  CONSTRAINT `question_scores_ibfk_2` FOREIGN KEY (`question_id`, `exam_id`) REFERENCES `exam_questions` (`id`, `exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER validate_score_insert BEFORE INSERT ON question_scores FOR EACH ROW
BEGIN
 IF NEW.points > (SELECT max_points FROM exam_questions WHERE id=NEW.question_id) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Question score exceeds maximum points';
 END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER validate_score_update BEFORE UPDATE ON question_scores FOR EACH ROW
BEGIN
 IF NEW.points > (SELECT max_points FROM exam_questions WHERE id=NEW.question_id) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Question score exceeds maximum points';
 END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `result_revisions`
--

DROP TABLE IF EXISTS `result_revisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `result_revisions` (
  `result_id` bigint(20) unsigned NOT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`result_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `result_revisions_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `exam_results` (`id`),
  CONSTRAINT `result_revisions_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `result_totals`
--

DROP TABLE IF EXISTS `result_totals`;
/*!50001 DROP VIEW IF EXISTS `result_totals`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `result_totals` AS SELECT
 1 AS `id`,
  1 AS `exam_id`,
  1 AS `student_id`,
  1 AS `status`,
  1 AS `total_points` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `structured_answers`
--

DROP TABLE IF EXISTS `structured_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `structured_answers` (
  `result_id` bigint(20) unsigned NOT NULL,
  `question_id` bigint(20) unsigned NOT NULL,
  `answer` char(1) DEFAULT NULL,
  PRIMARY KEY (`result_id`,`question_id`),
  KEY `question_id` (`question_id`),
  CONSTRAINT `structured_answers_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `exam_results` (`id`),
  CONSTRAINT `structured_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `exam_questions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `student_profiles`
--

DROP TABLE IF EXISTS `student_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_profiles` (
  `student_id` bigint(20) unsigned NOT NULL,
  `faculty` varchar(190) NOT NULL,
  `department` varchar(190) NOT NULL,
  `advisor_id` bigint(20) unsigned NOT NULL,
  `class_year` tinyint(3) unsigned NOT NULL,
  `email` varchar(190) NOT NULL,
  PRIMARY KEY (`student_id`),
  KEY `advisor_id` (`advisor_id`),
  CONSTRAINT `student_profiles_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `student_profiles_ibfk_2` FOREIGN KEY (`advisor_id`) REFERENCES `teachers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_number` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_number` (`student_number`)
) ENGINE=InnoDB AUTO_INCREMENT=222 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `teachers`
--

DROP TABLE IF EXISTS `teachers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teachers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `directory_status` enum('active','legacy') NOT NULL DEFAULT 'active',
  `source_url` varchar(500) DEFAULT NULL,
  `source_checked_at` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=84 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `term_management`
--

DROP TABLE IF EXISTS `term_management`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `term_management` (
  `term_id` bigint(20) unsigned NOT NULL,
  `status` enum('open','closed','archived') NOT NULL DEFAULT 'open',
  PRIMARY KEY (`term_id`),
  CONSTRAINT `term_management_ibfk_1` FOREIGN KEY (`term_id`) REFERENCES `academic_terms` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `test_analyses`
--

DROP TABLE IF EXISTS `test_analyses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `test_analyses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `answer_filename` varchar(255) NOT NULL,
  `roster_filename` varchar(255) NOT NULL,
  `roster_json` longtext NOT NULL,
  `key_json` longtext NOT NULL,
  `question_count` smallint(5) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cancelled_json` text NOT NULL DEFAULT '[]',
  `cancellation_policy` enum('full','rescale') NOT NULL DEFAULT 'full',
  `booklets_json` longtext NOT NULL DEFAULT '{}',
  `double_policy` enum('zero','review') NOT NULL DEFAULT 'zero',
  PRIMARY KEY (`id`),
  KEY `exam_id` (`exam_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `test_analyses_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`),
  CONSTRAINT `test_analyses_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `test_analysis_rows`
--

DROP TABLE IF EXISTS `test_analysis_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `test_analysis_rows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `analysis_id` bigint(20) unsigned NOT NULL,
  `line_number` int(10) unsigned NOT NULL,
  `student_number` varchar(30) NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `answers_json` longtext NOT NULL,
  `correct_count` smallint(5) unsigned NOT NULL,
  `wrong_count` smallint(5) unsigned NOT NULL,
  `blank_count` smallint(5) unsigned NOT NULL,
  `score` decimal(6,2) NOT NULL,
  `match_status` enum('exact','review','unmatched','manual') NOT NULL,
  `candidate_student_id` bigint(20) unsigned DEFAULT NULL,
  `matched_student_id` bigint(20) unsigned DEFAULT NULL,
  `match_reason` varchar(255) NOT NULL,
  `cancelled_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `booklet` varchar(10) DEFAULT NULL,
  `booklet_status` enum('valid','missing','unknown') NOT NULL DEFAULT 'valid',
  `raw_answers_json` longtext DEFAULT NULL,
  `double_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `scan_answers_json` longtext DEFAULT NULL,
  `bonus_points` decimal(6,2) NOT NULL DEFAULT 0.00,
  `bonus_reason` varchar(1000) NOT NULL DEFAULT '',
  `bonus_revision` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `analysis_id` (`analysis_id`,`line_number`),
  KEY `candidate_student_id` (`candidate_student_id`),
  KEY `matched_student_id` (`matched_student_id`),
  CONSTRAINT `test_analysis_rows_ibfk_1` FOREIGN KEY (`analysis_id`) REFERENCES `test_analyses` (`id`),
  CONSTRAINT `test_analysis_rows_ibfk_2` FOREIGN KEY (`candidate_student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `test_analysis_rows_ibfk_3` FOREIGN KEY (`matched_student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1019 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `test_answer_keys`
--

DROP TABLE IF EXISTS `test_answer_keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `test_answer_keys` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `answers_json` longtext NOT NULL,
  PRIMARY KEY (`exam_id`),
  CONSTRAINT `test_answer_keys_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `test_booklet_settings`
--

DROP TABLE IF EXISTS `test_booklet_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `test_booklet_settings` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `books_json` longtext NOT NULL,
  PRIMARY KEY (`exam_id`),
  CONSTRAINT `test_booklet_settings_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `test_cancellation_settings`
--

DROP TABLE IF EXISTS `test_cancellation_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `test_cancellation_settings` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `cancelled_json` text NOT NULL,
  `policy` enum('full','rescale') NOT NULL,
  PRIMARY KEY (`exam_id`),
  CONSTRAINT `test_cancellation_settings_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `test_exam_settings`
--

DROP TABLE IF EXISTS `test_exam_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `test_exam_settings` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `question_count` smallint(5) unsigned NOT NULL CHECK (`question_count` between 1 and 200),
  `total_points` smallint(5) unsigned NOT NULL DEFAULT 100 CHECK (`total_points` = 100),
  `double_policy` enum('zero','review') NOT NULL DEFAULT 'zero',
  PRIMARY KEY (`exam_id`),
  CONSTRAINT `test_exam_settings_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `user_accounts`
--

DROP TABLE IF EXISTS `user_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `role` enum('student','teacher','dean') NOT NULL,
  `student_id` bigint(20) unsigned DEFAULT NULL,
  `teacher_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `student_id` (`student_id`),
  UNIQUE KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `user_accounts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `user_accounts_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`role` = 'student' and `student_id` is not null and `teacher_id` is null or `role` = 'teacher' and `teacher_id` is not null and `student_id` is null or `role` = 'dean' and `student_id` is null and `teacher_id` is null)
) ENGINE=InnoDB AUTO_INCREMENT=145 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `written_entry_workflows`
--

DROP TABLE IF EXISTS `written_entry_workflows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `written_entry_workflows` (
  `exam_id` bigint(20) unsigned NOT NULL,
  `roster_json` longtext NOT NULL,
  `proposal_json` longtext DEFAULT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`exam_id`),
  CONSTRAINT `fk_written_entry_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping events for database 'universite_sinav'
--

--
-- Dumping routines for database 'universite_sinav'
--

--
-- Final view structure for view `account_course_access`
--

/*!50001 DROP VIEW IF EXISTS `account_course_access`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `account_course_access` AS select `a`.`id` AS `account_id`,`o`.`id` AS `offering_id`,'instructor' AS `staff_type` from (`user_accounts` `a` join `course_offerings` `o` on(`o`.`teacher_id` = `a`.`teacher_id`)) where `a`.`role` = 'teacher' union select `s`.`account_id` AS `account_id`,`s`.`offering_id` AS `offering_id`,`s`.`staff_type` AS `staff_type` from `course_staff` `s` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `account_department_scope`
--

/*!50001 DROP VIEW IF EXISTS `account_department_scope`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = latin1 */;
/*!50001 SET character_set_results     = latin1 */;
/*!50001 SET collation_connection      = latin1_swedish_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `account_department_scope` AS select `account_departments`.`account_id` AS `account_id`,`account_departments`.`department_id` AS `department_id` from `account_departments` union select `ac`.`account_id` AS `account_id`,`cd`.`department_id` AS `department_id` from ((`account_course_access` `ac` join `course_offerings` `o` on(`o`.`id` = `ac`.`offering_id`)) join `course_departments` `cd` on(`cd`.`course_id` = `o`.`course_id`)) union select `department_chairs`.`account_id` AS `account_id`,`department_chairs`.`department_id` AS `department_id` from `department_chairs` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `account_faculty_scope`
--

/*!50001 DROP VIEW IF EXISTS `account_faculty_scope`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = latin1 */;
/*!50001 SET character_set_results     = latin1 */;
/*!50001 SET collation_connection      = latin1_swedish_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `account_faculty_scope` AS select `account_faculties`.`account_id` AS `account_id`,`account_faculties`.`faculty_id` AS `faculty_id` from `account_faculties` union select `ds`.`account_id` AS `account_id`,`d`.`faculty_id` AS `faculty_id` from (`account_department_scope` `ds` join `departments` `d` on(`d`.`id` = `ds`.`department_id`)) union select `a`.`id` AS `id`,`d`.`faculty_id` AS `faculty_id` from ((((`user_accounts` `a` join `enrollments` `en` on(`en`.`student_id` = `a`.`student_id`)) join `course_offerings` `o` on(`o`.`id` = `en`.`offering_id`)) join `course_departments` `cd` on(`cd`.`course_id` = `o`.`course_id`)) join `departments` `d` on(`d`.`id` = `cd`.`department_id`)) where `a`.`role` = 'student' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `offering_exam_requirements`
--

/*!50001 DROP VIEW IF EXISTS `offering_exam_requirements`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `offering_exam_requirements` AS select `o`.`id` AS `offering_id`,max(case when `e`.`exam_type` = 'midterm' then 1 else 0 end) AS `has_midterm`,max(case when `e`.`exam_type` = 'final' then 1 else 0 end) AS `has_final`,case when count(distinct case when `e`.`exam_type` in ('midterm','final') then `e`.`exam_type` end) = 2 then 1 else 0 end AS `requirements_met` from (`course_offerings` `o` left join `exams` `e` on(`e`.`offering_id` = `o`.`id`)) group by `o`.`id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `offering_term_status`
--

/*!50001 DROP VIEW IF EXISTS `offering_term_status`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = latin1 */;
/*!50001 SET character_set_results     = latin1 */;
/*!50001 SET collation_connection      = latin1_swedish_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `offering_term_status` AS select `o`.`id` AS `offering_id`,coalesce(`ft`.`status`,`tm`.`status`) AS `status` from ((((`course_offerings` `o` join `course_departments` `cd` on(`cd`.`course_id` = `o`.`course_id`)) join `departments` `d` on(`d`.`id` = `cd`.`department_id`)) join `term_management` `tm` on(`tm`.`term_id` = `o`.`term_id`)) left join `faculty_terms` `ft` on(`ft`.`term_id` = `o`.`term_id` and `ft`.`faculty_id` = `d`.`faculty_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `result_totals`
--

/*!50001 DROP VIEW IF EXISTS `result_totals`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = latin1 */;
/*!50001 SET character_set_results     = latin1 */;
/*!50001 SET collation_connection      = latin1_swedish_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `result_totals` AS select `r`.`id` AS `id`,`r`.`exam_id` AS `exam_id`,`r`.`student_id` AS `student_id`,`r`.`status` AS `status`,coalesce(`p`.`total_points`,least(100,coalesce(`r`.`total_only_points`,sum(`s`.`points`),0) + `r`.`bonus_points`)) AS `total_points` from ((`exam_results` `r` left join `question_scores` `s` on(`s`.`result_id` = `r`.`id`)) left join `published_result_totals` `p` on(`p`.`result_id` = `r`.`id`)) group by `r`.`id`,`r`.`exam_id`,`r`.`student_id`,`r`.`status`,`p`.`total_points`,`r`.`bonus_points`,`r`.`total_only_points` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-13 13:19:48
