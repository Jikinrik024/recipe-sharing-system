BEGIN;

ALTER TABLE public.recipe_comments
  ADD COLUMN IF NOT EXISTS parent_id INTEGER REFERENCES public.recipe_comments(id) ON DELETE SET NULL,
  ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL;

CREATE INDEX IF NOT EXISTS recipe_comments_parent_idx ON public.recipe_comments (parent_id);

COMMIT;
