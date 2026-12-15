<nav aria-label="breadcrumb"><ol class="breadcrumb"><?php foreach ($breadcrumbs as $crumb): ?><li class="breadcrumb-item"><?php if ($crumb['url']): ?><a href="<?= e(url($crumb['url'])) ?>"><?= e($crumb['name']) ?></a><?php else: ?><?= e($crumb['name']) ?><?php endif; ?></li><?php endforeach; ?></ol></nav>
<?php
$defaultImage = '/public/images/no-image.svg';
$mainImage = $images[0] ?? ['image_url' => $defaultImage, 'alt_text' => $product['name']];
$certificateParts = [];
foreach ([$product['certifications'] ?? '', $product['farm_certifications'] ?? ''] as $certificate) {
    foreach (preg_split('/[,;·]+/u', (string) $certificate) as $part) {
        $part = trim(preg_replace(['/\s*theo hồ sơ nông trại\s*/iu', '/\(\s*\)/u'], '', $part) ?? '');
        if ($part !== '' && !in_array(mb_strtolower($part, 'UTF-8'), array_map(static fn (string $value): string => mb_strtolower($value, 'UTF-8'), $certificateParts), true)) {
            $certificateParts[] = $part;
        }
    }
}
$reviewAverage = (float) ($reviewSummary['average_rating'] ?? 0);
$reviewStarCount = max(0, min(5, (int) round($reviewAverage)));
$priceVnd = (int) PricingService::moneyToVnd((string) $product['price']);
$saleVnd = $product['sale_price'] !== null ? (int) PricingService::moneyToVnd((string) $product['sale_price']) : 0;
$discountPercent = ($saleVnd > 0 && $priceVnd > $saleVnd) ? (int) round(($priceVnd - $saleVnd) * 100 / $priceVnd) : 0;
$stockClass = $stockStatus === 'Hết hàng' ? 'is-empty' : ($stockStatus === 'Sắp hết hàng' ? 'is-low' : '');
$saleUnit = trim((string) ($product['sale_unit'] ?? ''));
$unitName = $saleUnit !== '' ? $saleUnit : (string) $product['unit'];
$unitLabel = ProductUnitFormatter::shortLabel(
    $unitName,
    $saleUnit !== '' && $product['pack_size'] !== null ? (float) $product['pack_size'] : null,
    $saleUnit !== '' ? ($product['pack_size_unit'] ?? null) : null
);
$quantityUnitName = mb_strtolower($unitName, 'UTF-8');
$isKgProduct = $quantityUnitName === 'kg';
$quantityStep = 1;
$packSize = $saleUnit !== '' && $product['pack_size'] !== null ? (float) $product['pack_size'] : null;
$packSizeUnit = $saleUnit !== '' ? ($product['pack_size_unit'] ?? null) : null;
$packSizeLabel = $packSize !== null && $packSizeUnit !== null
    ? trim(ProductUnitFormatter::shortLabel('', $packSize, (string) $packSizeUnit))
    : '';
$regularPrice = $product['sale_price'] !== null && PricingService::moneyToVnd((string) $product['sale_price']) > 0
    ? $product['sale_price']
    : $product['price'];
$unitPriceVnd = (int) PricingService::moneyToVnd((string) $regularPrice);
$quantityHelp = $packSizeLabel !== ''
    ? 'Mỗi ' . $quantityUnitName . ': ' . $packSizeLabel
    : 'Bước ' . $quantityStep . ' ' . $quantityUnitName;
$weightPerUnitGrams = $packSize !== null && in_array($packSizeUnit, ['g', 'kg'], true)
    ? $packSize * ($packSizeUnit === 'kg' ? 1000 : 1)
    : null;
$referencePrice = ProductUnitFormatter::referencePriceLabel(
    $flashSale ? $flashSale['sale_price'] : $regularPrice,
    $unitName,
    $packSize,
    $packSizeUnit
);
$regularPriceParts = explode(' / ', ProductUnitFormatter::priceLabel((float) $regularPrice, $unitLabel), 2);
$flashSalePriceParts = $flashSale
    ? explode(' / ', ProductUnitFormatter::priceLabel((float) $flashSale['sale_price'], $unitLabel), 2)
    : [];
$flashSaleUnitPriceVnd = $flashSale ? (int) PricingService::moneyToVnd((string) $flashSale['sale_price']) : 0;
$flashSaleDiscountPercent = $flashSaleUnitPriceVnd > 0 && $unitPriceVnd > $flashSaleUnitPriceVnd
    ? (int) round(($unitPriceVnd - $flashSaleUnitPriceVnd) * 100 / $unitPriceVnd)
    : 0;
$flashSaleRemaining = $flashSale ? max(0, (int) $flashSale['remaining']) : 0;
$flashSaleUserRemaining = $flashSale ? max(0, (int) $flashSale['user_remaining']) : 0;
$flashSaleMaxBuyQuantity = $flashSale
    ? min($flashSaleRemaining, $flashSaleUserRemaining, (int) $product['actual_stock'])
    : 0;
$flashSaleSoldPercent = $flashSale && (int) $flashSale['quota'] > 0
    ? min(100, (int) round((int) $flashSale['sold_quantity'] * 100 / (int) $flashSale['quota']))
    : 0;
$flashSaleNearSoldOut = $flashSale && (int) $flashSale['quota'] > 0
    && (int) $flashSale['sold_quantity'] / (int) $flashSale['quota'] > .8;
$flashSaleUnavailableReason = '';
if ($flashSale && $flashSaleRemaining < 1) {
    $flashSaleUnavailableReason = 'Flash Sale đã hết suất.';
} elseif ($flashSale && (int) $product['actual_stock'] < 1) {
    $flashSaleUnavailableReason = 'Sản phẩm hiện đã hết hàng.';
} elseif ($flashSale && $flashSaleLoggedIn && $flashSaleUserRemaining < 1) {
    $flashSaleUnavailableReason = 'Bạn đã đạt giới hạn mua Flash Sale.';
} elseif ($flashSale && $flashSaleLoggedIn && $flashSaleMaxBuyQuantity < 1) {
    $flashSaleUnavailableReason = 'Bạn không còn số lượng Flash Sale có thể đặt.';
}
$flashSaleCanPurchase = $flashSale
    && $flashSaleLoggedIn
    && $flashSaleUnavailableReason === ''
    && $flashSaleMaxBuyQuantity > 0;
$preferredBatch = $traceBatches[0] ?? null;
$formatBatchDate = static function ($value): string {
    if (!is_string($value) || trim($value) === '') {
        return 'Chưa cập nhật';
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? 'Chưa cập nhật' : date('d/m/Y', $timestamp);
};
?>
<div class="product-detail-layout mb-5">
    <div class="product-detail-gallery">
        <div class="product-detail-media">
            <div class="product-detail-image-frame"><img id="productMainImage" class="product-detail-image" src="<?= e(asset($mainImage['image_url'] ?: $defaultImage)) ?>"<?= product_image_fallback_attributes() ?> alt="<?= e($mainImage['alt_text'] ?: $product['name']) ?>"></div>
            <?php if (count($images) > 1): ?><div class="product-gallery"><?php foreach ($images as $image): ?><button class="btn p-0 border product-gallery-thumb" type="button" aria-label="Xem ảnh <?= e($image['alt_text'] ?: $product['name']) ?>" data-image="<?= e(asset($image['image_url'])) ?>" data-alt="<?= e($image['alt_text'] ?: $product['name']) ?>"><img src="<?= e(asset($image['image_url'])) ?>"<?= product_image_fallback_attributes() ?> alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
        </div>
    </div>
    <div class="product-detail-info">
        <div class="product-detail-kicker"><a class="product-detail-chip" href="<?= e(url('/danh-muc/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a><span class="product-detail-chip product-detail-chip--region"><?= e($product['region_name']) ?></span></div>
        <h1 class="product-detail-title"><?= e($product['name']) ?></h1>
        <?php if ((int) $reviewSummary['review_count'] > 0): ?><a class="product-detail-rating" href="#reviews" data-open-product-tab="reviews" aria-label="Điểm trung bình <?= number_format($reviewAverage, 1) ?> trên 5 sao, <?= (int) $reviewSummary['review_count'] ?> đánh giá"><span class="product-detail-stars" aria-hidden="true"><?= str_repeat('★', $reviewStarCount) . str_repeat('☆', 5 - $reviewStarCount) ?></span><span><?= number_format($reviewAverage, 1) ?> · <?= (int) $reviewSummary['review_count'] ?> đánh giá</span></a><?php endif; ?>
        <p class="product-detail-summary text-secondary"><?= e($product['short_description']) ?></p>
        <?php if ($flashSale): ?>
            <?php
            $flashSaleEnd = new DateTimeImmutable($flashSale['ends_at'], new DateTimeZone('Asia/Ho_Chi_Minh'));
            $flashLoginUrl = url('/login?return_to=' . rawurlencode('/san-pham/' . $product['slug']));
            ?>
            <div class="product-purchase-box product-purchase-box--flash-sale product-flash-sale"
                 data-product-purchase-box data-flash-sale-root data-product-flash-sale="1"
                 data-server-time="<?= e($flashSaleServerTime) ?>" data-progress-url="<?= e(url('/flash-sale/status')) ?>"
                 data-has-active="1">
                <div class="product-flash-sale__item" data-flash-item="<?= (int) $flashSale['flash_sale_item_id'] ?>"
                     data-quota="<?= (int) $flashSale['quota'] ?>" data-sold="<?= (int) $flashSale['sold_quantity'] ?>">
                    <div class="product-flash-sale__header">
                        <div class="product-flash-sale__title">
                            <strong>FLASH SALE</strong>
                            <?php if (flash_sale_display_name($flashSale['campaign_name']) !== ''): ?>
                                <span><?= e(flash_sale_display_name($flashSale['campaign_name'])) ?></span>
                            <?php endif; ?>
                            <?php if ($flashSaleDiscountPercent > 0): ?><span class="product-flash-sale__discount">-<?= $flashSaleDiscountPercent ?>%</span><?php endif; ?>
                        </div>
                        <div class="product-flash-sale__timer">
                            <span class="small">Kết thúc trong</span>
                            <div class="flash-sale-countdown" data-countdown-target="<?= e($flashSaleEnd->format(DATE_ATOM)) ?>"
                                 aria-label="Thời gian đến khi kết thúc Flash Sale">
                                <span class="flash-sale-countdown__unit"><span class="flash-sale-countdown__value" data-countdown-hours>--</span><span class="flash-sale-countdown__label">Giờ</span></span>
                                <span class="flash-sale-countdown__separator" aria-hidden="true">:</span>
                                <span class="flash-sale-countdown__unit"><span class="flash-sale-countdown__value" data-countdown-minutes>--</span><span class="flash-sale-countdown__label">Phút</span></span>
                                <span class="flash-sale-countdown__separator" aria-hidden="true">:</span>
                                <span class="flash-sale-countdown__unit"><span class="flash-sale-countdown__value" data-countdown-seconds>--</span><span class="flash-sale-countdown__label">Giây</span></span>
                            </div>
                        </div>
                    </div>
                    <div class="progress flash-sale-progress product-flash-sale__progress" role="progressbar"
                         aria-label="Tiến độ Flash Sale" aria-valuemin="0" aria-valuemax="100"
                         aria-valuenow="<?= $flashSaleSoldPercent ?>">
                        <div class="progress-bar flash-sale-progress__bar flash-sale-progress--<?= $flashSaleNearSoldOut ? 'red' : ((int) $flashSale['sold_quantity'] * 2 >= (int) $flashSale['quota'] ? 'orange' : 'green') ?>"
                             data-sold-progress data-progress="<?= $flashSaleSoldPercent ?>"></div>
                        <div class="flash-sale-stock-row">
                            <span class="flash-sale-stock-count">Đã bán <span data-sold-count><?= (int) $flashSale['sold_quantity'] ?></span>/<?= (int) $flashSale['quota'] ?></span>
                            <span class="flash-sale-stock-status" data-product-flash-status<?= $flashSaleNearSoldOut ? '' : ' hidden' ?>>🔥 Sắp hết</span>
                        </div>
                    </div>
                    <div class="small text-danger product-flash-sale__poll-message" data-flash-poll-message role="status" aria-live="polite"></div>
                    <div class="product-detail-pricebox product-flash-sale__pricebox">
                        <div class="product-detail-price">
                            <del><?= e(ProductUnitFormatter::priceLabel((float) $regularPrice, $unitLabel)) ?></del>
                            <strong><?= e($flashSalePriceParts[0]) ?></strong>
                            <span>/ <?= e($flashSalePriceParts[1]) ?></span>
                        </div>
                        <?php if ($referencePrice !== null): ?><div class="small text-secondary w-100"><?= e($referencePrice) ?></div><?php endif; ?>
                        <p class="product-detail-stock <?= $stockClass ?>">
                            <?= e($stockStatus) ?>
                            <?php if ((int) $product['actual_stock'] > 0): ?>
                                · Còn <strong><?= number_format((int) $product['actual_stock']) ?> <?= e($product['unit']) ?></strong>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if ($flashSaleCanPurchase): ?>
                        <form id="productPurchaseForm" class="product-detail-buy" data-cart-add="<?= e(url('/gio-hang/them')) ?>"
                              data-login-url="<?= e($flashLoginUrl) ?>" data-checkout-url="<?= e(url('/thanh-toan')) ?>"
                              data-product-quantity-form data-flash-sale-product-form data-unit-price-vnd="<?= $flashSaleUnitPriceVnd ?>"
                              <?= $weightPerUnitGrams !== null ? 'data-estimated-weight-form' : '' ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <label class="form-label small mb-1" for="productQuantity">Số lượng (<?= e($quantityUnitName) ?>)</label>
                            <div class="product-quantity-controls">
                                <button class="product-quantity-step" type="button" data-product-quantity-step="-1"
                                        aria-label="Giảm số lượng" disabled>−</button>
                                <input class="form-control" id="productQuantity" type="number" name="quantity"
                                       data-product-quantity data-max-buy="<?= $flashSaleMaxBuyQuantity ?>"
                                       data-flash-remaining="<?= $flashSaleRemaining ?>"
                                       data-flash-user-remaining="<?= $flashSaleUserRemaining ?>"
                                       data-flash-stock="<?= (int) $product['actual_stock'] ?>"
                                       value="1" min="1" step="<?= $quantityStep ?>" max="<?= $flashSaleMaxBuyQuantity ?>"
                                       aria-label="Số lượng sản phẩm" aria-describedby="productFlashSaleQuantityError"
                                       <?= $weightPerUnitGrams !== null ? 'data-estimate-weight-grams="' . e((string) $weightPerUnitGrams) . '"' : '' ?>>
                                <button class="product-quantity-step" type="button" data-product-quantity-step="1"
                                        aria-label="Tăng số lượng"<?= $flashSaleMaxBuyQuantity <= 1 ? ' disabled' : '' ?>>+</button>
                                <span class="product-quantity-unit"><?= e($quantityUnitName) ?></span>
                            </div>
                            <?php if ($isKgProduct): ?>
                                <div class="product-quantity-presets" aria-label="Gợi ý khối lượng">
                                    <span>Chọn nhanh:</span>
                                    <button type="button" data-product-quantity-preset="1"<?= $flashSaleMaxBuyQuantity < 1 ? ' disabled' : '' ?>>1 kg</button>
                                    <button type="button" data-product-quantity-preset="2"<?= $flashSaleMaxBuyQuantity < 2 ? ' disabled' : '' ?>>2 kg</button>
                                </div>
                            <?php endif; ?>
                            <div class="product-quantity-help">
                                <span><?= e($quantityHelp) ?></span>
                                <?php if ($weightPerUnitGrams !== null): ?><span data-estimated-total-weight><?= e(substr((string) ProductUnitFormatter::approximateWeightLabel($unitLabel, 1), 4)) ?></span><?php endif; ?>
                            </div>
                            <p class="product-flash-sale__quantity-error" id="productFlashSaleQuantityError"
                               data-product-quantity-error role="status" aria-live="polite" hidden></p>
                            <p class="product-flash-sale__availability" data-flash-sale-availability role="status" aria-live="polite" hidden></p>
                            <div class="product-detail-subtotal">
                                <span>Tạm tính</span>
                                <strong data-product-subtotal><?= number_format($flashSaleUnitPriceVnd, 0, ',', '.') ?> ₫</strong>
                            </div>
                            <div class="product-detail-buy-actions product-detail-buy-actions--flash-sale" data-flash-action>
                                <button class="btn btn-outline-danger" type="submit">Thêm vào giỏ</button>
                                <button class="btn btn-danger" type="submit" data-buy-now>Mua ngay</button>
                            </div>
                            <div data-cart-message aria-live="polite"></div>
                        </form>
                    <?php elseif (!$flashSaleLoggedIn && $flashSaleUnavailableReason === ''): ?>
                        <div class="product-detail-buy-actions product-detail-buy-actions--flash-sale" data-flash-action>
                            <a class="btn btn-danger" href="<?= e($flashLoginUrl) ?>">Đăng nhập để mua Flash Sale</a>
                        </div>
                    <?php else: ?>
                        <div class="product-detail-buy-actions product-detail-buy-actions--flash-sale product-detail-buy-actions--unavailable" data-flash-action>
                            <button class="btn btn-outline-secondary" type="button" disabled>Flash Sale</button>
                            <button class="btn btn-secondary" type="button" disabled>Mua ngay</button>
                        </div>
                        <p class="product-flash-sale__availability" role="status"><?= e($flashSaleUnavailableReason) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="product-purchase-box" data-product-purchase-box>
                <div class="product-detail-pricebox">
                    <div class="product-detail-price"><?php if ($product['sale_price'] !== null && PricingService::moneyToVnd((string) $product['sale_price']) > 0): ?><del><?= e(ProductUnitFormatter::priceLabel((float) $product['price'], $unitLabel)) ?></del><?php endif; ?><strong><?= e($regularPriceParts[0]) ?></strong><span>/ <?= e($regularPriceParts[1]) ?></span><?php if ($discountPercent > 0): ?><span class="product-detail-discount">-<?= $discountPercent ?>%</span><?php endif; ?></div>
                    <?php if ($referencePrice !== null): ?><div class="small text-secondary w-100"><?= e($referencePrice) ?></div><?php endif; ?>
                    <p class="product-detail-stock <?= $stockClass ?>">
                        <?= e($stockStatus) ?>
                        <?php if ((int) $product['actual_stock'] > 0): ?>
                            · Còn <strong><?= number_format((int) $product['actual_stock']) ?> <?= e($product['unit']) ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <?php if ((int) $product['actual_stock'] > 0): ?>
                    <form id="productPurchaseForm" class="product-detail-buy" data-cart-add="<?= e(url('/gio-hang/them')) ?>"
                          data-checkout-url="<?= e(url('/thanh-toan')) ?>" data-product-quantity-form
                          data-unit-price-vnd="<?= $unitPriceVnd ?>"<?= $weightPerUnitGrams !== null ? ' data-estimated-weight-form' : '' ?>>
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <label class="form-label small mb-1" for="productQuantity">Số lượng (<?= e($quantityUnitName) ?>)</label>
                        <div class="product-quantity-controls">
                            <button class="product-quantity-step" type="button" data-product-quantity-step="-1"
                                    aria-label="Giảm số lượng" disabled>−</button>
                            <input class="form-control" id="productQuantity" type="number" name="quantity"
                                   data-product-quantity value="1" min="1" step="<?= $quantityStep ?>"
                                   max="<?= (int) $product['actual_stock'] ?>" aria-label="Số lượng sản phẩm"
                                   <?= $weightPerUnitGrams !== null ? 'data-estimate-weight-grams="' . e((string) $weightPerUnitGrams) . '"' : '' ?>>
                            <button class="product-quantity-step" type="button" data-product-quantity-step="1"
                                    aria-label="Tăng số lượng"<?= (int) $product['actual_stock'] <= 1 ? ' disabled' : '' ?>>+</button>
                            <span class="product-quantity-unit"><?= e($quantityUnitName) ?></span>
                        </div>
                        <?php if ($isKgProduct): ?>
                            <div class="product-quantity-presets" aria-label="Gợi ý khối lượng">
                                <span>Chọn nhanh:</span>
                                <button type="button" data-product-quantity-preset="1">1 kg</button>
                                <button type="button" data-product-quantity-preset="2"<?= (int) $product['actual_stock'] < 2 ? ' disabled' : '' ?>>2 kg</button>
                            </div>
                        <?php endif; ?>
                        <div class="product-quantity-help">
                            <span><?= e($quantityHelp) ?></span>
                            <?php if ($weightPerUnitGrams !== null): ?><span data-estimated-total-weight><?= e(substr((string) ProductUnitFormatter::approximateWeightLabel($unitLabel, 1), 4)) ?></span><?php endif; ?>
                        </div>
                        <div class="product-detail-subtotal">
                            <span>Tạm tính</span>
                            <strong data-product-subtotal><?= number_format($unitPriceVnd, 0, ',', '.') ?> ₫</strong>
                        </div>
                        <div class="product-detail-buy-actions">
                            <button class="btn btn-outline-success" type="submit">Thêm vào giỏ</button>
                            <button class="btn btn-success" type="submit" data-buy-now>Mua ngay</button>
                        </div>
                        <div data-cart-message aria-live="polite"></div>
                    </form>
                <?php else: ?>
                    <div class="product-detail-buy-actions product-detail-buy-actions--unavailable">
                        <button class="btn btn-outline-secondary" type="button" disabled>Hết hàng</button>
                        <button class="btn btn-secondary" type="button" disabled>Mua ngay</button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <section class="product-origin-card" aria-labelledby="productOriginTitle">
            <div class="product-origin-card__content">
                <h2 class="h5" id="productOriginTitle">Nguồn gốc rõ ràng</h2>
                <dl>
                    <dt>Mã lô</dt>
                    <dd><?= $preferredBatch ? e($preferredBatch['batch_code']) : 'Chưa có lô đang kinh doanh' ?></dd>
                    <dt>Nông trại</dt>
                    <dd><?= e($product['farm_name'] ?: 'Đang cập nhật') ?></dd>
                    <dt>Ngày thu hoạch</dt>
                    <dd><?= $preferredBatch ? e($formatBatchDate($preferredBatch['harvested_at'] ?? null)) : 'Chưa có dữ liệu' ?></dd>
                    <dt>Hạn dùng</dt>
                    <dd><?= $preferredBatch
                        ? e(!empty($preferredBatch['expires_at']) ? $formatBatchDate((string) $preferredBatch['expires_at']) : 'Không có hạn dùng')
                        : 'Chưa có dữ liệu' ?></dd>
                </dl>
                <?php if ($preferredBatch): ?>
                    <?php $preferredBatchCode = (string) $preferredBatch['batch_code']; ?>
                    <a class="product-origin-card__qr-link" href="<?= e(url('/truy-xuat/' . rawurlencode($preferredBatchCode))) ?>" aria-label="Xem nguồn gốc lô <?= e($preferredBatchCode) ?>">
                        <img src="<?= e(url('/qr/' . rawurlencode($preferredBatchCode))) ?>" alt="Mã QR truy xuất lô <?= e($preferredBatchCode) ?>" width="128" height="128" loading="lazy">
                    </a>
                    <a class="btn btn-outline-success btn-sm product-origin-card__link" href="<?= e(url('/truy-xuat/' . rawurlencode($preferredBatchCode))) ?>">Xem nguồn gốc</a>
                <?php else: ?>
                    <span class="product-origin-card__unavailable">Chưa có lô để tra cứu</span>
                <?php endif; ?>
            </div>
        </section>
        <dl class="product-detail-specs">
            <dt>Quy cách</dt><dd><span class="badge text-bg-light border"><?= e($unitLabel) ?></span></dd>
            <dt>Vùng miền</dt><dd><a href="<?= e(url('/vung-mien/' . $product['region_slug'])) ?>"><?= e($product['parent_region_name'] ? $product['parent_region_name'] . ' · ' : '') ?><?= e($product['region_name']) ?></a></dd>
            <?php if ($certificateParts): ?><dt>Chứng nhận</dt><dd><?= e(implode(' · ', $certificateParts)) ?></dd><?php endif; ?>
            <?php if ($product['suggested_shelf_life_days']): ?><dt>Hạn dùng gợi ý</dt><dd><?= (int) $product['suggested_shelf_life_days'] ?> ngày</dd><?php endif; ?>
        </dl>
        <div class="product-detail-actions">
            <?php
            $wishlistProductId = (int) $product['id'];
            $wishlistProductName = $product['name'];
            $wishlistProductSlug = $product['slug'];
            $wishlistButtonClass = 'product-detail-wishlist-inline';
            require FRONTEND_PATH . '/views/client/wishlist-button.php';
            unset($wishlistButtonClass);
            ?>
        </div>
    </div>
</div>
<div class="product-detail-tabs" data-product-tabs>
    <div class="product-detail-tabs__list" role="tablist" aria-label="Thông tin sản phẩm">
        <button id="productTabDescription" class="product-detail-tabs__tab is-active" type="button" role="tab"
                aria-selected="true" aria-controls="productPanelDescription" tabindex="0" data-product-tab="description">Mô tả</button>
        <button id="productTabTraceability" class="product-detail-tabs__tab" type="button" role="tab"
                aria-selected="false" aria-controls="productPanelTraceability" tabindex="-1" data-product-tab="traceability">Truy xuất nguồn gốc</button>
        <button id="productTabReviews" class="product-detail-tabs__tab" type="button" role="tab"
                aria-selected="false" aria-controls="reviews" tabindex="-1" data-product-tab="reviews">Đánh giá</button>
    </div>
    <section class="product-detail-section product-detail-tab-panel" id="productPanelDescription" role="tabpanel"
             aria-labelledby="productTabDescription" tabindex="0" data-product-panel="description">
        <h2 class="h4">Mô tả</h2>
        <div class="product-description"><?= nl2br(e($product['description'] ?: '')) ?></div>
        <?php if (($product['season'] ?? null) || ($product['nutrition'] ?? null) || ($product['preparation'] ?? null)): ?>
            <div class="product-metadata">
                <?php if ($product['season'] ?? null): ?><p><strong>Mùa vụ:</strong> <?= e($product['season']) ?></p><?php endif; ?>
                <?php if ($product['nutrition'] ?? null): ?><p><strong>Dinh dưỡng:</strong> <?= e($product['nutrition']) ?></p><?php endif; ?>
                <?php if ($product['preparation'] ?? null): ?><p><strong>Sơ chế và sử dụng:</strong> <?= e($product['preparation']) ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($product['storage_instructions']): ?>
            <h3 class="h5 mt-4">Hướng dẫn bảo quản</h3>
            <p><?= nl2br(e($product['storage_instructions'])) ?></p>
        <?php endif; ?>
    </section>
    <section class="product-detail-section product-detail-tab-panel" id="productPanelTraceability" role="tabpanel"
             aria-labelledby="productTabTraceability" tabindex="0" data-product-panel="traceability" hidden>
        <h2 class="h4">Truy xuất nguồn gốc</h2>
        <?php if ($traceBatches): ?>
            <p class="text-secondary">Các lô còn hàng được ưu tiên theo hạn dùng gần nhất.</p>
            <div class="product-batch-list">
                <?php foreach ($traceBatches as $batch): ?>
                    <?php
                    $batchCode = (string) $batch['batch_code'];
                    $batchExpiry = !empty($batch['expires_at'])
                        ? $formatBatchDate((string) $batch['expires_at'])
                        : 'Không có hạn dùng';
                    ?>
                    <article class="product-batch-card">
                        <div class="product-batch-card__details">
                            <h3><?= e($batchCode) ?></h3>
                            <dl>
                                <dt>Thu hoạch</dt><dd><?= e($formatBatchDate($batch['harvested_at'] ?? null)) ?></dd>
                                <dt>Hạn dùng</dt><dd><?= e($batchExpiry) ?></dd>
                                <dt>Còn lại</dt><dd><?= number_format((int) $batch['quantity_remaining']) ?> <?= e($product['unit']) ?></dd>
                            </dl>
                            <a class="btn btn-outline-success btn-sm" href="<?= e(url('/truy-xuat/' . rawurlencode($batchCode))) ?>">Xem nguồn gốc</a>
                        </div>
                        <a class="product-batch-card__qr" href="<?= e(url('/truy-xuat/' . rawurlencode($batchCode))) ?>" aria-label="Xem nguồn gốc lô <?= e($batchCode) ?>">
                            <img src="<?= e(url('/qr/' . rawurlencode($batchCode))) ?>" alt="Mã QR truy xuất lô <?= e($batchCode) ?>" width="88" height="88" loading="lazy">
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="product-trace-empty">Chưa có lô hàng đủ điều kiện truy xuất.</p>
        <?php endif; ?>
    </section>
    <section class="product-detail-section product-detail-tab-panel" id="reviews" role="tabpanel"
             aria-labelledby="productTabReviews" tabindex="0" data-product-panel="reviews" hidden>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h4 mb-1">Đánh giá sản phẩm</h2>
                <?php if ((int) $reviewSummary['review_count'] > 0): ?>
                    <div class="text-secondary" aria-label="Điểm trung bình <?= number_format((float) $reviewSummary['average_rating'], 1) ?> trên 5 sao">
                        <strong>Điểm trung bình <?= number_format((float) $reviewSummary['average_rating'], 1) ?>/5</strong>
                        <span class="text-secondary">(<?= (int) $reviewSummary['review_count'] ?> đánh giá đã duyệt)</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ((int) $reviewSummary['review_count'] === 0): ?>
            <p class="product-review-empty">
                Chưa có đánh giá.
                <?php if (!$flashSaleLoggedIn): ?>
                    <a href="<?= e($reviewLoginUrl) ?>">Đăng nhập để chia sẻ cảm nhận đầu tiên.</a>
                <?php elseif (!$canReview): ?>
                    Hãy chia sẻ cảm nhận sau khi đơn hàng được giao.
                <?php else: ?>
                    Hãy là người đầu tiên chia sẻ cảm nhận.
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <?php if ((int) $reviewSummary['review_count'] > 0): ?>
            <div class="row g-2 mb-4" aria-label="Phân bố số lượt đánh giá theo sao">
                <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                    <?php $count = (int) $reviewSummary['distribution'][$stars]; $percent = (int) round($count * 100 / (int) $reviewSummary['review_count']); ?>
                    <div class="col-12 col-sm-6 col-lg-4 d-flex align-items-center gap-2 small">
                        <span class="text-nowrap"><?= $stars ?> sao</span>
                        <div class="progress flex-grow-1" role="progressbar" aria-label="<?= $stars ?> sao" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-warning" data-progress="<?= $percent ?>"></div>
                        </div>
                        <span class="text-secondary"><?= $count ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
        <?php if ($canReview): ?>
            <form class="card card-body mb-4" action="<?= e(url('/danh-gia')) ?>" method="post"
                  data-review-submit data-login-url="<?= e($reviewLoginUrl) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <h3 class="h6"><?= $myReview ? 'Sửa đánh giá của bạn' : 'Chia sẻ trải nghiệm của bạn' ?></h3>
                <?php if ($myReview && $myReview['status'] !== 'published'): ?>
                    <p class="small text-secondary">Đánh giá hiện ở trạng thái <?= $myReview['status'] === 'hidden' ? 'đã ẩn' : 'chờ duyệt' ?>; nội dung sửa sẽ được duyệt lại.</p>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="reviewRating">Số sao</label>
                    <select class="form-select" id="reviewRating" name="rating" required>
                        <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                            <option value="<?= $stars ?>" <?= $myReview && (int) $myReview['rating'] === $stars ? 'selected' : '' ?>><?= $stars ?> sao</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="reviewContent">Nội dung</label>
                    <textarea class="form-control" id="reviewContent" name="content" rows="4" maxlength="2000" required><?= e($myReview['content'] ?? '') ?></textarea>
                    <div class="form-text">Tối đa 2000 ký tự. Chỉ tài khoản có đơn hàng đã giao sản phẩm này mới được đánh giá.</div>
                </div>
                <div data-review-message role="status" aria-live="polite"></div>
                <div><button class="btn btn-success" type="submit"><?= $myReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?></button></div>
            </form>
        <?php elseif ((int) $reviewSummary['review_count'] > 0 && !$flashSaleLoggedIn): ?>
            <p><a class="btn btn-outline-success btn-sm" href="<?= e($reviewLoginUrl) ?>">Đăng nhập để đánh giá</a></p>
        <?php elseif ((int) $reviewSummary['review_count'] > 0): ?>
            <p class="small text-secondary">Bạn cần có đơn hàng đã giao sản phẩm này mới được đánh giá.</p>
        <?php endif; ?>
        <?php if ($reviews): ?>
            <div class="vstack gap-3">
                <?php foreach ($reviews as $review): ?>
                    <article class="border-bottom pb-3">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <strong><?= e($review['customer_name']) ?></strong>
                            <time class="small text-secondary" datetime="<?= e(date(DATE_ATOM, strtotime($review['created_at']))) ?>"><?= e($review['created_at']) ?></time>
                        </div>
                        <div class="small text-secondary">Đánh giá <?= (int) $review['rating'] ?>/5</div>
                        <?php if ($review['title']): ?><h3 class="h6 mt-1"><?= e($review['title']) ?></h3><?php endif; ?>
                        <p class="mb-0"><?= nl2br(e($review['content'])) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($reviewsPages > 1): ?>
                <nav class="mt-4" aria-label="Phân trang đánh giá"><ul class="pagination">
                    <?php for ($number = 1; $number <= $reviewsPages; $number++): ?>
                        <li class="page-item <?= $number === $reviewsPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(url('/san-pham/' . $product['slug'] . '?reviews_page=' . $number . '#reviews')) ?>"><?= $number ?></a>
                        </li>
                    <?php endfor; ?>
                </ul></nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?php if (!$flashSale && (int) $product['actual_stock'] > 0): ?>
    <div class="product-mobile-buy-bar" data-product-mobile-buy-bar>
        <div class="product-mobile-buy-bar__price">
            <span>Giá</span>
            <strong><?= e($regularPriceParts[0]) ?></strong>
            <small>/ <?= e($regularPriceParts[1]) ?></small>
        </div>
        <button class="btn btn-success" type="submit" form="productPurchaseForm" data-product-submit-for="productPurchaseForm">Thêm vào giỏ</button>
    </div>
<?php elseif ($flashSaleCanPurchase): ?>
    <div class="product-mobile-buy-bar product-mobile-buy-bar--flash-sale" data-product-mobile-buy-bar data-flash-sale-mobile-buy-bar>
        <div class="product-mobile-buy-bar__price">
            <span>Flash Sale</span>
            <strong><?= e($flashSalePriceParts[0]) ?></strong>
            <small>/ <?= e($flashSalePriceParts[1]) ?></small>
        </div>
        <button class="btn btn-danger" type="submit" form="productPurchaseForm"
                data-product-submit-for="productPurchaseForm">Thêm vào giỏ</button>
    </div>
<?php elseif ($flashSale && !$flashSaleLoggedIn && $flashSaleUnavailableReason === ''): ?>
    <div class="product-mobile-buy-bar product-mobile-buy-bar--flash-sale" data-product-mobile-buy-bar data-flash-sale-mobile-buy-bar>
        <div class="product-mobile-buy-bar__price">
            <span>Flash Sale</span>
            <strong><?= e($flashSalePriceParts[0]) ?></strong>
            <small>/ <?= e($flashSalePriceParts[1]) ?></small>
        </div>
        <a class="btn btn-danger" href="<?= e($flashLoginUrl) ?>" data-product-flash-sale-mobile-login>Đăng nhập để mua</a>
    </div>
<?php endif; ?>
<?php if ($recentProducts): ?>
    <section class="mb-5">
        <h2 class="h4 mb-3">Sản phẩm bạn đã xem gần đây</h2>
        <?php $products = $recentProducts; require FRONTEND_PATH . '/views/client/product-cards.php'; ?>
    </section>
<?php endif; ?>
<section><h2 class="h4 mb-3">Sản phẩm cùng nhóm</h2><?php $products = $related; require FRONTEND_PATH . '/views/client/product-cards.php'; ?></section>
