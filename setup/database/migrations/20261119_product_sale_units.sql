SET @sale_unit_sql = IF(
    NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'sale_unit'
    ),
    'ALTER TABLE products ADD COLUMN sale_unit VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER unit',
    'SET @sale_unit_noop = 1'
);
PREPARE sale_unit_stmt FROM @sale_unit_sql;
EXECUTE sale_unit_stmt;
DEALLOCATE PREPARE sale_unit_stmt;

SET @pack_size_sql = IF(
    NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'pack_size'
    ),
    'ALTER TABLE products ADD COLUMN pack_size DECIMAL(10,2) DEFAULT NULL AFTER sale_unit',
    'SET @pack_size_noop = 1'
);
PREPARE pack_size_stmt FROM @pack_size_sql;
EXECUTE pack_size_stmt;
DEALLOCATE PREPARE pack_size_stmt;

SET @pack_size_unit_sql = IF(
    NOT EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'pack_size_unit'
    ),
    'ALTER TABLE products ADD COLUMN pack_size_unit VARCHAR(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER pack_size',
    'SET @pack_size_unit_noop = 1'
);
PREPARE pack_size_unit_stmt FROM @pack_size_unit_sql;
EXECUTE pack_size_unit_stmt;
DEALLOCATE PREPARE pack_size_unit_stmt;

UPDATE products
SET sale_unit = CASE LOWER(TRIM(unit))
        WHEN 'kg' THEN 'Kg'
        WHEN 'bó' THEN 'Bó'
        WHEN 'túi 500g' THEN 'Túi'
        WHEN 'gói 500g' THEN 'Gói'
        WHEN 'gói 200g' THEN 'Gói'
        WHEN 'gói 250g' THEN 'Gói'
        WHEN 'túi 1kg' THEN 'Túi'
        WHEN 'túi 5kg' THEN 'Túi'
        WHEN 'hộp 20 túi' THEN 'Hộp'
        WHEN 'trái' THEN 'Trái'
        WHEN 'khay' THEN 'Khay'
        ELSE CONCAT(UPPER(LEFT(TRIM(unit), 1)), SUBSTRING(TRIM(unit), 2))
    END,
    pack_size = CASE LOWER(TRIM(unit))
        WHEN 'kg' THEN 1
        WHEN 'bó' THEN 300
        WHEN 'túi 500g' THEN 500
        WHEN 'gói 500g' THEN 500
        WHEN 'gói 200g' THEN 200
        WHEN 'gói 250g' THEN 250
        WHEN 'túi 1kg' THEN 1
        WHEN 'túi 5kg' THEN 5
        ELSE NULL
    END,
    pack_size_unit = CASE LOWER(TRIM(unit))
        WHEN 'kg' THEN 'kg'
        WHEN 'bó' THEN 'g'
        WHEN 'túi 500g' THEN 'g'
        WHEN 'gói 500g' THEN 'g'
        WHEN 'gói 200g' THEN 'g'
        WHEN 'gói 250g' THEN 'g'
        WHEN 'túi 1kg' THEN 'kg'
        WHEN 'túi 5kg' THEN 'kg'
        ELSE NULL
    END
WHERE sale_unit IS NULL;
