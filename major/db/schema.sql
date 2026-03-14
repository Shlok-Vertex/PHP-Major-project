-- ============================================================
--  schema.sql  —  Startup Pitch Showcase Platform
--  Import once via phpMyAdmin → your database → Import tab
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- ── Database ──────────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `startup_platform`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `startup_platform`;

-- ── users ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(120) NOT NULL,
  `email`         VARCHAR(180) NOT NULL,
  `password`      VARCHAR(255) NOT NULL,
  `profile_image` VARCHAR(300)     NULL DEFAULT NULL,
  `bio`           TEXT             NULL DEFAULT NULL,
  `role`          ENUM('user','admin') NOT NULL DEFAULT 'user',
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── categories ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `categories` (
  `id`         INT         NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(80) NOT NULL,
  `sort_order` TINYINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── startups ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `startups` (
  `id`               INT          NOT NULL AUTO_INCREMENT,
  `user_id`          INT          NOT NULL,
  `startup_name`     VARCHAR(160) NOT NULL,
  `category`         VARCHAR(80)  NOT NULL,
  `problem`          TEXT         NOT NULL,
  `solution`         TEXT         NOT NULL,
  `target_audience`  VARCHAR(255) NOT NULL,
  `funding_required` VARCHAR(100) NOT NULL,
  `founder_name`     VARCHAR(120) NOT NULL,
  `logo`             VARCHAR(300)     NULL DEFAULT NULL,
  `views`            INT          NOT NULL DEFAULT 0,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`   (`user_id`),
  KEY `idx_category`  (`category`),
  KEY `idx_created`   (`created_at`),
  CONSTRAINT `fk_startup_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── startup_screenshots ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `startup_screenshots` (
  `id`         INT          NOT NULL AUTO_INCREMENT,
  `startup_id` INT          NOT NULL,
  `image_path` VARCHAR(300) NOT NULL,
  `sort_order` TINYINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_startup_id` (`startup_id`),
  CONSTRAINT `fk_screenshot_startup` FOREIGN KEY (`startup_id`) REFERENCES `startups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── likes ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `likes` (
  `id`         INT       NOT NULL AUTO_INCREMENT,
  `user_id`    INT       NOT NULL,
  `startup_id` INT       NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_like` (`user_id`,`startup_id`),
  KEY `idx_startup_likes` (`startup_id`),
  CONSTRAINT `fk_like_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_like_startup` FOREIGN KEY (`startup_id`) REFERENCES `startups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── comments ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `comments` (
  `id`         INT       NOT NULL AUTO_INCREMENT,
  `user_id`    INT       NOT NULL,
  `startup_id` INT       NOT NULL,
  `comment`    TEXT      NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_startup_comments` (`startup_id`),
  CONSTRAINT `fk_comment_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comment_startup` FOREIGN KEY (`startup_id`) REFERENCES `startups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── bookmarks (optional, created regardless — feature-flagged) ─
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id`         INT       NOT NULL AUTO_INCREMENT,
  `user_id`    INT       NOT NULL,
  `startup_id` INT       NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bookmark` (`user_id`,`startup_id`),
  CONSTRAINT `fk_bm_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bm_startup` FOREIGN KEY (`startup_id`) REFERENCES `startups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  Seed Data
-- ============================================================

-- Default categories
INSERT IGNORE INTO `categories` (`name`, `sort_order`) VALUES
  ('FinTech',       1),
  ('HealthTech',    2),
  ('EdTech',        3),
  ('E-Commerce',    4),
  ('AgriTech',      5),
  ('CleanTech',     6),
  ('SaaS',          7),
  ('AI/ML',         8),
  ('Logistics',     9),
  ('Social Impact', 10),
  ('Gaming',        11),
  ('Other',         12);

-- Default admin user  (password: password)
-- Hash generated with: password_hash('password', PASSWORD_BCRYPT)
-- After first login, reset via: http://localhost/major/reset_admin.php
INSERT IGNORE INTO `users` (`name`, `email`, `password`, `role`) VALUES
  ('Admin', 'admin@pitchdeck.local',
   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
   'admin');

-- ── user_profiles ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `user_profiles` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `user_id`       INT          NOT NULL,
  `phone`         VARCHAR(20)      NULL DEFAULT NULL,
  `github_url`    VARCHAR(300)     NULL DEFAULT NULL,
  `linkedin_url`  VARCHAR(300)     NULL DEFAULT NULL,
  `portfolio_url` VARCHAR(300)     NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_profile` (`user_id`),
  CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── collaboration_requests ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS `collaboration_requests` (
  `id`         INT       NOT NULL AUTO_INCREMENT,
  `sender_id`  INT       NOT NULL,
  `startup_id` INT       NOT NULL,
  `founder_id` INT       NOT NULL,
  `message`    TEXT          NULL DEFAULT NULL,
  `status`     ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_collab_request` (`sender_id`,`startup_id`),
  KEY `idx_cr_founder`  (`founder_id`),
  KEY `idx_cr_startup`  (`startup_id`),
  CONSTRAINT `fk_cr_sender`  FOREIGN KEY (`sender_id`)  REFERENCES `users`    (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cr_startup` FOREIGN KEY (`startup_id`) REFERENCES `startups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cr_founder` FOREIGN KEY (`founder_id`) REFERENCES `users`    (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── companies ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `companies` (
  `id`               INT          NOT NULL AUTO_INCREMENT,
  `user_id`          INT          NOT NULL,
  `company_name`     VARCHAR(200) NOT NULL,
  `company_type`     ENUM('Private Ltd','LLP','Partnership','Sole Proprietorship','Startup') NOT NULL,
  `industry`         VARCHAR(120)     NULL DEFAULT NULL,
  `description`      TEXT             NULL DEFAULT NULL,
  `established_date` DATE             NULL DEFAULT NULL,
  `owner_name`       VARCHAR(120) NOT NULL,
  `cofounder_name`   VARCHAR(120)     NULL DEFAULT NULL,
  `gender`           ENUM('Male','Female','Other','Prefer not to say') NULL DEFAULT NULL,
  `dob`              DATE             NULL DEFAULT NULL,
  `email`            VARCHAR(180)     NULL DEFAULT NULL,
  `phone`            VARCHAR(20)      NULL DEFAULT NULL,
  `logo`             VARCHAR(300)     NULL DEFAULT NULL,
  `total_employees`  INT          NOT NULL DEFAULT 0,
  `departments`      VARCHAR(500)     NULL DEFAULT NULL,
  `hiring_status`    ENUM('Hiring','Not Hiring') NOT NULL DEFAULT 'Not Hiring',
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_company_user` (`user_id`),
  CONSTRAINT `fk_company_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

