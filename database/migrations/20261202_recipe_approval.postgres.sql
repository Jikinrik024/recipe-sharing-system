ALTER TABLE recipes
  ALTER COLUMN status SET DEFAULT 'pending_approval';

ALTER TABLE recipes
  DROP CONSTRAINT IF EXISTS recipes_status_check;

ALTER TABLE recipes
  ADD CONSTRAINT recipes_status_check
  CHECK (status IN ('active', 'pending_approval', 'pending_deletion', 'removed'));
