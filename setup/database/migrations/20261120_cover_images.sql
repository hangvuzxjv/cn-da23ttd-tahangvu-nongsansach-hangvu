SET @regions_image_path_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'regions' AND COLUMN_NAME = 'image_path'
);
SET @regions_image_path_sql = IF(
    @regions_image_path_exists = 0,
    'ALTER TABLE regions ADD COLUMN image_path VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER description',
    'SET @cover_images_noop = 1'
);
PREPARE cover_images_statement FROM @regions_image_path_sql;
EXECUTE cover_images_statement;
DEALLOCATE PREPARE cover_images_statement;

SET @categories_image_path_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'image_path'
);
SET @categories_image_path_sql = IF(
    @categories_image_path_exists = 0,
    'ALTER TABLE categories ADD COLUMN image_path VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER description',
    'SET @cover_images_noop = 1'
);
PREPARE cover_images_statement FROM @categories_image_path_sql;
EXECUTE cover_images_statement;
DEALLOCATE PREPARE cover_images_statement;
