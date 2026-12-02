CREATE TABLE IF NOT EXISTS app_sessions (
  id VARCHAR(128) PRIMARY KEY,
  session_data MEDIUMTEXT NOT NULL,
  expires BIGINT NOT NULL,
  KEY app_sessions_expires_idx (expires)
) ENGINE=InnoDB;
