<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function voucherWalletAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function voucherWalletExpectPricingError(callable $action, string $expectedMessage): void
{
    try {
        $action();
    } catch (PricingException $exception) {
        voucherWalletAssert(
            str_contains($exception->getMessage(), $expectedMessage),
            'Expected pricing error "' . $expectedMessage . '", got "' . $exception->getMessage() . '".'
        );
        return;
    }
    throw new RuntimeException('Expected pricing error: ' . $expectedMessage);
}

function voucherWalletCreateUser(PDO $database, string $name, string $role = 'customer'): int
{
    $database->prepare(
        'INSERT INTO users (name, email, phone, password, role, status)
         VALUES (:name, :email, \'0900000000\', :password, :role, \'active\')'
    )->execute([
        'name' => $name,
        'email' => 'voucher-wallet-' . bin2hex(random_bytes(8)) . '@example.test',
        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
        'role' => $role,
    ]);
    return (int) $database->lastInsertId();
}

function voucherWalletCreateVoucher(PDO $database, string $code, string $autoRule = 'none', ?int $validDays = null): int
{
    $database->prepare(
        'INSERT INTO vouchers
            (code, description, discount_type, discount_value, minimum_order, maximum_discount,
             usage_limit, per_user_limit, starts_at, ends_at, status, audience, auto_rule, valid_days_after_grant)
         VALUES (:code, :description, \'fixed\', 10000, 0, NULL,
                 1000, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 365 DAY),
                 \'active\', \'targeted\', :auto_rule, :valid_days)'
    )->execute([
        'code' => $code,
        'description' => 'Voucher wallet test',
        'auto_rule' => $autoRule,
        'valid_days' => $validDays,
    ]);
    return (int) $database->lastInsertId();
}

function voucherWalletCreatePublicVoucher(PDO $database, string $code): int
{
    $database->prepare(
        'INSERT INTO vouchers
            (code, description, discount_type, discount_value, minimum_order, maximum_discount,
             usage_limit, per_user_limit, starts_at, ends_at, status, audience, auto_rule, valid_days_after_grant)
         VALUES (:code, :description, \'fixed\', 12000, 0, NULL,
                 1000, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 30 DAY),
                 \'active\', \'public\', \'none\', 7)'
    )->execute(['code' => $code, 'description' => 'Public wallet test']);
    return (int) $database->lastInsertId();
}

function voucherWalletCreateShippingOrder(PDO $database, int $userId, string $orderNo, int $historyAgeDays = 0): int
{
    $database->prepare(
        'INSERT INTO orders
            (user_id, order_no, status, payment_status, recipient_name, recipient_phone,
             shipping_address, subtotal, total_amount)
         VALUES (:user_id, :order_no, \'shipping\', \'unpaid\', \'Voucher Wallet Test\',
                 \'0900000000\', \'Test address\', 10000, 10000)'
    )->execute(['user_id' => $userId, 'order_no' => $orderNo]);
    $orderId = (int) $database->lastInsertId();
    $database->prepare(
        'INSERT INTO payments (order_id, method, amount, status)
         VALUES (:order_id, \'cod\', 10000, \'pending\')'
    )->execute(['order_id' => $orderId]);
    $historyAgeDays = max(0, min($historyAgeDays, 36500));
    $database->prepare(
        'INSERT INTO order_status_history (order_id, status, note, created_at)
         VALUES (:order_id, \'shipping\', \'Wallet test setup\',
                 DATE_SUB(NOW(), INTERVAL ' . $historyAgeDays . ' DAY))'
    )->execute(['order_id' => $orderId]);
    return $orderId;
}

function voucherWalletRunMigration(PDO $database): void
{
    $path = __DIR__ . '/../database/migrations/20261117_voucher_wallet.sql';
    $sql = file_get_contents($path);
    if (!is_string($sql)) {
        throw new RuntimeException('Could not read the voucher wallet migration.');
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (explode(';', (string) $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $database->exec($statement);
        }
    }
}

$database = inventoryTestDatabase();
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
$suffix = strtoupper(bin2hex(random_bytes(6)));
$userIds = [];
$voucherIds = [];
$orderIds = [];
$triggerName = 'voucher_wallet_fail_' . strtolower(bin2hex(random_bytes(5)));
$triggerCreated = false;
$autoSettingKey = 'orders.auto_completion_last_run_at';
$settingQuery = $database->prepare(
    'SELECT setting_value, description FROM settings WHERE setting_key = :setting_key'
);
$settingQuery->execute(['setting_key' => $autoSettingKey]);
$previousAutoSetting = $settingQuery->fetch();
$database->prepare(
    'INSERT INTO settings (setting_key, setting_value, description)
     VALUES (:setting_key, \'1970-01-01 00:00:00\', \'Voucher wallet test auto-completion throttle\')
     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
)->execute(['setting_key' => $autoSettingKey]);
$passed = [];

try {
    voucherWalletRunMigration($database);
    voucherWalletRunMigration($database);
    $columns = $database->query(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = 'vouchers'
           AND column_name IN ('audience', 'auto_rule', 'valid_days_after_grant')"
    );
    voucherWalletAssert((int) $columns->fetchColumn() === 3, 'The wallet migration should safely apply twice.');
    voucherWalletAssert(
        (int) $database->query(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'user_vouchers'"
        )->fetchColumn() === 1,
        'The wallet table should exist after migration.'
    );
    $passed[] = 'idempotent migration applies twice';

    $users = [];
    foreach (['holder', 'new', 'first-delivery', 'auto-delivery', 'admin-delivery', 'second-delivery', 'refunded-before-delivery', 'failure-signup', 'failure-order'] as $label) {
        $users[$label] = voucherWalletCreateUser($database, 'Voucher Wallet ' . $label);
        $userIds[] = $users[$label];
    }
    $adminId = voucherWalletCreateUser($database, 'Voucher Wallet Admin', 'admin');
    $userIds[] = $adminId;

    $checkVoucherId = voucherWalletCreateVoucher($database, 'WALLET-CHECK-' . $suffix);
    $voucherIds[] = $checkVoucherId;
    $usageOrder = voucherWalletCreateShippingOrder($database, $users['holder'], 'WALLET-USAGE-' . $suffix);
    $orderIds[] = $usageOrder;
    $walletService = new VoucherWalletService($database);
    voucherWalletExpectPricingError(
        static fn () => $walletService->assertCanUseCode($users['new'], 'WALLET-CHECK-' . $suffix),
        'Mã này chỉ dành cho khách được tặng'
    );
    $database->prepare(
        'INSERT INTO user_vouchers (user_id, voucher_id, source, expires_at)
         VALUES (:user_id, :voucher_id, \'admin_gift\', DATE_ADD(NOW(), INTERVAL 2 DAY))'
    )->execute(['user_id' => $users['holder'], 'voucher_id' => $checkVoucherId]);
    $walletService->assertCanUseCode($users['holder'], 'WALLET-CHECK-' . $suffix);
    $database->prepare(
        'UPDATE user_vouchers SET expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY)
         WHERE user_id = :user_id AND voucher_id = :voucher_id'
    )->execute(['user_id' => $users['holder'], 'voucher_id' => $checkVoucherId]);
    voucherWalletExpectPricingError(
        static fn () => $walletService->assertCanUseCode($users['holder'], 'WALLET-CHECK-' . $suffix),
        'Voucher trong ví đã hết hạn'
    );
    $database->prepare(
        'UPDATE user_vouchers SET expires_at = DATE_ADD(NOW(), INTERVAL 2 DAY)
         WHERE user_id = :user_id AND voucher_id = :voucher_id'
    )->execute(['user_id' => $users['holder'], 'voucher_id' => $checkVoucherId]);
    $walletService->markUsedIfHeld($users['holder'], $checkVoucherId, $usageOrder);
    voucherWalletExpectPricingError(
        static fn () => $walletService->assertCanUseCode($users['holder'], 'WALLET-CHECK-' . $suffix),
        'Voucher trong ví đã được sử dụng'
    );
    $walletService->releaseUsageForOrder($usageOrder);
    $walletService->assertCanUseCode($users['holder'], 'WALLET-CHECK-' . $suffix);
    $passed[] = 'targeted eligibility, expired wallet rejection, usage marking and reversal';

    $usedWalletVoucherId = voucherWalletCreateVoucher($database, 'WALLET-UI-USED-' . $suffix);
    $expiredWalletVoucherId = voucherWalletCreateVoucher($database, 'WALLET-UI-EXPIRED-' . $suffix);
    $foreignWalletVoucherId = voucherWalletCreateVoucher($database, 'WALLET-UI-FOREIGN-' . $suffix);
    array_push($voucherIds, $usedWalletVoucherId, $expiredWalletVoucherId, $foreignWalletVoucherId);
    $database->prepare(
        'INSERT INTO user_vouchers (user_id, voucher_id, source, expires_at, used_order_id, used_at)
         VALUES (:user_id, :voucher_id, \'admin_gift\', DATE_ADD(NOW(), INTERVAL 10 DAY), :order_id, NOW())'
    )->execute([
        'user_id' => $users['holder'],
        'voucher_id' => $usedWalletVoucherId,
        'order_id' => $usageOrder,
    ]);
    $database->prepare(
        'INSERT INTO user_vouchers (user_id, voucher_id, source, expires_at)
         VALUES (:user_id, :voucher_id, \'claimed\', DATE_SUB(NOW(), INTERVAL 1 DAY))'
    )->execute(['user_id' => $users['holder'], 'voucher_id' => $expiredWalletVoucherId]);
    $database->prepare(
        'INSERT INTO user_vouchers (user_id, voucher_id, source, expires_at)
         VALUES (:user_id, :voucher_id, \'admin_gift\', DATE_ADD(NOW(), INTERVAL 10 DAY))'
    )->execute(['user_id' => $users['new'], 'voucher_id' => $foreignWalletVoucherId]);
    $holderWallet = $walletService->walletForUser($users['holder']);
    $walletTabs = [];
    foreach ($holderWallet as $walletVoucher) {
        $walletTabs[$walletVoucher['wallet_status']][] = (int) $walletVoucher['voucher_id'];
    }
    voucherWalletAssert(
        in_array($checkVoucherId, $walletTabs['available'] ?? [], true)
            && in_array($usedWalletVoucherId, $walletTabs['used'] ?? [], true)
            && in_array($expiredWalletVoucherId, $walletTabs['expired'] ?? [], true)
            && !in_array($foreignWalletVoucherId, array_merge(...array_values($walletTabs ?: [[]])), true),
        'Wallet tabs should classify available, used and expired entries and never include another customer\'s voucher.'
    );
    $passed[] = 'customer wallet separates the three tabs and only returns the signed-in customer\'s vouchers';

    $publicVoucherId = voucherWalletCreatePublicVoucher($database, 'WALLET-PUBLIC-' . $suffix);
    $expiredPublicVoucherId = voucherWalletCreatePublicVoucher($database, 'WALLET-PUBLIC-EXPIRED-' . $suffix);
    $exhaustedPublicVoucherId = voucherWalletCreatePublicVoucher($database, 'WALLET-PUBLIC-EMPTY-' . $suffix);
    array_push($voucherIds, $publicVoucherId, $expiredPublicVoucherId, $exhaustedPublicVoucherId);
    $database->prepare('UPDATE vouchers SET ends_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id = :id')
        ->execute(['id' => $expiredPublicVoucherId]);
    $database->prepare('UPDATE vouchers SET usage_limit = 1, used_count = 1 WHERE id = :id')
        ->execute(['id' => $exhaustedPublicVoucherId]);
    $publicList = $walletService->publicVouchers($users['holder']);
    $publicCodes = array_column($publicList, 'code');
    voucherWalletAssert(
        in_array('WALLET-PUBLIC-' . $suffix, $publicCodes, true)
            && !in_array('WALLET-PUBLIC-EXPIRED-' . $suffix, $publicCodes, true)
            && !in_array('WALLET-PUBLIC-EMPTY-' . $suffix, $publicCodes, true),
        'The public voucher shop should only list active public vouchers with remaining uses.'
    );
    voucherWalletAssert(
        $walletService->claimPublicVoucher($users['holder'], $publicVoucherId)
            && !$walletService->claimPublicVoucher($users['holder'], $publicVoucherId),
        'Claiming a public voucher should save it once and treat repeated claims as idempotent.'
    );
    $savedPublicList = $walletService->publicVouchers($users['holder']);
    $savedPublic = array_values(array_filter(
        $savedPublicList,
        static fn (array $voucher): bool => (int) $voucher['id'] === $publicVoucherId
    ));
    voucherWalletAssert(count($savedPublic) === 1 && (int) $savedPublic[0]['is_saved'] === 1, 'The shop should show already-claimed vouchers as saved.');
    foreach ([$expiredPublicVoucherId, $exhaustedPublicVoucherId, $checkVoucherId] as $unclaimableId) {
        try {
            $walletService->claimPublicVoucher($users['holder'], $unclaimableId);
            throw new RuntimeException('An unavailable or non-public voucher must not be claimable.');
        } catch (InvalidArgumentException) {
        }
    }
    try {
        $walletService->claimPublicVoucher($adminId, $publicVoucherId);
        throw new RuntimeException('A non-customer account must not claim public vouchers.');
    } catch (InvalidArgumentException $exception) {
        voucherWalletAssert(str_contains($exception->getMessage(), 'khách hàng'), 'Non-customer claim rejection should explain the access restriction.');
    }
    $passed[] = 'public voucher shop filters availability and claims are idempotent and reject expired, depleted or non-public vouchers';

    $cartVoucherId = voucherWalletCreateVoucher($database, 'WALLET-CART-' . $suffix);
    $voucherIds[] = $cartVoucherId;
    $database->prepare('UPDATE vouchers SET minimum_order = 200000 WHERE id = :id')->execute(['id' => $cartVoucherId]);
    $database->prepare(
        'INSERT INTO user_vouchers (user_id, voucher_id, source, expires_at)
         VALUES (:user_id, :voucher_id, \'admin_gift\', DATE_ADD(NOW(), INTERVAL 10 DAY))'
    )->execute(['user_id' => $users['holder'], 'voucher_id' => $cartVoucherId]);
    $cartItems = [[
        'product_id' => 999999,
        'category_id' => 999999,
        'unit_price' => '160000',
        'quantity' => 1,
    ]];
    $cartOptions = $walletService->checkoutOptions($users['holder'], $cartItems, 160000);
    $cartOption = array_values(array_filter(
        $cartOptions,
        static fn (array $voucher): bool => (int) $voucher['voucher_id'] === $cartVoucherId
    ));
    voucherWalletAssert(
        count($cartOption) === 1 && $cartOption[0]['selection_reason'] === 'Cần mua thêm 40.000 đ',
        'Checkout should explain the remaining minimum-order amount for a voucher that is not yet eligible.'
    );
    $cartOptions = $walletService->checkoutOptions($users['holder'], $cartItems, 200000);
    $cartOption = array_values(array_filter(
        $cartOptions,
        static fn (array $voucher): bool => (int) $voucher['voucher_id'] === $cartVoucherId
    ));
    voucherWalletAssert(count($cartOption) === 1 && $cartOption[0]['selection_reason'] === '', 'An eligible wallet voucher should be selectable at checkout.');
    $checkoutView = file_get_contents(FRONTEND_PATH . '/views/client/checkout.php');
    $cartScript = file_get_contents(ROOT_PATH . '/js/cart.js');
    $homeView = file_get_contents(FRONTEND_PATH . '/views/client/home.php');
    $storefrontController = file_get_contents(BACKEND_PATH . '/Controllers/StorefrontController.php');
    $clientLayout = file_get_contents(FRONTEND_PATH . '/views/layouts/client.php');
    $authController = file_get_contents(BACKEND_PATH . '/Controllers/AuthController.php');
    $shopView = file_get_contents(FRONTEND_PATH . '/views/client/voucher-shop.php');
    $voucherController = file_get_contents(BACKEND_PATH . '/Controllers/CustomerVoucherController.php');
    voucherWalletAssert(
        is_string($checkoutView) && str_contains($checkoutView, 'data-use-wallet-voucher')
            && is_string($cartScript) && str_contains($cartScript, 'voucherForm.requestSubmit()')
            && is_string($voucherController) && str_contains($voucherController, "return_to=' . rawurlencode('/kho-voucher')"),
        'Selecting a wallet voucher should fill the existing code field and submit the existing preview flow.'
    );
    $passed[] = 'checkout lists usable wallet vouchers, explains a missing minimum and reuses the existing recalculation form';

    $adminService = new VoucherAdminService($database);
    $validInput = [
        'code' => 'VALID-' . $suffix,
        'description' => 'Validation test',
        'discount_type' => 'fixed',
        'discount_value' => '10000',
        'minimum_order' => '0',
        'maximum_discount' => '',
        'usage_limit' => '',
        'per_user_limit' => '1',
        'starts_at' => '2027-01-15T11:00',
        'ends_at' => '2027-01-15T13:00',
        'status' => 'active',
        'audience' => 'targeted',
        'auto_rule' => 'welcome',
        'valid_days_after_grant' => '30',
    ];
    voucherWalletAssert(
        $adminService->validateInput($validInput)['errors'] === [],
        'A targeted voucher with a valid auto-grant and expiry should pass validation.'
    );
    foreach ([
        ['audience' => 'invalid', 'field' => 'audience'],
        ['audience' => 'public', 'field' => 'auto_rule'],
        ['valid_days_after_grant' => '0', 'field' => 'valid_days_after_grant'],
        ['audience' => 'code', 'auto_rule' => 'welcome', 'field' => 'auto_rule'],
        ['audience' => 'public', 'valid_days_after_grant' => '3', 'field' => 'valid_days_after_grant'],
    ] as $case) {
        $input = array_merge($validInput, $case);
        $field = $input['field'];
        unset($input['field']);
        voucherWalletAssert(
            isset($adminService->validateInput($input)['errors'][$field]),
            'New voucher validation should reject invalid ' . $field . '.'
        );
    }
    $passed[] = 'audience, auto-rule and grant-expiry validation';

    $welcomeCount = $database->prepare(
        'SELECT COUNT(*) FROM user_vouchers uv
         JOIN vouchers v ON v.id = uv.voucher_id
         WHERE uv.user_id = :user_id AND v.code = :code'
    );
    $welcomeVoucherId = voucherWalletCreateVoucher($database, 'WALLET-WELCOME-' . $suffix, 'welcome', 30);
    $voucherIds[] = $welcomeVoucherId;
    $walletService->grantWelcomeSafely($users['new']);
    $welcomeCount->execute(['user_id' => $users['new'], 'code' => 'CHAOMUNG']);
    voucherWalletAssert(
        (int) $welcomeCount->fetchColumn() === 0,
        'An unverified customer must not receive the welcome voucher.'
    );
    $database->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id')
        ->execute(['id' => $users['new']]);
    $walletService->grantWelcomeSafely($users['new']);
    $walletService->grantWelcomeSafely($users['new']);
    $welcomeVoucher = $database->query(
        "SELECT id, discount_type, discount_value, minimum_order, maximum_discount,
                per_user_limit, audience, valid_days_after_grant
         FROM vouchers WHERE code = 'CHAOMUNG'"
    )->fetch();
    voucherWalletAssert(
        $welcomeVoucher !== false
            && $welcomeVoucher['discount_type'] === 'percent'
            && (int) $welcomeVoucher['discount_value'] === 10
            && (int) $welcomeVoucher['minimum_order'] === 100000
            && (int) $welcomeVoucher['maximum_discount'] === 50000
            && (int) $welcomeVoucher['per_user_limit'] === 1
            && $welcomeVoucher['audience'] === 'targeted'
            && (int) $welcomeVoucher['valid_days_after_grant'] === 30,
        'CHAOMUNG should be created or configured as a 30-day welcome offer.'
    );
    $welcomeEntry = $database->prepare(
        'SELECT uv.source, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, uv.expires_at) AS seconds_left
         FROM user_vouchers uv
         WHERE uv.user_id = :user_id AND uv.voucher_id = :voucher_id'
    );
    $welcomeEntry->execute([
        'user_id' => $users['new'],
        'voucher_id' => (int) $welcomeVoucher['id'],
    ]);
    $welcomeWalletRow = $welcomeEntry->fetch();
    voucherWalletAssert(
        $welcomeWalletRow !== false
            && $welcomeWalletRow['source'] === 'welcome'
            && (int) $welcomeWalletRow['seconds_left'] > 29 * 86400
            && (int) $welcomeWalletRow['seconds_left'] <= 30 * 86400,
        'A verified customer should receive one CHAOMUNG voucher expiring 30 days after it is granted.'
    );
    $welcomeCountById = $database->prepare(
        'SELECT COUNT(*) FROM user_vouchers WHERE user_id = :user_id AND voucher_id = :voucher_id'
    );
    $welcomeCountById->execute(['user_id' => $users['new'], 'voucher_id' => $welcomeVoucherId]);
    voucherWalletAssert(
        (int) $welcomeCountById->fetchColumn() === 1,
        'Other active welcome vouchers configured by an administrator should retain their automatic grant behavior.'
    );
    $welcomeNotice = $database->prepare(
        'SELECT message, link_url FROM notifications
         WHERE user_id = :user_id AND message LIKE :message ORDER BY id DESC LIMIT 1'
    );
    $welcomeNotice->execute([
        'user_id' => $users['new'],
        'message' => '%CHAOMUNG%',
    ]);
    $notice = $welcomeNotice->fetch();
    voucherWalletAssert(
        $notice !== false
            && str_contains($notice['message'], '10%')
            && $notice['link_url'] === '/voucher-cua-toi',
        'A new wallet entry should create a human-readable notification linking to the customer wallet.'
    );
    $welcomeNoticeCount = $database->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE user_id = :user_id AND message LIKE :message'
    );
    $welcomeNoticeCount->execute([
        'user_id' => $users['new'],
        'message' => '%CHAOMUNG%',
    ]);
    voucherWalletAssert((int) $welcomeNoticeCount->fetchColumn() === 1, 'Duplicate grants must not send duplicate notifications.');
    $extraWelcomeNoticeCount = $database->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE user_id = :user_id AND message LIKE :message'
    );
    $extraWelcomeNoticeCount->execute([
        'user_id' => $users['new'],
        'message' => '%WALLET-WELCOME-' . $suffix . '%',
    ]);
    voucherWalletAssert(
        (int) $extraWelcomeNoticeCount->fetchColumn() === 1,
        'Administrator-configured welcome vouchers should also notify the customer once.'
    );
    $passed[] = 'verified customers receive one 30-day CHAOMUNG voucher and one in-account notification';

    $firstOrderVoucherId = voucherWalletCreateVoucher(
        $database,
        'WALLET-FIRST-' . $suffix,
        'first_delivered_order',
        30
    );
    $voucherIds[] = $firstOrderVoucherId;
    $orders = new OrderService($database);
    $firstOrder = voucherWalletCreateShippingOrder($database, $users['first-delivery'], 'WALLET-CUSTOMER-' . $suffix);
    $orderIds[] = $firstOrder;
    $orders->confirmReceived($firstOrder, $users['first-delivery']);
    $autoOrder = voucherWalletCreateShippingOrder(
        $database,
        $users['auto-delivery'],
        'WALLET-AUTO-' . $suffix,
        19000
    );
    $orderIds[] = $autoOrder;
    $autoResult = $orders->autoCompleteShippingOrders();
    $autoOrderStatus = $database->prepare('SELECT status FROM orders WHERE id = :id');
    $autoOrderStatus->execute(['id' => $autoOrder]);
    voucherWalletAssert(
        !$autoResult['throttled']
            && $autoResult['failed'] === 0
            && $autoOrderStatus->fetchColumn() === 'completed',
        'The scheduled auto-completion path should grant after the order is delivered.'
    );
    $adminOrder = voucherWalletCreateShippingOrder($database, $users['admin-delivery'], 'WALLET-ADMIN-' . $suffix);
    $orderIds[] = $adminOrder;
    $orders->adminConfirmDelivered($adminOrder, $adminId, 'Voucher wallet test', true);
    $secondOrder = voucherWalletCreateShippingOrder($database, $users['first-delivery'], 'WALLET-SECOND-' . $suffix);
    $orderIds[] = $secondOrder;
    $orders->confirmReceived($secondOrder, $users['first-delivery']);
    foreach (['first-delivery', 'auto-delivery', 'admin-delivery'] as $label) {
        $count = $database->prepare(
            'SELECT COUNT(*) FROM user_vouchers WHERE user_id = :user_id AND voucher_id = :voucher_id'
        );
        $count->execute(['user_id' => $users[$label], 'voucher_id' => $firstOrderVoucherId]);
        voucherWalletAssert((int) $count->fetchColumn() === 1, 'First delivered order should grant one voucher for ' . $label . '.');
    }
    $firstUserNotificationCount = $database->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND message LIKE :message'
    );
    $firstUserNotificationCount->execute([
        'user_id' => $users['first-delivery'],
        'message' => '%WALLET-FIRST-' . $suffix . '%',
    ]);
    voucherWalletAssert(
        (int) $firstUserNotificationCount->fetchColumn() === 1,
        'A second delivered order must not send another first-order voucher notification.'
    );
    $passed[] = 'first-delivery auto-grant works for customer, auto-completion and admin paths only once';

    $priorRefundOrder = voucherWalletCreateShippingOrder(
        $database,
        $users['refunded-before-delivery'],
        'WALLET-PRIOR-REFUND-' . $suffix
    );
    $orderIds[] = $priorRefundOrder;
    $database->prepare("UPDATE orders SET status = 'refunded' WHERE id = :id")->execute(['id' => $priorRefundOrder]);
    $database->prepare(
        "INSERT INTO order_status_history (order_id, status, note)
         VALUES (:completed_order_id, 'completed', 'Previously delivered'),
                (:refunded_order_id, 'refunded', 'Later refunded')"
    )->execute([
        'completed_order_id' => $priorRefundOrder,
        'refunded_order_id' => $priorRefundOrder,
    ]);
    $afterRefundOrder = voucherWalletCreateShippingOrder(
        $database,
        $users['refunded-before-delivery'],
        'WALLET-AFTER-REFUND-' . $suffix
    );
    $orderIds[] = $afterRefundOrder;
    $orders->confirmReceived($afterRefundOrder, $users['refunded-before-delivery']);
    $refundedUserGrant = $database->prepare(
        'SELECT COUNT(*) FROM user_vouchers WHERE user_id = :user_id AND voucher_id = :voucher_id'
    );
    $refundedUserGrant->execute([
        'user_id' => $users['refunded-before-delivery'],
        'voucher_id' => $firstOrderVoucherId,
    ]);
    voucherWalletAssert(
        (int) $refundedUserGrant->fetchColumn() === 0,
        'A previously delivered then refunded order must not qualify the next order for the first-order reward.'
    );
    $passed[] = 'a refunded first delivery does not trigger a second first-order reward';

    $giftVoucherId = voucherWalletCreateVoucher($database, 'WALLET-GIFT-' . $suffix);
    $voucherIds[] = $giftVoucherId;
    $giftFirst = $walletService->giftToUsers(
        $giftVoucherId,
        [$users['holder'], $users['new']],
        false,
        $adminId
    );
    $giftSecond = $walletService->giftToUsers(
        $giftVoucherId,
        [$users['holder'], $users['new'], $users['auto-delivery']],
        false,
        $adminId
    );
    voucherWalletAssert(
        $giftFirst === ['granted' => 2, 'skipped' => 0]
            && $giftSecond === ['granted' => 1, 'skipped' => 2],
        'Manual gifting should grant new entries and skip customers who already hold the voucher.'
    );
    try {
        $walletService->giftToUsers($giftVoucherId, array_fill(0, 101, $users['holder']), false, $adminId);
        throw new RuntimeException('Manual gift should reject more than 100 submitted customers.');
    } catch (InvalidArgumentException $exception) {
        voucherWalletAssert(str_contains($exception->getMessage(), '100'), 'The gift limit error should identify the 100-customer limit.');
    }

    $revokeQuery = $database->prepare(
        'SELECT id FROM user_vouchers WHERE voucher_id = :voucher_id AND user_id = :user_id'
    );
    $revokeQuery->execute(['voucher_id' => $giftVoucherId, 'user_id' => $users['auto-delivery']]);
    $unusedWalletId = (int) $revokeQuery->fetchColumn();
    $walletService->revoke($giftVoucherId, $unusedWalletId, $adminId);
    $revokeQuery->execute(['voucher_id' => $giftVoucherId, 'user_id' => $users['holder']]);
    $usedWalletId = (int) $revokeQuery->fetchColumn();
    $walletService->markUsedIfHeld($users['holder'], $giftVoucherId, $usageOrder);
    try {
        $walletService->revoke($giftVoucherId, $usedWalletId, $adminId);
        throw new RuntimeException('A used wallet voucher must not be revocable.');
    } catch (InvalidArgumentException $exception) {
        voucherWalletAssert(str_contains($exception->getMessage(), 'đã được sử dụng'), 'Used voucher revoke should explain why it is blocked.');
    }
    $giftAudit = $database->prepare(
        "SELECT COUNT(*) FROM audit_logs WHERE entity_type = 'voucher' AND entity_id = :voucher_id
         AND action = 'voucher_admin_gifted'"
    );
    $giftAudit->execute(['voucher_id' => $giftVoucherId]);
    voucherWalletAssert((int) $giftAudit->fetchColumn() === 2, 'Each manual gift batch should be audited.');
    $blockedRevokeAudit = $database->prepare(
        "SELECT COUNT(*) FROM audit_logs WHERE entity_type = 'voucher' AND entity_id = :voucher_id
         AND action = 'voucher_holder_revoke_blocked'"
    );
    $blockedRevokeAudit->execute(['voucher_id' => $giftVoucherId]);
    voucherWalletAssert((int) $blockedRevokeAudit->fetchColumn() === 1, 'A blocked revoke attempt should be audited.');
    $passed[] = 'manual gift skips duplicates, enforces 100 recipients, audits and only revokes unused entries';

    $failureUser = voucherWalletCreateUser($database, 'Voucher Wallet failure signup');
    $userIds[] = $failureUser;
    $database->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id')
        ->execute(['id' => $failureUser]);
    $database->exec(
        'CREATE TRIGGER `' . $triggerName . '` BEFORE INSERT ON user_vouchers
         FOR EACH ROW SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT = \'voucher wallet test failure\''
    );
    $triggerCreated = true;
    $walletService->grantWelcomeSafely($failureUser);
    $failureUserExists = $database->prepare('SELECT COUNT(*) FROM users WHERE id = :id');
    $failureUserExists->execute(['id' => $failureUser]);
    voucherWalletAssert((int) $failureUserExists->fetchColumn() === 1, 'Grant failure must not undo account creation.');
    $failureOrder = voucherWalletCreateShippingOrder(
        $database,
        $users['failure-order'],
        'WALLET-FAIL-ORDER-' . $suffix
    );
    $orderIds[] = $failureOrder;
    $orders->confirmReceived($failureOrder, $users['failure-order']);
    $failureStatus = $database->prepare('SELECT status FROM orders WHERE id = :id');
    $failureStatus->execute(['id' => $failureOrder]);
    voucherWalletAssert(
        $failureStatus->fetchColumn() === 'completed',
        'An automatic grant failure must not roll back account creation or delivered order status.'
    );
    $database->exec('DROP TRIGGER `' . $triggerName . '`');
    $triggerCreated = false;
    $passed[] = 'automatic grant failures are logged and do not break account/order completion';

    $permissions = require BACKEND_PATH . '/config/permissions.php';
    voucherWalletAssert(
        in_array('vouchers.manage', $permissions['staff_sales'], true)
            && !in_array('vouchers.manage', $permissions['customer'], true)
            && !in_array('vouchers.view', $permissions['staff_warehouse'], true),
        'Voucher management must remain unavailable to customers and warehouse staff.'
    );
    $authVerifyPosition = is_string($authController)
        ? strpos($authController, 'public function verifyRegistrationOtp')
        : false;
    $authVerifiedBranchPosition = is_string($authController)
        ? strpos($authController, "if (\$status === 'verified')")
        : false;
    $authWelcomeGrantPosition = is_string($authController)
        ? strpos($authController, 'grantWelcomeSafely($userId)')
        : false;
    $routes = file_get_contents(BACKEND_PATH . '/routes.php');
    voucherWalletAssert(
        is_string($routes)
            && str_contains($routes, "get('/voucher-cua-toi', [CustomerVoucherController::class, 'wallet'], ['auth'])")
            && str_contains($routes, "get('/kho-voucher', [CustomerVoucherController::class, 'shop'])")
            && str_contains($routes, "post('/kho-voucher/{id}/luu', [CustomerVoucherController::class, 'claim'], ['csrf'])")
            && is_string($homeView) && str_contains($homeView, 'Voucher công khai')
            && str_contains($homeView, 'CHAOMUNG')
            && is_string($storefrontController) && str_contains($storefrontController, 'publicVouchers($userId, 3)')
            && str_contains($storefrontController, "['code'] === 'CHAOMUNG'")
            && is_string($clientLayout) && str_contains($clientLayout, "url('/kho-voucher')")
            && str_contains($clientLayout, '>Ưu đãi</a>')
            && is_string($authController)
            && $authVerifyPosition !== false
            && $authVerifiedBranchPosition !== false
            && $authWelcomeGrantPosition !== false
            && $authWelcomeGrantPosition > $authVerifyPosition
            && $authWelcomeGrantPosition > $authVerifiedBranchPosition
            && is_string($shopView) && str_contains($shopView, 'csrf_field()')
            && str_contains($routes, "get('/admin/vouchers/{id}/gift', [CommerceAdminController::class, 'voucherGift'], ['permission:vouchers.manage'])")
            && str_contains($routes, "post('/admin/vouchers/{id}/gift', [CommerceAdminController::class, 'giftVoucher'], ['permission:vouchers.manage', 'csrf'])")
            && str_contains($routes, "post('/admin/vouchers/{id}/revoke', [CommerceAdminController::class, 'revokeVoucherHolder'], ['permission:vouchers.manage', 'csrf'])"),
        'Gift and revoke endpoints should enforce voucher permissions and CSRF.'
    );
    $passed[] = 'admin permission checks and CSRF-protected gift/revoke routes';

    echo 'Passed Voucher wallet tests:' . PHP_EOL;
    foreach ($passed as $test) {
        echo '- ' . $test . PHP_EOL;
    }
} finally {
    if ($triggerCreated) {
        $database->exec('DROP TRIGGER IF EXISTS `' . $triggerName . '`');
    }
    if ($orderIds) {
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $database->prepare("DELETE FROM notifications WHERE link_url LIKE '/tai-khoan/don-hang/%' AND user_id IN (" . implode(',', array_fill(0, count($userIds), '?')) . ')')
            ->execute($userIds);
        $database->prepare("DELETE FROM orders WHERE id IN ($placeholders)")->execute($orderIds);
    }
    if ($voucherIds) {
        $placeholders = implode(',', array_fill(0, count($voucherIds), '?'));
        $database->prepare("DELETE FROM audit_logs WHERE entity_type = 'voucher' AND entity_id IN ($placeholders)")
            ->execute($voucherIds);
        $database->prepare("DELETE FROM notifications WHERE message LIKE ?")
            ->execute(['%WALLET-%-' . $suffix . '%']);
        $database->prepare("DELETE FROM user_vouchers WHERE voucher_id IN ($placeholders)")
            ->execute($voucherIds);
        $database->prepare("DELETE FROM vouchers WHERE id IN ($placeholders)")
            ->execute($voucherIds);
    }
    if ($userIds) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $database->prepare("DELETE FROM audit_logs WHERE user_id IN ($placeholders)")->execute($userIds);
        $database->prepare("DELETE FROM notifications WHERE user_id IN ($placeholders)")->execute($userIds);
        $database->prepare("DELETE FROM user_vouchers WHERE user_id IN ($placeholders)")->execute($userIds);
        $database->prepare("DELETE FROM users WHERE id IN ($placeholders)")->execute($userIds);
    }
    if ($previousAutoSetting) {
        $database->prepare(
            'UPDATE settings SET setting_value = :setting_value, description = :description
             WHERE setting_key = :setting_key'
        )->execute([
            'setting_value' => $previousAutoSetting['setting_value'],
            'description' => $previousAutoSetting['description'],
            'setting_key' => $autoSettingKey,
        ]);
    } else {
        $database->prepare('DELETE FROM settings WHERE setting_key = :setting_key')
            ->execute(['setting_key' => $autoSettingKey]);
    }
}
