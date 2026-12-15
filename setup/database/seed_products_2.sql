-- Additive, repeatable sample catalog seed for the current schema.
-- Run after the regular schema and migrations. Existing rows are not updated or deleted.
-- Uses derived tables and a connection variable; it does not require CREATE TEMPORARY TABLES.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Đặc sản', 'dac-san', 'Nông sản và đặc sản địa phương.', 7, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'dac-san' OR LOWER(name) = LOWER('Đặc sản'));

INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active)
SELECT NULL, 'Combo nông sản', 'combo-nong-san', 'Các giỏ và set phối hợp nhiều nông sản.', 8, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'combo-nong-san' OR LOWER(name) = LOWER('Combo nông sản'));

INSERT INTO farms (name, slug, region_id, address, latitude, longitude, description, status)
SELECT seed_farm.name, seed_farm.slug, region.id, seed_farm.address, seed_farm.latitude, seed_farm.longitude,
       seed_farm.description, 'active'
FROM (
SELECT 'nss-farm-soc-son' AS slug, 'Nông trại rau Sóc Sơn' AS name, 'ha-noi' AS region_slug, 'Sóc Sơn, Thành phố Hà Nội' AS address, 21.2571000 AS latitude, 105.8480000 AS longitude, 'Vùng trồng rau ăn lá và rau gia vị theo mùa.' AS description
UNION ALL
SELECT 'nss-farm-don-duong', 'Nông trại rau Đơn Dương', 'lam-dong', 'Đơn Dương, Lâm Đồng', 11.7505000, 108.5259000, 'Vùng rau củ cao nguyên, thu hoạch theo lứa.'
UNION ALL
SELECT 'nss-farm-iagrai', 'HTX nông sản Ia Grai', 'gia-lai', 'Ia Grai, Gia Lai', 13.9960000, 107.9890000, 'Nông sản và cây trồng vùng đất đỏ Tây Nguyên.'
UNION ALL
SELECT 'nss-farm-vinh-long', 'Vườn trái cây Chợ Lách', 'vinh-long', 'Chợ Lách, Vĩnh Long', 10.2411000, 106.1715000, 'Vườn cây ăn trái miền Tây, chăm sóc theo mùa.'
UNION ALL
SELECT 'nss-farm-thap-muoi', 'HTX nông nghiệp Tháp Mười', 'dong-thap', 'Tháp Mười, Đồng Tháp', 10.5305000, 105.8370000, 'Canh tác rau màu và nông sản từ vùng Đồng Tháp Mười.'
UNION ALL
SELECT 'nss-farm-an-giang', 'Nông trại Tri Tôn', 'an-giang', 'Tri Tôn, An Giang', 10.4140000, 105.0060000, 'Vùng nguyên liệu nông sản và cây ăn trái An Giang.'
UNION ALL
SELECT 'nss-farm-krong-pac', 'HTX nông sản Krông Pắc', 'dak-lak', 'Krông Pắc, Đắk Lắk', 12.7100000, 108.3000000, 'Vùng trồng cây công nghiệp và nông sản cao nguyên.'
UNION ALL
SELECT 'nss-farm-moc-chau', 'Nông trại nông sản Mộc Châu', 'son-la', 'Mộc Châu, Sơn La', 20.8400000, 104.6200000, 'Nông trại vùng cao chuyên rau củ và nông sản theo mùa.'
UNION ALL
SELECT 'nss-farm-dong-goi-vinh-long', 'Trung tâm sơ chế nông sản Vĩnh Long', 'vinh-long', 'Thành phố Vĩnh Long, Vĩnh Long', 10.2530000, 105.9720000, 'Sơ chế và đóng gói các giỏ nông sản phối hợp từ nhiều nông trại.'
UNION ALL
SELECT 'nss-farm-tay-ninh', 'Nông trại dưa hấu Tây Ninh', 'tay-ninh', 'Đức Huệ, Tây Ninh', 10.8820000, 106.2850000, 'Vùng trồng dưa hấu và rau màu theo mùa.'
) AS seed_farm
JOIN regions AS region ON region.slug = seed_farm.region_slug AND region.level = 2 AND region.is_active = 1
WHERE NOT EXISTS (
    SELECT 1 FROM farms AS existing_farm
    WHERE existing_farm.slug = seed_farm.slug OR LOWER(existing_farm.name) = LOWER(seed_farm.name)
);

SELECT CONCAT(',', COALESCE(GROUP_CONCAT(seed_product.slug SEPARATOR ','), ''), ',')
INTO @seed_products_2_pending
FROM (
SELECT 'cai-thia' AS slug, 'Cải thìa' AS name, 'NS2-RAUANLA-001' AS sku
UNION ALL
SELECT 'rau-den', 'Rau dền', 'NS2-RAUANLA-002'
UNION ALL
SELECT 'hung-que', 'Húng quế', 'NS2-RAUANLA-003'
UNION ALL
SELECT 'ngo-ri', 'Ngò rí', 'NS2-RAUANLA-004'
UNION ALL
SELECT 'hanh-la', 'Hành lá', 'NS2-RAUANLA-005'
UNION ALL
SELECT 'bi-xanh', 'Bí xanh', 'NS2-RAUCU-001'
UNION ALL
SELECT 'bau-tuoi', 'Bầu tươi', 'NS2-RAUCU-002'
UNION ALL
SELECT 'muop-huong', 'Mướp hương', 'NS2-RAUCU-003'
UNION ALL
SELECT 'dau-bap-gia-lai', 'Đậu bắp Gia Lai', 'NS2-RAUCU-004'
UNION ALL
SELECT 'ca-tim-vinh-long', 'Cà tím Vĩnh Long', 'NS2-RAUCU-005'
UNION ALL
SELECT 'su-hao-son-la', 'Su hào Sơn La', 'NS2-RAUCU-006'
UNION ALL
SELECT 'cu-cai-trang-son-la', 'Củ cải trắng Sơn La', 'NS2-CU-001'
UNION ALL
SELECT 'sa-tuoi-gia-lai', 'Sả tươi Gia Lai', 'NS2-CU-002'
UNION ALL
SELECT 'mang-cut-vinh-long', 'Măng cụt Vĩnh Long', 'NS2-TRAICAY-001'
UNION ALL
SELECT 'chuoi-gia-la', 'Chuối già Nam Bộ', 'NS2-TRAICAY-002'
UNION ALL
SELECT 'oi-nu-hoang-vinh-long', 'Ổi nữ hoàng Vĩnh Long', 'NS2-TRAICAY-003'
UNION ALL
SELECT 'dua-hau-tay-ninh', 'Dưa hấu Tây Ninh', 'NS2-TRAICAY-004'
UNION ALL
SELECT 'bo-sap-dak-lak', 'Bơ sáp Đắk Lắk', 'NS2-TRAICAY-005'
UNION ALL
SELECT 'dau-den-tay-nguyen', 'Đậu đen xanh lòng Tây Nguyên', 'NS2-GAO-001'
UNION ALL
SELECT 'bap-nep-son-la', 'Bắp nếp Sơn La', 'NS2-GAO-002'
UNION ALL
SELECT 'nam-dui-ga-da-lat', 'Nấm đùi gà Đà Lạt', 'NS2-NAM-001'
UNION ALL
SELECT 'moc-nhi-son-la', 'Mộc nhĩ khô Sơn La', 'NS2-NAM-002'
UNION ALL
SELECT 'mac-ca-dak-lak', 'Mắc ca Đắk Lắk', 'NS2-NAM-003'
UNION ALL
SELECT 'mat-ong-rung-gia-lai', 'Mật ong hoa rừng Gia Lai', 'NS2-DACSAN-001'
UNION ALL
SELECT 'duong-thot-not-an-giang', 'Đường thốt nốt An Giang', 'NS2-DACSAN-002'
UNION ALL
SELECT 'ngo-sen-dong-thap', 'Ngó sen Đồng Tháp', 'NS2-DACSAN-003'
UNION ALL
SELECT 'combo-rau-canh-ca-tuan', 'Combo rau canh cả tuần', 'NS2-COMBO-001'
UNION ALL
SELECT 'gio-trai-cay-mien-tay', 'Giỏ trái cây miền Tây', 'NS2-COMBO-002'
UNION ALL
SELECT 'set-rau-cu-nau-lau', 'Set rau củ nấu lẩu', 'NS2-COMBO-003'
) AS seed_product
WHERE NOT EXISTS (
    SELECT 1 FROM products AS existing_product
    WHERE existing_product.slug = seed_product.slug
       OR LOWER(TRIM(existing_product.name)) = LOWER(TRIM(seed_product.name))
)
AND NOT EXISTS (
    SELECT 1 FROM products AS existing_sku
    WHERE existing_sku.sku = seed_product.sku
);

INSERT INTO products
(category_id, region_id, farm_id, name, slug, sku, unit, sale_unit, pack_size, pack_size_unit,
 price, sale_price, suggested_shelf_life_days, storage_instructions, short_description, season, season_months,
 tags, status, is_featured, total_stock, min_stock, description)
SELECT category.id, region.id, farm.id, seed_product.name, seed_product.slug, seed_product.sku,
       seed_product.unit, seed_product.sale_unit, seed_product.pack_size, seed_product.pack_size_unit,
       seed_product.price, seed_product.sale_price, seed_product.shelf_life_days,
       seed_product.storage_instructions, seed_product.short_description, 'Theo mùa', seed_product.season_months,
       seed_product.tags, 'active', 0, seed_product.stock, 5, seed_product.description
FROM (
SELECT 'cai-thia' AS slug, 'Cải thìa' AS name, 'NS2-RAUANLA-001' AS sku, 'rau-an-la' AS category_slug, 'ha-noi' AS region_slug, 'nss-farm-soc-son' AS farm_slug, 'kg' AS unit, 'Kg' AS sale_unit, 1 AS pack_size, 'kg' AS pack_size_unit, 26000 AS price, 23500 AS sale_price, 6 AS shelf_life_days, '10,11,12,1,2,3' AS season_months, 'Bảo quản ngăn mát, giữ rau khô ráo và dùng trong vài ngày.' AS storage_instructions, 'Cải thìa tươi, bẹ giòn và lá xanh, thu hoạch theo lứa tại Sóc Sơn.' AS short_description, 'Rau được thu hoạch theo mùa, phân loại tại nông trại và đóng gói trong ngày.' AS description, 70 AS stock, 16000 AS average_unit_cost, '/img/products/_fallback/rau-an-la.svg' AS image_url, 'cải thìa,rau ăn lá,rau theo mùa' AS tags
UNION ALL
SELECT 'rau-den', 'Rau dền', 'NS2-RAUANLA-002', 'rau-an-la', 'dong-thap', 'nss-farm-thap-muoi', 'kg', 'Kg', 1, 'kg', 20000, NULL, 5, '3,4,5,6,7,8,9', 'Bảo quản lạnh và rửa ngay trước khi chế biến.', 'Rau dền non, lá tươi, phù hợp nấu canh và dùng trong bữa ăn hằng ngày.', 'Rau dền thu hoạch tại vùng canh tác Đồng Tháp, sơ tuyển và đóng gói theo lô.', 80, 12000, '/img/products/_fallback/rau-an-la.svg', 'rau dền,rau ăn lá,rau nấu canh'
UNION ALL
SELECT 'hung-que', 'Húng quế', 'NS2-RAUANLA-003', 'rau-an-la', 'ha-noi', 'nss-farm-soc-son', 'bó', 'Bó', 300, 'g', 12000, NULL, 4, '3,4,5,6,7,8,9,10', 'Bọc kín, bảo quản ngăn mát và tránh dập lá.', 'Húng quế thơm, bó nhỏ tiện dùng cho món cuốn, phở và món xào.', 'Rau gia vị được cắt tươi theo đơn và đóng thành bó khoảng 300 g.', 65, 7000, '/img/products/_fallback/rau-an-la.svg', 'húng quế,rau thơm,rau gia vị'
UNION ALL
SELECT 'ngo-ri', 'Ngò rí', 'NS2-RAUANLA-004', 'rau-an-la', 'vinh-long', 'nss-farm-vinh-long', 'bó', 'Bó', 300, 'g', 14000, NULL, 4, '10,11,12,1,2,3,4', 'Bảo quản ngăn mát, giữ lá khô và dùng sớm sau khi mở.', 'Ngò rí tươi, mùi thơm dịu, thường dùng làm rau nêm và trang trí món ăn.', 'Ngò rí được thu hoạch theo lứa tại vườn, bó gọn và chuyển về điểm sơ chế.', 60, 8000, '/img/products/_fallback/rau-an-la.svg', 'ngò rí,rau thơm,rau gia vị'
UNION ALL
SELECT 'hanh-la', 'Hành lá', 'NS2-RAUANLA-005', 'rau-an-la', 'lam-dong', 'nss-farm-don-duong', 'bó', 'Bó', 300, 'g', 16000, NULL, 5, '10,11,12,1,2,3,4', 'Bảo quản lạnh, cắt bỏ phần dập trước khi chế biến.', 'Hành lá thân non, mùi thơm rõ, dùng làm rau nêm cho nhiều món ăn.', 'Hành được thu hoạch tại vùng rau Đơn Dương và đóng bó khoảng 300 g.', 60, 9500, '/img/products/_fallback/rau-an-la.svg', 'hành lá,rau thơm,rau gia vị'
UNION ALL
SELECT 'bi-xanh', 'Bí xanh', 'NS2-RAUCU-001', 'rau-cu-qua', 'ha-noi', 'nss-farm-soc-son', 'kg', 'Kg', 1, 'kg', 22000, NULL, 30, '10,11,12,1,2,3,4', 'Để nơi thoáng mát; bí đã cắt cần bọc kín và giữ lạnh.', 'Bí xanh vỏ mỏng, ruột chắc, thích hợp nấu canh và hấp.', 'Bí được thu hoạch khi quả đạt độ già phù hợp, phân loại tại vùng trồng Sóc Sơn.', 70, 13000, '/img/products/_fallback/rau-cu-qua.svg', 'bí xanh,bí đao,rau củ quả'
UNION ALL
SELECT 'bau-tuoi', 'Bầu tươi', 'NS2-RAUCU-002', 'rau-cu-qua', 'lam-dong', 'nss-farm-don-duong', 'kg', 'Kg', 1, 'kg', 20000, NULL, 7, '3,4,5,6,7,8,9,10', 'Bảo quản ngăn mát; dùng sớm sau khi cắt quả.', 'Bầu non, ruột mềm và vị thanh, phù hợp nấu canh hoặc luộc.', 'Bầu được thu hoạch theo lứa, lựa quả vừa độ non và chuyển về sơ chế trong ngày.', 65, 12000, '/img/products/_fallback/rau-cu-qua.svg', 'bầu,rau củ quả,nấu canh'
UNION ALL
SELECT 'muop-huong', 'Mướp hương', 'NS2-RAUCU-003', 'rau-cu-qua', 'dong-thap', 'nss-farm-thap-muoi', 'kg', 'Kg', 1, 'kg', 28000, 25000, 6, '4,5,6,7,8,9,10', 'Bảo quản mát, tránh đè dập và dùng trong vài ngày.', 'Mướp hương non, thơm nhẹ, thích hợp nấu canh và xào.', 'Mướp được hái khi quả còn non, kiểm tra ngoại quan và đóng gói theo ngày thu hoạch.', 65, 17000, '/img/products/_fallback/rau-cu-qua.svg', 'mướp,mướp hương,rau củ quả'
UNION ALL
SELECT 'dau-bap-gia-lai', 'Đậu bắp Gia Lai', 'NS2-RAUCU-004', 'rau-cu-qua', 'gia-lai', 'nss-farm-iagrai', 'kg', 'Kg', 1, 'kg', 32000, NULL, 5, '4,5,6,7,8,9,10', 'Bảo quản ngăn mát, rửa và cắt cuống ngay trước khi nấu.', 'Đậu bắp xanh non, quả đều, phù hợp luộc, xào hoặc nấu canh chua.', 'Đậu bắp được thu hoạch theo lứa tại Gia Lai và đóng gói sau khi phân loại.', 55, 19500, '/img/products/_fallback/rau-cu-qua.svg', 'đậu bắp,rau củ quả'
UNION ALL
SELECT 'ca-tim-vinh-long', 'Cà tím Vĩnh Long', 'NS2-RAUCU-005', 'rau-cu-qua', 'vinh-long', 'nss-farm-vinh-long', 'kg', 'Kg', 1, 'kg', 35000, NULL, 7, '3,4,5,6,7,8,9', 'Bảo quản mát, tránh làm trầy vỏ và dùng sớm sau khi cắt.', 'Cà tím vỏ bóng, ruột chắc, hợp món nướng, kho và xào.', 'Cà tím được chọn theo kích cỡ, thu hoạch và đóng gói tại vườn ở Vĩnh Long.', 55, 21000, '/img/products/_fallback/rau-cu-qua.svg', 'cà tím,rau củ quả'
UNION ALL
SELECT 'su-hao-son-la', 'Su hào Sơn La', 'NS2-RAUCU-006', 'rau-cu-qua', 'son-la', 'nss-farm-moc-chau', 'kg', 'Kg', 1, 'kg', 25000, NULL, 14, '10,11,12,1,2,3', 'Để ngăn mát, bỏ lá trước khi bảo quản lâu hơn.', 'Su hào củ non, giòn ngọt, có thể luộc, xào hoặc nấu canh.', 'Su hào được thu hoạch theo mùa ở vùng cao Sơn La và phân loại theo kích cỡ.', 60, 15000, '/img/products/_fallback/rau-cu-qua.svg', 'su hào,rau củ quả,Sơn La'
UNION ALL
SELECT 'cu-cai-trang-son-la', 'Củ cải trắng Sơn La', 'NS2-CU-001', 'cu-than-cu', 'son-la', 'nss-farm-moc-chau', 'kg', 'Kg', 1, 'kg', 18000, NULL, 35, '10,11,12,1,2,3', 'Để nơi mát hoặc ngăn mát, tránh ánh nắng trực tiếp.', 'Củ cải trắng chắc ruột, vị dịu, dùng nấu canh, muối hoặc hầm.', 'Củ cải được thu hoạch khi củ đạt kích thước phù hợp, đất được làm sạch trước khi đóng gói.', 70, 10500, '/img/products/_fallback/cu-than-cu.svg', 'củ cải trắng,củ và thân củ,Sơn La'
UNION ALL
SELECT 'sa-tuoi-gia-lai', 'Sả tươi Gia Lai', 'NS2-CU-002', 'cu-than-cu', 'gia-lai', 'nss-farm-iagrai', 'bó', 'Bó', 300, 'g', 25000, NULL, 30, '1,2,3,4,5,6,7,8,9,10,11,12', 'Để nơi khô thoáng; phần đã cắt nên bọc kín và giữ lạnh.', 'Sả tươi thơm, thân chắc, phù hợp làm gia vị cho món kho, nướng và nước dùng.', 'Sả được làm sạch đất, phân loại và bó theo trọng lượng khoảng 300 g.', 55, 15000, '/img/products/_fallback/cu-than-cu.svg', 'sả,sả tươi,gia vị'
UNION ALL
SELECT 'mang-cut-vinh-long', 'Măng cụt Vĩnh Long', 'NS2-TRAICAY-001', 'trai-cay', 'vinh-long', 'nss-farm-vinh-long', 'kg', 'Kg', 1, 'kg', 85000, 75000, 10, '5,6,7,8', 'Bảo quản mát, không rửa trước khi cất và dùng khi quả còn tươi.', 'Măng cụt chín tự nhiên, vỏ nguyên vẹn, ruột trắng và vị ngọt dịu.', 'Măng cụt được chọn theo độ chín và thu hoạch theo mùa tại vườn miền Tây.', 35, 52000, '/img/products/_fallback/trai-cay-demo.svg', 'măng cụt,trái cây theo mùa,Vĩnh Long'
UNION ALL
SELECT 'chuoi-gia-la', 'Chuối già Nam Bộ', 'NS2-TRAICAY-002', 'trai-cay', 'an-giang', 'nss-farm-an-giang', 'kg', 'Kg', 1, 'kg', 24000, NULL, 10, '1,2,3,4,5,6,7,8,9,10,11,12', 'Để nơi thoáng mát; chỉ làm lạnh khi chuối đã chín.', 'Chuối già Nam Bộ quả đều, vị ngọt thơm, phù hợp ăn tươi hoặc chế biến.', 'Chuối được thu hoạch khi đủ độ già và để chín tự nhiên theo yêu cầu đóng gói.', 60, 14500, '/img/products/_fallback/trai-cay-demo.svg', 'chuối,chuối già,trái cây'
UNION ALL
SELECT 'oi-nu-hoang-vinh-long', 'Ổi nữ hoàng Vĩnh Long', 'NS2-TRAICAY-003', 'trai-cay', 'vinh-long', 'nss-farm-vinh-long', 'kg', 'Kg', 1, 'kg', 32000, NULL, 8, '1,2,3,4,5,6,7,8,9,10,11,12', 'Bảo quản ngăn mát, tránh để quả bị dập.', 'Ổi nữ hoàng giòn, thơm nhẹ, được chọn quả nguyên vẹn theo lô.', 'Ổi được thu hoạch tại vườn Vĩnh Long, phân loại và đóng gói trong ngày.', 50, 19000, '/img/products/_fallback/trai-cay-demo.svg', 'ổi nữ hoàng,ổi,trái cây'
UNION ALL
SELECT 'dua-hau-tay-ninh', 'Dưa hấu Tây Ninh', 'NS2-TRAICAY-004', 'trai-cay', 'tay-ninh', 'nss-farm-tay-ninh', 'kg', 'Kg', 1, 'kg', 22000, NULL, 12, '3,4,5,6,7,8', 'Để nơi thoáng mát; dưa đã bổ cần bọc kín và giữ lạnh.', 'Dưa hấu ruột đỏ, vị ngọt mát, quả được chọn theo độ chín.', 'Dưa hấu được thu hoạch tại vùng trồng Tây Ninh và vận chuyển nguyên quả.', 55, 13000, '/img/products/_fallback/trai-cay-demo.svg', 'dưa hấu,trái cây theo mùa,Tây Ninh'
UNION ALL
SELECT 'bo-sap-dak-lak', 'Bơ sáp Đắk Lắk', 'NS2-TRAICAY-005', 'trai-cay', 'dak-lak', 'nss-farm-krong-pac', 'kg', 'Kg', 1, 'kg', 68000, 59000, 8, '5,6,7,8,9', 'Để nhiệt độ phòng cho chín; bảo quản lạnh sau khi quả mềm.', 'Bơ sáp dẻo béo, thu hái khi quả đủ già để chín tự nhiên.', 'Bơ được lựa quả nguyên vẹn tại vùng trồng Đắk Lắk và đóng gói theo lô.', 40, 41000, '/img/products/_fallback/trai-cay-demo.svg', 'bơ sáp,bơ,trái cây theo mùa'
UNION ALL
SELECT 'dau-den-tay-nguyen', 'Đậu đen xanh lòng Tây Nguyên', 'NS2-GAO-001', 'gao-ngu-coc-va-dau-hat', 'dak-lak', 'nss-farm-krong-pac', 'túi 500g', 'Túi', 500, 'g', 48000, NULL, 240, '6,7,8,9,10,11,12', 'Đậy kín sau khi mở, để nơi khô ráo và tránh côn trùng.', 'Đậu đen xanh lòng đã làm sạch, đóng túi 500 g tiện sử dụng.', 'Đậu được sàng loại tạp chất và đóng gói theo khối lượng tịnh 500 g.', 60, 29000, '/img/products/_fallback/gao-ngu-coc-demo.svg', 'đậu đen,đậu hạt,ngũ cốc'
UNION ALL
SELECT 'bap-nep-son-la', 'Bắp nếp Sơn La', 'NS2-GAO-002', 'gao-ngu-coc-va-dau-hat', 'son-la', 'nss-farm-moc-chau', 'túi 1kg', 'Túi', 1, 'kg', 28000, NULL, 180, '4,5,6,7,8,9', 'Bảo quản kín, khô thoáng; sau khi mở túi nên dùng sớm.', 'Bắp nếp hạt khô, thơm, phù hợp nấu xôi hoặc làm món ăn gia đình.', 'Bắp được phơi và tuyển hạt, đóng túi 1 kg từ vùng nguyên liệu Sơn La.', 55, 16500, '/img/products/_fallback/gao-ngu-coc-demo.svg', 'bắp nếp,bắp,ngũ cốc'
UNION ALL
SELECT 'nam-dui-ga-da-lat', 'Nấm đùi gà Đà Lạt', 'NS2-NAM-001', 'nam-hat-cong-nghiep', 'lam-dong', 'nss-farm-don-duong', 'khay 300g', 'Khay', 300, 'g', 28000, NULL, 5, '1,2,3,4,5,6,7,8,9,10,11,12', 'Bảo quản ngăn mát, không rửa trước khi cất.', 'Nấm đùi gà thân chắc, đóng khay 300 g, tiện chế biến món xào và nướng.', 'Nấm được thu hái theo lứa, kiểm tra ngoại quan và đóng khay tại vùng Đà Lạt.', 45, 17000, '/img/products/_fallback/nam-hat-cong-nghiep.svg', 'nấm đùi gà,nấm tươi,Đà Lạt'
UNION ALL
SELECT 'moc-nhi-son-la', 'Mộc nhĩ khô Sơn La', 'NS2-NAM-002', 'nam-hat-cong-nghiep', 'son-la', 'nss-farm-moc-chau', 'túi 100g', 'Túi', 100, 'g', 45000, NULL, 365, '8,9,10,11,12', 'Đậy kín, để nơi khô ráo và tránh ánh nắng trực tiếp.', 'Mộc nhĩ khô đã làm sạch, đóng túi 100 g, dễ ngâm và sơ chế.', 'Mộc nhĩ được sơ tuyển, sấy khô và đóng gói theo khối lượng tịnh 100 g.', 50, 26000, '/img/products/_fallback/nam-hat-cong-nghiep.svg', 'mộc nhĩ,nấm khô,nấm'
UNION ALL
SELECT 'mac-ca-dak-lak', 'Mắc ca Đắk Lắk', 'NS2-NAM-003', 'nam-hat-cong-nghiep', 'dak-lak', 'nss-farm-krong-pac', 'túi 500g', 'Túi', 500, 'g', 185000, NULL, 365, '9,10,11,12', 'Bảo quản kín, khô mát; sau khi mở túi nên đóng kín miệng.', 'Mắc ca tuyển chọn, đóng túi 500 g, dùng làm món ăn nhẹ hoặc chế biến.', 'Hạt mắc ca được phân loại và đóng gói tại vùng nguyên liệu Đắk Lắk.', 35, 118000, '/img/products/_fallback/nam-hat-cong-nghiep.svg', 'mắc ca,hạt dinh dưỡng,Đắk Lắk'
UNION ALL
SELECT 'mat-ong-rung-gia-lai', 'Mật ong hoa rừng Gia Lai', 'NS2-DACSAN-001', 'dac-san', 'gia-lai', 'nss-farm-iagrai', 'chai 500g', 'Chai', 500, 'g', 195000, NULL, 365, '1,2,3,4,5,6,7,8,9,10,11,12', 'Đậy kín nắp, để nơi khô mát và tránh ánh nắng trực tiếp.', 'Mật ong đóng chai 500 g, thích hợp dùng pha uống và chế biến món ăn.', 'Sản phẩm được đóng chai theo lô tại vùng Gia Lai. Thông tin này không thay thế chứng nhận kiểm định riêng của sản phẩm.', 30, 118000, '/img/placeholder-spices.svg', 'mật ong,đặc sản,Gia Lai'
UNION ALL
SELECT 'duong-thot-not-an-giang', 'Đường thốt nốt An Giang', 'NS2-DACSAN-002', 'dac-san', 'an-giang', 'nss-farm-an-giang', 'túi 500g', 'Túi', 500, 'g', 55000, NULL, 180, '1,2,3,4,5,6,7,8,9,10,11,12', 'Để nơi khô ráo, đóng kín túi sau khi mở.', 'Đường thốt nốt đóng túi 500 g, vị ngọt thơm, dùng nấu ăn và pha chế.', 'Đường được đóng gói theo khối lượng tịnh 500 g từ vùng nguyên liệu An Giang.', 45, 33000, '/img/placeholder-spices.svg', 'đường thốt nốt,đặc sản,An Giang'
UNION ALL
SELECT 'ngo-sen-dong-thap', 'Ngó sen Đồng Tháp', 'NS2-DACSAN-003', 'dac-san', 'dong-thap', 'nss-farm-thap-muoi', 'túi 500g', 'Túi', 500, 'g', 28000, NULL, 5, '6,7,8,9,10', 'Bảo quản lạnh, giữ kín và dùng sớm sau khi mở túi.', 'Ngó sen tươi sơ chế, đóng túi 500 g, thích hợp làm gỏi và nấu canh.', 'Ngó sen được làm sạch và đóng gói theo lô tại vùng Đồng Tháp Mười.', 50, 16000, '/img/products/_fallback/rau-cu-qua.svg', 'ngó sen,đặc sản Đồng Tháp,rau củ'
UNION ALL
SELECT 'combo-rau-canh-ca-tuan', 'Combo rau canh cả tuần', 'NS2-COMBO-001', 'combo-nong-san', 'vinh-long', 'nss-farm-dong-goi-vinh-long', 'giỏ', 'Giỏ', 1, 'giỏ', 49500, NULL, 4, '1,2,3,4,5,6,7,8,9,10,11,12', 'Bảo quản ngăn mát, tách và dùng rau lá trước; dùng trong vài ngày.', 'Giỏ phối hợp rau muống, cải xanh, cải ngọt và hành lá, giá thấp hơn mua lẻ.', 'Gợi ý thành phần: 1 kg rau muống, 500 g cải xanh, 500 g cải ngọt và 1 bó hành lá. Thành phần có thể thay đổi theo mùa; giỏ được đóng gói tại điểm sơ chế Vĩnh Long.', 25, 30000, '/img/product-placeholder.svg', 'combo,rau ăn lá,giỏ rau'
UNION ALL
SELECT 'gio-trai-cay-mien-tay', 'Giỏ trái cây miền Tây', 'NS2-COMBO-002', 'combo-nong-san', 'vinh-long', 'nss-farm-dong-goi-vinh-long', 'giỏ', 'Giỏ', 1, 'giỏ', 89500, NULL, 5, '1,2,3,4,5,6,7,8,9,10,11,12', 'Bảo quản mát; tách trái chín và dùng trước.', 'Giỏ phối hợp chuối, ổi, dưa hấu và dừa, tiết kiệm hơn khi mua từng món.', 'Gợi ý thành phần: 1 kg chuối, 1 kg ổi, 1 kg dưa hấu và 1 trái dừa. Thành phần có thể thay đổi theo mùa và tình trạng thu hoạch; giỏ được đóng gói tại điểm sơ chế Vĩnh Long.', 20, 57000, '/img/product-placeholder.svg', 'combo,trái cây,giỏ trái cây miền Tây'
UNION ALL
SELECT 'set-rau-cu-nau-lau', 'Set rau củ nấu lẩu', 'NS2-COMBO-003', 'combo-nong-san', 'vinh-long', 'nss-farm-dong-goi-vinh-long', 'set', 'Set', 1, 'set', 62500, NULL, 4, '1,2,3,4,5,6,7,8,9,10,11,12', 'Bảo quản lạnh, dùng rau củ tươi sớm sau khi nhận.', 'Set gồm cà chua, cà tím, đậu bắp và bí xanh, giá thấp hơn mua lẻ.', 'Gợi ý thành phần: 500 g cà chua, 500 g cà tím, 500 g đậu bắp và 1 kg bí xanh. Thành phần có thể thay đổi theo mùa; set được đóng gói tại điểm sơ chế Vĩnh Long.', 25, 38000, '/img/product-placeholder.svg', 'combo,rau củ,nấu lẩu'
) AS seed_product
JOIN categories AS category ON category.slug = seed_product.category_slug AND category.is_active = 1
JOIN regions AS region ON region.slug = seed_product.region_slug AND region.level = 2 AND region.is_active = 1
JOIN farms AS farm ON farm.slug = seed_product.farm_slug AND farm.region_id = region.id AND farm.status = 'active'
WHERE LOCATE(CONCAT(',', seed_product.slug, ','), @seed_products_2_pending) > 0
  AND NOT EXISTS (
      SELECT 1 FROM products AS existing_product
      WHERE existing_product.slug = seed_product.slug
         OR LOWER(TRIM(existing_product.name)) = LOWER(TRIM(seed_product.name))
         OR existing_product.sku = seed_product.sku
  );

INSERT INTO product_images (product_id, image_url, alt_text, sort_order, is_primary)
SELECT product.id,
       CASE category.slug
           WHEN 'rau-an-la' THEN '/img/products/_fallback/rau-an-la.svg'
           WHEN 'rau-cu-qua' THEN '/img/products/_fallback/rau-cu-qua.svg'
           WHEN 'cu-than-cu' THEN '/img/products/_fallback/cu-than-cu.svg'
           WHEN 'trai-cay' THEN '/img/products/_fallback/trai-cay-demo.svg'
           WHEN 'gao-ngu-coc-va-dau-hat' THEN '/img/products/_fallback/gao-ngu-coc-demo.svg'
           WHEN 'nam-hat-cong-nghiep' THEN '/img/products/_fallback/nam-hat-cong-nghiep.svg'
           WHEN 'dac-san' THEN '/img/placeholder-spices.svg'
           WHEN 'combo-nong-san' THEN '/img/product-placeholder.svg'
       END,
       CONCAT(product.name, ' - hình minh họa'), 1, 1
FROM products AS product
JOIN categories AS category ON category.id = product.category_id
WHERE LOCATE(CONCAT(',', product.slug, ','), @seed_products_2_pending) > 0
  AND NOT EXISTS (
      SELECT 1 FROM product_images AS existing_image
      WHERE existing_image.product_id = product.id
        AND existing_image.image_url = CASE category.slug
           WHEN 'rau-an-la' THEN '/img/products/_fallback/rau-an-la.svg'
           WHEN 'rau-cu-qua' THEN '/img/products/_fallback/rau-cu-qua.svg'
           WHEN 'cu-than-cu' THEN '/img/products/_fallback/cu-than-cu.svg'
           WHEN 'trai-cay' THEN '/img/products/_fallback/trai-cay-demo.svg'
           WHEN 'gao-ngu-coc-va-dau-hat' THEN '/img/products/_fallback/gao-ngu-coc-demo.svg'
           WHEN 'nam-hat-cong-nghiep' THEN '/img/products/_fallback/nam-hat-cong-nghiep.svg'
           WHEN 'dac-san' THEN '/img/placeholder-spices.svg'
           WHEN 'combo-nong-san' THEN '/img/product-placeholder.svg'
        END
  );

INSERT INTO product_batches
(product_id, farm_id, batch_code, qr_token, harvested_at, packed_at, expires_at,
 quantity_received, quantity_remaining, average_unit_cost, inspection_result, inspection_notes, status)
SELECT product.id, product.farm_id,
       CONCAT('NS-', DATE_FORMAT(CURDATE(), '%y%m'), '-', UPPER(product.sku), '-001'),
       SHA2(CONCAT('seed_products_2:', product.slug), 256),
       DATE_SUB(CURDATE(), INTERVAL 1 DAY), CURDATE(),
       DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 1 DAY), INTERVAL product.suggested_shelf_life_days DAY),
       product.total_stock, product.total_stock,
       CASE product.sku
           WHEN 'NS2-RAUANLA-001' THEN 16000
           WHEN 'NS2-RAUANLA-002' THEN 12000
           WHEN 'NS2-RAUANLA-003' THEN 7000
           WHEN 'NS2-RAUANLA-004' THEN 8000
           WHEN 'NS2-RAUANLA-005' THEN 9500
           WHEN 'NS2-RAUCU-001' THEN 13000
           WHEN 'NS2-RAUCU-002' THEN 12000
           WHEN 'NS2-RAUCU-003' THEN 17000
           WHEN 'NS2-RAUCU-004' THEN 19500
           WHEN 'NS2-RAUCU-005' THEN 21000
           WHEN 'NS2-RAUCU-006' THEN 15000
           WHEN 'NS2-CU-001' THEN 10500
           WHEN 'NS2-CU-002' THEN 15000
           WHEN 'NS2-TRAICAY-001' THEN 52000
           WHEN 'NS2-TRAICAY-002' THEN 14500
           WHEN 'NS2-TRAICAY-003' THEN 19000
           WHEN 'NS2-TRAICAY-004' THEN 13000
           WHEN 'NS2-TRAICAY-005' THEN 41000
           WHEN 'NS2-GAO-001' THEN 29000
           WHEN 'NS2-GAO-002' THEN 16500
           WHEN 'NS2-NAM-001' THEN 17000
           WHEN 'NS2-NAM-002' THEN 26000
           WHEN 'NS2-NAM-003' THEN 118000
           WHEN 'NS2-DACSAN-001' THEN 118000
           WHEN 'NS2-DACSAN-002' THEN 33000
           WHEN 'NS2-DACSAN-003' THEN 16000
           WHEN 'NS2-COMBO-001' THEN 30000
           WHEN 'NS2-COMBO-002' THEN 57000
           WHEN 'NS2-COMBO-003' THEN 38000
           ELSE ROUND(product.price * 0.6 / 500) * 500
       END,
       'passed', 'Lô dữ liệu mẫu: kiểm định đạt.', 'selling'
FROM products AS product
WHERE LOCATE(CONCAT(',', product.slug, ','), @seed_products_2_pending) > 0
  AND NOT EXISTS (
      SELECT 1 FROM product_batches AS existing_batch
      WHERE existing_batch.batch_code = CONCAT('NS-', DATE_FORMAT(CURDATE(), '%y%m'), '-', UPPER(product.sku), '-001')
         OR existing_batch.qr_token = SHA2(CONCAT('seed_products_2:', product.slug), 256)
  );

INSERT INTO warehouse_receipts (receipt_no, supplier_name, supplier_farm_id, received_at, status, confirmed_at, notes)
SELECT CONCAT('SEED2-', DATE_FORMAT(CURDATE(), '%Y%m%d')), 'Nhiều nông trại mẫu', NULL, NOW(), 'received', NOW(),
       'Phiếu nhập lô dữ liệu mẫu từ seed_products_2.sql.'
WHERE CHAR_LENGTH(@seed_products_2_pending) > 2
AND NOT EXISTS (
    SELECT 1 FROM warehouse_receipts
    WHERE receipt_no = CONCAT('SEED2-', DATE_FORMAT(CURDATE(), '%Y%m%d'))
);

INSERT INTO warehouse_receipt_items (receipt_id, batch_id, quantity, unit_cost)
SELECT receipt.id, batch.id, batch.quantity_received, batch.average_unit_cost
FROM products AS product
JOIN product_batches AS batch
  ON batch.product_id = product.id
 AND batch.batch_code = CONCAT('NS-', DATE_FORMAT(CURDATE(), '%y%m'), '-', UPPER(product.sku), '-001')
JOIN warehouse_receipts AS receipt
  ON receipt.receipt_no = CONCAT('SEED2-', DATE_FORMAT(CURDATE(), '%Y%m%d'))
WHERE LOCATE(CONCAT(',', product.slug, ','), @seed_products_2_pending) > 0
  AND NOT EXISTS (
      SELECT 1 FROM warehouse_receipt_items AS existing_item
      WHERE existing_item.receipt_id = receipt.id AND existing_item.batch_id = batch.id
  );

INSERT INTO inventory_movements
(product_id, batch_id, movement_type, quantity, reference_type, reference_id, notes, unit_cost, balance_after)
SELECT batch.product_id, batch.id, 'in', batch.quantity_received, 'warehouse_receipt', receipt.id,
       'Nhập lô mẫu seed_products_2.sql.', batch.average_unit_cost, batch.quantity_remaining
FROM products AS product
JOIN product_batches AS batch
  ON batch.product_id = product.id
 AND batch.batch_code = CONCAT('NS-', DATE_FORMAT(CURDATE(), '%y%m'), '-', UPPER(product.sku), '-001')
JOIN warehouse_receipts AS receipt
  ON receipt.receipt_no = CONCAT('SEED2-', DATE_FORMAT(CURDATE(), '%Y%m%d'))
WHERE LOCATE(CONCAT(',', product.slug, ','), @seed_products_2_pending) > 0
  AND NOT EXISTS (
      SELECT 1 FROM inventory_movements AS existing_movement
      WHERE existing_movement.batch_id = batch.id
        AND existing_movement.movement_type = 'in'
        AND existing_movement.reference_type = 'warehouse_receipt'
        AND existing_movement.reference_id = receipt.id
  );

COMMIT;
