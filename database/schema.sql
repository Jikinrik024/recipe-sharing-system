CREATE DATABASE IF NOT EXISTS savore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE savore;

CREATE TABLE IF NOT EXISTS app_sessions (
  id VARCHAR(128) PRIMARY KEY,
  session_data MEDIUMTEXT NOT NULL,
  expires BIGINT NOT NULL,
  KEY app_sessions_expires_idx (expires)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NULL UNIQUE,
  email_verified_at TIMESTAMP NULL DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  suspended_at TIMESTAMP NULL DEFAULT NULL,
  session_version INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS account_email_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  purpose VARCHAR(24) NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at BIGINT NOT NULL,
  created_at BIGINT NOT NULL,
  CONSTRAINT chk_account_email_tokens_purpose CHECK (purpose IN ('verify_email','password_reset')),
  UNIQUE KEY account_email_tokens_user_purpose_idx (user_id, purpose),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cuisines (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recipes (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(150) NOT NULL,
  description TEXT, materials TEXT, category_id INT NULL, cuisine_id INT NULL, prep_time INT NOT NULL DEFAULT 0,
  cook_time INT NOT NULL DEFAULT 0, servings INT NOT NULL DEFAULT 1,
  difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'easy',
  taste VARCHAR(10) NULL CHECK (taste IN ('sweet', 'savory', 'sour', 'spicy')),
  status ENUM('active','pending_approval','pending_deletion','removed','hidden','rejected') NOT NULL DEFAULT 'pending_approval',
  revision INT NOT NULL DEFAULT 1,
  rejection_reason VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (cuisine_id) REFERENCES cuisines(id) ON DELETE SET NULL,
  FULLTEXT KEY ft_search (title, description)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recipe_ingredients (
  id INT AUTO_INCREMENT PRIMARY KEY, recipe_id INT NOT NULL, name VARCHAR(100) NOT NULL,
  quantity VARCHAR(30), unit VARCHAR(30), FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recipe_steps (
  id INT AUTO_INCREMENT PRIMARY KEY, recipe_id INT NOT NULL, step_number INT NOT NULL,
  instruction TEXT NOT NULL, image_path VARCHAR(255) NULL,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recipe_images (
  id INT AUTO_INCREMENT PRIMARY KEY, recipe_id INT NOT NULL, image_path VARCHAR(255) NOT NULL,
  is_cover TINYINT(1) NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS saved_recipes (
  user_id INT NOT NULL, recipe_id INT NOT NULL, saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, recipe_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recipe_ratings (
  recipe_id INT NOT NULL, user_id INT NOT NULL, rating TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (recipe_id, user_id),
  CONSTRAINT chk_recipe_rating CHECK (rating BETWEEN 1 AND 5),
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recipe_comments (
  id INT AUTO_INCREMENT PRIMARY KEY, recipe_id INT NOT NULL, user_id INT NOT NULL,
  parent_id INT NULL, deleted_at TIMESTAMP NULL DEFAULT NULL,
  body VARCHAR(1000) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES recipe_comments(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS deletion_requests (
  id INT AUTO_INCREMENT PRIMARY KEY, recipe_id INT NOT NULL, admin_id INT NOT NULL,
  reason VARCHAR(500) NOT NULL, status ENUM('pending','accepted','appealed','finalized','rejected') NOT NULL DEFAULT 'pending',
  owner_response VARCHAR(1000) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, resolved_at TIMESTAMP NULL,
  previous_status VARCHAR(20) NOT NULL DEFAULT 'active',
  resolution_note VARCHAR(500) NULL,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE, FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT NOT NULL, action VARCHAR(50) NOT NULL,
  target_type VARCHAR(30), target_id INT, reason VARCHAR(500), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB;
INSERT IGNORE INTO users (username, password_hash, role)
VALUES ('admin_jikpogi', '$2y$10$/URwFNlwh576blri1.hgz.GPRc59q6mQDkMtcM9AFUZsYX4rSG27S', 'admin');
INSERT IGNORE INTO users (username, password_hash, role)
VALUES ('admin_savore', '$2y$10$amU1w3A5pV44jp6My6StK.cp4xXm95C9iWEka2tTQl3oHOj6MUrCa', 'admin');
INSERT IGNORE INTO categories (name) VALUES ('Breakfast'),('Lunch'),('Dinner'),('Dessert'),('Snack'),('Appetizer'),('Main Dish'),('Side Dish'), ('Drink');
INSERT IGNORE INTO cuisines (name) VALUES ('Filipino'),('Japanese'),('Italian'),('American'),('Korean');

CREATE TABLE IF NOT EXISTS content_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NULL,
    reporter_id INT NOT NULL,
    target_type VARCHAR(7) NOT NULL CHECK (target_type IN ('recipe', 'comment', 'user', 'concern')),
    target_id INT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    UNIQUE (reporter_id, target_type, target_id),
    INDEX content_reports_queue_idx (reviewed_at, id),
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
