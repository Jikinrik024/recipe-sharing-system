BEGIN;

ALTER TABLE users
  ADD COLUMN suspended_at TIMESTAMP NULL,
  ADD COLUMN session_version INTEGER NOT NULL DEFAULT 0;

ALTER TABLE recipes DROP CONSTRAINT IF EXISTS recipes_status_check;
ALTER TABLE recipes
  ADD CONSTRAINT recipes_status_check CHECK (status IN ('active', 'pending_approval', 'pending_deletion', 'removed', 'hidden', 'rejected')),
  ADD COLUMN revision INTEGER NOT NULL DEFAULT 1,
  ADD COLUMN rejection_reason VARCHAR(500);

ALTER TABLE deletion_requests
  ALTER COLUMN owner_response TYPE VARCHAR(1000),
  ADD COLUMN previous_status VARCHAR(20) NOT NULL DEFAULT 'active',
  ADD COLUMN resolution_note VARCHAR(500);

COMMIT;
