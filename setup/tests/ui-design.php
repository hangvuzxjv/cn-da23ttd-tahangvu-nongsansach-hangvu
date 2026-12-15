<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('ROOT_PATH', $root . DIRECTORY_SEPARATOR . 'scr');
define('BACKEND_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'backend');
define('FRONTEND_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'frontend');
define('BASE_URL', '');

require BACKEND_PATH . '/Helpers/helpers.php';
require BACKEND_PATH . '/Core/View.php';
require BACKEND_PATH . '/Core/InventoryLabels.php';

function uiDesignAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

uiDesignAssert(
    InventoryLabels::status('draft') === 'Nháp'
        && InventoryLabels::status('received') === 'Đã nhập kho'
        && InventoryLabels::status('cancelled') === 'Đã hủy'
        && InventoryLabels::status('reversed') === 'Đã hủy'
        && InventoryLabels::status('selling') === 'Đang bán'
        && InventoryLabels::status('ended') === 'Ngừng bán'
        && InventoryLabels::movement('in') === 'Nhập'
        && InventoryLabels::movement('out') === 'Xuất bán'
        && InventoryLabels::movement('adjustment') === 'Điều chỉnh'
        && InventoryLabels::movement('adjustment', 'warehouse_receipt_cancel') === 'Hủy phiếu'
        && InventoryLabels::movement('adjustment', 'stocktake') === 'Kiểm kê'
        && InventoryLabels::inspectionResult('failed') === 'Không đạt'
        && InventoryLabels::reference('warehouse_receipt_cancel') === 'Hủy phiếu nhập',
    'Inventory UI labels must translate stored status and movement values without changing them.'
);
echo "PASS inventory UI label mappings\n";

$requiredAssets = [
    ROOT_PATH . '/css/vendor/bootstrap.min.css',
    ROOT_PATH . '/css/app.css',
    ROOT_PATH . '/js/vendor/bootstrap.bundle.min.js',
    ROOT_PATH . '/js/inventory-stock.js',
    ROOT_PATH . '/js/inventory-receipts.js',
    ROOT_PATH . '/js/inventory-stocktakes.js',
    ROOT_PATH . '/favicon.svg',
    ROOT_PATH . '/js/home-banners.js',
    ROOT_PATH . '/js/home-stats-counter.js',
    ROOT_PATH . '/js/voucher-wallet.js',
    ROOT_PATH . '/img/banners/banner-1.svg',
    ROOT_PATH . '/img/banners/banner-2.svg',
    ROOT_PATH . '/img/banners/banner-3.svg',
    ROOT_PATH . '/img/banners/banner-4.svg',
    ROOT_PATH . '/img/banners/banner-5.svg',
];
foreach ($requiredAssets as $assetPath) {
    uiDesignAssert(is_file($assetPath), 'Required local design asset is missing: ' . basename($assetPath));
}

$stylesheet = file_get_contents(ROOT_PATH . '/css/app.css');
uiDesignAssert(is_string($stylesheet), 'Unable to read the shared stylesheet.');
foreach ([
    '--color-primary:',
    '--color-success:',
    '--color-warning:',
    '--color-danger:',
    '--color-page:',
    '--color-text:',
    '--radius-md:',
    '--shadow-sm:',
    '--space-4:',
    '--font-body:',
    '.product-card',
    '.product-card__region',
    '.product-card__stock',
    '.status-badge',
    '.pagination',
    '.empty-state',
    '.loading-state',
    ':focus-visible',
    '@media (max-width: 575.98px)',
    '@media (min-width: 768px)',
] as $designToken) {
    uiDesignAssert(str_contains($stylesheet, $designToken), 'Shared design system is missing ' . $designToken);
}

foreach (['client.php', 'admin.php', 'error.php'] as $layout) {
    $markup = file_get_contents(FRONTEND_PATH . '/views/layouts/' . $layout);
    uiDesignAssert(is_string($markup), 'Unable to read layout ' . $layout);
    uiDesignAssert(
        !str_contains($markup, 'cdn.jsdelivr.net') && !str_contains($markup, 'fonts.googleapis.com'),
        'Layout ' . $layout . ' must not require a remote asset CDN.'
    );
    uiDesignAssert(str_contains($markup, '/css/vendor/bootstrap.min.css'), 'Layout must load local Bootstrap CSS.');
}

$clientViews = glob(FRONTEND_PATH . '/views/client/*.php') ?: [];
uiDesignAssert($clientViews !== [], 'Customer views should be available for design checks.');
foreach ($clientViews as $viewPath) {
    $markup = file_get_contents($viewPath);
    uiDesignAssert(is_string($markup), 'Unable to read customer view ' . basename($viewPath));
    uiDesignAssert(
        !preg_match('/<style\b|\sstyle\s*=/i', $markup),
        'Customer view must not contain embedded styling: ' . basename($viewPath)
    );
    uiDesignAssert(
        !preg_match('/<script\b(?![^>]*\bsrc\s*=)[^>]*>/i', $markup),
        'Customer view must load behavior from local JavaScript assets: ' . basename($viewPath)
    );
}

$clientLayout = file_get_contents(FRONTEND_PATH . '/views/layouts/client.php');
$adminLayout = file_get_contents(FRONTEND_PATH . '/views/layouts/admin.php');
uiDesignAssert(
    str_contains((string) $clientLayout, 'id="clientNavigation"')
        && str_contains((string) $clientLayout, 'id="notificationList"')
        && str_contains((string) $clientLayout, '/js/vendor/bootstrap.bundle.min.js')
        && str_contains((string) $adminLayout, 'id="adminNavigation"')
        && str_contains((string) $adminLayout, 'data-admin-nav-toggle')
        && str_contains((string) $adminLayout, '/js/admin-header.js')
        && str_contains((string) $adminLayout, '/js/vendor/bootstrap.bundle.min.js')
        && str_contains((string) $adminLayout, '/js/inventory-stock.js')
        && str_contains((string) $adminLayout, '/js/inventory-receipts.js')
        && str_contains((string) $adminLayout, '/js/inventory-stocktakes.js'),
    'Existing customer selectors and the responsive admin navigation contract must remain available.'
);
uiDesignAssert(
    str_contains((string) $clientLayout, '/js/ui.js')
        && str_contains((string) $clientLayout, "filemtime(ROOT_PATH . '/js/ui.js')")
        && str_contains((string) $clientLayout, '/js/cart.js')
        && str_contains((string) $clientLayout, "filemtime(ROOT_PATH . '/js/cart.js')")
        && str_contains((string) $clientLayout, '/js/flash-sale.js')
        && str_contains((string) $clientLayout, "filemtime(ROOT_PATH . '/js/flash-sale.js')")
        && str_contains((string) $clientLayout, '/js/voucher-wallet.js'),
    'Customer behavior must load local scripts with cache-busting versions.'
);
$flashSaleView = file_get_contents(FRONTEND_PATH . '/views/client/flash-sales.php');
$flashSaleScript = file_get_contents(ROOT_PATH . '/js/flash-sale.js');
$flashSaleService = file_get_contents(BACKEND_PATH . '/Core/FlashSaleService.php');
uiDesignAssert(
    is_string($flashSaleView)
        && str_contains($flashSaleView, '$upcomingCampaignCount > 0 ? \'upcoming\' : \'ended\'')
        && str_contains($flashSaleView, '$target < $heroTarget')
        && str_contains($flashSaleView, 'flash-sale-banner__active-count')
        && str_contains($flashSaleView, 'id="flashSaleTabEnded"')
        && str_contains($flashSaleView, '<details class="flash-sale-ended-details">')
        && str_contains($flashSaleView, '$endedCampaignCount > 10')
        && str_contains($flashSaleView, 'data-flash-ended-more')
        && str_contains($flashSaleView, 'data-campaign-slot')
        && str_contains($flashSaleView, 'data-selected-countdown')
        && str_contains($flashSaleView, 'data-flash-reminder')
        && str_contains($flashSaleView, 'flash-sale-cart-button')
        && str_contains($flashSaleView, '<input type="hidden" name="quantity"')
        && str_contains($flashSaleView, '$soldRatio > .8')
        && is_string($flashSaleScript)
        && str_contains($flashSaleScript, 'endedVisibleLimit = 10')
        && str_contains($flashSaleScript, 'endedVisibleLimit += 10')
        && str_contains($flashSaleScript, 'applyCampaignSelection')
        && str_contains($flashSaleScript, 'scheduleReminder')
        && str_contains($flashSaleScript, 'soldRatio > .8')
        && str_contains($flashSaleScript, ".flash-sale-banner [data-countdown-target]")
        && is_string($flashSaleService)
        && str_contains($flashSaleService, 'CASE WHEN fs.ends_at <= ')
        && str_contains($flashSaleService, 'THEN fs.ends_at END DESC')
        && str_contains($stylesheet, 'scroll-snap-type: x mandatory;')
        && str_contains($stylesheet, '.flash-sale-schedule')
        && str_contains($stylesheet, 'grid-template-columns: repeat(5, minmax(0, 190px))')
        && str_contains($stylesheet, 'grid-template-columns: repeat(4, minmax(0, 190px))')
        && str_contains($stylesheet, 'grid-template-columns: repeat(3, minmax(0, 190px))')
        && str_contains($stylesheet, 'width: 190px;')
        && str_contains($stylesheet, '.flash-sale-campaign--ended .flash-sale-product-item > .product-card--flash-sale')
        && str_contains($stylesheet, 'opacity: .58;')
        && str_contains($stylesheet, '.flash-sale-cart-button'),
    'Flash Sale must select time slots, retain ended pagination, and use compact responsive product cards.'
);
$inventoryStockView = file_get_contents(FRONTEND_PATH . '/views/admin/inventory-stock.php');
$inventoryStockScript = file_get_contents(ROOT_PATH . '/js/inventory-stock.js');
uiDesignAssert(
    is_string($inventoryStockView)
        && str_contains($inventoryStockView, 'Xem hàng còn bao nhiêu theo từng lô.')
        && str_contains($inventoryStockView, 'Còn trong kho')
        && str_contains($inventoryStockView, 'Còn có thể bán')
        && str_contains($inventoryStockView, 'Sắp hết hạn')
        && str_contains($inventoryStockView, 'Đã hết hạn')
        && str_contains($inventoryStockView, 'Sắp hết hàng')
        && str_contains($inventoryStockView, 'data-bs-target="#stockAdjustmentModal"')
        && str_contains($inventoryStockView, 'Giảm do hỏng/hao hụt')
        && str_contains($inventoryStockView, 'name="reason_code"')
        && str_contains($inventoryStockView, 'name="direction"')
        && is_string($inventoryStockScript)
        && str_contains($inventoryStockScript, "type.value === 'issue' ? 'issue' : 'adjust'")
        && str_contains($inventoryStockScript, "type.value === 'increase' ? 'increase' : 'decrease'")
        && str_contains($inventoryStockScript, "reason.value === 'other'"),
    'Inventory stock UI must retain the existing adjustment endpoint fields and provide a modal workflow.'
);
$adminNavigation = file_get_contents(BACKEND_PATH . '/Core/AdminNavigation.php');
$inventoryNavigation = file_get_contents(FRONTEND_PATH . '/views/admin/_inventory-navigation.php');
$inventoryViews = [
    'inventory-dashboard.php',
    'inventory-receipts.php',
    'inventory-stock.php',
    'inventory-movements.php',
    'inventory-stocktakes.php',
    'batches.php',
    'batch-detail.php',
    'labels.php',
];
$inventoryViewsHaveTabs = true;
foreach ($inventoryViews as $inventoryView) {
    $markup = file_get_contents(FRONTEND_PATH . '/views/admin/' . $inventoryView);
    $inventoryViewsHaveTabs = $inventoryViewsHaveTabs
        && is_string($markup)
        && str_contains($markup, '_inventory-navigation.php');
}
uiDesignAssert(
    is_string($adminNavigation)
        && str_contains($adminNavigation, "'label' => 'Tổng quan kho'")
        && str_contains($adminNavigation, "'label' => 'Nhập hàng'")
        && str_contains($adminNavigation, "'label' => 'Hàng trong kho'")
        && str_contains($adminNavigation, "'label' => 'Kiểm kê và nhật ký'")
        && str_contains($adminNavigation, "'label' => 'Nông trại'")
        && str_contains($adminNavigation, "'activeUrls' => ['/admin/inventory/stocktakes', '/admin/inventory/movements']")
        && is_string($inventoryNavigation)
        && str_contains($inventoryNavigation, 'Danh sách lô')
        && str_contains($inventoryNavigation, 'Nhật ký kho')
        && $inventoryViewsHaveTabs
        && str_contains($stylesheet, '.inventory-admin-navigation__tabs')
        && str_contains($stylesheet, '@media (max-width: 575.98px)'),
    'Inventory navigation must group legacy routes into active responsive tabs without removing farm access.'
);
$receiptView = file_get_contents(FRONTEND_PATH . '/views/admin/inventory-receipts.php');
$receiptScript = file_get_contents(ROOT_PATH . '/js/inventory-receipts.js');
uiDesignAssert(
    is_string($receiptView)
        && str_contains($receiptView, 'Bước 1: Chọn nông trại')
        && str_contains($receiptView, 'Bước 2: Thêm sản phẩm nhập')
        && str_contains($receiptView, 'Bước 3: Lưu phiếu')
        && str_contains($receiptView, 'Phiếu nháp chưa làm tăng tồn kho. Bấm Xác nhận nhập kho để cộng hàng vào kho.')
        && str_contains($receiptView, 'Mỗi lần nhập hàng là một lô, hệ thống tự đặt mã lô.')
        && str_contains($receiptView, 'name="supplier_farm_id"')
        && str_contains($receiptView, 'name="product_id[]"')
        && str_contains($receiptView, 'name="batch_id[]"')
        && str_contains($receiptView, 'name="quantity[]"')
        && str_contains($receiptView, 'name="unit_cost[]"')
        && str_contains($receiptView, 'name="harvested_at[]"')
        && str_contains($receiptView, 'name="packed_at[]"')
        && str_contains($receiptView, 'name="expires_at[]"')
        && str_contains($receiptView, 'Tạo lô mới (tự đặt mã)')
        && str_contains($receiptView, 'Xác nhận nhập kho')
        && str_contains($receiptView, 'Hủy phiếu nhập')
        && is_string($receiptScript)
        && str_contains($receiptScript, 'Vui lòng chọn nông trại.')
        && str_contains($receiptScript, 'Vui lòng nhập số lượng hợp lệ')
        && str_contains($receiptScript, 'Vui lòng nhập đủ ngày thu hoạch')
        && str_contains($stylesheet, '.inventory-receipt-line__fields'),
    'Receipt entry must preserve server field names and provide the guided, validated line-item form.'
);
$stocktakeView = file_get_contents(FRONTEND_PATH . '/views/admin/inventory-stocktakes.php');
$stocktakeScript = file_get_contents(ROOT_PATH . '/js/inventory-stocktakes.js');
uiDesignAssert(
    is_string($stocktakeView)
        && str_contains($stocktakeView, 'Kiểm kê là đếm hàng thực tế rồi so với số trong hệ thống.')
        && str_contains($stocktakeView, 'Đang kiểm')
        && InventoryLabels::status('confirmed') === 'Đã xác nhận'
        && str_contains($stocktakeView, 'Mở đợt kiểm kê')
        && str_contains($stocktakeView, 'Chỉ hiện dòng chưa đếm')
        && str_contains($stocktakeView, 'Chỉ hiện dòng chênh lệch')
        && str_contains($stocktakeView, 'name="counted_quantity[')
        && str_contains($stocktakeView, 'Lưu số đếm')
        && str_contains($stocktakeView, 'Xác nhận kiểm kê')
        && is_string($stocktakeScript)
        && str_contains($stocktakeScript, 'Đã đếm ${countedRows.length}/${rows.length} dòng')
        && str_contains($stocktakeScript, 'Còn ${uncounted} dòng chưa đếm')
        && str_contains($stocktakeScript, 'row.hidden = !matchesFilter || !matchesSearch')
        && str_contains($stylesheet, '.inventory-stocktake-difference--surplus')
        && str_contains($stylesheet, '.inventory-stocktake-difference--shortage'),
    'Stocktake UI must summarize and filter counts while preserving the existing save and confirm forms.'
);
$inventoryDashboardView = file_get_contents(FRONTEND_PATH . '/views/admin/inventory-dashboard.php');
$batchesView = file_get_contents(FRONTEND_PATH . '/views/admin/batches.php');
$movementsView = file_get_contents(FRONTEND_PATH . '/views/admin/inventory-movements.php');
uiDesignAssert(
    is_string($inventoryDashboardView)
        && str_contains($inventoryDashboardView, 'Xem nhanh tình hình kho: hàng sắp hết, lô sắp hết hạn và các thay đổi gần nhất.')
        && str_contains($inventoryDashboardView, '<th>Số lượng thay đổi</th>')
        && is_string($batchesView)
        && str_contains($batchesView, 'Mỗi lô là một đợt hàng nhập từ một nông trại.')
        && is_string($movementsView)
        && str_contains($movementsView, 'Ghi lại mọi lần hàng vào/ra kho (nhập, bán, điều chỉnh, hủy phiếu). Chỉ xem, không sửa hay xóa được.')
        && str_contains($movementsView, 'Lô là một đợt hàng có mã riêng để truy xuất.')
        && str_contains($inventoryStockView, 'Đã đặt chờ giao là hàng dành cho đơn chưa giao')
        && str_contains($inventoryStockView, 'Còn có thể bán <span')
        && str_contains($batchesView, 'title="Lô là một đợt hàng nhập có mã riêng để truy xuất."')
        && substr_count((string) $inventoryStockView, 'Xem hàng còn bao nhiêu theo từng lô.') === 1
        && substr_count((string) $receiptView, 'Phiếu nháp chưa làm tăng tồn kho.') === 1
        && substr_count((string) $stocktakeView, 'Kiểm kê là đếm hàng thực tế rồi so với số trong hệ thống.') === 1,
    'Inventory pages must show the requested guidance once and provide Vietnamese help for inventory terms.'
);
uiDesignAssert(
    !str_contains((string) $clientLayout, 'client-trace-search')
        && !str_contains((string) $clientLayout, 'traceLookupNav'),
    'Customer navigation must not contain the duplicate batch lookup form.'
);
$traceabilityView = file_get_contents(FRONTEND_PATH . '/views/client/traceability.php');
$traceabilityController = file_get_contents(BACKEND_PATH . '/Controllers/TraceabilityController.php');
$traceabilityScript = file_get_contents(ROOT_PATH . '/js/traceability.js');
$appStyles = file_get_contents(ROOT_PATH . '/css/app.css');
$productView = file_get_contents(FRONTEND_PATH . '/views/client/product.php');
uiDesignAssert(
    is_string($traceabilityView)
        && str_contains($traceabilityView, 'trace-farm-card__media')
        && str_contains($traceabilityView, 'traceability-qr')
        && str_contains($traceabilityView, 'Lô hàng đã xác minh')
        && str_contains($traceabilityView, 'Chờ kiểm định')
        && str_contains($traceabilityView, 'Chờ thực hiện')
        && str_contains($traceabilityView, 'data-trace-map')
        && str_contains($traceabilityView, 'leaflet@1.9.4')
        && !str_contains($traceabilityView, 'Thông tin các bước truy xuất đang được cập nhật')
        && is_string($traceabilityController)
        && str_contains($traceabilityController, 'warehouse_received_at')
        && str_contains($traceabilityController, 'first_stocked_at')
        && str_contains($traceabilityController, 'REGION_COORDINATES')
        && is_string($traceabilityScript)
        && str_contains($traceabilityScript, 'tile.openstreetmap.org')
        && str_contains($traceabilityScript, 'textContent')
        && is_string($appStyles)
        && str_contains($appStyles, '.traceability-page')
        && str_contains($appStyles, '@media (max-width: 767.98px)')
        && is_string($productView)
        && str_contains($productView, 'product-origin-card__qr-link')
        && str_contains($productView, 'product-batch-card__qr')
        && str_contains($productView, 'data-product-quantity')
        && str_contains($productView, 'data-product-subtotal')
        && str_contains($productView, 'data-buy-now')
        && str_contains($productView, 'data-flash-sale-product-form')
        && str_contains($productView, 'data-flash-remaining')
        && str_contains($productView, 'data-product-flash-status')
        && str_contains($productView, 'data-product-submit-for')
        && str_contains($productView, 'data-product-tabs')
        && str_contains($productView, 'data-product-mobile-buy-bar'),
    'Customer product details must expose purchase controls and Flash Sale limits, origin QR, accessible tabs, and the mobile cart bar.'
);
$homeView = file_get_contents(FRONTEND_PATH . '/views/client/home.php');
$bannerScript = file_get_contents(ROOT_PATH . '/js/home-banners.js');
$productSearchScript = file_get_contents(ROOT_PATH . '/js/product-search.js');
$storefrontController = file_get_contents(BACKEND_PATH . '/Controllers/StorefrontController.php');
$clientLayout = file_get_contents(FRONTEND_PATH . '/views/layouts/client.php');
$productForm = file_get_contents(FRONTEND_PATH . '/views/admin/product-form.php');
uiDesignAssert(
    is_string($homeView)
        && str_contains($homeView, 'Tìm sản phẩm và truy xuất nguồn gốc')
        && str_contains($homeView, 'Nhập tên sản phẩm hoặc mã lô in trên nhãn')
        && str_contains($homeView, 'data-suggestions-url')
        && is_string($clientLayout)
        && str_contains($clientLayout, '/js/product-search.js')
        && is_string($productSearchScript)
        && str_contains($productSearchScript, 'setTimeout(loadSuggestions, 300)')
        && str_contains($productSearchScript, 'ArrowDown')
        && str_contains($productSearchScript, 'Escape')
        && str_contains($productSearchScript, 'pointerdown')
        && is_string($storefrontController)
        && str_contains($storefrontController, 'LIMIT 6')
        && str_contains($storefrontController, "'type' => 'batch'")
        && str_contains($storefrontController, "'sku' => 'p.sku'")
        && str_contains($storefrontController, "'category' => 'c.name'")
        && str_contains($storefrontController, "'region' => 'r.name'"),
    'Homepage search must expose accessible suggestions and search products, categories, regions, and exact batches.'
);
uiDesignAssert(
    is_string($homeView)
        && str_contains($homeView, 'data-interval="5000"')
        && str_contains($homeView, 'data-home-banner-prev')
        && str_contains($homeView, 'aria-label="Banner trước"')
        && str_contains($homeView, 'data-home-banner-next')
        && str_contains($homeView, 'aria-label="Banner tiếp theo"')
        && str_contains($homeView, 'data-home-banner-dot')
        && !str_contains($homeView, 'data-home-banner-pause')
        && !str_contains($homeView, 'home-banner-slider__pause')
        && !str_contains($homeView, '>Trước<')
        && !str_contains($homeView, '>Tiếp<')
        && !str_contains($homeView, '>Tạm dừng<')
        && is_string($bannerScript)
        && str_contains($bannerScript, 'reducedMotionQuery')
        && str_contains($bannerScript, 'reducedMotionQuery.matches')
        && str_contains($bannerScript, 'pointerenter')
        && str_contains($bannerScript, 'focusin')
        && str_contains($bannerScript, 'touchstart')
        && str_contains($bannerScript, 'visibilitychange'),
    'Homepage carousel must retain accessible controls, remove pause control, and suspend autoplay during user interaction or reduced motion.'
);
uiDesignAssert(
    !str_contains((string) $bannerScript, 'data-home-banner-pause')
        && !str_contains($stylesheet, 'home-banner-slider__pause')
        && str_contains($stylesheet, '@media (max-width: 767.98px)')
        && str_contains($stylesheet, 'home-banner-slider__controls .home-banner-slider__arrow'),
    'Homepage carousel styles and script must not retain pause-control code and must keep mobile arrows available.'
);
$voucherHeadingPosition = is_string($homeView) ? strpos($homeView, 'id="homeVoucherHeading"') : false;
$processHeadingPosition = is_string($homeView) ? strpos($homeView, 'id="homeProcessHeading"') : false;
$aboutHeadingPosition = is_string($homeView) ? strpos($homeView, 'id="homeAboutHeading"') : false;
$featuredProductsPosition = is_string($homeView) ? strpos($homeView, 'Sản phẩm nổi bật') : false;
$homepageRenderOrder = is_string($homeView)
    ? preg_match(
        '/echo \$homeSections\[\'top\'\],\s*\$homeSections\[\'flashSale\'\],\s*\$homeSections\[\'categories\'\],\s*\$homeSections\[\'vouchers\'\],\s*\$homeSections\[\'products\'\],\s*\$homeSections\[\'regions\'\],\s*\$homeSections\[\'process\'\],\s*\$homeSections\[\'reviews\'\];/s',
        $homeView
    )
    : false;
uiDesignAssert(
    is_string($homeView)
        && is_int($voucherHeadingPosition)
        && is_int($processHeadingPosition)
        && is_int($aboutHeadingPosition)
        && is_int($featuredProductsPosition)
        && $aboutHeadingPosition < $processHeadingPosition
        && $homepageRenderOrder === 1
        && str_contains($homeView, 'id="homeVoucherHeading"')
        && str_contains($homeView, 'Sản phẩm nổi bật &amp; bán chạy')
        && str_contains($homeView, 'Nông sản theo mùa')
        && str_contains($homeView, 'Nhận tin khuyến mãi')
        && str_contains((string) $productForm, 'name="season_months[]"')
        && str_contains($homeView, 'Quy trình từ vườn đến bàn ăn')
        && substr_count($homeView, '<symbol id="home-process-') === 5
        && substr_count($homeView, "['number' => '") === 5
        && str_contains($homeView, 'href="#traceLookupHome"')
        && str_contains($homeView, 'home-process__cta')
        && str_contains($homeView, 'Kiểm định và nhập lô')
        && str_contains($homeView, 'Phí vận chuyển theo vùng.')
        && str_contains($homeView, 'Xem lại nguồn gốc sản phẩm.')
        && str_contains($homeView, 'Giới thiệu hệ thống')
        && str_contains($homeView, 'Website Nông Sản Sạch kết nối nông sản theo mùa từ các nông trại ở miền Bắc, miền Trung và miền Nam.')
        && substr_count($homeView, '<?= e($sentence) ?>') === 1
        && str_contains($homeView, 'data-home-stat-counter')
        && str_contains($homeView, 'Sản phẩm đang bán')
        && str_contains($homeView, 'Vùng miền')
        && str_contains($homeView, "e(\$step['title'])")
        && str_contains($homeView, "e(\$step['description'])")
        && str_contains($homeView, 'e($sentence)')
        && str_contains($homeView, 'number_format($stat[\'value\']'),
    'Homepage sections must render in the requested order, merge the system introduction and process, and escape all displayed content.'
);
$homeStatsScript = file_get_contents(ROOT_PATH . '/js/home-stats-counter.js');
uiDesignAssert(
    is_string($homeStatsScript)
        && str_contains($homeStatsScript, 'IntersectionObserver')
        && str_contains($homeStatsScript, 'prefers-reduced-motion: reduce')
        && str_contains($homeStatsScript, 'requestAnimationFrame')
        && str_contains($homeView, '/js/home-stats-counter.js')
        && is_string($storefrontController)
        && str_contains($storefrontController, 'FROM products p')
        && str_contains($storefrontController, 'JOIN categories c ON c.id = p.category_id AND c.is_active = 1')
        && str_contains($storefrontController, 'JOIN regions r ON r.id = p.region_id AND r.is_active = 1')
        && str_contains($storefrontController, "WHERE p.status = 'active' AND p.deleted_at IS NULL) AS products")
        && str_contains($storefrontController, "(SELECT COUNT(*) FROM farms WHERE status = 'active') AS farms")
        && str_contains($storefrontController, '(SELECT COUNT(*) FROM regions WHERE level = 1 AND is_active = 1) AS regions')
        && str_contains($storefrontController, '(SELECT COUNT(*) FROM product_batches) AS batches')
        && str_contains($storefrontController, "'homeStats' => \$homeStats")
        && str_contains($storefrontController, 'max(0, (int) $count)')
        && str_contains($stylesheet, '.home-process__steps::before')
        && str_contains($stylesheet, '.home-process__number')
        && str_contains($stylesheet, '.home-process__icon svg')
        && str_contains($stylesheet, '.home-about__stats')
        && str_contains($stylesheet, '.home-about__stat')
        && str_contains($stylesheet, 'font-size: clamp(2.5rem, 6vw, 3rem)')
        && str_contains($stylesheet, '@media (max-width: 767.98px)'),
    'Homepage counters must animate only on intersection without reduced motion and retain database values in responsive styles.'
);
$voucherWalletService = file_get_contents(BACKEND_PATH . '/Core/VoucherWalletService.php');
$homepageFlashSaleScript = file_get_contents(ROOT_PATH . '/js/flash-sale.js');
uiDesignAssert(
    is_string($voucherWalletService)
        && str_contains($voucherWalletService, 'GET_LOCK(:lock_name, 5)')
        && str_contains($voucherWalletService, 'SELECT discount_type FROM vouchers')
        && str_contains($voucherWalletService, "'percent' => [")
        && str_contains($voucherWalletService, "'fixed' => [")
        && str_contains($voucherWalletService, "'shipping' => [")
        && str_contains($voucherWalletService, "'code_type' => 'FREESHIP'")
        && str_contains($voucherWalletService, "\$codePrefix = 'NS-' . \$template['code_type'] . '-' . \$now->format('md');")
        && str_contains($voucherWalletService, 'alternative.discount_type = v.discount_type')
        && str_contains($homeView, 'home-voucher-card--<?= e($voucherTheme) ?>')
        && str_contains($homeView, 'array_slice($publicVouchers, 0, 3)')
        && str_contains($homeView, "str_repeat('★', \$reviewRating)")
        && str_contains($homeView, 'aria-label="<?= $reviewRating ?> trên 5 sao"')
        && is_string($storefrontController)
        && str_contains($storefrontController, 'CHAR_LENGTH(TRIM(r.content)) DESC')
        && str_contains($storefrontController, 'LIMIT :review_limit OFFSET :review_offset')
        && str_contains($storefrontController, 'count($reviewCandidates) === 100')
        && str_contains($storefrontController, '$reviewers[$reviewerId] = true')
        && str_contains($storefrontController, '$reviewContents[$contentKey] = true')
        && is_string($stylesheet)
        && str_contains($stylesheet, '.home-voucher-card--percent')
        && str_contains($stylesheet, '.home-voucher-card--fixed')
        && str_contains($stylesheet, '.home-voucher-card--shipping')
        && str_contains($stylesheet, '.home-flash-sale__header')
        && str_contains($stylesheet, 'justify-content: space-between;')
        && str_contains($stylesheet, '.home-flash-sale__carousel-item')
        && str_contains($stylesheet, 'width: 190px;')
        && str_contains($stylesheet, 'flex: 0 0 190px;')
        && is_string($homepageFlashSaleScript)
        && str_contains($homepageFlashSaleScript, 'carousel.scrollWidth > carousel.clientWidth + 1')
        && !str_contains($homepageFlashSaleScript, "carousel.classList.toggle('is-expanded'")
        && !str_contains($stylesheet, '.home-flash-sale__track.is-expanded'),
    'Homepage vouchers, reviews, and Flash Sale layout must retain their diversity and responsive display rules.'
);

ob_start();
View::renderError(500, new RuntimeException('private-database-detail'), false);
$errorPage = (string) ob_get_clean();
uiDesignAssert(
    http_response_code() === 500
        && str_contains($errorPage, 'Đã xảy ra lỗi máy chủ')
        && !str_contains($errorPage, 'private-database-detail')
        && str_contains($errorPage, '/css/app.css')
        && !str_contains($errorPage, 'cdn.jsdelivr.net'),
    'Production error pages must be styled locally and must not expose technical details.'
);

echo "PASS shared tokens and reusable component styles\n";
echo "PASS local assets and responsive navigation selectors\n";
echo "PASS production error detail suppression\n";
