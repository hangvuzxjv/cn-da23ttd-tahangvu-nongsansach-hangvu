-- Back up the database before applying. This migration is safe to run repeatedly.
-- Existing voucher data is preserved; only defaults are added for new columns.

SET @voucher_wallet_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'vouchers'
          AND column_name = 'audience'
    ),
    'SET @voucher_wallet_noop = 1',
    'ALTER TABLE vouchers ADD COLUMN audience
     ENUM(''code'',''public'',''targeted'') NOT NULL DEFAULT ''code'' AFTER status'
);
PREPARE voucher_wallet_stmt FROM @voucher_wallet_sql;
EXECUTE voucher_wallet_stmt;
DEALLOCATE PREPARE voucher_wallet_stmt;

SET @voucher_wallet_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'vouchers'
          AND column_name = 'auto_rule'
    ),
    'SET @voucher_wallet_noop = 1',
    'ALTER TABLE vouchers ADD COLUMN auto_rule
     ENUM(''none'',''welcome'',''first_delivered_order'') NOT NULL DEFAULT ''none'' AFTER audience'
);
PREPARE voucher_wallet_stmt FROM @voucher_wallet_sql;
EXECUTE voucher_wallet_stmt;
DEALLOCATE PREPARE voucher_wallet_stmt;

SET @voucher_wallet_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'vouchers'
          AND column_name = 'valid_days_after_grant'
    ),
    'SET @voucher_wallet_noop = 1',
    'ALTER TABLE vouchers ADD COLUMN valid_days_after_grant INT DEFAULT NULL AFTER auto_rule'
);
PREPARE voucher_wallet_stmt FROM @voucher_wallet_sql;
EXECUTE voucher_wallet_stmt;
DEALLOCATE PREPARE voucher_wallet_stmt;

CREATE TABLE IF NOT EXISTS user_vouchers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    voucher_id BIGINT UNSIGNED NOT NULL,
    source ENUM('welcome','first_order','claimed','admin_gift') NOT NULL,
    granted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME DEFAULT NULL,
    used_order_id BIGINT UNSIGNED DEFAULT NULL,
    used_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_vouchers_user_voucher (user_id, voucher_id),
    KEY idx_user_vouchers_voucher (voucher_id),
    KEY idx_user_vouchers_used_order (used_order_id),
    KEY idx_user_vouchers_user_expiry (user_id, expires_at),
    CONSTRAINT fk_user_vouchers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_vouchers_voucher FOREIGN KEY (voucher_id) REFERENCES vouchers (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_vouchers_used_order FOREIGN KEY (used_order_id) REFERENCES orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
