-- Back up the database before applying. This migration is safe to run repeatedly.
-- Do not run schema.sql or seed.sql against a database containing existing data.

CREATE TABLE IF NOT EXISTS order_returns (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    reason_code ENUM('damaged','wrong_product','missing_items','quality','other') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('pending','approved','rejected','refunded','cancelled') NOT NULL DEFAULT 'pending',
    resolution ENUM('refund','replace','none') DEFAULT NULL,
    refund_amount DECIMAL(12,2) DEFAULT NULL,
    restock TINYINT(1) NOT NULL DEFAULT 0,
    admin_note TEXT DEFAULT NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME DEFAULT NULL,
    decided_by BIGINT UNSIGNED DEFAULT NULL,
    refunded_at DATETIME DEFAULT NULL,
    refund_reference VARCHAR(150) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_order_returns_order_status (order_id, status),
    KEY idx_order_returns_user_status_requested (user_id, status, requested_at),
    KEY idx_order_returns_status_requested (status, requested_at),
    KEY idx_order_returns_refunded_at (refunded_at),
    CONSTRAINT fk_order_returns_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT,
    CONSTRAINT fk_order_returns_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_order_returns_decided_by FOREIGN KEY (decided_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_return_items (
    return_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (return_id, order_item_id),
    KEY idx_order_return_items_order_item (order_item_id),
    CONSTRAINT fk_order_return_items_return FOREIGN KEY (return_id) REFERENCES order_returns (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_return_items_order_item FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_return_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    return_id BIGINT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_return_images_return (return_id, id),
    CONSTRAINT fk_order_return_images_return FOREIGN KEY (return_id) REFERENCES order_returns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_return_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    return_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','approved','rejected','refunded','cancelled') NOT NULL,
    note VARCHAR(1000) DEFAULT NULL,
    changed_by BIGINT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_return_history_return_created (return_id, created_at, id),
    CONSTRAINT fk_order_return_history_return FOREIGN KEY (return_id) REFERENCES order_returns (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_return_history_user FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value, description)
VALUES ('return_window_hours', '48', 'Thời hạn khách gửi yêu cầu trả hàng kể từ lúc đơn được giao');
