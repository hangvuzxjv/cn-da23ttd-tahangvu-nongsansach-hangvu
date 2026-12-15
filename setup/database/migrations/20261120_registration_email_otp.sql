CREATE TABLE IF NOT EXISTS registration_email_otps (
    user_id BIGINT UNSIGNED NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_sent_at DATETIME NOT NULL,
    PRIMARY KEY (user_id),
    KEY idx_registration_email_otps_expiry (expires_at),
    CONSTRAINT fk_registration_email_otps_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registration_otp_migration_state (
    migration_key VARCHAR(80) NOT NULL,
    existing_user_max_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (migration_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO registration_otp_migration_state (migration_key, existing_user_max_id)
SELECT 'existing-users-verified-v1', COALESCE(MAX(id), 0) FROM users;

UPDATE users AS u
JOIN registration_otp_migration_state AS s
  ON s.migration_key = 'existing-users-verified-v1'
SET u.email_verified_at = COALESCE(u.email_verified_at, CURRENT_TIMESTAMP)
WHERE u.id <= s.existing_user_max_id
  AND u.email_verified_at IS NULL;
