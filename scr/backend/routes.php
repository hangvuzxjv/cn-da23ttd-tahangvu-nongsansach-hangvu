<?php

$router->get('/', [HomeController::class, 'index']);
$router->get('/voucher-cua-toi', [CustomerVoucherController::class, 'wallet'], ['auth']);
$router->get('/kho-voucher', [CustomerVoucherController::class, 'shop']);
$router->post('/kho-voucher/{id}/luu', [CustomerVoucherController::class, 'claim'], ['csrf']);
$router->post('/nhan-uu-dai', [CustomerVoucherController::class, 'subscribeNewsletter'], ['csrf']);
$router->get('/tim-kiem', [StorefrontController::class, 'search']);
$router->get('/san-pham', [StorefrontController::class, 'shop']);
$router->get('/san-pham/goi-y', [StorefrontController::class, 'suggestions']);
$router->get('/san-pham/{slug}', [StorefrontController::class, 'product']);
$router->get('/flash-sale/status', [StorefrontController::class, 'flashSaleProgress']);
$router->get('/flash-sale', [StorefrontController::class, 'flashSales']);
$router->get('/gioi-thieu', static fn () => (new PagesController())->show('gioi-thieu'));
$router->get('/chinh-sach-doi-tra', static fn () => (new PagesController())->show('chinh-sach-doi-tra'));
$router->get('/chinh-sach-van-chuyen', static fn () => (new PagesController())->show('chinh-sach-van-chuyen'));
$router->get('/chinh-sach-bao-mat', static fn () => (new PagesController())->show('chinh-sach-bao-mat'));
$router->get('/dieu-khoan-su-dung', static fn () => (new PagesController())->show('dieu-khoan-su-dung'));
$router->get('/cau-hoi-thuong-gap', [FaqController::class, 'index']);
$router->get('/lien-he', [PagesController::class, 'contact']);
$router->post('/lien-he', [PagesController::class, 'submitContact'], ['csrf']);
$router->get('/vung-mien/{slug}', [StorefrontController::class, 'region']);
$router->get('/danh-muc/{slug}', [StorefrontController::class, 'category']);
$router->get('/sitemap.xml', [StorefrontController::class, 'sitemap']);
$router->get('/gio-hang', [CheckoutController::class, 'cart']);
$router->post('/gio-hang/them', [CheckoutController::class, 'addToCart'], ['csrf']);
$router->post('/gio-hang/cap-nhat', [CheckoutController::class, 'updateCart'], ['csrf']);
$router->get('/tai-khoan/yeu-thich', [CustomerFeaturesController::class, 'wishlist'], ['auth']);
$router->get('/tai-khoan/nhiem-vu', [CustomerFeaturesController::class, 'missions'], ['auth']);
$router->post('/yeu-thich/chuyen-doi', [CustomerFeaturesController::class, 'toggleWishlist'], ['auth', 'csrf']);
$router->post('/danh-gia', [CustomerFeaturesController::class, 'saveReview'], ['auth', 'csrf']);
$router->get('/thanh-toan', [CheckoutController::class, 'checkout'], ['auth']);
$router->post('/thanh-toan/xem-voucher', [CheckoutController::class, 'previewVoucher'], ['auth', 'csrf']);
$router->post('/thanh-toan/dat-hang', [CheckoutController::class, 'placeOrder'], ['auth', 'csrf']);
$router->get('/dat-hang-thanh-cong/{id}', [CheckoutController::class, 'success'], ['auth']);
$router->get('/tai-khoan/don-hang', [CheckoutController::class, 'myOrders'], ['auth']);
$router->get('/tai-khoan/don-hang/{id}', [CheckoutController::class, 'myOrder'], ['auth']);
$router->post('/tai-khoan/don-hang/{id}/da-nhan-hang', [CheckoutController::class, 'confirmReceived'], ['auth', 'csrf']);
$router->get('/tai-khoan/don-hang/{id}/thanh-toan', [CheckoutController::class, 'paymentWaiting'], ['auth']);
$router->post('/tai-khoan/don-hang/{id}/thanh-toan/bien-lai', [CheckoutController::class, 'uploadPaymentProof'], ['auth', 'csrf']);
$router->post('/tai-khoan/don-hang/{id}/thanh-toan/vnpay', [CheckoutController::class, 'retryVnpay'], ['auth', 'csrf']);
$router->get('/thanh-toan/vnpay/return', [CheckoutController::class, 'vnpayReturn']);
$router->get('/thanh-toan/vnpay/ipn', [CheckoutController::class, 'vnpayIpn']);
$router->post('/tai-khoan/don-hang/{id}/huy', [CheckoutController::class, 'cancelMyOrder'], ['auth', 'csrf']);
$router->post('/tai-khoan/don-hang/{id}/mua-lai', [CheckoutController::class, 'reorder'], ['auth', 'csrf']);
$router->get('/tai-khoan/don-hang/{id}/tra-hang', [OrderReturnsController::class, 'createForm'], ['auth']);
$router->post('/tai-khoan/don-hang/{id}/tra-hang', [OrderReturnsController::class, 'create'], ['auth', 'csrf']);
$router->get('/tai-khoan/yeu-cau-tra-hang/{id}', [OrderReturnsController::class, 'show'], ['auth']);
$router->post('/tai-khoan/yeu-cau-tra-hang/{id}/huy', [OrderReturnsController::class, 'cancel'], ['auth', 'csrf']);
$router->get('/tai-khoan/yeu-cau-tra-hang/{id}/anh/{imageId}', [OrderReturnsController::class, 'customerImage'], ['auth']);
$router->get('/ho-tro', static function (): void {
    redirect('/lien-he');
});
$router->get('/ho-tro/tao', static function (): void {
    redirect('/lien-he');
});
$router->get('/ho-tro/{id}', static function (): void {
    redirect('/lien-he');
});
$router->get('/_health', static function (): Response {
    $connected = false;
    try {
        Database::connection()->query('SELECT 1');
        $connected = true;
    } catch (PDOException) {
        $connected = false;
    }

    return new Response(
        json_encode([
            'status' => 'ok',
            'php_version' => PHP_VERSION,
            'database_connected' => $connected,
        ], JSON_THROW_ON_ERROR),
        $connected ? 200 : 503,
        ['Content-Type' => 'application/json; charset=UTF-8', 'Cache-Control' => 'no-store']
    );
});
$router->get('/truy-xuat', [TraceabilityController::class, 'lookup']);
$router->get('/truy-xuat/{code}', [TraceabilityController::class, 'show']);
$router->get('/qr/{code}', [TraceabilityController::class, 'qr']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], ['csrf']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], ['csrf']);
$router->get('/verify-email-otp', [AuthController::class, 'showRegistrationOtp']);
$router->post('/verify-email-otp', [AuthController::class, 'verifyRegistrationOtp'], ['csrf']);
$router->post('/verify-email-otp/resend', [AuthController::class, 'resendRegistrationOtp'], ['csrf']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'forgotPassword'], ['csrf']);
$router->get('/forgot-password/code', [AuthController::class, 'showPasswordResetOtp']);
$router->post('/forgot-password/code', [AuthController::class, 'verifyPasswordResetOtp'], ['csrf']);
$router->post('/forgot-password/code/resend', [AuthController::class, 'resendPasswordResetOtp'], ['csrf']);
$router->get('/reset-password/{slug}', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password/{slug}', [AuthController::class, 'resetPassword'], ['csrf']);
$router->get('/verify-email/{slug}', [AuthController::class, 'verifyEmail']);
$router->post('/email/xac-minh/gui-lai', [AuthController::class, 'resendVerification'], ['auth', 'csrf']);
$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], ['auth', 'csrf']);
$router->post('/notifications/{id}/delete', [NotificationController::class, 'delete'], ['auth', 'csrf']);
$router->post('/notifications/delete-read', [NotificationController::class, 'deleteRead'], ['auth', 'csrf']);
$router->post('/notifications/delete-all', [NotificationController::class, 'deleteAll'], ['auth', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);
$router->get('/profile', [ProfileController::class, 'show'], ['auth']);
$router->post('/profile', [ProfileController::class, 'update'], ['auth', 'csrf']);
$router->post('/profile/password', [ProfileController::class, 'changePassword'], ['auth', 'csrf']);
$router->get('/addresses', [ProfileController::class, 'addresses'], ['auth']);
$router->post('/addresses', [ProfileController::class, 'storeAddress'], ['auth', 'csrf']);
$router->post('/addresses/{id}/default', [ProfileController::class, 'setDefaultAddress'], ['auth', 'csrf']);
$router->post('/addresses/{id}', [ProfileController::class, 'updateAddress'], ['auth', 'csrf']);
$router->post('/addresses/{id}/delete', [ProfileController::class, 'deleteAddress'], ['auth', 'csrf']);
$router->get('/admin', [AdminController::class, 'index'], ['permission:dashboard.view']);
$router->get('/admin/search', [AdminSearchController::class, 'index'], ['permission:dashboard.view']);
$router->get('/admin/support', [SupportAdminController::class, 'index'], ['permission:support.manage']);
$router->get('/admin/support/{id}', [SupportAdminController::class, 'show'], ['permission:support.manage']);
$router->post('/admin/support/{id}/reply', [SupportAdminController::class, 'reply'], ['permission:support.manage', 'csrf']);
$router->post('/admin/support/{id}/status', [SupportAdminController::class, 'updateStatus'], ['permission:support.manage', 'csrf']);
$router->get('/admin/reports.csv', [AdminReportsController::class, 'exportCsv'], ['permission:reports.view']);
$router->get('/admin/reports', [AdminReportsController::class, 'index'], ['permission:reports.view']);
$router->get('/admin/content/pages', [AdminContentController::class, 'pages'], ['permission:content.view']);
$router->post('/admin/content/pages/{id}', [AdminContentController::class, 'savePage'], ['permission:content.manage', 'csrf']);
$router->get('/admin/content/faqs', [AdminFaqController::class, 'index'], ['permission:faq.manage']);
$router->post('/admin/content/faqs', [AdminFaqController::class, 'create'], ['permission:faq.manage', 'csrf']);
$router->get('/admin/content/faqs/{id}/edit', [AdminFaqController::class, 'edit'], ['permission:faq.manage']);
$router->post('/admin/content/faqs/{id}', [AdminFaqController::class, 'update'], ['permission:faq.manage', 'csrf']);
$router->post('/admin/content/faqs/{id}/toggle', [AdminFaqController::class, 'toggle'], ['permission:faq.manage', 'csrf']);
$router->post('/admin/content/faqs/{id}/delete', [AdminFaqController::class, 'delete'], ['permission:faq.manage', 'csrf']);
$router->get('/admin/content/banners', [AdminContentController::class, 'banners'], ['permission:content.view']);
$router->get('/admin/content/banners/{id}/edit', [AdminContentController::class, 'editBanner'], ['permission:content.view']);
$router->post('/admin/content/banners', [AdminContentController::class, 'saveBanner'], ['permission:content.manage', 'csrf']);
$router->post('/admin/content/banners/{id}', [AdminContentController::class, 'saveBanner'], ['permission:content.manage', 'csrf']);
$router->post('/admin/content/banners/{id}/toggle', [AdminContentController::class, 'toggleBanner'], ['permission:content.manage', 'csrf']);
$router->post('/admin/content/banners/{id}/delete', [AdminContentController::class, 'deleteBanner'], ['permission:content.manage', 'csrf']);
$router->get('/admin/contacts', [AdminContentController::class, 'contacts'], ['permission:contacts.view']);
$router->post('/admin/contacts/{id}/status', [AdminContentController::class, 'updateContact'], ['permission:contacts.manage', 'csrf']);
$router->post('/admin/contacts/notification-email', [AdminContentController::class, 'saveContactEmail'], ['permission:contacts.manage', 'csrf']);
$router->post('/admin/contacts/store-info', [AdminContentController::class, 'saveStoreContactSettings'], ['permission:contacts.manage', 'csrf']);
$router->post('/admin/contacts/tawk', [AdminContentController::class, 'saveTawkSettings'], ['permission:contacts.manage', 'csrf']);
$router->get('/admin/mail', [AdminMailController::class, 'index'], ['permission:mail.view']);
$router->post('/admin/mail/driver', [AdminMailController::class, 'saveDriver'], ['permission:mail.manage', 'csrf']);
$router->post('/admin/mail/test', [AdminMailController::class, 'sendTest'], ['permission:mail.manage', 'csrf']);
$router->post('/admin/mail/{id}/resend', [AdminMailController::class, 'resend'], ['permission:mail.manage', 'csrf']);
$router->get('/admin/flash-sales', [FlashSaleAdminController::class, 'index'], ['permission:flash_sales.view']);
$router->get('/admin/flash-sales/new', [FlashSaleAdminController::class, 'create'], ['permission:flash_sales.manage']);
$router->get('/admin/flash-sales/products', [FlashSaleAdminController::class, 'products'], ['permission:flash_sales.view']);
$router->post('/admin/flash-sales', [FlashSaleAdminController::class, 'save'], ['permission:flash_sales.manage', 'csrf']);
$router->post('/admin/flash-sales/{id}/cancel', [FlashSaleAdminController::class, 'cancel'], ['permission:flash_sales.manage', 'csrf']);
$router->post('/admin/flash-sales/{id}/delete', [FlashSaleAdminController::class, 'delete'], ['permission:flash_sales.manage', 'csrf']);
$router->get('/admin/flash-sales/{id}', [FlashSaleAdminController::class, 'show'], ['permission:flash_sales.view']);
$router->get('/admin/users', [AdminController::class, 'users'], ['permission:users.view']);
$router->post('/admin/users/{id}/update', [AdminController::class, 'updateUser'], ['permission:users.manage', 'csrf']);
$router->get('/admin/orders', [CommerceAdminController::class, 'orders'], ['permission:orders.view']);
$router->get('/admin/delivery-failures', [CommerceAdminController::class, 'deliveryFailures'], ['permission:delivery_failures.view']);
$router->get('/admin/cod-risk', [CommerceAdminController::class, 'codRisk'], ['permission:cod_risk.manage']);
$router->get('/admin/returns', [OrderReturnsAdminController::class, 'index'], ['permission:returns.manage']);
$router->get('/admin/returns/{id}', [OrderReturnsAdminController::class, 'show'], ['permission:returns.manage']);
$router->get('/admin/returns/{id}/anh/{imageId}', [OrderReturnsAdminController::class, 'image'], ['permission:returns.manage']);
$router->post('/admin/returns/{id}/approve', [OrderReturnsAdminController::class, 'approve'], ['permission:returns.manage', 'csrf']);
$router->post('/admin/returns/{id}/reject', [OrderReturnsAdminController::class, 'reject'], ['permission:returns.manage', 'csrf']);
$router->post('/admin/returns/{id}/refunded', [OrderReturnsAdminController::class, 'markRefunded'], ['permission:returns.manage', 'csrf']);
$router->post('/admin/cod-risk/settings', [CommerceAdminController::class, 'saveCodRiskSettings'], ['permission:cod_risk.manage', 'csrf']);
$router->post('/admin/cod-risk/waive', [CommerceAdminController::class, 'waiveCodRisk'], ['permission:cod_risk.manage', 'csrf']);
$router->get('/admin/orders.csv', [CommerceAdminController::class, 'exportOrders'], ['permission:orders.view']);
$router->get('/admin/orders/{id}', [CommerceAdminController::class, 'order'], ['permission:orders.view']);
$router->post('/admin/orders/bulk-next', [CommerceAdminController::class, 'advanceOrders'], ['permission_any:orders.manage,orders.fulfill', 'csrf']);
$router->post('/admin/orders/{id}/next', [CommerceAdminController::class, 'advanceOrder'], ['permission_any:orders.manage,orders.fulfill', 'csrf']);
$router->post('/admin/orders/{id}/status', [CommerceAdminController::class, 'updateOrder'], ['permission_any:orders.manage,orders.fulfill', 'csrf']);
$router->post('/admin/orders/{id}/delivery-failure', [CommerceAdminController::class, 'recordDeliveryFailure'], ['permission:orders.manage', 'csrf']);
$router->get('/admin/payments', [CommerceAdminController::class, 'payments'], ['permission:orders.view']);
$router->get('/admin/payments/settings', [CommerceAdminController::class, 'paymentSettings'], ['permission:orders.manage']);
$router->post('/admin/payments/settings', [CommerceAdminController::class, 'savePaymentSettings'], ['permission:orders.manage', 'csrf']);
$router->get('/admin/payments/{id}/proof', [CommerceAdminController::class, 'paymentProof'], ['permission:orders.view']);
$router->post('/admin/payments/{id}/confirm', [CommerceAdminController::class, 'confirmPayment'], ['permission:orders.manage', 'csrf']);
$router->post('/admin/payments/{id}/reconcile-vnpay', [CommerceAdminController::class, 'reconcileVnpayPayment'], ['permission:orders.manage', 'csrf']);
$router->post('/admin/payments/{id}/reject', [CommerceAdminController::class, 'rejectPayment'], ['permission:orders.manage', 'csrf']);
$router->post('/admin/payments/{id}/refund', [CommerceAdminController::class, 'refundPayment'], ['permission:orders.manage', 'csrf']);
$router->post('/admin/payments/{id}/delivery-failure-refund', [CommerceAdminController::class, 'markDeliveryFailureRefunded'], ['permission:orders.manage', 'csrf']);
$router->get('/admin/payments/{id}', [CommerceAdminController::class, 'payment'], ['permission:orders.view']);
$router->get('/admin/vouchers', [CommerceAdminController::class, 'vouchers'], ['permission:vouchers.view']);
$router->get('/admin/vouchers/missions', [CommerceAdminController::class, 'voucherMissionSettings'], ['permission:vouchers.manage']);
$router->post('/admin/vouchers/missions', [CommerceAdminController::class, 'saveVoucherMissionSettings'], ['permission:vouchers.manage', 'csrf']);
$router->get('/admin/vouchers/create', [CommerceAdminController::class, 'createVoucher'], ['permission:vouchers.view']);
$router->get('/admin/vouchers/{id}/edit', [CommerceAdminController::class, 'editVoucher'], ['permission:vouchers.view']);
$router->get('/admin/vouchers/{id}/gift', [CommerceAdminController::class, 'voucherGift'], ['permission:vouchers.manage']);
$router->post('/admin/vouchers', [CommerceAdminController::class, 'saveVoucher'], ['permission:vouchers.manage', 'csrf']);
$router->post('/admin/vouchers/{id}/gift', [CommerceAdminController::class, 'giftVoucher'], ['permission:vouchers.manage', 'csrf']);
$router->post('/admin/vouchers/{id}/revoke', [CommerceAdminController::class, 'revokeVoucherHolder'], ['permission:vouchers.manage', 'csrf']);
$router->post('/admin/vouchers/{id}/toggle', [CommerceAdminController::class, 'toggleVoucher'], ['permission:vouchers.manage', 'csrf']);
$router->post('/admin/vouchers/{id}/duplicate', [CommerceAdminController::class, 'duplicateVoucher'], ['permission:vouchers.manage', 'csrf']);
$router->post('/admin/vouchers/{id}/delete', [CommerceAdminController::class, 'deleteVoucher'], ['permission:vouchers.manage', 'csrf']);
$router->post('/admin/vouchers/{id}', [CommerceAdminController::class, 'saveVoucher'], ['permission:vouchers.manage', 'csrf']);
$router->get('/admin/shipping', [CommerceAdminController::class, 'shipping'], ['permission:shipping.view']);
$router->post('/admin/shipping/defaults', [CommerceAdminController::class, 'saveShippingDefaults'], ['permission:shipping.manage', 'csrf']);
$router->post('/admin/shipping/bulk', [CommerceAdminController::class, 'bulkSaveShipping'], ['permission:shipping.manage', 'csrf']);
$router->post('/admin/shipping', [CommerceAdminController::class, 'saveShipping'], ['permission:shipping.manage', 'csrf']);
$router->post('/admin/shipping/{id}', [CommerceAdminController::class, 'saveShipping'], ['permission:shipping.manage', 'csrf']);
$router->post('/admin/shipping/{id}/delete', [CommerceAdminController::class, 'deleteShipping'], ['permission:shipping.manage', 'csrf']);
$router->get('/admin/reviews', [ReviewAdminController::class, 'index'], ['permission:reviews.view']);
$router->post('/admin/reviews/{id}/status', [ReviewAdminController::class, 'updateStatus'], ['permission:reviews.manage', 'csrf']);
$router->post('/admin/reviews/{id}/delete', [ReviewAdminController::class, 'delete'], ['permission:reviews.manage', 'csrf']);
$router->get('/admin/customers', [AdminController::class, 'customers'], ['permission:customers.view']);
$router->get('/admin/inventory', [InventoryAdminController::class, 'index'], ['permission:inventory.view']);
$router->post('/admin/inventory/settings', [InventoryAdminController::class, 'updateSettings'], ['permission:inventory.manage', 'csrf']);
$router->post('/admin/inventory/expire-batches', [InventoryAdminController::class, 'endExpiredBatches'], ['permission:inventory.manage', 'csrf']);
$router->get('/admin/inventory/stock', [InventoryAdminController::class, 'stock'], ['permission:inventory.view']);
$router->get('/admin/inventory/stock.csv', [InventoryAdminController::class, 'exportCsv'], ['permission:inventory.view']);
$router->post('/admin/inventory/movement', [InventoryAdminController::class, 'issueOrAdjust'], ['permission:inventory.manage', 'csrf']);
$router->get('/admin/inventory/movements', [InventoryAdminController::class, 'movements'], ['permission:inventory.view']);
$router->get('/admin/inventory/receipts', [InventoryAdminController::class, 'receipts'], ['permission:inventory.view']);
$router->post('/admin/inventory/receipts', [InventoryAdminController::class, 'createReceipt'], ['permission:inventory.manage', 'csrf']);
$router->post('/admin/inventory/receipts/{id}/confirm', [InventoryAdminController::class, 'confirmReceipt'], ['permission:inventory.manage', 'csrf']);
$router->post('/admin/inventory/receipts/{id}/cancel', [InventoryAdminController::class, 'cancelReceipt'], ['permission:inventory.manage', 'csrf']);
$router->get('/admin/inventory/stocktakes', [InventoryAdminController::class, 'stocktakes'], ['permission:inventory.view']);
$router->post('/admin/inventory/stocktakes', [InventoryAdminController::class, 'createStocktake'], ['permission:inventory.manage', 'csrf']);
$router->post('/admin/inventory/stocktakes/{id}/counts', [InventoryAdminController::class, 'updateStocktakeCounts'], ['permission:inventory.manage', 'csrf']);
$router->post('/admin/inventory/stocktakes/{id}/confirm', [InventoryAdminController::class, 'confirmStocktake'], ['permission:inventory.manage', 'csrf']);
$router->get('/admin/batches', [TraceAdminController::class, 'batches'], ['permission:batches.view']);
$router->post('/admin/batches', [TraceAdminController::class, 'storeBatch'], ['permission:batches.manage', 'csrf']);
$router->get('/admin/batches/{id}', [TraceAdminController::class, 'showBatch'], ['permission:batches.view']);
$router->post('/admin/batches/{id}/update', [TraceAdminController::class, 'updateBatch'], ['permission:batches.manage', 'csrf']);
$router->post('/admin/batches/{id}/delete', [TraceAdminController::class, 'deleteBatch'], ['permission:batches.manage', 'csrf']);
$router->post('/admin/batches/{id}/events', [TraceAdminController::class, 'storeEvent'], ['permission:batches.manage', 'csrf']);
$router->post('/admin/batches/{id}/events/quick', [TraceAdminController::class, 'quickEvents'], ['permission:batches.manage', 'csrf']);
$router->post('/admin/trace-events/{id}/update', [TraceAdminController::class, 'updateEvent'], ['permission:batches.manage', 'csrf']);
$router->post('/admin/trace-events/{id}/delete', [TraceAdminController::class, 'deleteEvent'], ['permission:batches.manage', 'csrf']);
$router->get('/admin/farms', [TraceAdminController::class, 'farms'], ['permission:farms.view']);
$router->post('/admin/farms', [TraceAdminController::class, 'storeFarm'], ['permission:farms.manage', 'csrf']);
$router->post('/admin/farms/{id}/update', [TraceAdminController::class, 'updateFarm'], ['permission:farms.manage', 'csrf']);
$router->post('/admin/farms/{id}/delete', [TraceAdminController::class, 'deleteFarm'], ['permission:farms.manage', 'csrf']);
$router->get('/admin/labels', [TraceAdminController::class, 'printLabels'], ['permission:batches.view']);
$router->get('/admin/regions', [CatalogAdminController::class, 'regions'], ['permission:regions.view']);
$router->post('/admin/regions', [CatalogAdminController::class, 'storeRegion'], ['permission:regions.manage', 'csrf']);
$router->post('/admin/regions/{id}/update', [CatalogAdminController::class, 'updateRegion'], ['permission:regions.manage', 'csrf']);
$router->post('/admin/regions/{id}/delete', [CatalogAdminController::class, 'deleteRegion'], ['permission:regions.manage', 'csrf']);
$router->get('/admin/categories', [CatalogAdminController::class, 'categories'], ['permission:categories.view']);
$router->post('/admin/categories', [CatalogAdminController::class, 'storeCategory'], ['permission:categories.manage', 'csrf']);
$router->post('/admin/categories/{id}/update', [CatalogAdminController::class, 'updateCategory'], ['permission:categories.manage', 'csrf']);
$router->post('/admin/categories/{id}/delete', [CatalogAdminController::class, 'deleteCategory'], ['permission:categories.manage', 'csrf']);
$router->get('/admin/products', [CatalogAdminController::class, 'products'], ['permission:products.view']);
$router->get('/admin/products/missing-images', [CatalogAdminController::class, 'productsMissingImages'], ['permission:products.view']);
$router->get('/admin/products/new', [CatalogAdminController::class, 'newProduct'], ['permission:products.manage']);
$router->post('/admin/products', [CatalogAdminController::class, 'storeProduct'], ['permission:products.manage', 'csrf']);
$router->get('/admin/products/{id}/edit', [CatalogAdminController::class, 'editProduct'], ['permission:products.manage']);
$router->post('/admin/products/{id}/edit', [CatalogAdminController::class, 'updateProduct'], ['permission:products.manage', 'csrf']);
$router->post('/admin/products/{id}/delete', [CatalogAdminController::class, 'deleteProduct'], ['permission:products.manage', 'csrf']);
$router->post('/admin/products/{id}/images/reorder', [CatalogAdminController::class, 'reorderImages'], ['permission:products.manage', 'csrf']);
$router->post('/admin/products/images/{id}/delete', [CatalogAdminController::class, 'deleteImage'], ['permission:products.manage', 'csrf']);
$router->get('/products/{slug}', [StorefrontController::class, 'product']);
$router->get('/users/{id}', [HomeController::class, 'user']);

if (($config['app']['debug'] ?? false) === true) {
    $router->post('/_dev/inventory-test/issue', [InventoryAdminController::class, 'testIssue']);
    $router->get('/_dev/db-check', static function () use ($config): Response {
        $database = Database::connection();
        $tableQuery = $database->prepare(
            'SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :database_name AND TABLE_TYPE = \'BASE TABLE\'
             ORDER BY TABLE_NAME'
        );
        $tableQuery->execute(['database_name' => $config['database']['name']]);
        $tables = $tableQuery->fetchAll(PDO::FETCH_COLUMN);

        $rows = '';
        foreach ($tables as $table) {
            $quotedTable = '`' . str_replace('`', '``', $table) . '`';
            $count = (int) $database->query('SELECT COUNT(*) FROM ' . $quotedTable)->fetchColumn();
            $rows .= '<tr><td>' . e($table) . '</td><td>' . $count . '</td></tr>';
        }

        $content = '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Database check</title>'
            . '<h1>Kết nối cơ sở dữ liệu thành công</h1>'
            . '<p>Số bảng: ' . count($tables) . '</p>'
            . '<table><thead><tr><th>Bảng</th><th>Số bản ghi</th></tr></thead><tbody>'
            . $rows . '</tbody></table></html>';

        return new Response($content, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    });
}
