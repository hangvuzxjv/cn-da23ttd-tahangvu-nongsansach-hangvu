<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/scr/backend/Core/ProductUnitFormatter.php';

if (ProductUnitFormatter::shortLabel('Bó', 300, 'g') !== 'Bó 300g') {
    throw new RuntimeException('Không định dạng đúng nhãn Bó 300g.');
}
if (ProductUnitFormatter::shortLabel('Kg', 1, 'kg') !== 'Kg') {
    throw new RuntimeException('Không định dạng đúng đơn vị Kg.');
}
if (ProductUnitFormatter::shortLabel('Túi', 0.5, 'kg') !== 'Túi 0,5kg') {
    throw new RuntimeException('Không định dạng đúng quy cách thập phân.');
}
if (ProductUnitFormatter::priceLabel(15000, 'Bó 300g') !== '15.000 ₫ / Bó 300g') {
    throw new RuntimeException('Không định dạng đúng nhãn giá.');
}
if (ProductUnitFormatter::referencePriceLabel(15000, 'Bó', 300, 'g') !== '≈ 50.000 ₫/kg') {
    throw new RuntimeException('Không định dạng đúng giá tham khảo theo kg.');
}
if (ProductUnitFormatter::referencePriceLabel(30000, 'Chai', 500, 'ml') !== '≈ 60.000 ₫/lít') {
    throw new RuntimeException('Không định dạng đúng giá tham khảo theo lít.');
}
if (ProductUnitFormatter::referencePriceLabel(15000, 'Kg', 1, 'kg') !== null
    || ProductUnitFormatter::referencePriceLabel(15000, 'Lít', 1, 'l') !== null
    || ProductUnitFormatter::referencePriceLabel(15000, 'Túi', null, null) !== null) {
    throw new RuntimeException('Đã hiện giá tham khảo không phù hợp.');
}
if (ProductUnitFormatter::approximateWeightLabel('Bó 300g', 2) !== '≈ 600g'
    || ProductUnitFormatter::approximateWeightLabel('Túi 0,5kg', 3) !== '≈ 1.500g'
    || ProductUnitFormatter::approximateWeightLabel('Trái', 2) !== null) {
    throw new RuntimeException('Không định dạng đúng khối lượng ước tính.');
}

echo "Product unit formatter tests passed.\n";
