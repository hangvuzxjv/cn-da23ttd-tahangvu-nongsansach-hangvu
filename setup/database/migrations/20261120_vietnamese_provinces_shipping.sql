-- Uses derived tables instead of temporary tables for shared-hosting privileges.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS region_aliases (
    legacy_region_id BIGINT UNSIGNED NOT NULL,
    region_id BIGINT UNSIGNED NOT NULL,
    legacy_name VARCHAR(120) NOT NULL,
    PRIMARY KEY (legacy_region_id),
    KEY idx_region_aliases_region (region_id),
    CONSTRAINT fk_region_aliases_legacy FOREIGN KEY (legacy_region_id) REFERENCES regions (id) ON DELETE CASCADE,
    CONSTRAINT fk_region_aliases_current FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

SET @apply_province_fee_seed = NOT EXISTS (SELECT 1 FROM region_aliases);

INSERT INTO regions (parent_id, name, level, slug, is_active)
SELECT parent.id, target.province_name, 2, target.province_slug, 1
FROM (
    SELECT 'tuyen-quang' AS province_slug, 'Tuyên Quang' AS province_name, 'mien-bac' AS parent_slug
    UNION ALL SELECT 'cao-bang', 'Cao Bằng', 'mien-bac'
    UNION ALL SELECT 'thai-nguyen', 'Thái Nguyên', 'mien-bac'
    UNION ALL SELECT 'lao-cai', 'Lào Cai', 'mien-bac'
    UNION ALL SELECT 'dien-bien', 'Điện Biên', 'mien-bac'
    UNION ALL SELECT 'lang-son', 'Lạng Sơn', 'mien-bac'
    UNION ALL SELECT 'lai-chau', 'Lai Châu', 'mien-bac'
    UNION ALL SELECT 'son-la', 'Sơn La', 'mien-bac'
    UNION ALL SELECT 'phu-tho', 'Phú Thọ', 'mien-bac'
    UNION ALL SELECT 'bac-ninh', 'Bắc Ninh', 'mien-bac'
    UNION ALL SELECT 'quang-ninh', 'Quảng Ninh', 'mien-bac'
    UNION ALL SELECT 'ha-noi', 'Thành phố Hà Nội', 'mien-bac'
    UNION ALL SELECT 'hai-phong', 'Thành phố Hải Phòng', 'mien-bac'
    UNION ALL SELECT 'hung-yen', 'Hưng Yên', 'mien-bac'
    UNION ALL SELECT 'ninh-binh', 'Ninh Bình', 'mien-bac'
    UNION ALL SELECT 'thanh-hoa', 'Thanh Hóa', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'nghe-an', 'Nghệ An', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'ha-tinh', 'Hà Tĩnh', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'quang-tri', 'Quảng Trị', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'hue', 'Thành phố Huế', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'da-nang', 'Thành phố Đà Nẵng', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'quang-ngai', 'Quảng Ngãi', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'gia-lai', 'Gia Lai', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'dak-lak', 'Đắk Lắk', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'khanh-hoa', 'Khánh Hòa', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'lam-dong', 'Lâm Đồng', 'mien-trung-tay-nguyen'
    UNION ALL SELECT 'ho-chi-minh', 'Thành phố Hồ Chí Minh', 'mien-nam'
    UNION ALL SELECT 'dong-nai', 'Đồng Nai', 'mien-nam'
    UNION ALL SELECT 'tay-ninh', 'Tây Ninh', 'mien-nam'
    UNION ALL SELECT 'can-tho', 'Thành phố Cần Thơ', 'mien-nam'
    UNION ALL SELECT 'vinh-long', 'Vĩnh Long', 'mien-nam'
    UNION ALL SELECT 'dong-thap', 'Đồng Tháp', 'mien-nam'
    UNION ALL SELECT 'an-giang', 'An Giang', 'mien-nam'
    UNION ALL SELECT 'ca-mau', 'Cà Mau', 'mien-nam'
) AS target
JOIN regions AS parent ON parent.slug = target.parent_slug AND parent.level = 1
ON DUPLICATE KEY UPDATE
    parent_id = VALUES(parent_id),
    name = VALUES(name),
    level = VALUES(level),
    is_active = 1;

INSERT INTO region_aliases (legacy_region_id, region_id, legacy_name)
SELECT legacy.id, current_region.id, legacy.name
FROM (
    SELECT 'tuyen-quang' AS legacy_slug, 'tuyen-quang' AS province_slug
    UNION ALL SELECT 'ha-giang', 'tuyen-quang'
    UNION ALL SELECT 'cao-bang', 'cao-bang'
    UNION ALL SELECT 'thai-nguyen', 'thai-nguyen'
    UNION ALL SELECT 'bac-kan', 'thai-nguyen'
    UNION ALL SELECT 'lao-cai', 'lao-cai'
    UNION ALL SELECT 'yen-bai', 'lao-cai'
    UNION ALL SELECT 'dien-bien', 'dien-bien'
    UNION ALL SELECT 'lang-son', 'lang-son'
    UNION ALL SELECT 'lai-chau', 'lai-chau'
    UNION ALL SELECT 'son-la', 'son-la'
    UNION ALL SELECT 'phu-tho', 'phu-tho'
    UNION ALL SELECT 'vinh-phuc', 'phu-tho'
    UNION ALL SELECT 'hoa-binh', 'phu-tho'
    UNION ALL SELECT 'bac-ninh', 'bac-ninh'
    UNION ALL SELECT 'bac-giang', 'bac-ninh'
    UNION ALL SELECT 'quang-ninh', 'quang-ninh'
    UNION ALL SELECT 'ha-noi', 'ha-noi'
    UNION ALL SELECT 'hanoi', 'ha-noi'
    UNION ALL SELECT 'thanh-pho-ha-noi', 'ha-noi'
    UNION ALL SELECT 'hai-phong', 'hai-phong'
    UNION ALL SELECT 'hai-duong', 'hai-phong'
    UNION ALL SELECT 'thanh-pho-hai-phong', 'hai-phong'
    UNION ALL SELECT 'hung-yen', 'hung-yen'
    UNION ALL SELECT 'thai-binh', 'hung-yen'
    UNION ALL SELECT 'ninh-binh', 'ninh-binh'
    UNION ALL SELECT 'nam-dinh', 'ninh-binh'
    UNION ALL SELECT 'ha-nam', 'ninh-binh'
    UNION ALL SELECT 'thanh-hoa', 'thanh-hoa'
    UNION ALL SELECT 'nghe-an', 'nghe-an'
    UNION ALL SELECT 'ha-tinh', 'ha-tinh'
    UNION ALL SELECT 'quang-tri', 'quang-tri'
    UNION ALL SELECT 'quang-binh', 'quang-tri'
    UNION ALL SELECT 'hue', 'hue'
    UNION ALL SELECT 'thua-thien-hue', 'hue'
    UNION ALL SELECT 'thanh-pho-hue', 'hue'
    UNION ALL SELECT 'da-nang', 'da-nang'
    UNION ALL SELECT 'quang-nam', 'da-nang'
    UNION ALL SELECT 'thanh-pho-da-nang', 'da-nang'
    UNION ALL SELECT 'quang-ngai', 'quang-ngai'
    UNION ALL SELECT 'kon-tum', 'quang-ngai'
    UNION ALL SELECT 'gia-lai', 'gia-lai'
    UNION ALL SELECT 'binh-dinh', 'gia-lai'
    UNION ALL SELECT 'dak-lak', 'dak-lak'
    UNION ALL SELECT 'phu-yen', 'dak-lak'
    UNION ALL SELECT 'khanh-hoa', 'khanh-hoa'
    UNION ALL SELECT 'ninh-thuan', 'khanh-hoa'
    UNION ALL SELECT 'lam-dong', 'lam-dong'
    UNION ALL SELECT 'binh-thuan', 'lam-dong'
    UNION ALL SELECT 'dak-nong', 'lam-dong'
    UNION ALL SELECT 'ho-chi-minh', 'ho-chi-minh'
    UNION ALL SELECT 'tp-ho-chi-minh', 'ho-chi-minh'
    UNION ALL SELECT 'thanh-pho-ho-chi-minh', 'ho-chi-minh'
    UNION ALL SELECT 'ho-chi-minh-city', 'ho-chi-minh'
    UNION ALL SELECT 'dong-nai', 'dong-nai'
    UNION ALL SELECT 'binh-phuoc', 'dong-nai'
    UNION ALL SELECT 'tay-ninh', 'tay-ninh'
    UNION ALL SELECT 'long-an', 'tay-ninh'
    UNION ALL SELECT 'can-tho', 'can-tho'
    UNION ALL SELECT 'soc-trang', 'can-tho'
    UNION ALL SELECT 'hau-giang', 'can-tho'
    UNION ALL SELECT 'thanh-pho-can-tho', 'can-tho'
    UNION ALL SELECT 'vinh-long', 'vinh-long'
    UNION ALL SELECT 'ben-tre', 'vinh-long'
    UNION ALL SELECT 'tra-vinh', 'vinh-long'
    UNION ALL SELECT 'dong-thap', 'dong-thap'
    UNION ALL SELECT 'tien-giang', 'dong-thap'
    UNION ALL SELECT 'an-giang', 'an-giang'
    UNION ALL SELECT 'kien-giang', 'an-giang'
    UNION ALL SELECT 'ca-mau', 'ca-mau'
    UNION ALL SELECT 'bac-lieu', 'ca-mau'
) AS target
JOIN regions AS legacy ON legacy.slug = target.legacy_slug AND legacy.level = 2
JOIN regions AS current_region ON current_region.slug = target.province_slug AND current_region.level = 2
ON DUPLICATE KEY UPDATE
    region_id = VALUES(region_id),
    legacy_name = VALUES(legacy_name);

UPDATE addresses AS item
JOIN region_aliases AS alias ON alias.legacy_region_id = item.region_id
SET item.region_id = alias.region_id;

UPDATE products AS item
JOIN region_aliases AS alias ON alias.legacy_region_id = item.region_id
SET item.region_id = alias.region_id;

UPDATE farms AS item
JOIN region_aliases AS alias ON alias.legacy_region_id = item.region_id
SET item.region_id = alias.region_id;

UPDATE orders AS item
JOIN region_aliases AS alias ON alias.legacy_region_id = item.region_id
SET item.region_id = alias.region_id;

UPDATE shipping_fees AS fee
JOIN region_aliases AS alias
  ON alias.legacy_region_id = fee.region_id AND alias.legacy_region_id <> alias.region_id
SET fee.is_active = 0;

UPDATE regions AS legacy
JOIN region_aliases AS alias ON alias.legacy_region_id = legacy.id
SET legacy.is_active = 0
WHERE legacy.id <> alias.region_id;

UPDATE regions
SET is_active = 0
WHERE level = 2
  AND slug NOT IN (
      'tuyen-quang', 'cao-bang', 'thai-nguyen', 'lao-cai', 'dien-bien',
      'lang-son', 'lai-chau', 'son-la', 'phu-tho', 'bac-ninh', 'quang-ninh',
      'ha-noi', 'hai-phong', 'hung-yen', 'ninh-binh', 'thanh-hoa', 'nghe-an',
      'ha-tinh', 'quang-tri', 'hue', 'da-nang', 'quang-ngai', 'gia-lai',
      'dak-lak', 'khanh-hoa', 'lam-dong', 'ho-chi-minh', 'dong-nai', 'tay-ninh',
      'can-tho', 'vinh-long', 'dong-thap', 'an-giang', 'ca-mau'
  );

INSERT INTO shipping_fees (region_id, fee, free_shipping_minimum, is_active)
SELECT
    region.id,
    CASE
        WHEN region.slug IN (
            'tuyen-quang', 'cao-bang', 'thai-nguyen', 'lao-cai', 'dien-bien',
            'lang-son', 'lai-chau', 'son-la', 'phu-tho', 'bac-ninh', 'quang-ninh',
            'ha-noi', 'hai-phong', 'hung-yen', 'ninh-binh'
        ) THEN 40000
        WHEN region.slug IN (
            'thanh-hoa', 'nghe-an', 'ha-tinh', 'quang-tri', 'hue', 'da-nang',
            'quang-ngai', 'gia-lai', 'dak-lak', 'khanh-hoa', 'lam-dong'
        ) THEN 35000
        ELSE 25000
    END,
    NULL,
    1
FROM regions AS region
WHERE region.level = 2
  AND region.slug IN (
      'tuyen-quang', 'cao-bang', 'thai-nguyen', 'lao-cai', 'dien-bien',
      'lang-son', 'lai-chau', 'son-la', 'phu-tho', 'bac-ninh', 'quang-ninh',
      'ha-noi', 'hai-phong', 'hung-yen', 'ninh-binh', 'thanh-hoa', 'nghe-an',
      'ha-tinh', 'quang-tri', 'hue', 'da-nang', 'quang-ngai', 'gia-lai',
      'dak-lak', 'khanh-hoa', 'lam-dong', 'ho-chi-minh', 'dong-nai', 'tay-ninh',
      'can-tho', 'vinh-long', 'dong-thap', 'an-giang', 'ca-mau'
  )
ON DUPLICATE KEY UPDATE
    fee = IF(@apply_province_fee_seed = 1, VALUES(fee), shipping_fees.fee),
    is_active = IF(@apply_province_fee_seed = 1, 1, shipping_fees.is_active);

INSERT INTO settings (setting_key, setting_value, description)
VALUES ('shipping_default_fee', '35000', 'Phí vận chuyển mặc định khi tỉnh chưa có cấu hình riêng')
ON DUPLICATE KEY UPDATE
    setting_value = IF(@apply_province_fee_seed = 1, VALUES(setting_value), settings.setting_value);

COMMIT;
