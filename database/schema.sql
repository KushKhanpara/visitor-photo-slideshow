-- Visitor Photo Slideshow System — MySQL 5.7+/8.x and MariaDB 10.4+ (XAMPP)
-- Import with phpMyAdmin (Import tab) or:  mysql -u root -p < database/schema.sql
CREATE DATABASE IF NOT EXISTS visitor_slideshow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE visitor_slideshow;

CREATE TABLE IF NOT EXISTS visitors (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(60)  NOT NULL,
  code_hash     CHAR(64)     NOT NULL COMMENT 'HMAC-SHA256 of the visitor code; the code itself is never stored',
  code_hint     CHAR(4)      NOT NULL COMMENT 'last 4 chars of code, helps admins support visitors',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login_at DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_visitors_code_hash (code_hash),
  KEY idx_visitors_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photos (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  visitor_id      INT UNSIGNED NOT NULL,
  token           CHAR(32)     NOT NULL COMMENT 'unpredictable public id used in image URLs',
  stored_name     VARCHAR(64)  NOT NULL,
  thumb_name      VARCHAR(64)  NOT NULL,
  mime            VARCHAR(30)  NOT NULL,
  width           SMALLINT UNSIGNED NOT NULL,
  height          SMALLINT UNSIGNED NOT NULL,
  size_bytes      INT UNSIGNED NOT NULL,
  content_hash    CHAR(64)     NOT NULL COMMENT 'SHA-256 of the uploaded file, used for duplicate prevention',
  consent_status  ENUM('granted','withdrawn') NOT NULL,
  consent_at      DATETIME     NULL,
  consent_version VARCHAR(10)  NOT NULL,
  status          ENUM('active','removal_requested') NOT NULL DEFAULT 'active',
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_photos_token (token),
  UNIQUE KEY uq_photos_visitor_hash (visitor_id, content_hash),
  KEY idx_photos_public (consent_status, status, created_at, id),
  KEY idx_photos_visitor (visitor_id, created_at),
  CONSTRAINT fk_photos_visitor FOREIGN KEY (visitor_id) REFERENCES visitors (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS removal_requests (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  photo_id    INT UNSIGNED NULL,
  photo_token CHAR(32)     NOT NULL,
  visitor_id  INT UNSIGNED NOT NULL,
  reason      VARCHAR(255) NULL,
  status      ENUM('pending','completed') NOT NULL DEFAULT 'pending',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_removal_status (status, created_at),
  CONSTRAINT fk_removal_photo   FOREIGN KEY (photo_id)   REFERENCES photos (id)   ON DELETE SET NULL,
  CONSTRAINT fk_removal_visitor FOREIGN KEY (visitor_id) REFERENCES visitors (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(50)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rate_limits (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bucket     VARCHAR(40) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  created_at DATETIME    NOT NULL,
  PRIMARY KEY (id),
  KEY idx_rate (bucket, ip, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version    VARCHAR(100) NOT NULL,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (version)
) ENGINE=InnoDB;

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('slideshow_duration', '8'),
  ('show_caption', '0'),
  ('event_title', 'Visitor Photo Slideshow');
INSERT IGNORE INTO schema_migrations (version) VALUES ('000_initial_schema');
