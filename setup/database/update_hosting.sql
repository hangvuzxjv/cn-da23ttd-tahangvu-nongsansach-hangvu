-- Additive update for the existing hosting database.
-- Run this file before seed_products_2.sql. It never drops tables or updates
-- existing rows; unique keys and foreign keys are skipped with a warning if
-- existing data conflicts with them.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Product season and automatic voucher fields.
SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'products'
          AND COLUMN_NAME = 'season_months'
    ),
    'SELECT 1',
    'ALTER TABLE products ADD COLUMN season_months VARCHAR(35) DEFAULT NULL'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'vouchers'
          AND COLUMN_NAME = 'is_auto_generated'
    ),
    'SELECT 1',
    'ALTER TABLE vouchers ADD COLUMN is_auto_generated TINYINT(1) NOT NULL DEFAULT 0'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- Add the shipping discount type without changing existing voucher values.
SET @voucher_discount_type = (
    SELECT LOWER(COLUMN_TYPE)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'vouchers'
      AND COLUMN_NAME = 'discount_type'
    LIMIT 1
);
SET @update_sql = IF(
    @voucher_discount_type LIKE '%shipping%',
    'SELECT 1',
    IF(
        @voucher_discount_type = 'enum(''fixed'',''percent'')'
        AND EXISTS (
            SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'vouchers'
              AND COLUMN_NAME = 'discount_type'
              AND IS_NULLABLE = 'NO'
              AND COLUMN_DEFAULT IS NULL
        ),
        'ALTER TABLE vouchers MODIFY COLUMN discount_type ENUM(''fixed'',''percent'',''shipping'') NOT NULL',
        'SELECT ''WARNING: vouchers.discount_type was not changed; inspect its current type before adding shipping.'' AS update_warning'
    )
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- Payment proof metadata used by the existing checkout implementation.
SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND COLUMN_NAME = 'proof_path'
    ),
    'SELECT 1',
    'ALTER TABLE payments ADD COLUMN proof_path VARCHAR(255) DEFAULT NULL'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND COLUMN_NAME = 'created_at'
    ),
    'SELECT 1',
    'ALTER TABLE payments ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- Complete the existing mail queue table if it was created from an older DDL.
CREATE TABLE IF NOT EXISTS mail_outbox (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient VARCHAR(190) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    text_body MEDIUMTEXT NOT NULL,
    html_body MEDIUMTEXT NOT NULL,
    driver VARCHAR(32) NOT NULL,
    status ENUM('pending','sent') NOT NULL DEFAULT 'pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    last_error VARCHAR(255) DEFAULT NULL,
    metadata JSON DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_attempted_at DATETIME DEFAULT NULL,
    sent_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_mail_outbox_status_date (status, created_at),
    KEY idx_mail_outbox_recipient_date (recipient, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mail_outbox'
          AND COLUMN_NAME = 'created_at'
    ),
    'SELECT 1',
    'ALTER TABLE mail_outbox ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mail_outbox'
          AND COLUMN_NAME = 'last_attempted_at'
    ),
    'SELECT 1',
    'ALTER TABLE mail_outbox ADD COLUMN last_attempted_at DATETIME DEFAULT NULL'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mail_outbox'
          AND COLUMN_NAME = 'sent_at'
    ),
    'SELECT 1',
    'ALTER TABLE mail_outbox ADD COLUMN sent_at DATETIME DEFAULT NULL'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- The source DDL uses id as the primary key. Do not discard rows if the
-- current table contains duplicate identifiers.
SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mail_outbox'
          AND INDEX_NAME = 'PRIMARY'
    ),
    'SELECT 1',
    IF(
        NOT EXISTS (
            SELECT id FROM mail_outbox
            GROUP BY id
            HAVING COUNT(*) > 1
        ),
        'ALTER TABLE mail_outbox ADD PRIMARY KEY (id)',
        'SELECT ''WARNING: mail_outbox primary key skipped because duplicate ids exist.'' AS update_warning'
    )
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mail_outbox'
          AND INDEX_NAME = 'idx_mail_outbox_status_date'
    ),
    'SELECT 1',
    'ALTER TABLE mail_outbox ADD KEY idx_mail_outbox_status_date (status, created_at)'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mail_outbox'
          AND INDEX_NAME = 'idx_mail_outbox_recipient_date'
    ),
    'SELECT 1',
    'ALTER TABLE mail_outbox ADD KEY idx_mail_outbox_recipient_date (recipient, created_at)'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- Payment indexes and relationship missing from the hosting structure.
SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND INDEX_NAME = 'PRIMARY'
    ),
    'SELECT 1',
    IF(
        NOT EXISTS (
            SELECT id FROM payments
            GROUP BY id
            HAVING COUNT(*) > 1
        ),
        'ALTER TABLE payments ADD PRIMARY KEY (id)',
        'SELECT ''WARNING: payments primary key skipped because duplicate ids exist.'' AS update_warning'
    )
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND INDEX_NAME = 'idx_payments_order'
    ),
    'SELECT 1',
    'ALTER TABLE payments ADD KEY idx_payments_order (order_id)'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND INDEX_NAME = 'idx_payments_transaction_ref'
    ),
    'SELECT 1',
    'ALTER TABLE payments ADD KEY idx_payments_transaction_ref (transaction_ref)'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND INDEX_NAME = 'idx_payments_method_status_created'
    ),
    'SELECT 1',
    'ALTER TABLE payments ADD KEY idx_payments_method_status_created (method, status, created_at)'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND CONSTRAINT_NAME = 'fk_payments_order'
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ) OR EXISTS (
        SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'payments'
          AND COLUMN_NAME = 'order_id'
          AND REFERENCED_TABLE_NAME = 'orders'
          AND REFERENCED_COLUMN_NAME = 'id'
    ),
    'SELECT 1',
    IF(
        NOT EXISTS (
            SELECT 1
            FROM payments AS payment
            LEFT JOIN orders AS customer_order ON customer_order.id = payment.order_id
            WHERE customer_order.id IS NULL
        ),
        'ALTER TABLE payments ADD CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE',
        'SELECT ''WARNING: payments foreign key skipped because orphan payment rows exist.'' AS update_warning'
    )
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- Newsletter subscriptions are new; existing emails are not imported.
CREATE TABLE IF NOT EXISTS newsletter_subscriptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    status ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
    subscribed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_newsletter_subscriptions_email (email),
    KEY idx_newsletter_subscriptions_status (status, subscribed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'newsletter_subscriptions'
          AND INDEX_NAME = 'PRIMARY'
    ),
    'SELECT 1',
    IF(
        NOT EXISTS (
            SELECT id FROM newsletter_subscriptions
            GROUP BY id
            HAVING COUNT(*) > 1
        ),
        'ALTER TABLE newsletter_subscriptions ADD PRIMARY KEY (id)',
        'SELECT ''WARNING: newsletter primary key skipped because duplicate ids exist.'' AS update_warning'
    )
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'newsletter_subscriptions'
          AND INDEX_NAME = 'uq_newsletter_subscriptions_email'
    ),
    'SELECT 1',
    IF(
        NOT EXISTS (
            SELECT email FROM newsletter_subscriptions
            GROUP BY email
            HAVING COUNT(*) > 1
        ),
        'ALTER TABLE newsletter_subscriptions ADD UNIQUE KEY uq_newsletter_subscriptions_email (email)',
        'SELECT ''WARNING: newsletter email uniqueness skipped because duplicate addresses exist.'' AS update_warning'
    )
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

SET @update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'newsletter_subscriptions'
          AND INDEX_NAME = 'idx_newsletter_subscriptions_status'
    ),
    'SELECT 1',
    'ALTER TABLE newsletter_subscriptions ADD KEY idx_newsletter_subscriptions_status (status, subscribed_at)'
);
PREPARE update_stmt FROM @update_sql;
EXECUTE update_stmt;
DEALLOCATE PREPARE update_stmt;

-- Insert only missing catalog rows required by seed_products_2.sql.
START TRANSACTION;

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Rau ăn lá', 'rau-an-la', 'Rau lá tươi theo mùa.', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'rau-an-la');

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Rau củ quả', 'rau-cu-qua', 'Rau củ quả tươi theo mùa.', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'rau-cu-qua');

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Củ và thân củ', 'cu-than-cu', 'Các loại củ và thân củ.', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'cu-than-cu');

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Trái cây', 'trai-cay', 'Trái cây theo mùa từ các vùng miền.', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'trai-cay');

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Gạo, ngũ cốc và đậu hạt', 'gao-ngu-coc-va-dau-hat', 'Gạo, ngũ cốc và các loại đậu hạt.', 5, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'gao-ngu-coc-va-dau-hat');

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Nấm và hạt', 'nam-hat-cong-nghiep', 'Nấm tươi, nấm khô và hạt dinh dưỡng.', 6, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'nam-hat-cong-nghiep');

-- Ensure the regional parents and provinces referenced by seed_products_2.sql.
INSERT INTO regions (parent_id, name, `level`, slug, is_active)
SELECT NULL, root_region.name, 1, root_region.slug, 1
FROM (
    SELECT 'Miền Bắc' AS name, 'mien-bac' AS slug
    UNION ALL SELECT 'Miền Trung - Tây Nguyên', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'Miền Nam', 'mien-nam'
) AS root_region
WHERE NOT EXISTS (
    SELECT 1 FROM regions AS existing_region
    WHERE existing_region.slug = root_region.slug
);

INSERT INTO regions (parent_id, name, `level`, slug, is_active)
SELECT parent_region.id, province.name, 2, province.slug, 1
FROM (
    SELECT 'Thành phố Hà Nội' AS name, 'ha-noi' AS slug, 'mien-bac' AS parent_slug
    UNION ALL SELECT 'Lâm Đồng', 'lam-dong', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'Gia Lai', 'gia-lai', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'Vĩnh Long', 'vinh-long', 'mien-nam'
    UNION ALL SELECT 'Đồng Tháp', 'dong-thap', 'mien-nam'
    UNION ALL SELECT 'An Giang', 'an-giang', 'mien-nam'
    UNION ALL SELECT 'Đắk Lắk', 'dak-lak', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'Sơn La', 'son-la', 'mien-bac'
    UNION ALL SELECT 'Tây Ninh', 'tay-ninh', 'mien-nam'
) AS province
JOIN (
    SELECT slug, MIN(id) AS id
    FROM regions
    WHERE `level` = 1
    GROUP BY slug
) AS parent_region ON parent_region.slug = province.parent_slug
WHERE NOT EXISTS (
    SELECT 1 FROM regions AS existing_region
    WHERE existing_region.slug = province.slug
);

-- Defaults are inserted only when absent; hosting overrides are preserved.
INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
    ('store_name', 'Nông Sản Sạch', 'Tên hiển thị cửa hàng'),
    ('store_contact_address', '', 'Địa chỉ hiển thị trên trang liên hệ'),
    ('store_contact_phone', '', 'Số điện thoại hiển thị trên trang liên hệ'),
    ('store_contact_email', '', 'Email hiển thị trên trang liên hệ'),
    ('store_business_hours', '', 'Giờ làm việc hiển thị trên trang liên hệ'),
    ('tawk_property_id', '', 'Property ID của Tawk.to'),
    ('tawk_widget_id', '', 'Widget ID của Tawk.to'),
    ('tawk_enabled', '0', 'Bật/tắt khung chat Tawk.to'),
    ('currency', 'VND', 'Đơn vị tiền tệ'),
    ('expiry_warning_days', '7', 'Số ngày cảnh báo lô sắp hết hạn'),
    ('cart_max_quantity', '20', 'Số lượng tối đa mỗi sản phẩm trong giỏ'),
    ('free_shipping_minimum', '500000', 'Giá trị đơn tối thiểu để miễn phí vận chuyển'),
    ('shipping_default_fee', '35000', 'Phí vận chuyển mặc định khi tỉnh chưa có cấu hình riêng'),
    ('mission.review_reward_vnd', '10000', 'Voucher thưởng cho đánh giá sản phẩm đã được duyệt'),
    ('mission.review_minimum_vnd', '100000', 'Giá trị đơn tối thiểu của voucher thưởng đánh giá'),
    ('mission.monthly_spend_threshold_vnd', '500000', 'Mốc chi tiêu đơn đã giao trong tháng để nhận thưởng'),
    ('mission.monthly_reward_vnd', '20000', 'Voucher thưởng khi đạt mốc chi tiêu trong tháng'),
    ('mission.referral_reward_vnd', '15000', 'Voucher giới thiệu cho mỗi bên'),
    ('mission.referral_order_minimum_vnd', '200000', 'Mức đơn đầu tiên tối thiểu để ghi nhận giới thiệu'),
    ('payment_cod_enabled', '1', 'Bật/tắt thanh toán khi nhận hàng'),
    ('payment_vietqr_enabled', '1', 'Bật/tắt chuyển khoản VietQR'),
    ('payment_vnpay_enabled', '0', 'Bật/tắt VNPay sandbox'),
    ('online_payment_hold_minutes', '30', 'Thời gian giữ tồn cho đơn thanh toán trực tuyến (phút)'),
    ('return_window_hours', '48', 'Thời hạn khách gửi yêu cầu trả hàng kể từ lúc đơn được giao'),
    ('cod_risk_failure_days', '180', 'Số ngày xét lịch sử giao thất bại COD'),
    ('cod_risk_failure_threshold', '2', 'Số lần giao thất bại để chặn COD'),
    ('cod_risk_new_customer_limit', '300000', 'Giới hạn COD cho tài khoản chưa có đơn giao thành công'),
    ('cod_risk_open_orders_limit', '2', 'Số đơn COD đang mở tối đa theo định danh'),
    ('vietqr_bank_bin', '', 'Mã BIN ngân hàng nhận chuyển khoản VietQR'),
    ('vietqr_account_number', '', 'Số tài khoản nhận chuyển khoản VietQR'),
    ('vietqr_account_name', '', 'Tên chủ tài khoản nhận chuyển khoản VietQR');

COMMIT;

-- Voucher templates and welcome vouchers are generated by the application;
-- no static voucher rows or customer/order/account data are seeded here.
