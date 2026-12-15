-- Back up the database before applying. This migration is safe to run repeatedly.

SET @migration_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'vouchers'
          AND column_name = 'is_auto_generated'
    ),
    'SET @migration_noop = 1',
    'ALTER TABLE vouchers ADD COLUMN is_auto_generated TINYINT(1) NOT NULL DEFAULT 0 AFTER auto_rule'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'products'
          AND column_name = 'season_months'
    ),
    'SET @migration_noop = 1',
    'ALTER TABLE products ADD COLUMN season_months VARCHAR(35) DEFAULT NULL AFTER season'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'vouchers'
          AND column_name = 'discount_type'
          AND column_type LIKE '%shipping%'
    ),
    'SET @migration_noop = 1',
    'ALTER TABLE vouchers MODIFY discount_type ENUM(''fixed'',''percent'',''shipping'') NOT NULL'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

UPDATE vouchers
SET is_auto_generated = 1, valid_days_after_grant = 7
WHERE code = 'CHAOMUNG' AND audience = 'targeted' AND auto_rule = 'welcome';

UPDATE products AS p
SET p.season_months = CASE
    WHEN p.slug LIKE '%cam%' OR p.slug LIKE '%quyt%' THEN '11,12,1,2'
    WHEN p.slug LIKE '%man%' OR p.slug LIKE '%vai%' OR p.slug LIKE '%chom-chom%' THEN '5,6,7'
    WHEN p.slug LIKE '%le-%' OR p.slug LIKE '%nhan%' THEN '7,8,9'
    WHEN p.slug LIKE '%xoai%' OR p.slug LIKE '%thanh-long%' THEN '3,4,5,6'
    WHEN p.slug LIKE '%sau-rieng%' THEN '4,5,6,7,8'
    WHEN p.slug LIKE '%khoai-tay%' OR p.slug LIKE '%ca-rot%' THEN '10,11,12,1,2,3'
    WHEN p.slug LIKE '%buoi%' OR p.slug LIKE '%dua%' THEN '8,9,10,11,12'
    WHEN p.slug LIKE '%dau%' THEN '11,12,1,2,3'
    WHEN p.slug LIKE '%hat-sen%' THEN '6,7,8'
    WHEN p.slug LIKE '%ca-phe%' THEN '11,12,1,2'
    WHEN p.slug LIKE '%mit%' THEN '6,7,8,9'
    WHEN p.slug LIKE '%rau%' OR p.slug LIKE '%cai%' OR p.slug LIKE '%bi%' THEN '10,11,12,1,2,3'
    WHEN p.slug LIKE '%che%' OR p.slug LIKE '%tra%' THEN '3,4,5,9,10,11'
    WHEN p.slug LIKE '%nam%' THEN '6,7,8,9,10,11'
    ELSE NULL
END
WHERE p.season_months IS NULL OR p.season_months = '';

CREATE TABLE IF NOT EXISTS newsletter_subscriptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    status ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
    subscribed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_newsletter_subscriptions_email (email),
    KEY idx_newsletter_subscriptions_status (status, subscribed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
