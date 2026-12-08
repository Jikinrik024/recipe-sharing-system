BEGIN;
ALTER TABLE public.recipes
    ALTER COLUMN user_id DROP NOT NULL,
    ADD COLUMN IF NOT EXISTS deleted_owner_id INTEGER;
CREATE INDEX IF NOT EXISTS recipes_deleted_owner_idx ON public.recipes (deleted_owner_id);
COMMIT;
