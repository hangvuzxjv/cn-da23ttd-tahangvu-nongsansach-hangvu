-- Back up the database before applying. This migration is safe to run repeatedly.
-- Run after the 20261116-20261117 migrations that create these tables.

SET @collation_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables t
        WHERE t.table_schema = DATABASE()
          AND t.table_name = 'faq_items'
          AND (
              COALESCE(t.table_collation, '') <> 'utf8mb4_unicode_ci'
              OR EXISTS (
                  SELECT 1 FROM information_schema.columns c
                  WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                    AND c.character_set_name IS NOT NULL
                    AND (c.character_set_name <> 'utf8mb4' OR c.collation_name <> 'utf8mb4_unicode_ci')
              )
          )
    ),
    'ALTER TABLE faq_items CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE collation_stmt FROM @collation_sql;
EXECUTE collation_stmt;
DEALLOCATE PREPARE collation_stmt;

SET @collation_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables t
        WHERE t.table_schema = DATABASE()
          AND t.table_name = 'support_tickets'
          AND (
              COALESCE(t.table_collation, '') <> 'utf8mb4_unicode_ci'
              OR EXISTS (
                  SELECT 1 FROM information_schema.columns c
                  WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                    AND c.character_set_name IS NOT NULL
                    AND (c.character_set_name <> 'utf8mb4' OR c.collation_name <> 'utf8mb4_unicode_ci')
              )
          )
    ),
    'ALTER TABLE support_tickets CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE collation_stmt FROM @collation_sql;
EXECUTE collation_stmt;
DEALLOCATE PREPARE collation_stmt;

SET @collation_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables t
        WHERE t.table_schema = DATABASE()
          AND t.table_name = 'support_messages'
          AND (
              COALESCE(t.table_collation, '') <> 'utf8mb4_unicode_ci'
              OR EXISTS (
                  SELECT 1 FROM information_schema.columns c
                  WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                    AND c.character_set_name IS NOT NULL
                    AND (c.character_set_name <> 'utf8mb4' OR c.collation_name <> 'utf8mb4_unicode_ci')
              )
          )
    ),
    'ALTER TABLE support_messages CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE collation_stmt FROM @collation_sql;
EXECUTE collation_stmt;
DEALLOCATE PREPARE collation_stmt;

SET @collation_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables t
        WHERE t.table_schema = DATABASE()
          AND t.table_name = 'delivery_failures'
          AND (
              COALESCE(t.table_collation, '') <> 'utf8mb4_unicode_ci'
              OR EXISTS (
                  SELECT 1 FROM information_schema.columns c
                  WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                    AND c.character_set_name IS NOT NULL
                    AND (c.character_set_name <> 'utf8mb4' OR c.collation_name <> 'utf8mb4_unicode_ci')
              )
          )
    ),
    'ALTER TABLE delivery_failures CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE collation_stmt FROM @collation_sql;
EXECUTE collation_stmt;
DEALLOCATE PREPARE collation_stmt;

SET @collation_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables t
        WHERE t.table_schema = DATABASE()
          AND t.table_name = 'user_vouchers'
          AND (
              COALESCE(t.table_collation, '') <> 'utf8mb4_unicode_ci'
              OR EXISTS (
                  SELECT 1 FROM information_schema.columns c
                  WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                    AND c.character_set_name IS NOT NULL
                    AND (c.character_set_name <> 'utf8mb4' OR c.collation_name <> 'utf8mb4_unicode_ci')
              )
          )
    ),
    'ALTER TABLE user_vouchers CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE collation_stmt FROM @collation_sql;
EXECUTE collation_stmt;
DEALLOCATE PREPARE collation_stmt;

SET @collation_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables t
        WHERE t.table_schema = DATABASE()
          AND t.table_name = 'cod_waivers'
          AND (
              COALESCE(t.table_collation, '') <> 'utf8mb4_unicode_ci'
              OR EXISTS (
                  SELECT 1 FROM information_schema.columns c
                  WHERE c.table_schema = t.table_schema AND c.table_name = t.table_name
                    AND c.character_set_name IS NOT NULL
                    AND (c.character_set_name <> 'utf8mb4' OR c.collation_name <> 'utf8mb4_unicode_ci')
              )
          )
    ),
    'ALTER TABLE cod_waivers CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    'SELECT 1'
);
PREPARE collation_stmt FROM @collation_sql;
EXECUTE collation_stmt;
DEALLOCATE PREPARE collation_stmt;
