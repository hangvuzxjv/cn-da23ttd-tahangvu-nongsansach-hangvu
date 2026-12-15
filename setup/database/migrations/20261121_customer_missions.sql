-- Back up the database before applying. This migration is safe to run repeatedly.
ALTER TABLE user_vouchers
    MODIFY COLUMN source ENUM(
        'welcome',
        'first_order',
        'claimed',
        'admin_gift',
        'review_reward',
        'monthly_milestone',
        'referral'
    ) NOT NULL;

CREATE TABLE IF NOT EXISTS customer_referral_codes (
    user_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(16) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_customer_referral_codes_code (code),
    CONSTRAINT fk_customer_referral_codes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_referrals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    referrer_user_id BIGINT UNSIGNED NOT NULL,
    referred_user_id BIGINT UNSIGNED NOT NULL,
    referral_code VARCHAR(16) NOT NULL,
    status ENUM('pending','rewarded') NOT NULL DEFAULT 'pending',
    qualifying_order_id BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    rewarded_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_referrals_referred (referred_user_id),
    UNIQUE KEY uq_customer_referrals_order (qualifying_order_id),
    KEY idx_customer_referrals_referrer_status (referrer_user_id, status, created_at),
    CONSTRAINT fk_customer_referrals_referrer FOREIGN KEY (referrer_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_referrals_referred FOREIGN KEY (referred_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_referrals_order FOREIGN KEY (qualifying_order_id) REFERENCES orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_mission_rewards (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    mission_code ENUM('review','monthly_spend','referral') NOT NULL,
    reference_key VARCHAR(120) NOT NULL,
    voucher_id BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_mission_reward (user_id, mission_code, reference_key),
    UNIQUE KEY uq_customer_mission_reward_voucher (voucher_id),
    KEY idx_customer_mission_rewards_user_mission (user_id, mission_code, created_at),
    CONSTRAINT fk_customer_mission_rewards_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_mission_rewards_voucher FOREIGN KEY (voucher_id) REFERENCES vouchers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
    ('mission.review_reward_vnd', '10000', 'Voucher thưởng cho đánh giá sản phẩm đã được duyệt'),
    ('mission.review_minimum_vnd', '100000', 'Giá trị đơn tối thiểu của voucher thưởng đánh giá'),
    ('mission.monthly_spend_threshold_vnd', '500000', 'Mốc chi tiêu đơn đã giao trong tháng để nhận thưởng'),
    ('mission.monthly_reward_vnd', '20000', 'Voucher thưởng khi đạt mốc chi tiêu trong tháng'),
    ('mission.referral_reward_vnd', '15000', 'Voucher giới thiệu cho mỗi bên'),
    ('mission.referral_order_minimum_vnd', '200000', 'Mức đơn đầu tiên tối thiểu để ghi nhận giới thiệu');
