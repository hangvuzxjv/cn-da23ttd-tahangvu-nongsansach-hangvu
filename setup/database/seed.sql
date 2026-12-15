SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO users (id, name, email, phone, password, role, status, email_verified_at) VALUES
(1, 'Nguyễn Minh An', 'customer@example.com', '0901000001', '$2y$10$Om2rOB1t6FsKFKd48WLdUekO6m46UCvW67Lts2JY6VQjEFO/.mPQ.', 'customer', 'active', NOW()),
(2, 'Quản trị viên', 'admin@example.com', '0901000002', '$2y$10$Om2rOB1t6FsKFKd48WLdUekO6m46UCvW67Lts2JY6VQjEFO/.mPQ.', 'admin', 'active', NOW()),
(3, 'Nhân viên bán hàng', 'sales@example.com', '0901000003', '$2y$10$Om2rOB1t6FsKFKd48WLdUekO6m46UCvW67Lts2JY6VQjEFO/.mPQ.', 'staff_sales', 'active', NOW()),
(4, 'Nhân viên kho', 'warehouse@example.com', '0901000004', '$2y$10$Om2rOB1t6FsKFKd48WLdUekO6m46UCvW67Lts2JY6VQjEFO/.mPQ.', 'staff_warehouse', 'active', NOW());

INSERT INTO regions (id, parent_id, name, level, slug) VALUES
(1, NULL, 'Miền Bắc', 1, 'mien-bac'),
(2, NULL, 'Miền Trung - Tây Nguyên', 1, 'mien-trung-tay-nguyen'),
(3, NULL, 'Miền Nam', 1, 'mien-nam'),
(4, 1, 'Thái Nguyên', 2, 'thai-nguyen'),
(5, 1, 'Hà Giang', 2, 'ha-giang'),
(6, 1, 'Sơn La', 2, 'son-la'),
(7, 2, 'Đắk Lắk', 2, 'dak-lak'),
(8, 2, 'Lâm Đồng', 2, 'lam-dong'),
(9, 2, 'Quảng Nam', 2, 'quang-nam'),
(10, 3, 'Bến Tre', 2, 'ben-tre'),
(11, 3, 'Tiền Giang', 2, 'tien-giang'),
(12, 3, 'Đồng Tháp', 2, 'dong-thap'),
(13, 3, 'Cần Thơ', 2, 'can-tho');
UPDATE regions SET description = CASE id
    WHEN 1 THEN 'Đặc sản và nông sản theo mùa từ các tỉnh miền Bắc.'
    WHEN 2 THEN 'Nông sản vùng duyên hải miền Trung và cao nguyên.'
    WHEN 3 THEN 'Trái cây, rau củ và đặc sản từ miền Nam.'
    WHEN 4 THEN 'Chè xanh nổi tiếng từ vùng Tân Cương, Thái Nguyên.'
    WHEN 7 THEN 'Cà phê và nông sản từ vùng đất đỏ Tây Nguyên.'
    WHEN 10 THEN 'Bưởi da xanh và dừa xiêm từ vùng đất Bến Tre.'
    WHEN 11 THEN 'Xoài cát Hòa Lộc và trái cây đặc sản Tiền Giang.'
    ELSE CONCAT('Nông sản đặc trưng vùng ', name, '.')
END;

DROP TEMPORARY TABLE IF EXISTS province_targets;
CREATE TEMPORARY TABLE province_targets (
    province_slug VARCHAR(140) NOT NULL PRIMARY KEY,
    province_name VARCHAR(120) NOT NULL,
    parent_slug VARCHAR(140) NOT NULL,
    fee INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO province_targets (province_slug, province_name, parent_slug, fee) VALUES
('tuyen-quang', 'Tuyên Quang', 'mien-bac', 40000),
('cao-bang', 'Cao Bằng', 'mien-bac', 40000),
('thai-nguyen', 'Thái Nguyên', 'mien-bac', 40000),
('lao-cai', 'Lào Cai', 'mien-bac', 40000),
('dien-bien', 'Điện Biên', 'mien-bac', 40000),
('lang-son', 'Lạng Sơn', 'mien-bac', 40000),
('lai-chau', 'Lai Châu', 'mien-bac', 40000),
('son-la', 'Sơn La', 'mien-bac', 40000),
('phu-tho', 'Phú Thọ', 'mien-bac', 40000),
('bac-ninh', 'Bắc Ninh', 'mien-bac', 40000),
('quang-ninh', 'Quảng Ninh', 'mien-bac', 40000),
('ha-noi', 'Thành phố Hà Nội', 'mien-bac', 40000),
('hai-phong', 'Thành phố Hải Phòng', 'mien-bac', 40000),
('hung-yen', 'Hưng Yên', 'mien-bac', 40000),
('ninh-binh', 'Ninh Bình', 'mien-bac', 40000),
('thanh-hoa', 'Thanh Hóa', 'mien-trung-tay-nguyen', 35000),
('nghe-an', 'Nghệ An', 'mien-trung-tay-nguyen', 35000),
('ha-tinh', 'Hà Tĩnh', 'mien-trung-tay-nguyen', 35000),
('quang-tri', 'Quảng Trị', 'mien-trung-tay-nguyen', 35000),
('hue', 'Thành phố Huế', 'mien-trung-tay-nguyen', 35000),
('da-nang', 'Thành phố Đà Nẵng', 'mien-trung-tay-nguyen', 35000),
('quang-ngai', 'Quảng Ngãi', 'mien-trung-tay-nguyen', 35000),
('gia-lai', 'Gia Lai', 'mien-trung-tay-nguyen', 35000),
('dak-lak', 'Đắk Lắk', 'mien-trung-tay-nguyen', 35000),
('khanh-hoa', 'Khánh Hòa', 'mien-trung-tay-nguyen', 35000),
('lam-dong', 'Lâm Đồng', 'mien-trung-tay-nguyen', 35000),
('ho-chi-minh', 'Thành phố Hồ Chí Minh', 'mien-nam', 25000),
('dong-nai', 'Đồng Nai', 'mien-nam', 25000),
('tay-ninh', 'Tây Ninh', 'mien-nam', 25000),
('can-tho', 'Thành phố Cần Thơ', 'mien-nam', 25000),
('vinh-long', 'Vĩnh Long', 'mien-nam', 25000),
('dong-thap', 'Đồng Tháp', 'mien-nam', 25000),
('an-giang', 'An Giang', 'mien-nam', 25000),
('ca-mau', 'Cà Mau', 'mien-nam', 25000);

INSERT INTO regions (parent_id, name, level, slug, is_active)
SELECT parent.id, target.province_name, 2, target.province_slug, 1
FROM province_targets AS target
JOIN regions AS parent ON parent.slug = target.parent_slug AND parent.level = 1
ON DUPLICATE KEY UPDATE
    parent_id = VALUES(parent_id),
    name = VALUES(name),
    level = VALUES(level),
    is_active = 1;

UPDATE regions AS region
JOIN province_targets AS target ON target.province_slug = region.slug
SET region.description = COALESCE(NULLIF(region.description, ''), CONCAT('Nông sản đặc trưng vùng ', region.name, '.'));

DROP TEMPORARY TABLE IF EXISTS legacy_province_targets;
CREATE TEMPORARY TABLE legacy_province_targets (
    legacy_slug VARCHAR(140) NOT NULL PRIMARY KEY,
    province_slug VARCHAR(140) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO legacy_province_targets (legacy_slug, province_slug) VALUES
('tuyen-quang', 'tuyen-quang'), ('ha-giang', 'tuyen-quang'),
('cao-bang', 'cao-bang'),
('thai-nguyen', 'thai-nguyen'), ('bac-kan', 'thai-nguyen'),
('lao-cai', 'lao-cai'), ('yen-bai', 'lao-cai'),
('dien-bien', 'dien-bien'),
('lang-son', 'lang-son'),
('lai-chau', 'lai-chau'),
('son-la', 'son-la'),
('phu-tho', 'phu-tho'), ('vinh-phuc', 'phu-tho'), ('hoa-binh', 'phu-tho'),
('bac-ninh', 'bac-ninh'), ('bac-giang', 'bac-ninh'),
('quang-ninh', 'quang-ninh'),
('ha-noi', 'ha-noi'), ('hanoi', 'ha-noi'), ('thanh-pho-ha-noi', 'ha-noi'),
('hai-phong', 'hai-phong'), ('hai-duong', 'hai-phong'), ('thanh-pho-hai-phong', 'hai-phong'),
('hung-yen', 'hung-yen'), ('thai-binh', 'hung-yen'),
('ninh-binh', 'ninh-binh'), ('nam-dinh', 'ninh-binh'), ('ha-nam', 'ninh-binh'),
('thanh-hoa', 'thanh-hoa'),
('nghe-an', 'nghe-an'),
('ha-tinh', 'ha-tinh'),
('quang-tri', 'quang-tri'), ('quang-binh', 'quang-tri'),
('hue', 'hue'), ('thua-thien-hue', 'hue'), ('thanh-pho-hue', 'hue'),
('da-nang', 'da-nang'), ('quang-nam', 'da-nang'), ('thanh-pho-da-nang', 'da-nang'),
('quang-ngai', 'quang-ngai'), ('kon-tum', 'quang-ngai'),
('gia-lai', 'gia-lai'), ('binh-dinh', 'gia-lai'),
('dak-lak', 'dak-lak'), ('phu-yen', 'dak-lak'),
('khanh-hoa', 'khanh-hoa'), ('ninh-thuan', 'khanh-hoa'),
('lam-dong', 'lam-dong'), ('binh-thuan', 'lam-dong'), ('dak-nong', 'lam-dong'),
('ho-chi-minh', 'ho-chi-minh'), ('tp-ho-chi-minh', 'ho-chi-minh'),
('thanh-pho-ho-chi-minh', 'ho-chi-minh'), ('ho-chi-minh-city', 'ho-chi-minh'),
('dong-nai', 'dong-nai'), ('binh-phuoc', 'dong-nai'),
('tay-ninh', 'tay-ninh'), ('long-an', 'tay-ninh'),
('can-tho', 'can-tho'), ('soc-trang', 'can-tho'), ('hau-giang', 'can-tho'),
('thanh-pho-can-tho', 'can-tho'),
('vinh-long', 'vinh-long'), ('ben-tre', 'vinh-long'), ('tra-vinh', 'vinh-long'),
('dong-thap', 'dong-thap'), ('tien-giang', 'dong-thap'),
('an-giang', 'an-giang'), ('kien-giang', 'an-giang'),
('ca-mau', 'ca-mau'), ('bac-lieu', 'ca-mau');

INSERT INTO region_aliases (legacy_region_id, region_id, legacy_name)
SELECT legacy.id, current_region.id, legacy.name
FROM legacy_province_targets AS target
JOIN regions AS legacy ON legacy.slug = target.legacy_slug AND legacy.level = 2
JOIN regions AS current_region ON current_region.slug = target.province_slug AND current_region.level = 2
ON DUPLICATE KEY UPDATE
    region_id = VALUES(region_id),
    legacy_name = VALUES(legacy_name);

UPDATE regions AS legacy
JOIN region_aliases AS alias ON alias.legacy_region_id = legacy.id
SET legacy.is_active = 0
WHERE legacy.id <> alias.region_id;

INSERT INTO categories (id, parent_id, name, slug, description, sort_order) VALUES
(1, NULL, 'Rau củ', 'rau-cu', 'Rau củ tươi theo mùa.', 1),
(2, NULL, 'Trái cây', 'trai-cay', 'Trái cây đặc sản vùng miền.', 2),
(3, NULL, 'Gạo và ngũ cốc', 'gao-ngu-coc', 'Gạo, đậu và ngũ cốc.', 3),
(4, NULL, 'Đặc sản khô', 'dac-san-kho', 'Nông sản sơ chế, bảo quản khô.', 4),
(5, NULL, 'Trà và cà phê', 'tra-ca-phe', 'Trà, cà phê từ vùng nguyên liệu.', 5),
(6, NULL, 'Gia vị', 'gia-vi', 'Gia vị nông sản tự nhiên.', 6);

INSERT INTO farms (id, name, slug, region_id, address, contact_name, phone, certifications, description) VALUES
(1, 'HTX chè Tân Cương', 'htx-che-tan-cuong', 4, 'Tân Cương, Thái Nguyên', 'Nguyễn Văn Trà', '02083800001', 'Thông tin chứng nhận đang được xác minh.', 'Vùng chè xanh Tân Cương.'),
(2, 'HTX cam Hà Giang', 'htx-cam-ha-giang', 5, 'Bắc Quang, Hà Giang', 'Trần Thị Cam', '02193800002', 'Thông tin chứng nhận đang được xác minh.', 'Vườn cam vùng cao.'),
(3, 'HTX mận Sơn La', 'htx-man-son-la', 6, 'Mộc Châu, Sơn La', 'Lò Văn Mận', '02233800003', 'Thông tin chứng nhận đang được xác minh.', 'Vùng trồng mận và nhãn.'),
(4, 'Nông trại cà phê Buôn Ma Thuột', 'nong-trai-ca-phe-buon-ma-thuot', 7, 'Buôn Ma Thuột, Đắk Lắk', 'Y Khoa', '02623800004', 'Thông tin chứng nhận đang được xác minh.', 'Nông trại cà phê Tây Nguyên.'),
(5, 'HTX rau Đà Lạt', 'htx-rau-da-lat', 8, 'Đà Lạt, Lâm Đồng', 'Lê Thị Xanh', '02633800005', 'Thông tin chứng nhận đang được xác minh.', 'Canh tác rau củ theo mùa.'),
(6, 'HTX quế Trà My', 'htx-que-tra-my', 9, 'Trà My, Quảng Nam', 'Hồ Văn Quế', '02353800006', 'Thông tin chứng nhận đang được xác minh.', 'Vùng nguyên liệu quế.'),
(7, 'HTX bưởi Bến Tre', 'htx-buoi-ben-tre', 10, 'Chợ Lách, Bến Tre', 'Nguyễn Văn Bưởi', '02753800007', 'Thông tin chứng nhận đang được xác minh.', 'Vườn bưởi da xanh.'),
(8, 'HTX xoài Hòa Lộc', 'htx-xoai-hoa-loc', 11, 'Cái Bè, Tiền Giang', 'Phạm Thị Xoài', '02733800008', 'Thông tin chứng nhận đang được xác minh.', 'Vùng xoài cát Hòa Lộc.'),
(9, 'HTX sen Đồng Tháp', 'htx-sen-dong-thap', 12, 'Tháp Mười, Đồng Tháp', 'Võ Văn Sen', '02773800009', 'Thông tin chứng nhận đang được xác minh.', 'Sản phẩm từ vùng sen Đồng Tháp.'),
(10, 'Vườn trái cây Cần Thơ', 'vuon-trai-cay-can-tho', 13, 'Phong Điền, Cần Thơ', 'Đặng Minh Vườn', '02923800010', 'Thông tin chứng nhận đang được xác minh.', 'Vườn cây ăn trái miền Tây.');
UPDATE farms SET
    certification_number = CONCAT('NSS-', LPAD(id, 4, '0')),
    certification_expires_at = DATE_ADD(CURDATE(), INTERVAL 365 DAY),
    image_url = '/img/product-placeholder.svg',
    certificate_image_url = '/img/product-placeholder.svg',
    latitude = CASE id WHEN 1 THEN 21.5600 WHEN 4 THEN 12.6800 WHEN 7 THEN 10.2400 WHEN 8 THEN 10.3500 ELSE NULL END,
    longitude = CASE id WHEN 1 THEN 105.8400 WHEN 4 THEN 108.0400 WHEN 7 THEN 106.3800 WHEN 8 THEN 105.9600 ELSE NULL END;

INSERT INTO products
(id, category_id, region_id, farm_id, name, slug, sku, unit, price, suggested_shelf_life_days, storage_instructions, certifications, status, total_stock, description)
VALUES
(1, 5, 4, 1, 'Chè Tân Cương loại đặc biệt', 'che-tan-cuong-dac-biet', 'NS-TRA-001', 'gói 500g', 185000, 365, 'Để nơi khô ráo, kín khí, tránh ánh nắng.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Chè xanh đặc sản Thái Nguyên.'),
(2, 2, 5, 2, 'Cam sành Hà Giang', 'cam-sanh-ha-giang', 'NS-TRAICAY-002', 'kg', 45000, 14, 'Bảo quản mát, tránh dập.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Cam sành theo mùa vùng Hà Giang.'),
(3, 2, 6, 3, 'Mận hậu Sơn La', 'man-hau-son-la', 'NS-TRAICAY-003', 'kg', 65000, 10, 'Bảo quản lạnh 4-8°C.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Mận hậu chín cây, thu hoạch theo mùa.'),
(4, 5, 7, 4, 'Cà phê Robusta Buôn Ma Thuột', 'ca-phe-robusta-buon-ma-thuot', 'NS-CAFE-004', 'gói 500g', 135000, 365, 'Đậy kín sau khi mở gói.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Cà phê rang xay từ Đắk Lắk.'),
(5, 1, 8, 5, 'Khoai tây Đà Lạt', 'khoai-tay-da-lat', 'NS-RAUCU-005', 'kg', 32000, 30, 'Để nơi thoáng mát, tránh ánh sáng.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Khoai tây củ tươi Lâm Đồng.'),
(6, 6, 9, 6, 'Quế thanh Trà My', 'que-thanh-tra-my', 'NS-GIAVI-006', 'gói 250g', 95000, 365, 'Bảo quản khô, kín.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Quế thanh thơm từ Quảng Nam.'),
(7, 2, 10, 7, 'Bưởi da xanh Bến Tre', 'buoi-da-xanh-ben-tre', 'NS-TRAICAY-007', 'trái', 78000, 30, 'Để nơi thoáng mát.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Bưởi da xanh đặc sản Bến Tre.'),
(8, 2, 11, 8, 'Xoài cát Hòa Lộc', 'xoai-cat-hoa-loc', 'NS-TRAICAY-008', 'kg', 92000, 10, 'Để nhiệt độ phòng khi xanh, làm mát khi chín.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Xoài cát Hòa Lộc từ Tiền Giang.'),
(9, 4, 12, 9, 'Hạt sen sấy Đồng Tháp', 'hat-sen-say-dong-thap', 'NS-DACSAN-009', 'gói 200g', 110000, 180, 'Đậy kín, để nơi khô ráo.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Hạt sen sấy tiện lợi.'),
(10, 2, 13, 10, 'Sầu riêng Ri6 Cần Thơ', 'sau-rieng-ri6-can-tho', 'NS-TRAICAY-010', 'kg', 125000, 5, 'Bảo quản mát sau khi tách múi.', 'Thông tin chứng nhận đang được xác minh.', 'active', 50, 'Sầu riêng Ri6 theo mùa.'),
(11, 1, 8, 5, 'Cà rốt Đà Lạt', 'ca-rot-da-lat', 'NS-RAUCU-011', 'kg', 28000, 21, 'Bảo quản ngăn mát.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Cà rốt tươi từ Lâm Đồng.'),
(12, 2, 10, 7, 'Dừa xiêm xanh Bến Tre', 'dua-xiem-xanh-ben-tre', 'NS-TRAICAY-012', 'trái', 25000, 14, 'Để nơi mát, tránh nắng.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Dừa xiêm uống nước.'),
(13, 2, 11, 8, 'Thanh long Tiền Giang', 'thanh-long-tien-giang', 'NS-TRAICAY-013', 'kg', 38000, 14, 'Bảo quản nơi thoáng mát.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Thanh long ruột đỏ theo mùa.'),
(14, 3, 12, 9, 'Gạo tím than Đồng Tháp', 'gao-tim-than-dong-thap', 'NS-GAO-014', 'kg', 55000, 365, 'Để khô ráo, tránh côn trùng.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Gạo đặc sản Đồng Tháp.'),
(15, 2, 13, 10, 'Mít Thái Cần Thơ', 'mit-thai-can-tho', 'NS-TRAICAY-015', 'kg', 42000, 7, 'Bảo quản mát khi đã bổ.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Mít Thái trồng tại Cần Thơ.'),
(16, 5, 4, 1, 'Trà xanh Thái Nguyên túi lọc', 'tra-xanh-thai-nguyen-tui-loc', 'NS-TRA-016', 'hộp 20 túi', 68000, 365, 'Giữ kín, nơi khô mát.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Trà xanh tiện dụng, phù hợp pha uống hằng ngày.'),
(17, 2, 5, 2, 'Lê Hà Giang', 'le-ha-giang', 'NS-TRAICAY-017', 'kg', 58000, 14, 'Bảo quản mát.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Lê trồng tại Hà Giang.'),
(18, 2, 6, 3, 'Nhãn Sơn La', 'nhan-son-la', 'NS-TRAICAY-018', 'kg', 52000, 7, 'Bảo quản lạnh sau thu hoạch.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Nhãn Sơn La theo mùa.'),
(19, 5, 7, 4, 'Cà phê Arabica Tây Nguyên', 'ca-phe-arabica-tay-nguyen', 'NS-CAFE-019', 'gói 500g', 165000, 365, 'Đậy kín sau khi mở gói.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Cà phê Arabica rang xay từ vùng Tây Nguyên.'),
(20, 1, 8, 5, 'Bắp cải Đà Lạt', 'bap-cai-da-lat', 'NS-RAUCU-020', 'kg', 24000, 14, 'Bảo quản ngăn mát.', 'Thông tin chứng nhận đang được xác minh.', 'active', 30, 'Bắp cải tươi theo mùa.');

UPDATE products SET
    sale_unit = CASE LOWER(TRIM(unit))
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
    END,
    short_description = CONCAT(name, ' - nông sản sạch theo mùa từ vùng nguyên liệu.'),
    is_featured = IF(id IN (1, 4, 7, 8, 10, 14), 1, 0),
    sale_price = IF(id IN (1, 8), ROUND(price * 0.9, 0), NULL);

INSERT INTO product_images (product_id, image_url, alt_text, sort_order, is_primary) VALUES
(1, '/img/placeholder-tea-coffee.svg', 'Chè Tân Cương - hình minh họa', 1, 1),
(2, '/img/placeholder-fruit.svg', 'Cam sành Hà Giang - hình minh họa', 1, 1),
(3, '/img/placeholder-fruit.svg', 'Mận hậu Sơn La - hình minh họa', 1, 1),
(4, '/img/placeholder-tea-coffee.svg', 'Cà phê Buôn Ma Thuột - hình minh họa', 1, 1),
(5, '/img/placeholder-vegetables.svg', 'Khoai tây Đà Lạt - hình minh họa', 1, 1),
(6, '/img/placeholder-spices.svg', 'Quế thanh Trà My - hình minh họa', 1, 1),
(7, '/img/placeholder-fruit.svg', 'Bưởi da xanh Bến Tre - hình minh họa', 1, 1),
(8, '/img/placeholder-fruit.svg', 'Xoài cát Hòa Lộc - hình minh họa', 1, 1),
(9, '/img/placeholder-dry-goods.svg', 'Hạt sen sấy Đồng Tháp - hình minh họa', 1, 1),
(10, '/img/placeholder-fruit.svg', 'Sầu riêng Ri6 Cần Thơ - hình minh họa', 1, 1),
(11, '/img/placeholder-vegetables.svg', 'Cà rốt Đà Lạt - hình minh họa', 1, 1),
(12, '/img/placeholder-fruit.svg', 'Dừa xiêm xanh Bến Tre - hình minh họa', 1, 1),
(13, '/img/placeholder-fruit.svg', 'Thanh long Tiền Giang - hình minh họa', 1, 1),
(14, '/img/placeholder-grains.svg', 'Gạo tím than Đồng Tháp - hình minh họa', 1, 1),
(15, '/img/placeholder-fruit.svg', 'Mít Thái Cần Thơ - hình minh họa', 1, 1),
(16, '/img/placeholder-tea-coffee.svg', 'Trà xanh Thái Nguyên - hình minh họa', 1, 1),
(17, '/img/placeholder-fruit.svg', 'Lê Hà Giang - hình minh họa', 1, 1),
(18, '/img/placeholder-fruit.svg', 'Nhãn Sơn La - hình minh họa', 1, 1),
(19, '/img/placeholder-tea-coffee.svg', 'Cà phê Arabica Tây Nguyên - hình minh họa', 1, 1),
(20, '/img/placeholder-vegetables.svg', 'Bắp cải Đà Lạt - hình minh họa', 1, 1);

INSERT INTO product_batches
(id, product_id, batch_code, qr_token, harvested_at, packed_at, expires_at, quantity_received, quantity_remaining, inspection_result, inspection_notes)
VALUES
(1,1,'LO-20261001',SHA2('qr-LO-20261001',256),'2026-10-10','2026-10-11','2027-10-11',40,30,'passed','Kết quả kiểm định đạt.'),
(2,2,'LO-20261002',SHA2('qr-LO-20261002',256),'2026-10-12','2026-10-12','2026-10-26',40,30,'passed','Kết quả kiểm định đạt.'),
(3,3,'LO-20261003',SHA2('qr-LO-20261003',256),'2026-10-14','2026-10-14','2026-10-24',40,30,'passed','Kết quả kiểm định đạt.'),
(4,4,'LO-20261004',SHA2('qr-LO-20261004',256),'2026-10-05','2026-10-06','2027-10-06',40,30,'passed','Kết quả kiểm định đạt.'),
(5,5,'LO-20261005',SHA2('qr-LO-20261005',256),'2026-10-15','2026-10-15','2026-11-14',40,30,'passed','Kết quả kiểm định đạt.'),
(6,6,'LO-20261006',SHA2('qr-LO-20261006',256),'2026-10-01','2026-10-02','2027-10-02',40,30,'passed','Kết quả kiểm định đạt.'),
(7,7,'LO-20261007',SHA2('qr-LO-20261007',256),'2026-10-13','2026-10-13','2026-11-12',40,30,'passed','Kết quả kiểm định đạt.'),
(8,8,'LO-20261008',SHA2('qr-LO-20261008',256),'2026-10-16','2026-10-16','2026-10-26',40,30,'passed','Kết quả kiểm định đạt.'),
(9,9,'LO-20261009',SHA2('qr-LO-20261009',256),'2026-10-09','2026-10-10','2027-04-08',40,30,'passed','Kết quả kiểm định đạt.'),
(10,10,'LO-20261010',SHA2('qr-LO-20261010',256),'2026-10-20','2026-10-20','2026-10-25',40,30,'passed','Kết quả kiểm định đạt.'),
(11,11,'LO-20261011',SHA2('qr-LO-20261011',256),'2026-10-15','2026-10-15','2026-11-05',30,30,'passed','Kết quả kiểm định đạt.'),
(12,12,'LO-20261012',SHA2('qr-LO-20261012',256),'2026-10-17','2026-10-17','2026-10-31',30,30,'passed','Kết quả kiểm định đạt.'),
(13,13,'LO-20261013',SHA2('qr-LO-20261013',256),'2026-10-18','2026-10-18','2026-11-01',30,30,'passed','Kết quả kiểm định đạt.'),
(14,14,'LO-20261014',SHA2('qr-LO-20261014',256),'2026-10-08','2026-10-09','2027-10-09',30,30,'passed','Kết quả kiểm định đạt.'),
(15,15,'LO-20261015',SHA2('qr-LO-20261015',256),'2026-10-21','2026-10-21','2026-10-28',30,30,'passed','Kết quả kiểm định đạt.'),
(16,16,'LO-20261016',SHA2('qr-LO-20261016',256),'2026-10-01','2026-10-02','2027-10-02',30,30,'passed','Kết quả kiểm định đạt.'),
(17,17,'LO-20261017',SHA2('qr-LO-20261017',256),'2026-10-14','2026-10-14','2026-10-28',30,30,'passed','Kết quả kiểm định đạt.'),
(18,18,'LO-20261018',SHA2('qr-LO-20261018',256),'2026-10-19','2026-10-19','2026-10-26',30,30,'passed','Kết quả kiểm định đạt.'),
(19,19,'LO-20261019',SHA2('qr-LO-20261019',256),'2026-10-03','2026-10-04','2027-10-04',30,30,'passed','Kết quả kiểm định đạt.'),
(20,20,'LO-20261020',SHA2('qr-LO-20261020',256),'2026-10-20','2026-10-20','2026-11-03',30,30,'passed','Kết quả kiểm định đạt.'),
(21,1,'LO-20261021',SHA2('qr-LO-20261021',256),'2026-10-18','2026-10-19','2027-10-19',30,20,'passed','Kết quả kiểm định đạt.'),
(22,2,'LO-20261022',SHA2('qr-LO-20261022',256),'2026-10-19','2026-10-19','2026-11-02',30,20,'passed','Kết quả kiểm định đạt.'),
(23,3,'LO-20261023',SHA2('qr-LO-20261023',256),'2026-10-20','2026-10-20','2026-10-30',30,20,'passed','Kết quả kiểm định đạt.'),
(24,4,'LO-20261024',SHA2('qr-LO-20261024',256),'2026-10-06','2026-10-07','2027-10-07',30,20,'passed','Kết quả kiểm định đạt.'),
(25,5,'LO-20261025',SHA2('qr-LO-20261025',256),'2026-10-18','2026-10-18','2026-11-17',30,20,'passed','Kết quả kiểm định đạt.'),
(26,6,'LO-20261026',SHA2('qr-LO-20261026',256),'2026-10-02','2026-10-03','2027-10-03',30,20,'passed','Kết quả kiểm định đạt.'),
(27,7,'LO-20261027',SHA2('qr-LO-20261027',256),'2026-10-19','2026-10-19','2026-11-18',30,20,'passed','Kết quả kiểm định đạt.'),
(28,8,'LO-20261028',SHA2('qr-LO-20261028',256),'2026-10-20','2026-10-20','2026-10-30',30,20,'passed','Kết quả kiểm định đạt.'),
(29,9,'LO-20261029',SHA2('qr-LO-20261029',256),'2026-10-10','2026-10-11','2027-04-09',30,20,'passed','Kết quả kiểm định đạt.'),
(30,10,'LO-20261030',SHA2('qr-LO-20261030',256),'2026-10-22','2026-10-22','2026-10-27',30,20,'passed','Kết quả kiểm định đạt.');

UPDATE product_batches b
JOIN products p ON p.id = b.product_id
SET b.farm_id = p.farm_id,
    b.status = CASE
        WHEN b.expires_at IS NOT NULL AND b.expires_at < CURDATE() THEN 'ended'
        WHEN b.quantity_remaining = 0 THEN 'ended'
        ELSE 'selling'
    END;

INSERT INTO product_batches
(product_id, farm_id, batch_code, qr_token, harvested_at, packed_at, expires_at, quantity_received, quantity_remaining, inspection_result, inspection_notes, status, recall_reason)
SELECT p.id, p.farm_id,
       CONCAT('NS-', DATE_FORMAT(CURDATE(), '%y%m'), '-', p.sku, '-', LPAD(batch_kind.kind, 2, '0')),
       SHA2(CONCAT('qr-', DATE_FORMAT(CURDATE(), '%y%m'), '-', p.sku, '-', batch_kind.kind), 256),
       DATE_SUB(CURDATE(), INTERVAL 10 DAY),
       DATE_SUB(CURDATE(), INTERVAL 9 DAY),
       CASE batch_kind.kind
           WHEN 1 THEN DATE_ADD(CURDATE(), INTERVAL 30 DAY)
           WHEN 2 THEN DATE_ADD(CURDATE(), INTERVAL 3 DAY)
           WHEN 3 THEN DATE_ADD(CURDATE(), INTERVAL 6 DAY)
           WHEN 4 THEN DATE_SUB(CURDATE(), INTERVAL 3 DAY)
           ELSE DATE_ADD(CURDATE(), INTERVAL 20 DAY)
       END,
       10,
       CASE batch_kind.kind WHEN 1 THEN 10 WHEN 2 THEN 5 WHEN 3 THEN 4 ELSE 0 END,
       'passed',
       CASE batch_kind.kind WHEN 5 THEN 'Thu hồi lô theo quy trình cảnh báo chất lượng.' ELSE 'Kết quả kiểm định đạt.' END,
       CASE batch_kind.kind WHEN 4 THEN 'ended' WHEN 5 THEN 'recalled' ELSE 'selling' END,
       CASE batch_kind.kind WHEN 5 THEN 'Thu hồi lô theo quy trình cảnh báo chất lượng.' ELSE NULL END
FROM products p
CROSS JOIN (
    SELECT 1 AS kind UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
) batch_kind
ORDER BY p.id, batch_kind.kind;

INSERT INTO trace_events (batch_id, event_type, event_at, location, description)
SELECT id, 'planting', DATE_SUB(CONCAT(harvested_at, ' 08:00:00'), INTERVAL 90 DAY), 'Nông trại', CONCAT('Ghi nhận vùng trồng cho lô ', batch_code, '.')
FROM product_batches;
INSERT INTO trace_events (batch_id, event_type, event_at, location, description)
SELECT id, 'care', DATE_SUB(CONCAT(harvested_at, ' 08:00:00'), INTERVAL 30 DAY), 'Nông trại', CONCAT('Theo dõi chăm sóc và sinh trưởng lô ', batch_code, '.')
FROM product_batches;
INSERT INTO trace_events (batch_id, event_type, event_at, location, description)
SELECT id, 'harvest', CONCAT(harvested_at, ' 08:00:00'), 'Nông trại', CONCAT('Thu hoạch lô ', batch_code, '.')
FROM product_batches;
INSERT INTO trace_events (batch_id, event_type, event_at, location, description)
SELECT id, 'processing', CONCAT(DATE_ADD(harvested_at, INTERVAL 1 DAY), ' 09:00:00'), 'Khu sơ chế', CONCAT('Sơ chế và kiểm tra chất lượng lô ', batch_code, '.')
FROM product_batches;
INSERT INTO trace_events (batch_id, event_type, event_at, location, description)
SELECT id, 'packaging', CONCAT(DATE_ADD(harvested_at, INTERVAL 1 DAY), ' 14:00:00'), 'Khu đóng gói', CONCAT('Đóng gói, dán mã truy xuất lô ', batch_code, '.')
FROM product_batches;
INSERT INTO trace_events (batch_id, event_type, event_at, location, description)
SELECT id, 'transport', CONCAT(DATE_ADD(harvested_at, INTERVAL 2 DAY), ' 08:00:00'), 'Kho Nông Sản Sạch', CONCAT('Vận chuyển về kho lô ', batch_code, '.')
FROM product_batches;

INSERT INTO warehouse_receipts (id, receipt_no, supplier_name, received_by, received_at, status, confirmed_at, notes)
VALUES (1, 'PN-2026-001', 'Hợp tác xã và nông trại liên kết', 4, NOW(), 'received', NOW(), 'Phiếu nhập hàng theo các lô đã đóng gói.');
INSERT INTO warehouse_receipt_items (receipt_id, batch_id, quantity, unit_cost)
SELECT 1, id, quantity_received, 0 FROM product_batches;
INSERT INTO inventory_movements (product_id, batch_id, movement_type, quantity, reference_type, reference_id, performed_by, notes)
SELECT product_id, id, 'in', quantity_received, 'warehouse_receipt', 1, 4, 'Nhập kho theo phiếu PN-2026-001'
FROM product_batches;
UPDATE product_batches SET quantity_remaining = 0, status = 'ended' WHERE product_id = 20;
UPDATE product_batches
SET quantity_remaining = CASE WHEN id = (SELECT first_batch_id FROM (SELECT MIN(id) AS first_batch_id FROM product_batches WHERE product_id = 19) AS selected_batch) THEN 3 ELSE 0 END,
    status = CASE WHEN id = (SELECT first_batch_id FROM (SELECT MIN(id) AS first_batch_id FROM product_batches WHERE product_id = 19) AS selected_batch) THEN 'selling' ELSE 'ended' END
WHERE product_id = 19;
INSERT INTO inventory_movements (product_id, batch_id, movement_type, quantity, reference_type, performed_by, notes)
SELECT product_id, id, 'adjustment',
       CAST(quantity_remaining AS SIGNED) - CAST(quantity_received AS SIGNED),
       'seed_balance', 4, 'Điều chỉnh để sổ cái khớp tồn thực tế theo lô.'
FROM product_batches
WHERE quantity_remaining <> quantity_received;
UPDATE products p
SET p.total_stock = (
    SELECT COALESCE(SUM(b.quantity_remaining), 0)
    FROM product_batches b
    WHERE b.product_id = p.id
);

INSERT INTO addresses (id, user_id, recipient_name, phone, region_id, address_line, ward, is_default)
VALUES (1, 1, 'Nguyễn Minh An', '0901000001', 10, '12 Đường Đồng Khởi', 'Phường An Hội', 1);

INSERT INTO carts (id, user_id, status) VALUES (1, 1, 'active');
INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (1, 7, 1);

INSERT INTO orders
(id, user_id, order_no, status, payment_status, recipient_name, recipient_phone, shipping_address, region_name, subtotal, shipping_fee, discount_amount, total_amount, voucher_code, region_id, placed_at)
VALUES
(1, 1, 'DH-261027-0001', 'confirmed', 'unpaid', 'Nguyễn Minh An', '0901000001', '12 Đường Đồng Khởi, Phường An Hội, Bến Tre', 'Bến Tre', 78000, 25000, 0, 103000, NULL, 10, NOW() - INTERVAL 3 DAY),
(2, 1, 'DH-261027-0002', 'processing', 'unpaid', 'Nguyễn Minh An', '0901000001', '12 Đường Đồng Khởi, Phường An Hội, Bến Tre', 'Bến Tre', 156000, 25000, 0, 181000, NULL, 10, NOW() - INTERVAL 2 DAY),
(3, 1, 'DH-261027-0003', 'shipping', 'unpaid', 'Nguyễn Minh An', '0901000001', '12 Đường Đồng Khởi, Phường An Hội, Bến Tre', 'Bến Tre', 78000, 25000, 0, 103000, NULL, 10, NOW() - INTERVAL 1 DAY),
(4, 1, 'DH-261027-0004', 'completed', 'paid', 'Nguyễn Minh An', '0901000001', '12 Đường Đồng Khởi, Phường An Hội, Bến Tre', 'Bến Tre', 156000, 25000, 15600, 165400, 'CHAOMUNG', 10, NOW() - INTERVAL 12 HOUR),
(5, 1, 'DH-261027-0005', 'pending', 'unpaid', 'Nguyễn Minh An', '0901000001', '12 Đường Đồng Khởi, Phường An Hội, Bến Tre', 'Bến Tre', 78000, 25000, 0, 103000, NULL, 10, NOW() - INTERVAL 2 HOUR),
(6, 1, 'DH-261027-0006', 'cancelled', 'unpaid', 'Nguyễn Minh An', '0901000001', '12 Đường Đồng Khởi, Phường An Hội, Bến Tre', 'Bến Tre', 78000, 25000, 0, 103000, NULL, 10, NOW() - INTERVAL 1 HOUR);
INSERT INTO order_items (order_id, product_id, batch_id, product_name, sku, unit, unit_price, quantity, line_total) VALUES
(1, 7, 7, 'Bưởi da xanh Bến Tre', 'NS-TRAICAY-007', 'trái', 78000, 1, 78000),
(2, 7, 7, 'Bưởi da xanh Bến Tre', 'NS-TRAICAY-007', 'trái', 78000, 2, 156000),
(3, 7, 7, 'Bưởi da xanh Bến Tre', 'NS-TRAICAY-007', 'trái', 78000, 1, 78000),
(4, 7, 7, 'Bưởi da xanh Bến Tre', 'NS-TRAICAY-007', 'trái', 78000, 2, 156000),
(5, 7, 7, 'Bưởi da xanh Bến Tre', 'NS-TRAICAY-007', 'trái', 78000, 1, 78000),
(6, 7, 7, 'Bưởi da xanh Bến Tre', 'NS-TRAICAY-007', 'trái', 78000, 1, 78000);
UPDATE product_batches SET quantity_remaining = quantity_remaining - 7 WHERE id = 7 AND quantity_remaining >= 7;
INSERT INTO inventory_movements
(product_id, batch_id, movement_type, quantity, reference_type, reference_id, performed_by, notes, balance_after)
VALUES
(7, 7, 'out', -1, 'order', 1, 2, 'Xuất bán đơn hàng #DH-261027-0001.', 29),
(7, 7, 'out', -2, 'order', 2, 2, 'Xuất bán đơn hàng #DH-261027-0002.', 27),
(7, 7, 'out', -1, 'order', 3, 2, 'Xuất bán đơn hàng #DH-261027-0003.', 26),
(7, 7, 'out', -2, 'order', 4, 2, 'Xuất bán đơn hàng #DH-261027-0004.', 24),
(7, 7, 'out', -1, 'order', 5, 2, 'Xuất bán đơn hàng #DH-261027-0005.', 23);
UPDATE products SET total_stock = (SELECT COALESCE(SUM(quantity_remaining), 0) FROM product_batches WHERE product_id = 7) WHERE id = 7;
INSERT INTO document_sequences (sequence_key, next_value)
VALUES (CONCAT('order:', DATE_FORMAT(NOW(), '%y%m%d')), 7)
ON DUPLICATE KEY UPDATE next_value = GREATEST(next_value, VALUES(next_value));
INSERT INTO order_status_history (order_id, status, note, changed_by) VALUES
(1, 'confirmed', 'Đơn hàng đã được xác nhận.', 3),
(2, 'pending', 'Đơn hàng đã được tiếp nhận.', 2), (2, 'confirmed', 'Đơn hàng đã được xác nhận.', 3), (2, 'processing', 'Đang đóng gói.', 3),
(3, 'pending', 'Đơn hàng đã được tiếp nhận.', 2), (3, 'confirmed', 'Đơn hàng đã được xác nhận.', 3), (3, 'processing', 'Đã đóng gói.', 3), (3, 'shipping', 'Đơn đang giao.', 3),
(4, 'pending', 'Đơn hàng đã được tiếp nhận.', 2), (4, 'confirmed', 'Đơn hàng đã được xác nhận.', 3), (4, 'processing', 'Đang đóng gói.', 3), (4, 'shipping', 'Đơn đang giao.', 3), (4, 'completed', 'Đã giao và thu COD.', 3),
(5, 'pending', 'Đơn hàng đang chờ xác nhận.', 2),
(6, 'pending', 'Đơn hàng đã được tiếp nhận.', 2), (6, 'cancelled', 'Khách hàng đã hủy đơn.', 2);
INSERT INTO payments (order_id, method, amount, status, paid_at) VALUES
(1, 'cod', 103000, 'pending', NULL), (2, 'cod', 181000, 'pending', NULL),
(3, 'cod', 103000, 'pending', NULL), (4, 'cod', 165400, 'paid', NOW() - INTERVAL 10 HOUR),
(5, 'cod', 103000, 'pending', NULL), (6, 'cod', 103000, 'failed', NULL);

INSERT INTO shipping_fees (region_id, fee, free_shipping_minimum, is_active)
SELECT region.id, target.fee, NULL, 1
FROM province_targets AS target
JOIN regions AS region ON region.slug = target.province_slug AND region.level = 2;

INSERT INTO vouchers (
    id, code, description, discount_type, discount_value, minimum_order, maximum_discount,
    usage_limit, per_user_limit, used_count, starts_at, ends_at, status, audience, auto_rule, valid_days_after_grant
) VALUES
(1, 'CHAOMUNG', 'Giảm 10% tối đa 50.000 đồng cho đơn từ 100.000 đồng.', 'percent', 10, 100000, 50000, NULL, 1, 1, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 'active', 'targeted', 'welcome', 30),
(2, 'NONGSAN20', 'Giảm 20.000 đồng.', 'fixed', 20000, 200000, NULL, 200, 2, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), 'active', 'public', 'none', NULL),
(3, 'FREESHIP', 'Ưu đãi phí vận chuyển theo điều kiện.', 'fixed', 25000, 150000, 25000, 100, 1, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), 'active', 'public', 'none', NULL),
(4, 'UUDAI20K', 'Ưu đãi này đã hết hạn.', 'fixed', 10000, 0, NULL, 10, 1, 0, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 'inactive', 'code', 'none', NULL),
(5, 'UUDAI10K', 'Ưu đãi này đã hết lượt sử dụng.', 'fixed', 10000, 0, NULL, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), 'active', 'code', 'none', NULL),
(6, 'RACE1', 'Ưu đãi giới hạn một lượt áp dụng.', 'fixed', 1000, 0, NULL, 1, 1, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY), 'active', 'code', 'none', NULL),
(7, 'WELCOME30', 'Giảm 30.000 đồng cho đơn từ 150.000 đồng.', 'fixed', 30000, 150000, NULL, 1000, 1, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 365 DAY), 'active', 'targeted', 'none', 30),
(8, 'CAMON-LAN-DAU', 'Giảm 10% tối đa 30.000 đồng cho đơn từ 100.000 đồng.', 'percent', 10, 100000, 30000, 1000, 1, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 365 DAY), 'active', 'targeted', 'first_delivered_order', 30);
INSERT INTO voucher_usages (voucher_id, user_id, order_id, discount_amount, status)
VALUES (1, 1, 4, 15600, 'used');

INSERT INTO flash_sales (id, name, starts_at, ends_at, status)
VALUES (1, 'Flash Sale nông sản mùa thu', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_ADD(NOW(), INTERVAL 7 DAY), 'active');
INSERT INTO flash_sale_items (id, flash_sale_id, product_id, sale_price, quota, sold_quantity, per_user_limit)
VALUES (1, 1, 1, 149000, 25, 0, 2);

INSERT INTO reviews (user_id, product_id, order_id, rating, title, content, status)
VALUES (1, 7, 1, 5, 'Bưởi tươi ngon', 'Sản phẩm tươi, đóng gói cẩn thận và giao đúng hẹn.', 'published');
INSERT INTO wishlists (user_id, product_id) VALUES (1, 8);
-- Banner trang chủ dùng hình SVG có sẵn trong dự án.
INSERT INTO banners (title, description, image_url, button_label, link_url, sort_order, status)
VALUES ('Nông sản sạch theo mùa', 'Chọn sản phẩm theo mùa, rõ nguồn gốc.', '/img/banner-fresh.svg', 'Xem sản phẩm', '/san-pham', 1, 'active');
INSERT INTO pages (title, slug, content, status, published_at)
VALUES ('Giới thiệu', 'gioi-thieu', '<p>Nông Sản Sạch kết nối người tiêu dùng với nông trại và hợp tác xã Việt Nam.</p>', 'published', NOW());
INSERT INTO contacts (name, email, subject, message, status)
VALUES ('Nguyễn Thảo Vy', 'contact@example.com', 'Tư vấn sản phẩm', 'Tôi muốn tìm hiểu thêm về nguồn gốc sản phẩm.', 'new');
INSERT INTO notifications (user_id, title, message, link_url)
VALUES (1, 'Chào mừng', 'Tài khoản đã sẵn sàng.', '/');
INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details)
VALUES (2, 'seed_imported', 'database', 1, 'Tạo dữ liệu khởi tạo ban đầu.');
INSERT INTO settings (setting_key, setting_value, description) VALUES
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

INSERT INTO faq_items (id, category, question, answer, sort_order, is_active) VALUES
    (1, 'Đặt hàng', 'Tôi đặt hàng như thế nào?', 'Chọn sản phẩm và số lượng, thêm vào giỏ hàng, sau đó đăng nhập để xác nhận địa chỉ, phương thức giao hàng và thanh toán. Đơn hàng được tiếp nhận khi website hiển thị xác nhận đặt hàng.', 10, 1),
    (2, 'Đặt hàng', 'Tôi có thể hủy đơn hàng không?', 'Bạn có thể gửi yêu cầu hủy khi đơn còn ở trạng thái chờ xác nhận bằng chức năng trên trang chi tiết đơn. Khi đơn đã chuyển sang bước xử lý khác, khả năng hủy phụ thuộc trạng thái; hãy liên hệ cửa hàng sớm và cung cấp mã đơn.', 20, 1),
    (3, 'Thanh toán', 'Website hỗ trợ phương thức thanh toán nào?', 'Ở bước thanh toán, bạn có thể chọn các phương thức đang được cửa hàng bật: thanh toán khi nhận hàng (COD), chuyển khoản VietQR hoặc VNPay sandbox. Một phương thức có thể không xuất hiện nếu chưa được cấu hình hoặc tạm tắt.', 10, 1),
    (4, 'Thanh toán', 'Đơn VietQR hoặc VNPay giữ hàng trong bao lâu?', 'Đơn thanh toán trực tuyến giữ tồn trong thời hạn hiển thị ở bước thanh toán. Nếu hết thời hạn mà thanh toán chưa hoàn tất, hệ thống giải phóng lượng hàng đã giữ; bạn có thể kiểm tra trạng thái đơn trong tài khoản.', 20, 1),
    (5, 'Giao hàng', 'Phí vận chuyển được tính như thế nào?', 'Phí vận chuyển được xác định theo khu vực nhận hàng và cấu hình hiện hành. Hãy nhập địa chỉ ở bước thanh toán để xem phí cùng điều kiện miễn phí (nếu có) trước khi xác nhận đơn.', 10, 1),
    (6, 'Giao hàng', 'Thời gian giao hàng mất bao lâu?', 'Thời gian giao phụ thuộc địa chỉ nhận, thời tiết và lịch vận chuyển tại từng khu vực; website không cam kết một thời hạn cố định. Nhân viên giao hàng có thể liên hệ để xác nhận thời gian nhận hàng.', 20, 1),
    (7, 'Đổi trả và hoàn tiền', 'Tôi cần làm gì nếu sản phẩm bị hư hỏng hoặc giao sai?', 'Vui lòng kiểm tra sản phẩm khi nhận hàng. Liên hệ trong vòng 24 giờ kể từ khi nhận, kèm mã đơn và hình ảnh hiện trạng. Cửa hàng sẽ xác minh và thống nhất phương án đổi sản phẩm hoặc hoàn tiền phù hợp.', 10, 1),
    (8, 'Đổi trả và hoàn tiền', 'Mọi sản phẩm đều được đổi trả hoặc hoàn tiền không?', 'Yêu cầu được xem xét theo chính sách đổi trả và tình trạng thực tế. Sản phẩm tươi đã sử dụng hoặc bảo quản không theo hướng dẫn có thể không đủ điều kiện, trừ trường hợp pháp luật quy định khác. Nếu cần hỗ trợ, hãy gửi phiếu hỗ trợ kèm mã đơn.', 20, 1),
    (9, 'Truy xuất nguồn gốc', 'Tôi xem thông tin vùng trồng và nông trại ở đâu?', 'Thông tin vùng miền, nông trại và lô hàng được giới thiệu trên trang sản phẩm. Mức độ thông tin truy xuất có thể khác nhau theo từng sản phẩm và lô hàng.', 10, 1),
    (10, 'Truy xuất nguồn gốc', 'Làm sao tra cứu mã lô hoặc mã QR?', 'Nếu sản phẩm có mã QR, hãy dùng camera điện thoại quét mã để mở trang truy xuất. Bạn cũng có thể vào mục Truy xuất nguồn gốc trên website và nhập mã lô khi có thông tin này.', 20, 1),
    (11, 'Flash Sale', 'Điều kiện mua sản phẩm Flash Sale là gì?', 'Giá Flash Sale chỉ áp dụng trong thời gian chương trình còn hiệu lực và khi sản phẩm còn suất. Số lượng mua có thể bị giới hạn theo chương trình; giá và tồn được máy chủ kiểm tra lại khi thêm vào giỏ và đặt hàng.', 10, 1),
    (12, 'Flash Sale', 'Vì sao giá Flash Sale thay đổi hoặc không còn áp dụng?', 'Chương trình có thể kết thúc hoặc hết suất trước khi bạn hoàn tất đặt hàng. Giỏ hàng và đơn hàng được kiểm tra lại theo giá, tồn kho và điều kiện Flash Sale hiện hành.', 20, 1),
    (13, 'Tài khoản', 'Làm sao theo dõi trạng thái đơn hàng?', 'Đăng nhập, mở mục Đơn hàng và chọn đơn cần xem để theo dõi trạng thái, thông tin giao nhận và thanh toán. Nếu cần hỗ trợ về đơn, bạn có thể tạo phiếu hỗ trợ và liên kết đơn hàng.', 10, 1),
    (14, 'Tài khoản', 'Tôi cần thêm trợ giúp thì liên hệ bằng cách nào?', 'Đăng nhập và chọn Hỗ trợ để tạo phiếu, gửi nội dung cùng đơn hàng liên quan nếu có. Nếu chưa đăng nhập hoặc cần hỏi thông tin chung, bạn có thể gửi yêu cầu tại trang Liên hệ.', 20, 1);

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

COMMIT;

-- Support tickets are intentionally not seeded; customers create their own requests after login.
