ALTER TABLE recipe_comments
  ADD COLUMN parent_id INT NULL,
  ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
  ADD FOREIGN KEY (parent_id) REFERENCES recipe_comments(id) ON DELETE SET NULL;
