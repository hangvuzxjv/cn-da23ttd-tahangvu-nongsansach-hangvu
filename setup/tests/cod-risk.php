<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function codRiskAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function codRiskPhone(): string
{
    return '09' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
}

function codRiskAddress(string $label): string
{
    return $label . ' ' . strtoupper(bin2hex(random_bytes(5)));
}

function codRiskApplyMigrationsTwice(): void
{
    $config = inventoryTestDatabaseConfig();
    $connection = new mysqli(
        $config['host'],
        $config['username'],
        $config['password'],
        $config['name'],
        $config['port']
    );
    $connection->set_charset('utf8mb4');
    foreach ([
        '20261116_support_tickets.sql',
        '20261116_faq_tawk_chat.sql',
        '20261117_delivery_failures.sql',
        '20261117_voucher_wallet.sql',
        '20261117_cod_risk.sql',
        '20261117_fix_collations.sql',
    ] as $name) {
        $migration = file_get_contents(dirname(__DIR__) . '/database/migrations/' . $name);
        if (!is_string($migration)) {
            throw new RuntimeException('Could not read migration ' . $name . '.');
        }
        for ($run = 0; $run < 2; $run++) {
            if (!$connection->multi_query($migration)) {
                throw new RuntimeException($name . ' failed: ' . $connection->error);
            }
            do {
                if ($result = $connection->store_result()) {
                    $result->free();
                }
            } while ($connection->more_results() && $connection->next_result());
            if ($connection->errno !== 0) {
                throw new RuntimeException($name . ' failed: ' . $connection->error);
            }
        }
    }
    $connection->close();
}

function codRiskAssertCollations(PDO $database): void
{
    $tables = ['faq_items', 'support_tickets', 'support_messages', 'delivery_failures', 'user_vouchers', 'cod_waivers'];
    $placeholders = implode(',', array_fill(0, count($tables), '?'));
    $tableQuery = $database->prepare(
        'SELECT table_name, table_collation FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name IN (' . $placeholders . ')'
    );
    $tableQuery->execute($tables);
    $collations = [];
    foreach ($tableQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row = array_change_key_case($row, CASE_LOWER);
        $collations[$row['table_name']] = $row['table_collation'];
    }
    foreach ($tables as $table) {
        if (($collations[$table] ?? null) !== 'utf8mb4_unicode_ci') {
            throw new RuntimeException('Unexpected table collation for ' . $table . '.');
        }
    }

    $columnQuery = $database->prepare(
        'SELECT table_name, column_name, character_set_name, collation_name
         FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name IN (' . $placeholders . ')
           AND character_set_name IS NOT NULL
           AND (character_set_name <> \'utf8mb4\' OR collation_name <> \'utf8mb4_unicode_ci\')'
    );
    $columnQuery->execute($tables);
    $mismatchedColumns = $columnQuery->fetchAll();
    if ($mismatchedColumns) {
        throw new RuntimeException('String columns still use mixed collations: ' . json_encode($mismatchedColumns));
    }
}

function codRiskCreateUser(PDO $database, string $suffix, string $role = 'customer'): int
{
    $database->prepare(
        "INSERT INTO users (name, email, phone, password, role, status)
         VALUES (:name, :email, '0900000000', :password, :role, 'active')"
    )->execute([
        'name' => 'COD Risk ' . $suffix,
        'email' => 'cod-risk-' . strtolower($suffix) . '-' . bin2hex(random_bytes(3)) . '@example.test',
        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
        'role' => $role,
    ]);
    return (int) $database->lastInsertId();
}

function codRiskCreateOrder(
    PDO $database,
    int $userId,
    string $phone,
    string $address,
    string $status,
    ?string $paymentMethod = 'cod'
): int {
    $orderNo = 'CR-' . strtoupper(bin2hex(random_bytes(10)));
    $database->prepare(
        'INSERT INTO orders
            (user_id, order_no, status, payment_status, recipient_name, recipient_phone,
             shipping_address, subtotal, shipping_fee, discount_amount, total_amount)
         VALUES (:user_id, :order_no, :status, \'unpaid\', \'COD Risk Test\', :phone,
                 :address, 1000, 0, 0, 1000)'
    )->execute([
        'user_id' => $userId,
        'order_no' => $orderNo,
        'status' => $status,
        'phone' => $phone,
        'address' => $address,
    ]);
    $orderId = (int) $database->lastInsertId();
    if ($paymentMethod !== null) {
        $database->prepare(
            'INSERT INTO payments (order_id, method, amount, status)
             VALUES (:order_id, :method, 1000, \'pending\')'
        )->execute(['order_id' => $orderId, 'method' => $paymentMethod]);
    }
    return $orderId;
}

function codRiskCreateFailure(
    PDO $database,
    int $userId,
    string $phone,
    string $address,
    string $reason = 'customer_refused',
    bool $counts = true,
    ?string $createdAt = null
): int {
    $orderId = codRiskCreateOrder($database, $userId, $phone, $address, 'delivery_failed');
    $database->prepare(
        'INSERT INTO delivery_failures
            (order_id, user_id, phone_norm, address_key, reason, counts_against_customer, created_at)
         VALUES (:order_id, :user_id, :phone, :address_key, :reason, :counts, COALESCE(:created_at, NOW()))'
    )->execute([
        'order_id' => $orderId,
        'user_id' => $userId,
        'phone' => DeliveryFailureNormalizer::normalizePhone($phone),
        'address_key' => DeliveryFailureNormalizer::addressKey($address),
        'reason' => $reason,
        'counts' => $counts ? 1 : 0,
        'created_at' => $createdAt,
    ]);
    return $orderId;
}

function codRiskSetSettings(PDO $database, int $days = 180, int $threshold = 2, int $newLimit = 300000, int $openLimit = 2): void
{
    $values = [
        'cod_risk_failure_days' => $days,
        'cod_risk_failure_threshold' => $threshold,
        'cod_risk_new_customer_limit' => $newLimit,
        'cod_risk_open_orders_limit' => $openLimit,
    ];
    $query = $database->prepare('UPDATE settings SET setting_value = :value WHERE setting_key = :key');
    foreach ($values as $key => $value) {
        $query->execute(['value' => (string) $value, 'key' => $key]);
    }
}

function codRiskCreateCheckoutFixture(PDO $database): array
{
    $regionId = (int) $database->query(
        'SELECT sf.region_id FROM shipping_fees sf JOIN regions r ON r.id = sf.region_id
         WHERE sf.is_active = 1 AND r.level = 2 ORDER BY sf.region_id LIMIT 1'
    )->fetchColumn();
    $base = $database->query(
        "SELECT id, category_id, region_id, farm_id, unit, price
         FROM products WHERE id = 20 AND status = 'active' AND deleted_at IS NULL"
    )->fetch();
    if ($regionId < 1 || !$base || empty($base['farm_id'])) {
        throw new RuntimeException('COD risk tests require seeded product 20 and an active shipping region.');
    }

    $suffix = strtoupper(bin2hex(random_bytes(5)));
    $database->prepare(
        'INSERT INTO products
            (category_id, region_id, farm_id, name, slug, sku, unit, price, status, total_stock, min_stock)
         VALUES (:category_id, :region_id, :farm_id, :name, :slug, :sku, :unit, :price, \'active\', 0, 0)'
    )->execute([
        'category_id' => $base['category_id'],
        'region_id' => $base['region_id'],
        'farm_id' => $base['farm_id'],
        'name' => 'COD risk test ' . $suffix,
        'slug' => 'cod-risk-test-' . strtolower($suffix),
        'sku' => 'NS-COD-RISK-' . $suffix,
        'unit' => $base['unit'],
        'price' => $base['price'],
    ]);
    $productId = (int) $database->lastInsertId();
    $database->prepare(
        "INSERT INTO product_batches
            (product_id, farm_id, batch_code, qr_token, harvested_at, packed_at, expires_at,
             quantity_received, quantity_remaining, inspection_result, status)
         VALUES (:product_id, :farm_id, :batch_code, :qr_token, CURDATE(), CURDATE(),
                 DATE_ADD(CURDATE(), INTERVAL 90 DAY), 0, 0, 'passed', 'selling')"
    )->execute([
        'product_id' => $productId,
        'farm_id' => $base['farm_id'],
        'batch_code' => 'COD-RISK-' . $suffix,
        'qr_token' => hash('sha256', random_bytes(32)),
    ]);
    (new InventoryService($database))->receive((int) $database->lastInsertId(), 5, 'COD risk integration test stock');
    return ['product_id' => $productId, 'region_id' => $regionId];
}

function codRiskAddCheckoutCart(PDO $database, int $userId, int $productId): void
{
    $database->prepare("INSERT INTO carts (user_id, status) VALUES (:user_id, 'active')")
        ->execute(['user_id' => $userId]);
    $cartId = (int) $database->lastInsertId();
    $price = $database->prepare('SELECT COALESCE(NULLIF(sale_price, 0), price) FROM products WHERE id = :id');
    $price->execute(['id' => $productId]);
    $database->prepare(
        'INSERT INTO cart_items (cart_id, product_id, quantity, price_snapshot)
         VALUES (:cart_id, :product_id, 1, :price)'
    )->execute(['cart_id' => $cartId, 'product_id' => $productId, 'price' => $price->fetchColumn()]);
}

function codRiskRunWorkers(array $workers): array
{
    $running = [];
    foreach ($workers as $worker) {
        $process = proc_open(
            [
                PHP_BINARY,
                __FILE__,
                '--worker',
                (string) $worker['user_id'],
                (string) $worker['address_id'],
                (string) $worker['token'],
            ],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start a COD concurrency worker.');
        }
        fclose($pipes[0]);
        $running[] = [$process, $pipes];
    }
    $results = ['success' => 0, 'blocked' => 0, 'errors' => []];
    foreach ($running as [$process, $pipes]) {
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);
        if ($code === 0) {
            $results['success']++;
        } elseif ($code === 3) {
            $results['blocked']++;
        } else {
            $results['errors'][] = trim($stderr . $stdout) ?: 'Worker exit code ' . $code;
        }
    }
    return $results;
}

if (($argv[1] ?? '') === '--worker') {
    try {
        (new OrderService(inventoryTestDatabase()))->place((int) ($argv[2] ?? 0), [
            'idempotency_token' => (string) ($argv[4] ?? ''),
            'address_id' => (int) ($argv[3] ?? 0),
            'payment_method' => 'cod',
        ]);
        exit(0);
    } catch (InventoryException | PricingException) {
        exit(3);
    } catch (Throwable $exception) {
        fwrite(fopen('php://stderr', 'w'), $exception->getMessage() . PHP_EOL);
        exit(1);
    }
}

codRiskApplyMigrationsTwice();
$database = inventoryTestDatabase();
codRiskAssertCollations($database);
$connectionProperty = new ReflectionProperty(Database::class, 'connection');
$connectionProperty->setValue(null, $database);
codRiskSetSettings($database);
$database->prepare(
    "UPDATE settings SET setting_value = '1' WHERE setting_key IN ('payment_cod_enabled', 'payment_vietqr_enabled')"
)->execute();

$adminId = codRiskCreateUser($database, 'Admin', 'admin');
$service = new CodRiskService($database);
$secretPhone = codRiskPhone();
$secretAddress = codRiskAddress('91 Đường Mật, Phường 3, Thái Nguyên');
$userMatch = codRiskCreateUser($database, 'UserMatch');
codRiskCreateFailure($database, $userMatch, codRiskPhone(), codRiskAddress('A, Thái Nguyên'));
codRiskCreateFailure($database, $userMatch, codRiskPhone(), codRiskAddress('B, Thái Nguyên'));
$userAssessment = $service->assess($userMatch, $secretPhone, $secretAddress, 1000);
codRiskAssert(!$userAssessment['allowed'] && $userAssessment['rule_a'], 'Law A must match failures by user_id.');
codRiskAssert(
    $userAssessment['message'] === CodRiskService::BLOCKED_MESSAGE
        && !str_contains($userAssessment['message'], $secretPhone)
        && !str_contains($userAssessment['message'], $secretAddress),
    'Law A must use the generic message without revealing matched identifiers.'
);

$phoneA = codRiskPhone();
$phoneInternational = '+84 ' . substr($phoneA, 1);
$phoneFailureAddressA = codRiskAddress('Phone A, Thái Nguyên');
$phoneFailureAddressB = codRiskAddress('Phone B, Thái Nguyên');
$phoneOwnerA = codRiskCreateUser($database, 'PhoneA');
$phoneOwnerB = codRiskCreateUser($database, 'PhoneB');
codRiskCreateFailure($database, $phoneOwnerA, $phoneInternational, $phoneFailureAddressA);
codRiskCreateFailure($database, $phoneOwnerB, $phoneA, $phoneFailureAddressB);
$phoneTarget = codRiskCreateUser($database, 'PhoneTarget');
$phoneAssessment = $service->assess($phoneTarget, $phoneA, codRiskAddress('Different address, Thái Nguyên'), 1000);
codRiskAssert(!$phoneAssessment['allowed'] && $phoneAssessment['rule_a'], 'Law A must match normalized phone across accounts.');

$addressOwnerA = codRiskCreateUser($database, 'AddressA');
$addressOwnerB = codRiskCreateUser($database, 'AddressB');
$addressSuffix = strtoupper(bin2hex(random_bytes(4)));
codRiskCreateFailure($database, $addressOwnerA, codRiskPhone(), '12 Đường X ' . $addressSuffix . ', Phường 5, Thái Nguyên');
codRiskCreateFailure($database, $addressOwnerB, codRiskPhone(), '12 duong x ' . $addressSuffix . ' phuong 5 thai nguyen');
$addressTarget = codRiskCreateUser($database, 'AddressTarget');
$addressAssessment = $service->assess(
    $addressTarget,
    codRiskPhone(),
    '12 DUONG X ' . $addressSuffix . ' - PHUONG 5, THAI NGUYEN',
    1000
);
codRiskAssert(!$addressAssessment['allowed'] && $addressAssessment['rule_a'], 'Law A must match addresses after DeliveryFailureNormalizer normalization.');
$blockedPage = $service->activeBlocks(1, 100);
codRiskAssert(
    $blockedPage['total'] >= 3 && is_array($blockedPage['items']),
    'The admin blocked-identities list must query successfully across legacy and new tables.'
);

$ignoredUser = codRiskCreateUser($database, 'Ignored');
codRiskCreateFailure($database, $ignoredUser, '0903000001', 'Wrong address one', 'wrong_address', false);
codRiskCreateFailure($database, $ignoredUser, '0903000002', 'Other reason two', 'other', false);
$oldDate = (string) $database->query('SELECT DATE_SUB(NOW(), INTERVAL 181 DAY)')->fetchColumn();
$oldUser = codRiskCreateUser($database, 'Old');
codRiskCreateFailure($database, $oldUser, '0903000003', 'Old address one', 'customer_refused', true, $oldDate);
codRiskCreateFailure($database, $oldUser, '0903000004', 'Old address two', 'unreachable', true, $oldDate);
codRiskAssert(
    $service->assess($ignoredUser, codRiskPhone(), codRiskAddress('No failure address, Thái Nguyên'), 1000)['allowed']
        && $service->assess($oldUser, codRiskPhone(), codRiskAddress('No old address, Thái Nguyên'), 1000)['allowed'],
    'Law A must ignore uncounted reasons and failures older than the configured window.'
);

$notificationCount = $database->prepare(
    'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND title = :title'
);
$notificationCount->execute(['user_id' => $userMatch, 'title' => 'Các đơn tiếp theo cần thanh toán trước']);
$beforeNotifications = (int) $notificationCount->fetchColumn();
$service->notifyUserRuleAOnceSafely($userMatch);
$service->notifyUserRuleAOnceSafely($userMatch);
$notificationCount->execute(['user_id' => $userMatch, 'title' => 'Các đơn tiếp theo cần thanh toán trước']);
codRiskAssert(
    (int) $notificationCount->fetchColumn() === $beforeNotifications + 1,
    'The Law A customer notification must be sent only once.'
);

$newCustomer = codRiskCreateUser($database, 'NewCustomer');
$newCustomerPhone = codRiskPhone();
$newCustomerAddress = codRiskAddress('New customer address');
codRiskAssert($service->assess($newCustomer, $newCustomerPhone, $newCustomerAddress, 300000)['allowed'], 'A new customer may use COD at the exact limit.');
$overLimit = $service->assess($newCustomer, $newCustomerPhone, $newCustomerAddress, 300001);
codRiskAssert(
    !$overLimit['allowed'] && $overLimit['rule_b']
        && $overLimit['message'] === 'Tài khoản mới chỉ dùng COD cho đơn đến 300.000 đ.',
    'A new customer above the limit must receive the specific threshold message.'
);
codRiskCreateOrder($database, $newCustomer, $newCustomerPhone, $newCustomerAddress, 'completed', 'bank_transfer');
codRiskAssert(
    $service->assess($newCustomer, $newCustomerPhone, $newCustomerAddress, 500000)['allowed'],
    'A customer with a delivered order must not be restricted by Law B.'
);

$openUser = codRiskCreateUser($database, 'OpenOrders');
$openPhone = codRiskPhone();
$openAddress = codRiskAddress('5 Open Order Street, Thai Nguyen');
codRiskCreateOrder($database, $openUser, $openPhone, $openAddress, 'pending', 'cod');
codRiskAssert($service->assess($openUser, $openPhone, $openAddress, 1000)['allowed'], 'One open COD order is below the default M threshold.');
codRiskCreateOrder($database, $openUser, $openPhone, $openAddress, 'confirmed', 'cod');
$openAssessment = $service->assess($openUser, $openPhone, $openAddress, 1000);
codRiskAssert(!$openAssessment['allowed'] && $openAssessment['rule_c'], 'Law C must block at exactly M existing COD orders.');

$openPhoneA = codRiskPhone();
$openPhoneOwner = codRiskCreateUser($database, 'OpenPhone');
codRiskCreateOrder($database, $openPhoneOwner, $openPhoneA, codRiskAddress('Other open address'), 'processing', 'cod');
$openAddressTarget = codRiskCreateUser($database, 'OpenAddressTarget');
$openAddress = '9 Đường Mở ' . strtoupper(bin2hex(random_bytes(4))) . ', Thái Nguyên';
codRiskCreateOrder($database, codRiskCreateUser($database, 'OpenAddressOwner'), codRiskPhone(), $openAddress, 'shipping', 'cod');
$addressOpenAssessment = $service->assess($openAddressTarget, codRiskPhone(), str_replace('Đường Mở', 'duong mo', $openAddress), 1000);
codRiskAssert($addressOpenAssessment['allowed'], 'A single open order matched only by normalized address is below M.');

$prepaidOpenUser = codRiskCreateUser($database, 'PrepaidOpen');
codRiskCreateOrder($database, $prepaidOpenUser, codRiskPhone(), codRiskAddress('Prepaid open address'), 'pending', 'bank_transfer');
codRiskCreateOrder($database, $prepaidOpenUser, codRiskPhone(), codRiskAddress('Prepaid open address'), 'confirmed', 'bank_transfer');
codRiskAssert(
    $service->assess($prepaidOpenUser, codRiskPhone(), codRiskAddress('Prepaid open address'), 1000)['allowed'],
    'Open VietQR orders must not count against the COD-only Law C.'
);

$waiverUser = codRiskCreateUser($database, 'Waiver');
codRiskCreateFailure($database, $waiverUser, codRiskPhone(), codRiskAddress('Waiver address one'));
codRiskCreateFailure($database, $waiverUser, codRiskPhone(), codRiskAddress('Waiver address two'));
$waiverPhone = codRiskPhone();
$waiverAddress = codRiskAddress('Waiver assessment address');
codRiskAssert(!$service->assess($waiverUser, $waiverPhone, $waiverAddress, 1000)['allowed'], 'The test identity must initially be blocked.');
try {
    $service->waive('user', (string) $waiverUser, ' ', $adminId);
    throw new RuntimeException('An empty waiver reason must be rejected.');
} catch (InvalidArgumentException) {
}
$service->waive('user', (string) $waiverUser, 'Đã xác minh với khách hàng', $adminId);
codRiskAssert($service->assess($waiverUser, $waiverPhone, $waiverAddress, 1000)['allowed'], 'A user waiver must clear only prior user-ID failures.');
$afterWaiverOne = (string) $database->query('SELECT DATE_ADD(NOW(), INTERVAL 2 SECOND)')->fetchColumn();
$afterWaiverTwo = (string) $database->query('SELECT DATE_ADD(NOW(), INTERVAL 3 SECOND)')->fetchColumn();
codRiskCreateFailure($database, $waiverUser, codRiskPhone(), codRiskAddress('Waiver address three'), 'customer_refused', true, $afterWaiverOne);
codRiskAssert($service->assess($waiverUser, $waiverPhone, $waiverAddress, 1000)['allowed'], 'A waiver must not count a single post-waiver failure below K.');
codRiskCreateFailure($database, $waiverUser, codRiskPhone(), codRiskAddress('Waiver address four'), 'unreachable', true, $afterWaiverTwo);
codRiskAssert(!$service->assess($waiverUser, $waiverPhone, $waiverAddress, 1000)['allowed'], 'Law A must count enough failures occurring after the latest waiver.');

try {
    $service->saveSettings([
        'cod_risk_failure_days' => '0',
        'cod_risk_failure_threshold' => '2',
        'cod_risk_new_customer_limit' => '300000',
        'cod_risk_open_orders_limit' => '2',
    ], $adminId);
    throw new RuntimeException('Invalid risk settings must be rejected.');
} catch (InvalidArgumentException) {
}
$service->saveSettings([
    'cod_risk_failure_days' => '180',
    'cod_risk_failure_threshold' => '2',
    'cod_risk_new_customer_limit' => '300000',
    'cod_risk_open_orders_limit' => '2',
], $adminId);
$settingsAudit = $database->prepare(
    "SELECT COUNT(*) FROM audit_logs WHERE user_id = :admin_id AND action = 'cod_risk_settings_updated'"
);
$settingsAudit->execute(['admin_id' => $adminId]);
$waiverAudit = $database->prepare(
    "SELECT COUNT(*) FROM audit_logs WHERE user_id = :admin_id AND action = 'cod_risk_waived'"
);
$waiverAudit->execute(['admin_id' => $adminId]);
codRiskAssert(
    (int) $settingsAudit->fetchColumn() >= 1 && (int) $waiverAudit->fetchColumn() === 1,
    'COD settings updates and waivers must be audit logged.'
);
$permissions = require BACKEND_PATH . '/config/permissions.php';
$routes = file_get_contents(BACKEND_PATH . '/routes.php');
codRiskAssert(
    in_array('cod_risk.manage', $permissions['admin'] ?? [], true)
        && !in_array('cod_risk.manage', $permissions['staff_sales'] ?? [], true)
        && !in_array('cod_risk.manage', $permissions['staff_warehouse'] ?? [], true)
        && is_string($routes)
        && str_contains($routes, "['permission:cod_risk.manage']")
        && str_contains($routes, "['permission:cod_risk.manage', 'csrf']"),
    'COD risk management must be admin-only, and both POST routes must require CSRF.'
);
$staffId = codRiskCreateUser($database, 'Staff', 'staff_sales');
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/admin/cod-risk';
$request = Request::capture();
$router = new Router();
$handlerReached = false;
$router->get('/admin/cod-risk', static function () use (&$handlerReached): void {
    $handlerReached = true;
}, ['permission:cod_risk.manage']);
try {
    Auth::login($database->query('SELECT id, name, email, phone, role, status FROM users WHERE id = ' . $staffId)->fetch());
    try {
        $router->dispatch($request);
        throw new RuntimeException('Staff without cod_risk.manage must be denied.');
    } catch (HttpException $exception) {
        codRiskAssert($exception->status() === 403, 'Staff must receive 403 for COD risk administration.');
    }
    codRiskAssert(!$handlerReached, 'The COD risk route handler must not run for unauthorized staff.');
    Auth::login($database->query('SELECT id, name, email, phone, role, status FROM users WHERE id = ' . $adminId)->fetch());
    $router->dispatch($request);
} finally {
    Auth::logout();
    $databaseConnection->setValue(null, null);
    unset($_SERVER['HTTP_ACCEPT'], $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
}
codRiskAssert($handlerReached, 'An admin must pass the COD risk permission middleware.');

$fixture = codRiskCreateCheckoutFixture($database);
$previewUser = codRiskCreateUser($database, 'CheckoutPreview');
$previewPhone = codRiskPhone();
$previewLine = codRiskAddress('Checkout preview address');
$previewWard = 'Ward ' . strtoupper(bin2hex(random_bytes(3)));
codRiskCreateFailure($database, codRiskCreateUser($database, 'PreviewPhoneA'), $previewPhone, codRiskAddress('Preview phone A'));
codRiskCreateFailure($database, codRiskCreateUser($database, 'PreviewPhoneB'), $previewPhone, codRiskAddress('Preview phone B'));
$database->prepare(
    'INSERT INTO addresses (user_id, recipient_name, phone, region_id, address_line, ward, is_default)
     VALUES (:user_id, \'COD Preview\', :phone, :region_id, :address, :ward, 1)'
)->execute([
    'user_id' => $previewUser,
    'phone' => $previewPhone,
    'region_id' => $fixture['region_id'],
    'address' => $previewLine,
    'ward' => $previewWard,
]);
$previewAddressId = (int) $database->lastInsertId();
codRiskAssert(
    !$service->assessCheckoutInput($previewUser, ['address_id' => $previewAddressId], 1000)['allowed']
        && !$service->assessCheckoutInput($previewUser, [
            'phone' => $previewPhone,
            'address_line' => $previewLine,
            'ward' => $previewWard,
            'region_id' => $fixture['region_id'],
        ], 1000)['allowed'],
    'Checkout COD preview must assess both selected saved addresses and newly entered phone/address.'
);
$prepaidUser = codRiskCreateUser($database, 'PrepaidRisk');
codRiskCreateFailure($database, $prepaidUser, codRiskPhone(), codRiskAddress('Prepaid risk address one'));
codRiskCreateFailure($database, $prepaidUser, codRiskPhone(), codRiskAddress('Prepaid risk address two'));
$prepaidPhone = codRiskPhone();
$database->prepare(
    'INSERT INTO addresses (user_id, recipient_name, phone, region_id, address_line, ward, is_default)
     VALUES (:user_id, \'COD Risk Prepaid\', :phone, :region_id, :address, \'Ward\', 1)'
)->execute([
    'user_id' => $prepaidUser,
    'phone' => $prepaidPhone,
    'region_id' => $fixture['region_id'],
    'address' => codRiskAddress('Prepaid risk address'),
]);
$prepaidAddressId = (int) $database->lastInsertId();
codRiskAddCheckoutCart($database, $prepaidUser, $fixture['product_id']);
$prepaidOrder = (new OrderService($database))->place($prepaidUser, [
    'idempotency_token' => bin2hex(random_bytes(32)),
    'address_id' => $prepaidAddressId,
    'payment_method' => 'bank_transfer',
]);
codRiskAssert((int) $prepaidOrder['id'] > 0, 'Law A must not block a VietQR order.');
(new OrderService($database))->cancel((int) $prepaidOrder['id'], $prepaidUser, 'COD risk prepaid test cleanup');

codRiskSetSettings($database, 180, 2, 300000, 1);
$raceCustomers = [];
$sharedPhone = codRiskPhone();
$sharedAddress = codRiskAddress('Concurrent COD address, Thai Nguyen');
for ($index = 0; $index < 2; $index++) {
    $userId = codRiskCreateUser($database, 'Race' . $index);
    $database->prepare(
        'INSERT INTO addresses (user_id, recipient_name, phone, region_id, address_line, ward, is_default)
         VALUES (:user_id, \'COD Risk Race\', :phone, :region_id, :address, \'Thai Nguyen\', 1)'
    )->execute(['user_id' => $userId, 'phone' => $sharedPhone, 'region_id' => $fixture['region_id'], 'address' => $sharedAddress]);
    $addressId = (int) $database->lastInsertId();
    codRiskAddCheckoutCart($database, $userId, $fixture['product_id']);
    $raceCustomers[] = [
        'user_id' => $userId,
        'address_id' => $addressId,
        'token' => bin2hex(random_bytes(32)),
    ];
}
$race = codRiskRunWorkers($raceCustomers);
codRiskAssert(
    $race['success'] === 1 && $race['blocked'] === 1 && !$race['errors'],
    'Concurrent COD checkouts sharing phone/address must not exceed the Law C limit: ' . json_encode($race)
);
foreach ($raceCustomers as $customer) {
    $orderQuery = $database->prepare(
        "SELECT id FROM orders WHERE user_id = :user_id AND status IN ('pending','confirmed','processing','shipping')
         AND EXISTS (SELECT 1 FROM payments p WHERE p.order_id = orders.id AND p.method = 'cod')
         ORDER BY id DESC LIMIT 1"
    );
    $orderQuery->execute(['user_id' => $customer['user_id']]);
    $orderId = $orderQuery->fetchColumn();
    if ($orderId !== false) {
        (new OrderService($database))->cancel((int) $orderId, (int) $customer['user_id'], 'COD concurrency test cleanup');
    }
}

codRiskSetSettings($database);
echo "PASS COD risk rules, waivers, notifications, settings, permissions, migration idempotency, prepaid checkout and concurrency\n";
