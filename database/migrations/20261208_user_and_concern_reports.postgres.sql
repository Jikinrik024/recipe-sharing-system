-- Run after the content reports migration. Also upgrades its earlier version.
BEGIN;
ALTER TABLE public.content_reports
    ALTER COLUMN recipe_id DROP NOT NULL,
    ALTER COLUMN target_id DROP NOT NULL,
    DROP CONSTRAINT IF EXISTS content_reports_target_type_check;
ALTER TABLE public.content_reports
    ADD CONSTRAINT content_reports_target_type_check
    CHECK (target_type IN ('recipe', 'comment', 'user', 'concern'));
COMMIT;
