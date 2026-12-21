CREATE DATABASE IF NOT EXISTS phishdefense CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE phishdefense;

CREATE TABLE IF NOT EXISTS organizations (code VARCHAR(16) PRIMARY KEY, full_name VARCHAR(180) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO organizations (code,full_name) VALUES ('IbITS','Institute of Bachelors in Information Technology Studies'),('Microsoft','PUP Microsoft Student Community'),('AWS','Amazon Web Services Cloud Club – PUP'),('GDG','Google Developer Groups on Campus – PUP'),('CISCO','Cisco NetConnect PUP – Manila'),('AsCII','Association of Students for Computer Intelligence Integration'),('ARK','AcademiTech Research and Knowledge');

CREATE TABLE IF NOT EXISTS `user` (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 full_name VARCHAR(150) NOT NULL,
 role ENUM('admin','tester') NOT NULL DEFAULT 'tester',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `user`
 ADD COLUMN IF NOT EXISTS full_name VARCHAR(150) NOT NULL DEFAULT '',
 ADD COLUMN IF NOT EXISTS role ENUM('admin','tester') NOT NULL DEFAULT 'tester',
 ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS templates (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 organization VARCHAR(180) NOT NULL,
 subject VARCHAR(255) NOT NULL,
 body_preview TEXT NOT NULL,
 red_flags_json JSON NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS campaigns (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(150) NOT NULL,
 organization VARCHAR(180) NOT NULL,
 scenario_type VARCHAR(100) NOT NULL,
 template_id INT UNSIGNED NULL,
 status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
 created_by INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (template_id) REFERENCES templates(id) ON DELETE SET NULL,
 FOREIGN KEY (created_by) REFERENCES `user`(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS members (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 organization VARCHAR(180) NOT NULL,
 department VARCHAR(150) NOT NULL DEFAULT '',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS respondent (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 organization VARCHAR(180) NOT NULL,
 agreement_accepted TINYINT(1) NOT NULL DEFAULT 1,
 submitted_date DATE NOT NULL DEFAULT CURDATE(),
 submitted_time TIME NOT NULL DEFAULT CURTIME(),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE respondent
 ADD COLUMN IF NOT EXISTS campaign_id INT UNSIGNED NULL,
 ADD INDEX IF NOT EXISTS idx_campaign (campaign_id);

SET @add_fk = IF(EXISTS(
 SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='respondent'
 AND COLUMN_NAME='campaign_id' AND REFERENCED_TABLE_NAME='campaigns'
), 'SELECT 1', 'ALTER TABLE respondent ADD CONSTRAINT fk_submission_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL');
PREPARE add_fk FROM @add_fk;
EXECUTE add_fk;
DEALLOCATE PREPARE add_fk;

CREATE TABLE IF NOT EXISTS activity_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 campaign_id INT UNSIGNED NOT NULL,
 participant_key CHAR(64) NOT NULL,
 event_type ENUM('sent','opened_estimated','clicked','submitted','reported','lesson_completed') NOT NULL,
 occurred_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_activity_once (campaign_id,participant_key,event_type),
 KEY idx_activity_campaign_type_time (campaign_id,event_type,occurred_at),
 CONSTRAINT fk_activity_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;




