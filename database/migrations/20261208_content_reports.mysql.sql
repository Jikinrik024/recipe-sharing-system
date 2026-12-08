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
