-- Back up the database before applying. This migration is safe to run repeatedly.
-- Do not run schema.sql or seed.sql against a database containing existing data.

SET @delivery_failure_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'orders'
          AND column_name = 'status' AND column_type LIKE '%delivery_failed%'
    ),
    'SET @delivery_failure_noop = 1',
    'ALTER TABLE orders MODIFY COLUMN status
     ENUM(''pending'',''confirmed'',''processing'',''shipping'',''completed'',''cancelled'',''refunded'',''delivery_failed'')
     NOT NULL DEFAULT ''pending'''
);
PREPARE delivery_failure_stmt FROM @delivery_failure_sql;
EXECUTE delivery_failure_stmt;
DEALLOCATE PREPARE delivery_failure_stmt;

SET @delivery_failure_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'order_status_history'
          AND column_name = 'status' AND column_type LIKE '%delivery_failed%'
    ),
    'SET @delivery_failure_noop = 1',
    'ALTER TABLE order_status_history MODIFY COLUMN status
     ENUM(''pending'',''confirmed'',''processing'',''shipping'',''completed'',''cancelled'',''refunded'',''delivery_failed'')
     NOT NULL'
);
PREPARE delivery_failure_stmt FROM @delivery_failure_sql;
EXECUTE delivery_failure_stmt;
DEALLOCATE PREPARE delivery_failure_stmt;

SET @delivery_failure_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'payments'
          AND column_name = 'refund_required'
    ),
    'SET @delivery_failure_noop = 1',
    'ALTER TABLE payments ADD COLUMN refund_required TINYINT(1) NOT NULL DEFAULT 0 AFTER status'
);
PREPARE delivery_failure_stmt FROM @delivery_failure_sql;
EXECUTE delivery_failure_stmt;
DEALLOCATE PREPARE delivery_failure_stmt;

SET @delivery_failure_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'payments'
          AND column_name = 'refund_reference'
    ),
    'SET @delivery_failure_noop = 1',
    'ALTER TABLE payments ADD COLUMN refund_reference VARCHAR(150) DEFAULT NULL AFTER refund_required'
);
PREPARE delivery_failure_stmt FROM @delivery_failure_sql;
EXECUTE delivery_failure_stmt;
DEALLOCATE PREPARE delivery_failure_stmt;

SET @delivery_failure_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'payments'
          AND column_name = 'refunded_at'
    ),
    'SET @delivery_failure_noop = 1',
    'ALTER TABLE payments ADD COLUMN refunded_at DATETIME DEFAULT NULL AFTER refund_reference'
);
PREPARE delivery_failure_stmt FROM @delivery_failure_sql;
EXECUTE delivery_failure_stmt;
DEALLOCATE PREPARE delivery_failure_stmt;

CREATE TABLE IF NOT EXISTS delivery_failures (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    phone_norm VARCHAR(30) NOT NULL,
    address_key CHAR(64) NOT NULL,
    reason ENUM('customer_refused','unreachable','wrong_address','other') NOT NULL,
    note VARCHAR(500) DEFAULT NULL,
    counts_against_customer TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_delivery_failures_order (order_id),
    KEY idx_delivery_failures_user_counts_created (user_id, counts_against_customer, created_at),
    KEY idx_delivery_failures_reason_created (reason, created_at),
    CONSTRAINT fk_delivery_failures_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_delivery_failures_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
