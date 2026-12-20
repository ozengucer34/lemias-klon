ALTER TABLE users ADD COLUMN totp_secret TEXT;
ALTER TABLE users ADD COLUMN totp_last_step INTEGER NOT NULL DEFAULT -1;
ALTER TABLE users ADD COLUMN totp_enroll_hash TEXT;
ALTER TABLE users ADD COLUMN totp_enroll_until INTEGER;

PRAGMA user_version = 2;
