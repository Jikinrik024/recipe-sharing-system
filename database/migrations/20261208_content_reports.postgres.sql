CREATE TABLE IF NOT EXISTS content_reports (
    id SERIAL PRIMARY KEY,
    recipe_id INT NULL REFERENCES recipes(id) ON DELETE CASCADE,
    reporter_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    target_type VARCHAR(7) NOT NULL CHECK (target_type IN ('recipe', 'comment', 'user', 'concern')),
    target_id INT NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    UNIQUE (reporter_id, target_type, target_id)
);
CREATE INDEX IF NOT EXISTS content_reports_queue_idx ON content_reports (reviewed_at, id);
ALTER TABLE content_reports ENABLE ROW LEVEL SECURITY;
