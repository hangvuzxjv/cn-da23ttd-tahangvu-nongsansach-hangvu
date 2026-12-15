<?php
$loginReturn = (string) ($_SERVER['REQUEST_URI'] ?? '/flash-sale');
$loginUrl = url('/login?return_to=' . rawurlencode($loginReturn));
$campaignGroups = ['active' => [], 'upcoming' => [], 'ended' => []];
foreach ($campaigns as $campaign) {
    $state = $campaign['campaign_status'] === 'scheduled'
        ? 'upcoming'
        : (string) $campaign['campaign_status'];
    if (isset($campaignGroups[$state])) {
        $campaignGroups[$state][] = $campaign;
    }
}
$activeCampaignCount = count($campaignGroups['active']);
$upcomingCampaignCount = count($campaignGroups['upcoming']);
$endedCampaignCount = count($campaignGroups['ended']);
$hasActiveCampaign = $activeCampaignCount > 0;
$slotCampaigns = array_merge($campaignGroups['active'], $campaignGroups['upcoming']);
$timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$serverNow = new DateTimeImmutable($serverTime, $timezone);
$heroCampaign = null;
$heroTarget = null;
$heroIsActive = $hasActiveCampaign;
foreach ($campaignGroups[$hasActiveCampaign ? 'active' : 'upcoming'] as $candidate) {
    $target = new DateTimeImmutable(
        $hasActiveCampaign ? $candidate['ends_at'] : $candidate['starts_at'],
        $timezone
    );
    if ($heroTarget === null || $target < $heroTarget) {
        $heroCampaign = $candidate;
        $heroTarget = $target;
    }
}
$selectedCampaign = $heroCampaign;
$selectedCampaignId = $selectedCampaign === null ? 0 : (int) $selectedCampaign['id'];
$selectedTarget = $selectedCampaign === null
    ? null
    : new DateTimeImmutable(
        $heroIsActive ? $selectedCampaign['ends_at'] : $selectedCampaign['starts_at'],
        $timezone
    );
$defaultFilter = $hasActiveCampaign
    ? 'active'
    : ($upcomingCampaignCount > 0 ? 'upcoming' : 'ended');
?>
<header class="page-heading flash-sale-heading">
    <nav aria-label="Điều hướng">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Trang chủ</a></li>
            <li class="breadcrumb-item active" aria-current="page">Flash Sale</li>
        </ol>
    </nav>
    <section class="flash-sale-banner">
        <div class="flash-sale-banner__copy">
            <h1 class="h2 mb-1"><span aria-hidden="true">⚡</span> Flash Sale</h1>
            <p class="mb-0">Ưu đãi giới hạn suất, cập nhật nhanh theo tồn kho thực tế.</p>
            <?php if (!$hasActiveCampaign && $upcomingCampaignCount === 0): ?>
                <p class="flash-sale-banner__notice mb-0">
                    Hiện chưa có đợt Flash Sale đang diễn ra hoặc sắp diễn ra.
                    <a href="#flashSaleTabEnded">Xem tab Đã kết thúc</a>
                </p>
            <?php endif; ?>
        </div>
        <div class="flash-sale-banner__activity">
            <div class="flash-sale-banner__active-count">
                <strong><?= (int) $activeCampaignCount ?></strong>
                <span>đợt đang diễn ra</span>
            </div>
            <?php if ($heroCampaign !== null && $heroTarget !== null): ?>
                <div class="flash-sale-banner__timer">
                    <div class="small mb-1"><?= $heroIsActive ? 'Kết thúc gần nhất sau' : 'Bắt đầu gần nhất sau' ?></div>
                    <div class="flash-sale-countdown" data-countdown-target="<?= e($heroTarget->format(DATE_ATOM)) ?>"
                         aria-label="<?= $heroIsActive ? 'Thời gian đến khi kết thúc chương trình gần nhất' : 'Thời gian đến khi bắt đầu chương trình gần nhất' ?>">
                        <span class="flash-sale-countdown__days" data-countdown-days hidden></span>
                        <div class="flash-sale-countdown__unit">
                            <span class="flash-sale-countdown__value" data-countdown-hours>--</span>
                            <span class="flash-sale-countdown__label">Giờ</span>
                        </div>
                        <span class="flash-sale-countdown__separator" aria-hidden="true">:</span>
                        <div class="flash-sale-countdown__unit">
                            <span class="flash-sale-countdown__value" data-countdown-minutes>--</span>
                            <span class="flash-sale-countdown__label">Phút</span>
                        </div>
                        <span class="flash-sale-countdown__separator" aria-hidden="true">:</span>
                        <div class="flash-sale-countdown__unit">
                            <span class="flash-sale-countdown__value" data-countdown-seconds>--</span>
                            <span class="flash-sale-countdown__label">Giây</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</header>

<div data-flash-sale-root data-server-time="<?= e($serverTime) ?>"
     data-progress-url="<?= e(url('/flash-sale/status')) ?>"
     data-has-active="<?= $hasActiveCampaign ? '1' : '0' ?>"
     data-default-filter="<?= e($defaultFilter) ?>"
     data-default-campaign-id="<?= $selectedCampaignId ?>">
    <div class="flash-sale-schedule">
        <div class="flash-sale-schedule__slots" role="tablist" aria-label="Khung giờ Flash Sale">
            <?php foreach ($slotCampaigns as $slotCampaign): ?>
                <?php
                $slotStartsAt = new DateTimeImmutable($slotCampaign['starts_at'], $timezone);
                $slotActive = $slotCampaign['campaign_status'] === 'active';
                $slotCampaignId = (int) $slotCampaign['id'];
                ?>
                <button class="flash-sale-slot<?= $slotCampaignId === $selectedCampaignId ? ' is-selected' : '' ?>"
                        type="button" role="tab"
                        data-campaign-slot
                        data-campaign-id="<?= $slotCampaignId ?>"
                        data-campaign-state="<?= $slotActive ? 'active' : 'upcoming' ?>"
                        data-campaign-name="<?= e($slotCampaign['name']) ?>"
                        data-starts-at="<?= e($slotStartsAt->format(DATE_ATOM)) ?>"
                        data-ends-at="<?= e((new DateTimeImmutable($slotCampaign['ends_at'], $timezone))->format(DATE_ATOM)) ?>"
                        aria-selected="<?= $slotCampaignId === $selectedCampaignId ? 'true' : 'false' ?>">
                    <time datetime="<?= e($slotStartsAt->format(DATE_ATOM)) ?>"><?= e($slotStartsAt->format('H:i')) ?></time>
                    <span class="flash-sale-slot__status"><?= $slotActive ? 'Đang diễn ra' : 'Sắp diễn ra' ?></span>
                    <span class="flash-sale-slot__name"><?= e($slotCampaign['name']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        <button class="flash-sale-ended-tab<?= $defaultFilter === 'ended' ? ' active' : '' ?>"
                type="button" id="flashSaleTabEnded" data-campaign-filter="ended"
                aria-pressed="<?= $defaultFilter === 'ended' ? 'true' : 'false' ?>">
            Đã kết thúc <span><?= $endedCampaignCount ?></span>
        </button>
    </div>
    <div class="flash-sale-selected-bar" data-flash-selected-bar<?= $selectedCampaign === null ? ' hidden' : '' ?>>
        <div class="flash-sale-selected-bar__timer">
            <div class="flash-sale-selected-bar__copy">
                <span class="flash-sale-selected-bar__campaign" data-selected-campaign-name><?= e($selectedCampaign['name'] ?? '') ?></span>
                <span class="flash-sale-selected-bar__label" data-selected-countdown-label><?= $heroIsActive ? 'Kết thúc trong' : 'Bắt đầu sau' ?></span>
            </div>
            <div class="flash-sale-countdown" data-selected-countdown
                 data-countdown-target="<?= $selectedTarget === null ? '' : e($selectedTarget->format(DATE_ATOM)) ?>"
                 aria-label="<?= $heroIsActive ? 'Thời gian đến khi kết thúc' : 'Thời gian đến khi bắt đầu' ?>">
                <span class="flash-sale-countdown__days" data-countdown-days hidden></span>
                <div class="flash-sale-countdown__unit">
                    <span class="flash-sale-countdown__value" data-countdown-hours>--</span>
                    <span class="flash-sale-countdown__label">Giờ</span>
                </div>
                <span class="flash-sale-countdown__separator" aria-hidden="true">:</span>
                <div class="flash-sale-countdown__unit">
                    <span class="flash-sale-countdown__value" data-countdown-minutes>--</span>
                    <span class="flash-sale-countdown__label">Phút</span>
                </div>
                <span class="flash-sale-countdown__separator" aria-hidden="true">:</span>
                <div class="flash-sale-countdown__unit">
                    <span class="flash-sale-countdown__value" data-countdown-seconds>--</span>
                    <span class="flash-sale-countdown__label">Giây</span>
                </div>
            </div>
            <button class="flash-sale-reminder" type="button" data-flash-reminder hidden aria-pressed="false">Nhắc tôi</button>
            <span class="visually-hidden" data-flash-reminder-status role="status" aria-live="polite"></span>
        </div>
        <label class="flash-sale-sort">
            <span>Sắp xếp</span>
            <select class="form-select" data-flash-sort aria-label="Sắp xếp sản phẩm Flash Sale">
                <option value="discount">Giảm nhiều nhất</option>
                <option value="remaining">Sắp hết suất</option>
                <option value="price">Giá thấp đến cao</option>
            </select>
        </label>
    </div>
    <div class="small text-danger mb-2" data-flash-poll-message role="status" aria-live="polite"></div>
    <section class="flash-sale-empty" data-flash-filter-empty hidden>
        <?php if (!$hasActiveCampaign && $upcomingCampaignCount === 0 && $endedCampaignCount === 0): ?>
            <p class="mb-3">Chưa có đợt Flash Sale nào để hiển thị.</p>
            <a class="btn btn-outline-success" href="#flashSaleTabEnded">Xem tab Đã kết thúc</a>
        <?php else: ?>
            <p class="mb-3">Hiện chưa có chương trình thuộc trạng thái này.</p>
            <a class="btn btn-outline-success" href="<?= e(url('/san-pham')) ?>">Xem sản phẩm</a>
        <?php endif; ?>
    </section>

    <?php $endedCampaignIndex = 0; ?>
    <?php foreach ($campaignGroups as $campaignState => $stateCampaigns): ?>
        <?php foreach ($stateCampaigns as $campaign): ?>
            <?php
            $active = $campaignState === 'active';
            $upcoming = $campaignState === 'upcoming';
            $ended = $campaignState === 'ended';
            $endsAt = new DateTimeImmutable($campaign['ends_at'], $timezone);
            $endDate = $endsAt->format('Y-m-d');
            $today = $serverNow->format('Y-m-d');
            $tomorrow = $serverNow->modify('+1 day')->format('Y-m-d');
            $endTimeLabel = $endDate === $today
                ? 'Kết thúc lúc ' . $endsAt->format('H:i') . ' hôm nay'
                : ($endDate === $tomorrow
                    ? 'Kết thúc lúc ' . $endsAt->format('H:i') . ' ngày mai'
                    : 'Kết thúc lúc ' . $endsAt->format('H:i d/m/Y'));
            $hideEndedCampaign = $ended && ++$endedCampaignIndex > 10;
            $campaignId = (int) $campaign['id'];
            $showCampaignInitially = $defaultFilter === 'ended'
                ? ($ended && !$hideEndedCampaign)
                : $campaignId === $selectedCampaignId;
            $hideCampaignInitially = !$showCampaignInitially || $hideEndedCampaign;
            ?>
            <section class="flash-sale-campaign flash-sale-campaign--<?= e($campaignState) ?>"
                     data-flash-campaign data-campaign-id="<?= $campaignId ?>"
                     data-campaign-state="<?= e($campaignState) ?>"
                     <?= $hideCampaignInitially ? 'hidden' : '' ?>>
                <?php if ($ended): ?>
                    <?php
                    $startsAt = new DateTimeImmutable($campaign['starts_at'], $timezone);
                    ?>
                    <details class="flash-sale-ended-details">
                        <summary class="flash-sale-ended-summary">
                            <span class="flash-sale-ended-summary__copy">
                                <strong><?= e($campaign['name']) ?></strong>
                                <span>
                                    <time datetime="<?= e($startsAt->format(DATE_ATOM)) ?>"><?= e($startsAt->format('d/m/Y H:i')) ?></time>
                                    –
                                    <time datetime="<?= e($endsAt->format(DATE_ATOM)) ?>"><?= e($endsAt->format('d/m/Y H:i')) ?></time>
                                </span>
                            </span>
                            <span class="flash-sale-ended-summary__count"><?= count($campaign['items']) ?> sản phẩm</span>
                            <span class="flash-sale-ended-summary__toggle" aria-hidden="true"></span>
                        </summary>
                        <div class="flash-sale-ended-details__body">
                <?php else: ?>
                    <div class="flash-sale-campaign__heading">
                        <div class="flash-sale-campaign__title">
                            <span class="badge <?= $active ? 'text-bg-danger' : 'text-bg-warning' ?>">
                                <?= $active ? 'Đang diễn ra' : 'Sắp diễn ra' ?>
                            </span>
                            <h2><?= e($campaign['name']) ?></h2>
                            <?php if ($active): ?>
                                <p><?= e($endTimeLabel) ?></p>
                            <?php else: ?>
                                <p>Chương trình sắp bắt đầu; sản phẩm chưa thể mua.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="flash-sale-product-grid" data-flash-grid aria-label="Sản phẩm trong đợt Flash Sale">
                    <?php foreach ($campaign['items'] as $item): ?>
                        <?php
                        $discountPercent = (int) $item['normal_price'] > 0
                            ? max(0, (int) round(((int) $item['normal_price'] - (int) $item['sale_price']) * 100 / (int) $item['normal_price']))
                            : 0;
                        $savingAmount = max(0, (int) round((float) $item['normal_price'] - (float) $item['sale_price']));
                        $soldPercent = (int) $item['quota'] > 0
                            ? min(100, (int) round((int) $item['sold_quantity'] * 100 / (int) $item['quota']))
                            : 0;
                        $soldRatio = (int) $item['quota'] > 0
                            ? (int) $item['sold_quantity'] / (int) $item['quota']
                            : 0;
                        $soldOut = (int) $item['remaining'] < 1;
                        $saleStatusKey = $soldOut ? 'sold-out'
                            : ((int) $item['sold_quantity'] === 0 ? 'new'
                                : ($soldRatio > .8 ? 'low' : ''));
                        $saleStatusLabel = $soldOut ? 'Đã hết suất'
                            : ($saleStatusKey === 'new' ? 'Mới mở bán'
                                : ($saleStatusKey === 'low' ? '🔥 Sắp hết' : ''));
                        $progressTone = $soldRatio > .8 ? 'red' : ($soldRatio >= .5 ? 'orange' : 'green');
                        $canBuy = $active && (int) $item['max_buy_quantity'] > 0;
                        $disabledText = (int) $item['remaining'] < 1 ? 'Đã hết suất'
                            : ((int) $item['user_remaining'] < 1 ? 'Bạn đã đạt giới hạn mua'
                                : ((int) $item['available_stock'] < 1 ? 'Hết tồn kho' : 'Chưa thể mua'));
                        $saleUnit = trim((string) ($item['sale_unit'] ?? ''));
                        $saleUnitLabel = ProductUnitFormatter::shortLabel(
                            $saleUnit !== '' ? $saleUnit : (string) $item['unit'],
                            $saleUnit !== '' && $item['pack_size'] !== null ? (float) $item['pack_size'] : null,
                            $saleUnit !== '' ? ($item['pack_size_unit'] ?? null) : null
                        );
                        $referencePrice = $saleUnit !== ''
                            ? ProductUnitFormatter::referencePriceLabel(
                                $item['sale_price'],
                                $saleUnit,
                                $item['pack_size'] !== null ? (float) $item['pack_size'] : null,
                                $item['pack_size_unit'] ?? null
                            )
                            : null;
                        $salePriceParts = explode(' / ', ProductUnitFormatter::priceLabel((float) $item['sale_price'], $saleUnitLabel), 2);
                        ?>
                        <div class="flash-sale-product-item<?= $upcoming ? ' flash-sale-product-item--preview' : '' ?>"
                             data-flash-item="<?= (int) $item['flash_sale_item_id'] ?>"
                             data-quota="<?= (int) $item['quota'] ?>"
                             data-sold="<?= (int) $item['sold_quantity'] ?>"
                             data-sort-discount="<?= $discountPercent ?>"
                             data-sort-remaining="<?= (int) $item['remaining'] ?>"
                             data-sort-price="<?= (float) $item['sale_price'] ?>"
                             data-sort-sold-out="<?= $soldOut ? '1' : '0' ?>">
                            <article class="card h-100 shadow-sm border-<?= $active ? 'danger' : 'secondary' ?> position-relative product-card product-card--flash-sale<?= $soldOut ? ' product-card--flash-sale-sold-out' : '' ?><?= $ended ? ' product-card--flash-sale-ended' : '' ?>">
                                <?php
                                $wishlistProductId = (int) $item['product_id'];
                                $wishlistProductName = $item['product_name'];
                                $wishlistProductSlug = $item['product_slug'];
                                require FRONTEND_PATH . '/views/client/wishlist-button.php';
                                ?>
                                <a class="catalog-card-image" href="<?= e(url('/san-pham/' . $item['product_slug'])) ?>">
                                    <?php if ($discountPercent > 0): ?><span class="flash-sale-discount-badge">-<?= $discountPercent ?>%</span><?php endif; ?>
                                    <?php if ($ended): ?><span class="flash-sale-ended-badge">Đã kết thúc</span><?php endif; ?>
                                    <img class="card-img-top" src="<?= e(asset($item['image_url'] ?: '/public/images/no-image.svg')) ?>"<?= product_image_fallback_attributes() ?> alt="<?= e($item['product_name']) ?>" loading="lazy">
                                </a>
                                <div class="card-body d-flex flex-column">
                                    <h3 class="h6 product-card__title flash-sale-product-name"><a class="link-dark text-decoration-none" href="<?= e(url('/san-pham/' . $item['product_slug'])) ?>"><?= e($item['product_name']) ?></a></h3>
                                    <div class="product-card__meta">
                                        <?php if (!empty($item['region_name'])): ?><span class="product-card__region"><?= e($item['region_name']) ?></span><?php endif; ?>
                                        <span class="product-card__rating product-card__rating--empty">Flash Sale</span>
                                    </div>
                                    <div class="flash-sale-price-block">
                                        <div class="flash-sale-price-line">
                                            <span class="flash-sale-price"><?= e($salePriceParts[0]) ?></span>
                                            <span class="flash-sale-unit">/ <?= e($salePriceParts[1]) ?></span>
                                        </div>
                                        <del class="flash-sale-original-price"><?= e(ProductUnitFormatter::priceLabel((float) $item['normal_price'], $saleUnitLabel)) ?></del>
                                        <?php if ($referencePrice !== null): ?><div class="small text-secondary"><?= e($referencePrice) ?></div><?php endif; ?>
                                        <?php if ($savingAmount >= 1000): ?><div class="flash-sale-saving">Tiết kiệm <?= e(number_format($savingAmount, 0, ',', '.')) ?> ₫</div><?php endif; ?>
                                    </div>
                                    <div class="progress flash-sale-progress" role="progressbar" aria-label="Tiến độ Flash Sale" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $soldPercent ?>">
                                        <div class="progress-bar flash-sale-progress__bar flash-sale-progress--<?= e($progressTone) ?>" data-sold-progress data-progress="<?= $soldPercent ?>"></div>
                                        <div class="flash-sale-stock-row">
                                            <span class="flash-sale-stock-count">Đã bán <span data-sold-count><?= (int) $item['sold_quantity'] ?></span>/<?= (int) $item['quota'] ?></span>
                                            <span class="flash-sale-stock-status" data-flash-sale-status data-status="<?= e($saleStatusKey) ?>"<?= $saleStatusKey === '' ? ' hidden' : '' ?>><?= e($saleStatusLabel) ?></span>
                                        </div>
                                    </div>
                                    <div class="flash-sale-card-action" data-flash-action>
                                        <?php if ($upcoming): ?>
                                            <span class="visually-hidden">Chưa bắt đầu</span>
                                        <?php elseif ($ended): ?>
                                            <span class="visually-hidden">Đã kết thúc</span>
                                        <?php elseif ($soldOut): ?>
                                            <span class="visually-hidden">Đã hết suất</span>
                                        <?php elseif (!$canBuy): ?>
                                            <button class="flash-sale-cart-button is-disabled" type="button" disabled aria-label="<?= e($disabledText) ?>" title="<?= e($disabledText) ?>">
                                                <span aria-hidden="true">+</span>
                                            </button>
                                        <?php elseif (!$loggedIn): ?>
                                            <a class="flash-sale-cart-button" href="<?= e($loginUrl) ?>" aria-label="Đăng nhập để thêm <?= e($item['product_name']) ?> vào giỏ" title="Đăng nhập để thêm vào giỏ">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1.2"></circle><circle cx="18" cy="20" r="1.2"></circle></svg>
                                            </a>
                                        <?php else: ?>
                                            <form data-cart-add="<?= e(url('/gio-hang/them')) ?>" data-login-url="<?= e($loginUrl) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                                <input type="hidden" name="quantity" data-max-buy="<?= (int) $item['max_buy_quantity'] ?>" value="1">
                                                <button class="flash-sale-cart-button" type="submit" aria-label="Thêm <?= e($item['product_name']) ?> vào giỏ" title="Thêm vào giỏ">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1.2"></circle><circle cx="18" cy="20" r="1.2"></circle></svg>
                                                </button>
                                                <div data-cart-message aria-live="polite"></div>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($ended): ?>
                        </div>
                    </details>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <?php if ($endedCampaignCount > 10): ?>
        <div class="flash-sale-ended-more" data-flash-ended-more-controls<?= $defaultFilter !== 'ended' ? ' hidden' : '' ?>>
            <button class="btn btn-outline-success" type="button" data-flash-ended-more>
                Xem thêm
            </button>
        </div>
    <?php endif; ?>
</div>

<aside class="flash-sale-footer-note">
    <p>Giá Flash Sale và số suất được xác nhận lại trên máy chủ khi thêm vào giỏ và khi đặt hàng.</p>
    <a href="<?= e(url('/san-pham')) ?>">Xem tất cả sản phẩm</a>
</aside>
