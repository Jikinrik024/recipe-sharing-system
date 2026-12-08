BEGIN;
ALTER TABLE account_email_tokens ADD COLUMN IF NOT EXISTS target_email VARCHAR(100) NULL;
CREATE TABLE IF NOT EXISTS login_attempt_windows (
    bucket CHAR(64) PRIMARY KEY,
    window_id BIGINT NOT NULL,
    attempts INTEGER NOT NULL
);
ALTER TABLE login_attempt_windows ENABLE ROW LEVEL SECURITY;
COMMIT;
