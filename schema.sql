CREATE DATABASE IF NOT EXISTS workplan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE workplan;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    description TEXT NULL,
    plan_date DATE NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    status ENUM('planned', 'in_progress', 'done', 'cancelled') NOT NULL DEFAULT 'planned',
    subject VARCHAR(100) NULL,
    questions_solved INT UNSIGNED NOT NULL DEFAULT 0,
    videos_watched INT UNSIGNED NOT NULL DEFAULT 0,
    resource_links TEXT NULL,
    assignee_id INT UNSIGNED NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_plans_assignee FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_plans_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_plans_date (plan_date),
    INDEX idx_plans_assignee (assignee_id)
) ENGINE=InnoDB;
