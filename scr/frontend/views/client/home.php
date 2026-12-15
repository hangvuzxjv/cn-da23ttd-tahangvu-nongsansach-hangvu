<?php
$banners = array_values($banners);
$bannerArtwork = [
    '/img/banners/home-fresh.svg',
    '/img/banners/home-trace.svg',
    '/img/banners/home-flash-sale.svg',
    '/img/banners/home-welcome.svg',
];
$defaultBanners = [
    [
        'title' => 'Tươi ngon từ vườn đến bàn ăn',
        'description' => 'Nông sản theo mùa được tuyển chọn từ những vùng trồng Việt Nam.',
        'button_label' => 'Khám phá sản phẩm',
        'link_url' => url('/san-pham'),
    ],
    [
        'title' => 'Quét mã QR, rõ nguồn gốc',
        'description' => 'Theo dõi thông tin nông trại và hành trình của từng sản phẩm.',
        'button_label' => 'Truy xuất nguồn gốc',
        'link_url' => url('/truy-xuat'),
    ],
    [
        'title' => 'Flash Sale nông sản sạch',
        'description' => 'Săn ưu đãi hấp dẫn cho những sản phẩm tươi ngon mỗi ngày.',
        'button_label' => 'Xem Flash Sale',
        'link_url' => url('/flash-sale'),
    ],
    [
        'title' => 'Chào mừng bạn đến với Nông Sản Sạch',
        'description' => 'Đăng ký tài khoản và xác minh email để nhận voucher chào mừng.',
        'button_label' => 'Nhận voucher chào mừng',
        'link_url' => url('/register'),
    ],
];
if (!$banners) {
    $banners = $defaultBanners;
}
?>
<?php $homeSections = []; ob_start(); ?>
<div class="home-content">
<section id="homeBanners" class="home-banner-slider" data-home-banner-slider data-interval="5000"
         aria-label="Khám phá Nông Sản Sạch" aria-roledescription="carousel">
    <div class="home-banner-slider__track">
        <?php foreach ($banners as $index => $banner):
            $defaults = $defaultBanners[$index % count($defaultBanners)];
            $title = trim((string) ($banner['title'] ?? '')) ?: $defaults['title'];
            $description = trim((string) ($banner['description'] ?? ''));
            $buttonLabel = trim((string) ($banner['button_label'] ?? ''));
            $buttonLink = trim((string) ($banner['link_url'] ?? ''));
            $showButton = $buttonLabel !== '' && $buttonLink !== '' && is_safe_banner_link($buttonLink);
            $imageUrl = trim((string) ($banner['image_url'] ?? ''));
            $bannerText = mb_strtolower($title . ' ' . $description . ' ' . $buttonLabel . ' ' . $buttonLink, 'UTF-8');
            $artworkIndex = 0;
            foreach ([
                1 => ['qr', 'truy xuất', 'nguồn gốc'],
                2 => ['flash', 'sale', 'khuyến mãi', 'giảm giá'],
                3 => ['voucher', 'miễn phí', 'vận chuyển', 'giao hàng', 'chào mừng', 'freeship'],
            ] as $candidateIndex => $keywords) {
                foreach ($keywords as $keyword) {
                    if (str_contains($bannerText, $keyword)) {
                        $artworkIndex = $candidateIndex;
                        break 2;
                    }
                }
            }
        ?>
            <article class="home-banner-slide<?= $index === 0 ? ' is-active' : '' ?>"
                     data-home-banner-slide aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                <img class="home-banner" src="<?= e(asset($imageUrl !== '' ? $imageUrl : $bannerArtwork[$artworkIndex])) ?>" alt="" aria-hidden="true"
                     <?= $index > 0 ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
                <div class="home-banner-caption">
                    <p class="home-banner-caption__eyebrow">Nông sản sạch · Tươi ngon mỗi ngày</p>
                    <h1><?= e($title) ?></h1>
                    <?php if ($description !== ''): ?><p><?= e($description) ?></p><?php endif; ?>
                    <?php if ($showButton): ?><a class="btn btn-success" href="<?= e($buttonLink) ?>"><?= e($buttonLabel) ?></a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (count($banners) > 1): ?>
        <div class="home-banner-slider__controls" aria-label="Điều khiển banner">
            <button class="home-banner-slider__arrow home-banner-slider__arrow--prev" type="button"
                    data-home-banner-prev aria-label="Banner trước"></button>
            <div class="home-banner-slider__dots" role="group" aria-label="Chọn banner">
                <?php foreach ($banners as $index => $banner): ?>
                    <button type="button" data-home-banner-dot="<?= $index ?>"
                            aria-label="Chuyển đến banner <?= $index + 1 ?>"
                            aria-current="<?= $index === 0 ? 'true' : 'false' ?>"
                            class="<?= $index === 0 ? 'is-active' : '' ?>"></button>
                <?php endforeach; ?>
            </div>
            <button class="home-banner-slider__arrow home-banner-slider__arrow--next" type="button"
                    data-home-banner-next aria-label="Banner tiếp theo"></button>
        </div>
    <?php endif; ?>
</section>

<section class="card card-body border-success mb-5">
    <h2 class="h5">Tìm sản phẩm và truy xuất nguồn gốc</h2>
    <form class="product-search row g-2" method="get" action="<?= e(url('/tim-kiem')) ?>" data-product-search
          data-suggestions-url="<?= e(url('/san-pham/goi-y')) ?>">
        <div class="col position-relative">
            <label class="visually-hidden" for="traceLookupHome">Tên sản phẩm hoặc mã lô</label>
            <input class="form-control" id="traceLookupHome" name="q" placeholder="Nhập tên sản phẩm hoặc mã lô in trên nhãn"
                   maxlength="100" required autocomplete="off" role="combobox" aria-autocomplete="list"
                   aria-expanded="false" aria-controls="productSearchSuggestions" aria-haspopup="listbox" data-product-search-input>
            <div class="product-search__suggestions" id="productSearchSuggestions" role="listbox" hidden data-product-search-list></div>
            <div class="visually-hidden" aria-live="polite" data-product-search-status></div>
        </div>
        <div class="col-auto"><button class="btn btn-success" type="submit">Tìm kiếm</button></div>
    </form>
</section>
<?php $homeSections['top'] = ob_get_clean(); ob_start(); ?>

<section class="mb-5">
    <div class="page-section-heading"><h2 class="h3 mb-0">Danh mục nông sản</h2><a href="<?= e(url('/san-pham')) ?>">Xem tất cả</a></div>
    <div class="category-grid">
        <?php
        $categoryColors = ['green', 'orange', 'yellow', 'blue', 'purple', 'pink'];
        foreach ($categories as $index => $category):
            $categoryColor = $categoryColors[$index % count($categoryColors)];
            $categoryDescription = trim((string) ($category['description'] ?? ''));
        ?>
            <a class="category-tile category-tile--<?= e($categoryColor) ?>"
               href="<?= e(url('/danh-muc/' . $category['slug'])) ?>"
               title="<?= e($categoryDescription !== '' ? $categoryDescription : 'Khám phá sản phẩm theo mùa') ?>">
                <?php if (!empty($category['thumbnail_url'])): ?>
                    <img class="category-tile__image" src="<?= e(asset($category['thumbnail_url'])) ?>"<?= product_image_fallback_attributes() ?>
                         alt="<?= e('Sản phẩm thuộc danh mục ' . $category['name']) ?>" loading="lazy">
                <?php else: ?>
                    <span class="category-tile__image category-tile__image--placeholder" aria-hidden="true"><?= e(mb_substr((string) $category['name'], 0, 1, 'UTF-8')) ?></span>
                <?php endif; ?>
                <strong class="category-tile__name"><?= e($category['name']) ?></strong>
                <small class="category-tile__count"><?= (int) $category['product_count'] ?> sản phẩm</small>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php $homeSections['categories'] = ob_get_clean(); ob_start(); ?>

<section class="mb-5">
    <div class="page-section-heading"><h2 class="h3 mb-0">Khám phá vùng miền</h2><a href="<?= e(url('/san-pham')) ?>">Xem tất cả</a></div>
    <?php
    $regionThemeClasses = [
        'mien-bac' => 'region-card--north',
        'mien-trung-tay-nguyen' => 'region-card--central',
        'mien-nam' => 'region-card--south',
    ];
    ?>
    <div class="home-region-grid">
        <?php foreach ($regions as $region): ?>
            <?php $regionThemeClass = $regionThemeClasses[$region['slug']] ?? 'region-card--default'; ?>
            <a class="region-card <?= e($regionThemeClass) ?><?= !empty($region['image_path']) ? ' region-card--with-cover' : '' ?>" href="<?= e(url('/vung-mien/' . $region['slug'])) ?>">
                <div class="region-card__main">
                    <div class="region-card__content">
                        <h3 class="region-card__title"><?= e($region['name']) ?></h3>
                        <p class="region-card__description"><?= e($region['description'] ?: 'Khám phá đặc sản từ ' . $region['name']) ?></p>
                        <div class="region-card__features">
                            <?php if ($region['highlight_products']): ?>
                                <ul class="region-card__chips" aria-label="Đặc sản">
                                    <?php foreach ($region['highlight_products'] as $product): ?>
                                        <li class="region-card__chip" title="<?= e($product['name']) ?>"><?= e($product['name']) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <?php if ((int) $region['product_count'] === 0): ?>
                                <p class="region-card__coming-soon">Sắp có sản phẩm</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($region['image_path'])): ?>
                        <span class="region-card__cover" aria-hidden="true"><img src="<?= e(asset($region['image_path'])) ?>" alt="" loading="lazy"></span>
                    <?php else: ?>
                        <span class="region-card__images"<?= $region['images'] ? '' : ' aria-hidden="true"' ?>>
                            <?php foreach ($region['images'] as $image): ?>
                                <img src="<?= e(asset($image['image_url'])) ?>"<?= product_image_fallback_attributes() ?> alt="<?= e('Ảnh ' . $image['name'] . ' thuộc ' . $region['name']) ?>" loading="lazy">
                            <?php endforeach; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="region-card__footer">
                    <p class="region-card__stats"><?= (int) $region['product_count'] ?> sản phẩm · <?= (int) $region['farm_count'] ?> nông trại</p>
                    <span class="region-card__action">Khám phá <span aria-hidden="true">→</span></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php $homeSections['regions'] = ob_get_clean(); ob_start(); ?>

<?php if ($publicVouchers): ?>
<section class="home-voucher-panel mb-5" aria-labelledby="homeVoucherHeading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <p class="page-eyebrow mb-1">Ưu đãi đang áp dụng</p>
            <h2 class="h3 mb-0" id="homeVoucherHeading">Voucher công khai</h2>
        </div>
        <a class="btn btn-outline-success" href="<?= e(url('/kho-voucher')) ?>">Xem kho voucher</a>
    </div>
        <div class="row row-cols-1 row-cols-md-3 g-3">
            <?php foreach (array_slice($publicVouchers, 0, 3) as $voucher): ?>
                <?php
                $voucherTheme = [
                    'percent' => 'percent',
                    'fixed' => 'fixed',
                    'shipping' => 'shipping',
                ][(string) ($voucher['discount_type'] ?? '')] ?? 'fixed';
                ?>
                <div class="col">
                    <article class="home-voucher-card home-voucher-card--<?= e($voucherTheme) ?> h-100">
                        <span class="voucher-code"><?= e($voucher['code']) ?></span>
                        <strong class="voucher-discount d-block mt-2"><?= e(VoucherWalletService::formatDiscount($voucher)) ?></strong>
                        <p class="small mb-1"><?= e($voucher['description']) ?></p>
                        <span class="small text-secondary">
                            <?= (int) $voucher['minimum_order'] > 0
                                ? 'Đơn từ ' . number_format(PricingService::moneyToVnd((string) $voucher['minimum_order']), 0, ',', '.') . ' đ'
                                : 'Không yêu cầu giá trị đơn tối thiểu' ?>
                        </span>
                        <div class="mt-3">
                            <?php if (!empty($voucher['is_saved'])): ?>
                                <button class="btn btn-sm btn-outline-secondary" type="button" disabled>Đã lưu</button>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('/kho-voucher/' . (int) $voucher['id'] . '/luu')) ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-success" type="submit">Lưu mã</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php if ($usableVoucherCount > 0): ?>
        <p class="small mt-3 mb-0">Bạn có <strong><?= (int) $usableVoucherCount ?></strong> voucher có thể dùng —
            <a href="<?= e(url('/voucher-cua-toi')) ?>">xem Voucher của tôi</a>.
        </p>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php $homeSections['vouchers'] = ob_get_clean(); ob_start(); ?>

<?php
$homeProcessSteps = [
    ['number' => '01', 'icon' => 'farm', 'title' => 'Nông trại', 'description' => 'Thu hoạch theo mùa.'],
    ['number' => '02', 'icon' => 'inspection', 'title' => 'Kiểm định và nhập lô', 'description' => 'Mỗi lô có mã và kết quả kiểm định.'],
    ['number' => '03', 'icon' => 'storage', 'title' => 'Lưu kho', 'description' => 'Theo dõi tồn kho theo lô.'],
    ['number' => '04', 'icon' => 'delivery', 'title' => 'Đóng gói và giao hàng', 'description' => 'Phí vận chuyển theo vùng.'],
    ['number' => '05', 'icon' => 'qr', 'title' => 'Quét QR', 'description' => 'Xem lại nguồn gốc sản phẩm.'],
];
$homeIntroduction = [
    'Website Nông Sản Sạch kết nối nông sản theo mùa từ các nông trại ở miền Bắc, miền Trung và miền Nam.',
    'Mỗi lô hàng được quản lý từ khâu kiểm định, lưu kho đến giao nhận và có thể truy xuất nguồn gốc bằng QR.',
];
$homeStatItems = [
    ['label' => 'Sản phẩm đang bán', 'value' => max(0, (int) ($homeStats['products'] ?? 0))],
    ['label' => 'Nông trại', 'value' => max(0, (int) ($homeStats['farms'] ?? 0))],
    ['label' => 'Vùng miền', 'value' => max(0, (int) ($homeStats['regions'] ?? 0))],
    ['label' => 'Lô hàng', 'value' => max(0, (int) ($homeStats['batches'] ?? 0))],
];
?>
<section class="home-process mb-5" aria-labelledby="homeProcessHeading">
    <svg class="home-process__sprite" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="home-process-farm" viewBox="0 0 48 48">
                <path d="M5 22 24 8l19 14v20H5zM13 42V27h10v15M29 27h8v8h-8z" stroke="#176b3a" />
                <path d="M34 7c0 6-4 9-10 10 0-5 4-9 10-10z" stroke="#d6a91f" />
            </symbol>
            <symbol id="home-process-inspection" viewBox="0 0 48 48">
                <path d="M16 8h16l3 5h5v29H8V13h5zM18 8v7h12V8" stroke="#176b3a" />
                <path d="m15 27 6 6 12-13" stroke="#d6a91f" />
            </symbol>
            <symbol id="home-process-storage" viewBox="0 0 48 48">
                <path d="m5 19 19-10 19 10v23H5zM12 24v18M24 24v18M36 24v18" stroke="#176b3a" />
                <path d="M5 20h38M10 15l14 7 14-7" stroke="#d6a91f" />
            </symbol>
            <symbol id="home-process-delivery" viewBox="0 0 48 48">
                <path d="M4 13h25v23H4zM29 21h8l7 8v7H29zM11 41a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM37 41a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" stroke="#176b3a" />
                <path d="M12 13v10h10V13M17 13v10" stroke="#d6a91f" />
            </symbol>
            <symbol id="home-process-qr" viewBox="0 0 48 48">
                <path d="M6 6h14v14H6zM28 6h14v14H28zM6 28h14v14H6zM11 11h4v4h-4zM33 11h4v4h-4zM11 33h4v4h-4z" stroke="#176b3a" />
                <path d="M27 27h5v5h-5zM37 27h5v5h-5zM27 37h5v5h-5zM36 36h2M33 34v2M24 27v4M24 37v5M36 23h6M23 6v8M24 18v2" stroke="#d6a91f" />
            </symbol>
        </defs>
    </svg>
    <div class="home-about__intro">
        <p class="page-eyebrow mb-1">Nông sản sạch, rõ nguồn gốc</p>
        <h2 class="h3 mb-2" id="homeAboutHeading">Giới thiệu hệ thống</h2>
        <?php foreach ($homeIntroduction as $sentence): ?>
            <p class="mb-1"><?= e($sentence) ?></p>
        <?php endforeach; ?>
    </div>
    <dl class="home-about__stats mb-4">
        <?php foreach ($homeStatItems as $stat): ?>
            <div class="home-about__stat">
                <dt><?= e($stat['label']) ?></dt>
                <dd>
                    <span data-home-stat-counter data-home-stat-target="<?= (int) $stat['value'] ?>" aria-hidden="true"><?= e(number_format($stat['value'], 0, ',', '.')) ?></span>
                    <span class="visually-hidden"><?= e(number_format($stat['value'], 0, ',', '.')) ?></span>
                </dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <div class="home-process__heading">
        <div>
            <p class="page-eyebrow mb-1">Minh bạch trong từng bước</p>
            <h2 class="h3 mb-0" id="homeProcessHeading">Quy trình từ vườn đến bàn ăn</h2>
        </div>
    </div>
    <ol class="home-process__steps">
        <?php foreach ($homeProcessSteps as $step): ?>
            <li class="home-process__step">
                <span class="home-process__number" aria-hidden="true"><?= e($step['number']) ?></span>
                <article class="home-process__card">
                    <span class="home-process__icon" aria-hidden="true">
                        <svg viewBox="0 0 48 48" focusable="false"><use href="#home-process-<?= e($step['icon']) ?>"></use></svg>
                    </span>
                    <span class="home-process__copy">
                        <strong><?= e($step['title']) ?></strong>
                        <span><?= e($step['description']) ?></span>
                    </span>
                </article>
            </li>
        <?php endforeach; ?>
    </ol>
    <div class="home-process__cta">
        <a class="btn btn-success btn-lg" href="#traceLookupHome">Tra cứu nguồn gốc</a>
    </div>
    <div class="trust-grid home-process__reasons">
        <article class="trust-card"><h3 class="h6">Nguồn gốc rõ ràng</h3><p class="mb-0">Mỗi lô hàng có thông tin nông trại và hành trình truy xuất.</p></article>
        <article class="trust-card"><h3 class="h6">Giao hàng tận nơi</h3><p class="mb-0">Phí vận chuyển minh bạch theo địa chỉ nhận hàng.</p></article>
        <article class="trust-card"><h3 class="h6">Thanh toán linh hoạt</h3><p class="mb-0">Hỗ trợ COD, VietQR và VNPay.</p></article>
    </div>
</section>
<script src="<?= e(asset('/js/home-stats-counter.js')) ?>" defer></script>
<?php $homeSections['process'] = ob_get_clean(); ob_start(); ?>

<?php if ($flashSaleCampaign): ?>
    <?php
    $saleActive = $flashSaleCampaign['campaign_status'] === 'active';
    $saleTarget = new DateTimeImmutable(
        $saleActive ? $flashSaleCampaign['ends_at'] : $flashSaleCampaign['starts_at'],
        new DateTimeZone('Asia/Ho_Chi_Minh')
    );
    $saleDisplayName = flash_sale_display_name($flashSaleCampaign['name']);
    $loginReturn = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $saleLoginUrl = url('/login?return_to=' . rawurlencode($loginReturn));
    ?>
    <section class="mb-5 home-flash-sale<?= $saleActive ? '' : ' home-flash-sale--upcoming' ?>" data-flash-sale-root data-server-time="<?= e($flashSaleServerTime) ?>"
             data-progress-url="<?= e(url('/flash-sale/status')) ?>" data-has-active="<?= $saleActive ? '1' : '0' ?>">
        <?php if ($saleActive): ?>
            <div class="home-flash-sale__header">
                <div class="home-flash-sale__title">
                    <h2 class="h3 mb-0"><a href="<?= e(url('/flash-sale')) ?>"><span aria-hidden="true">⚡</span> Flash Sale</a></h2>
                    <?php if ($saleDisplayName !== ''): ?><span class="home-flash-sale__campaign-name"><?= e($saleDisplayName) ?></span><?php endif; ?>
                </div>
                <div class="home-flash-sale__timer">
                    <span class="home-flash-sale__timer-label">Kết thúc sau</span>
                    <div class="flash-sale-countdown home-flash-sale__countdown" data-countdown-target="<?= e($saleTarget->format(DATE_ATOM)) ?>" aria-label="Thời gian đến khi kết thúc">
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
                <a class="home-flash-sale__all-button" href="<?= e(url('/flash-sale')) ?>">Xem tất cả</a>
            </div>
            <div class="small home-flash-sale__poll-message" data-flash-poll-message role="status" aria-live="polite"></div>
            <div class="home-flash-sale__carousel">
                <div class="home-flash-sale__carousel-controls" data-flash-carousel-controls hidden>
                    <button class="home-flash-sale__arrow" type="button" data-flash-carousel-prev aria-label="Cuộn sản phẩm sang trái">←</button>
                    <button class="home-flash-sale__arrow" type="button" data-flash-carousel-next aria-label="Cuộn sản phẩm sang phải">→</button>
                </div>
                <div class="home-flash-sale__track" data-flash-carousel role="region" aria-label="Sản phẩm Flash Sale">
                <?php foreach (array_slice($flashSaleCampaign['items'], 0, 8) as $sale): ?>
                    <?php
                    $discountPercent = (int) $sale['normal_price'] > 0
                        ? max(0, (int) round(((int) $sale['normal_price'] - (int) $sale['sale_price']) * 100 / (int) $sale['normal_price']))
                        : 0;
                    $savingAmount = max(0, (int) round((float) $sale['normal_price'] - (float) $sale['sale_price']));
                    $soldPercent = (int) $sale['quota'] > 0
                        ? min(100, (int) round((int) $sale['sold_quantity'] * 100 / (int) $sale['quota']))
                        : 0;
                    $soldRatio = (int) $sale['quota'] > 0
                        ? (int) $sale['sold_quantity'] / (int) $sale['quota']
                        : 0;
                    $soldOut = (int) $sale['remaining'] < 1;
                    $saleStatusKey = $soldOut ? 'sold-out'
                        : ((int) $sale['sold_quantity'] === 0 ? 'new'
                            : ($soldRatio > .8 ? 'low' : ''));
                    $saleStatusLabel = $soldOut ? 'Đã hết suất'
                        : ($saleStatusKey === 'new' ? 'Mới mở bán'
                            : ($saleStatusKey === 'low' ? '🔥 Sắp hết' : ''));
                    $progressTone = $soldRatio > .8 ? 'red' : ($soldRatio >= .5 ? 'orange' : 'green');
                    $canBuy = $saleActive && (int) $sale['max_buy_quantity'] > 0;
                    $unavailableLabel = (int) $sale['remaining'] < 1 ? 'Đã hết suất'
                        : ((int) $sale['user_remaining'] < 1 ? 'Bạn đã đạt giới hạn mua'
                            : ((int) $sale['available_stock'] < 1 ? 'Hết tồn kho' : 'Chưa thể mua'));
                    $saleUnit = trim((string) ($sale['sale_unit'] ?? ''));
                    $saleUnitLabel = ProductUnitFormatter::shortLabel(
                        $saleUnit !== '' ? $saleUnit : (string) $sale['unit'],
                        $saleUnit !== '' && $sale['pack_size'] !== null ? (float) $sale['pack_size'] : null,
                        $saleUnit !== '' ? ($sale['pack_size_unit'] ?? null) : null
                    );
                    $referencePrice = $saleUnit !== ''
                        ? ProductUnitFormatter::referencePriceLabel(
                            $sale['sale_price'],
                            $saleUnit,
                            $sale['pack_size'] !== null ? (float) $sale['pack_size'] : null,
                            $sale['pack_size_unit'] ?? null
                        )
                        : null;
                    $salePriceParts = explode(' / ', ProductUnitFormatter::priceLabel((float) $sale['sale_price'], $saleUnitLabel), 2);
                    ?>
                    <div class="flash-sale-product-item home-flash-sale__carousel-item" data-flash-carousel-item data-flash-item="<?= (int) $sale['flash_sale_item_id'] ?>"
                         data-quota="<?= (int) $sale['quota'] ?>" data-sold="<?= (int) $sale['sold_quantity'] ?>">
                        <article class="card h-100 border-danger shadow-sm position-relative product-card product-card--flash-sale<?= $soldOut ? ' product-card--flash-sale-sold-out' : '' ?>">
                            <?php
                            $wishlistProductId = (int) $sale['product_id'];
                            $wishlistProductName = $sale['product_name'];
                            $wishlistProductSlug = $sale['product_slug'];
                            require FRONTEND_PATH . '/views/client/wishlist-button.php';
                            ?>
                            <a class="catalog-card-image" href="<?= e(url('/san-pham/' . $sale['product_slug'])) ?>">
                                <?php if ($discountPercent > 0): ?><span class="flash-sale-discount-badge">-<?= $discountPercent ?>%</span><?php endif; ?>
                                <img class="card-img-top" src="<?= e(asset($sale['image_url'] ?: '/public/images/no-image.svg')) ?>"<?= product_image_fallback_attributes() ?> alt="<?= e($sale['product_name']) ?>" loading="lazy">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h3 class="h6 product-card__title flash-sale-product-name"><a class="link-dark text-decoration-none" href="<?= e(url('/san-pham/' . $sale['product_slug'])) ?>"><?= e($sale['product_name']) ?></a></h3>
                                <div class="product-card__meta">
                                    <?php if (!empty($sale['region_name'])): ?><span class="product-card__region"><?= e($sale['region_name']) ?></span><?php endif; ?>
                                    <span class="product-card__rating product-card__rating--empty">Flash Sale</span>
                                </div>
                                <div class="flash-sale-price-block">
                                    <div class="flash-sale-price-line">
                                        <span class="flash-sale-price"><?= e($salePriceParts[0]) ?></span>
                                        <span class="flash-sale-unit">/ <?= e($salePriceParts[1]) ?></span>
                                    </div>
                                    <del class="flash-sale-original-price"><?= e(ProductUnitFormatter::priceLabel((float) $sale['normal_price'], $saleUnitLabel)) ?></del>
                                    <?php if ($referencePrice !== null): ?><div class="small text-secondary"><?= e($referencePrice) ?></div><?php endif; ?>
                                    <?php if ($savingAmount >= 1000): ?><div class="flash-sale-saving">Tiết kiệm <?= number_format($savingAmount, 0, ',', '.') ?> ₫</div><?php endif; ?>
                                </div>
                                <div class="progress flash-sale-progress" role="progressbar" aria-label="Tiến độ Flash Sale" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $soldPercent ?>">
                                    <div class="progress-bar flash-sale-progress__bar flash-sale-progress--<?= e($progressTone) ?>" data-sold-progress data-progress="<?= $soldPercent ?>"></div>
                                    <div class="flash-sale-stock-row">
                                        <span class="flash-sale-stock-count">Đã bán <span data-sold-count><?= (int) $sale['sold_quantity'] ?></span>/<?= (int) $sale['quota'] ?></span>
                                        <span class="flash-sale-stock-status" data-flash-sale-status data-status="<?= e($saleStatusKey) ?>"<?= $saleStatusKey === '' ? ' hidden' : '' ?>><?= e($saleStatusLabel) ?></span>
                                    </div>
                                </div>
                                <div class="mt-auto" data-flash-action>
                                    <?php if (!$canBuy): ?>
                                        <?php if ($soldOut): ?>
                                            <span class="visually-hidden">Đã hết suất</span>
                                        <?php else: ?>
                                            <button class="flash-sale-cart-button is-disabled" type="button" disabled aria-label="<?= e($unavailableLabel) ?>" title="<?= e($unavailableLabel) ?>">
                                                <span aria-hidden="true">+</span>
                                            </button>
                                        <?php endif; ?>
                                    <?php elseif (!$flashSaleLoggedIn): ?>
                                        <a class="flash-sale-cart-button" href="<?= e($saleLoginUrl) ?>" aria-label="Đăng nhập để thêm <?= e($sale['product_name']) ?> vào giỏ" title="Đăng nhập để thêm vào giỏ">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1.2"></circle><circle cx="18" cy="20" r="1.2"></circle></svg>
                                        </a>
                                    <?php else: ?>
                                        <form data-cart-add="<?= e(url('/gio-hang/them')) ?>" data-login-url="<?= e($saleLoginUrl) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $sale['product_id'] ?>">
                                            <input type="hidden" name="quantity" data-max-buy="<?= (int) $sale['max_buy_quantity'] ?>" value="1">
                                            <button class="flash-sale-cart-button" type="submit" aria-label="Thêm <?= e($sale['product_name']) ?> vào giỏ" title="Thêm vào giỏ">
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
                    <?php if (count($flashSaleCampaign['items']) >= 5): ?>
                        <a class="home-flash-sale__all-card home-flash-sale__carousel-item" data-flash-carousel-item href="<?= e(url('/flash-sale')) ?>">
                            <span>Xem tất cả Flash Sale</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="home-flash-sale__upcoming">
                <div class="home-flash-sale__upcoming-info">
                    <div class="home-flash-sale__title">
                        <h2 class="h3 mb-0"><a href="<?= e(url('/flash-sale')) ?>"><span aria-hidden="true">⚡</span> Flash Sale</a></h2>
                        <?php if ($saleDisplayName !== ''): ?><span class="home-flash-sale__campaign-name"><?= e($saleDisplayName) ?></span><?php endif; ?>
                    </div>
                    <p class="home-flash-sale__upcoming-caption">Chương trình sắp bắt đầu</p>
                </div>
                <div class="home-flash-sale__timer">
                    <span class="home-flash-sale__timer-label">Bắt đầu sau</span>
                    <div class="flash-sale-countdown home-flash-sale__countdown" data-countdown-target="<?= e($saleTarget->format(DATE_ATOM)) ?>" aria-label="Thời gian đến khi bắt đầu">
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
                <div class="home-flash-sale__upcoming-products" aria-label="Sản phẩm sắp có Flash Sale">
                    <?php foreach (array_slice($flashSaleCampaign['items'], 0, 4) as $preview): ?>
                        <a class="home-flash-sale__preview" href="<?= e(url('/san-pham/' . $preview['product_slug'])) ?>" title="<?= e($preview['product_name']) ?>" aria-label="<?= e($preview['product_name']) ?>">
                            <img src="<?= e(asset($preview['image_url'] ?: '/public/images/no-image.svg')) ?>"<?= product_image_fallback_attributes() ?> alt="" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                </div>
                <a class="home-flash-sale__all-button" href="<?= e(url('/flash-sale')) ?>">Xem chi tiết</a>
            </div>
            <div class="small home-flash-sale__poll-message" data-flash-poll-message role="status" aria-live="polite"></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
    <?php $homeSections['flashSale'] = ob_get_clean(); ob_start(); ?>

    <section class="mb-5"><div class="page-section-heading"><h2 class="h3 mb-0">Sản phẩm nổi bật &amp; bán chạy</h2><a href="<?= e(url('/san-pham?sort=best_selling')) ?>">Xem cửa hàng</a></div><?php $products = $popular; require FRONTEND_PATH . '/views/client/product-cards.php'; ?></section>
    <section class="mb-5"><div class="page-section-heading"><h2 class="h3 mb-0">Sản phẩm mới</h2><a href="<?= e(url('/san-pham?sort=newest')) ?>">Xem tất cả</a></div><?php $products = $newest; require FRONTEND_PATH . '/views/client/product-cards.php'; ?></section>
<?php if ($seasonal): ?>
    <section class="mb-5">
    <div class="page-section-heading"><h2 class="h3 mb-0">Nông sản theo mùa</h2><a href="<?= e(url('/san-pham')) ?>">Khám phá</a></div>
    <?php $products = $seasonal; require FRONTEND_PATH . '/views/client/product-cards.php'; ?>
</section>
<?php endif; ?>
<?php $homeSections['products'] = ob_get_clean(); ob_start(); ?>
    <?php if ($latestReviews): ?>
    <section class="home-reviews mb-5" aria-labelledby="homeReviewsHeading">
        <div class="page-section-heading"><h2 class="h3 mb-0" id="homeReviewsHeading">Khách hàng đánh giá</h2></div>
        <div class="row row-cols-1 row-cols-md-3 g-3">
            <?php foreach ($latestReviews as $review): ?>
                <div class="col">
                    <article class="card h-100">
                        <div class="card-body">
                            <?php $reviewRating = max(0, min(5, (int) ($review['rating'] ?? 0))); ?>
                            <div class="text-warning" aria-label="<?= $reviewRating ?> trên 5 sao"><?= str_repeat('★', $reviewRating) . str_repeat('☆', 5 - $reviewRating) ?></div>
                            <?php if (trim((string) ($review['title'] ?? '')) !== ''): ?><h3 class="h6 mt-2"><?= e($review['title']) ?></h3><?php endif; ?>
                            <p class="mb-2"><?= nl2br(e($review['content'])) ?></p>
                            <p class="small text-secondary mb-0"><?= e($review['customer_name']) ?> · <a href="<?= e(url('/san-pham/' . $review['product_slug'])) ?>"><?= e($review['product_name']) ?></a></p>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <section class="home-newsletter mb-4" aria-labelledby="newsletterHeading">
        <div>
            <p class="page-eyebrow mb-1">Ưu đãi mới qua email</p>
            <h2 class="h4 mb-1" id="newsletterHeading">Nhận tin khuyến mãi</h2>
            <p class="mb-0 text-secondary">Đăng ký để nhận thông tin ưu đãi và nông sản theo mùa.</p>
        <?php
        $homeSections['reviews'] = ob_get_clean();
        echo $homeSections['top'], $homeSections['flashSale'], $homeSections['categories'],
            $homeSections['vouchers'], $homeSections['products'], $homeSections['regions'],
            $homeSections['process'], $homeSections['reviews'];
        ?>
        </div>
        <form method="post" action="<?= e(url('/nhan-uu-dai')) ?>" class="home-newsletter__form">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="newsletterEmail">Địa chỉ email</label>
            <input class="form-control" id="newsletterEmail" type="email" name="email" maxlength="190" placeholder="Email của bạn" required>
            <button class="btn btn-success" type="submit">Đăng ký</button>
        </form>
        <?php if ($newsletterSuccess = flash('success')): ?><div class="alert alert-success mt-3 mb-0"><?= e($newsletterSuccess) ?></div><?php endif; ?>
        <?php if ($newsletterError = flash('error')): ?><div class="alert alert-danger mt-3 mb-0"><?= e($newsletterError) ?></div><?php endif; ?>
    </section>
</div>
