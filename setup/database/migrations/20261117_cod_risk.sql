-- Back up the database before applying. This migration is safe to run repeatedly.
-- Do not run schema.sql or seed.sql against a database containing existing data.

CREATE TABLE IF NOT EXISTS cod_waivers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    type ENUM('user','phone','address') NOT NULL,
    value VARCHAR(190) NOT NULL,
    reason VARCHAR(450) NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cod_waivers_identity_created (type, value, created_at),
    KEY idx_cod_waivers_created (created_at),
    CONSTRAINT fk_cod_waivers_admin FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @cod_risk_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'delivery_failures'
          AND index_name = 'idx_delivery_failures_phone_counts_created'
    ),
    'SELECT 1',
    'ALTER TABLE delivery_failures
     ADD KEY idx_delivery_failures_phone_counts_created (phone_norm, counts_against_customer, created_at)'
);
PREPARE cod_risk_stmt FROM @cod_risk_sql;
EXECUTE cod_risk_stmt;
DEALLOCATE PREPARE cod_risk_stmt;

SET @cod_risk_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'delivery_failures'
          AND index_name = 'idx_delivery_failures_address_counts_created'
    ),
    'SELECT 1',
    'ALTER TABLE delivery_failures
     ADD KEY idx_delivery_failures_address_counts_created (address_key, counts_against_customer, created_at)'
);
PREPARE cod_risk_stmt FROM @cod_risk_sql;
EXECUTE cod_risk_stmt;
DEALLOCATE PREPARE cod_risk_stmt;

INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
('cod_risk_failure_days', '180', 'Số ngày xét lịch sử giao thất bại COD'),
('cod_risk_failure_threshold', '2', 'Số lần giao thất bại để chặn COD'),
('cod_risk_new_customer_limit', '300000', 'Giới hạn COD cho tài khoản chưa có đơn giao thành công'),
('cod_risk_open_orders_limit', '2', 'Số đơn COD đang mở tối đa theo định danh');
