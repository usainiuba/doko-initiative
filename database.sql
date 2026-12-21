-- =====================================================
-- DOKO INA MAFITA — Database Schema
-- Import this in phpMyAdmin (or `mysql -u root doko_initiative < database.sql`)
-- before running the app. Matches includes/db.php ($dbname = "doko_initiative").
-- =====================================================

CREATE DATABASE IF NOT EXISTS doko_initiative
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE doko_initiative;

-- ---------------------------------------------------
-- Users (members + chairman)
-- ---------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('member','chairman') NOT NULL DEFAULT 'member',
    phone VARCHAR(30) NULL,
    photo VARCHAR(255) NULL,
    language_preference ENUM('en','ha') NOT NULL DEFAULT 'en',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Messages (member suggestions / complaints, and the
-- chairman's reply to each one)
-- ---------------------------------------------------
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('suggestion','complaint') NOT NULL,
    message TEXT NOT NULL,
    reply TEXT NULL,
    replied_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (replied_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Notifications
-- A row is created for the chairman(s) whenever a member
-- sends a message, and for a member whenever the chairman
-- replies to their message.
-- ---------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message_id INT NULL,
    text VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Email delivery log — never stores SMTP credentials, only
-- records what was sent, to whom, and whether it succeeded.
-- ---------------------------------------------------
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_email VARCHAR(150) NOT NULL,
    recipient_name VARCHAR(150) NULL,
    email_type VARCHAR(50) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    status ENUM('sent','failed') NOT NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- FAQ management (bilingual, admin-editable from the
-- Chairman dashboard)
-- ---------------------------------------------------
CREATE TABLE faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_en VARCHAR(500) NOT NULL,
    answer_en TEXT NOT NULL,
    question_ha VARCHAR(500) NOT NULL,
    answer_ha TEXT NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    sort_order INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- Password reset tokens (for the "Forgot password" flow)
-- ---------------------------------------------------
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- No default chairman is seeded here on purpose — run
-- setup_chairman.php once after import to create the
-- first Chairman account through a proper password_hash(),
-- then delete setup_chairman.php.
--
-- The 25 FAQ entries are seeded via migration.sql (run that file
-- too, right after this one, on a fresh install as well — it's
-- idempotent and only inserts FAQs if the table is empty).
-- ---------------------------------------------------
