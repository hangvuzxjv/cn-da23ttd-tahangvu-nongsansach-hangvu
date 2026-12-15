<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/scr/backend/Helpers/helpers.php';
require $root . '/scr/backend/Core/ProductUnitFormatter.php';

if (app_utf8_length('Đậu xanh') !== 8 || app_utf8_substr('Đậu xanh', 0, 3) !== 'Đậu') {
    throw new RuntimeException('Không xử lý đúng độ dài và cắt chuỗi UTF-8.');
}
if (catalog_normalized_name('ĐẬU XANH') !== 'dauxanh') {
    throw new RuntimeException('Không chuẩn hóa được tiếng Việt khi thiếu extension.');
}
if (ProductUnitFormatter::approximateWeightLabel('Túi 0,5kg', 3) !== '≈ 1.500g') {
    throw new RuntimeException('Không định dạng đúng khối lượng ước tính.');
}

echo "Search compatibility tests passed.\n";
