ALTER TABLE recipes
  MODIFY COLUMN status ENUM('active', 'pending_approval', 'pending_deletion', 'removed')
  NOT NULL DEFAULT 'pending_approval';
