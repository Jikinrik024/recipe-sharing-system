-- Keep existing account email values, but allow username-based registrations without an email.
ALTER TABLE users
  MODIFY COLUMN email VARCHAR(100) NULL;
