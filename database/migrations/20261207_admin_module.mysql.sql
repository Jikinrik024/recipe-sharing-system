ALTER TABLE users
  ADD COLUMN suspended_at TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN session_version INT NOT NULL DEFAULT 0;

ALTER TABLE recipes
  MODIFY COLUMN status ENUM('active', 'pending_approval', 'pending_deletion', 'removed', 'hidden', 'rejected')
    NOT NULL DEFAULT 'pending_approval',
  ADD COLUMN revision INT NOT NULL DEFAULT 1,
  ADD COLUMN rejection_reason VARCHAR(500) NULL;

ALTER TABLE deletion_requests
  MODIFY COLUMN owner_response VARCHAR(1000) NULL,
  ADD COLUMN previous_status VARCHAR(20) NOT NULL DEFAULT 'active',
  ADD COLUMN resolution_note VARCHAR(500) NULL;
