<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$testPaymentConfig = [
    'app' => ['url' => 'http://localhost'],
    'vnpay' => [
        'tmn_code' => 'TESTTMN',
        'hash_secret' => 'test-only-secret',
        'url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
    ],
];

function paymentTestCustomer(PDO $database, int $regionId, int $productId, int $quantity): array
{
    $email = 'payment-test-' . bin2hex(random_bytes(6)) . '@example.test';
    $phone = '09' . random_int(10000000, 99999999);
    $addressLine = 'Payment test address ' . bin2hex(random_bytes(6));
    $database->prepare(
        "INSERT INTO users (name, email, phone, password, role, status)
         VALUES ('Payment Test', :email, :phone, :password, 'customer', 'active')"
    )->execute([
        'email' => $email,
        'phone' => $phone,
        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
    ]);
    $userId = (int) $database->lastInsertId();
    $database->prepare(
        "INSERT INTO addresses (user_id, recipient_name, phone, region_id, address_line, ward, is_default)
         VALUES (:user_id, 'Payment Test', :phone, :region_id, :address_line, 'Test ward', 1)"
    )->execute([
        'user_id' => $userId,
        'phone' => $phone,
        'region_id' => $regionId,
        'address_line' => $addressLine,
    ]);
    $addressId = (int) $database->lastInsertId();
    $database->prepare("INSERT INTO carts (user_id, status) VALUES (:user_id, 'active')")->execute(['user_id' => $userId]);
    $cartId = (int) $database->lastInsertId();
    $priceQuery = $database->prepare('SELECT COALESCE(NULLIF(sale_price, 0), price) FROM products WHERE id = :id');
    $priceQuery->execute(['id' => $productId]);
    $database->prepare(
        'INSERT INTO cart_items (cart_id, product_id, quantity, price_snapshot)
         VALUES (:cart_id, :product_id, :quantity, :price)'
    )->execute([
        'cart_id' => $cartId,
        'product_id' => $productId,
        'quantity' => $quantity,
        'price' => $priceQuery->fetchColumn(),
    ]);
    return ['user_id' => $userId, 'address_id' => $addressId, 'token' => bin2hex(random_bytes(32))];
}

function paymentTestProduct(PDO $database, int $quantity): array
{
    $template = $database->query(
        "SELECT category_id, region_id, farm_id, unit, price
         FROM products WHERE status = 'active' AND deleted_at IS NULL AND farm_id IS NOT NULL
         ORDER BY id LIMIT 1"
    )->fetch();
    if (!$template) {
        throw new RuntimeException('Payment test needs one active product and farm in the test seed.');
    }
    $suffix = strtoupper(bin2hex(random_bytes(5)));
    $database->prepare(
        "INSERT INTO products (category_id, region_id, farm_id, name, slug, sku, unit, price, status, total_stock, min_stock)
         VALUES (:category_id, :region_id, :farm_id, :name, :slug, :sku, :unit, :price, 'active', 0, 0)"
    )->execute([
        'category_id' => $template['category_id'],
        'region_id' => $template['region_id'],
        'farm_id' => $template['farm_id'],
        'name' => 'Payment test product ' . $suffix,
        'slug' => 'payment-test-' . strtolower($suffix),
        'sku' => 'NS-PAYMENT-TEST-' . $suffix,
        'unit' => $template['unit'],
        'price' => $template['price'],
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
        'farm_id' => $template['farm_id'],
        'batch_code' => 'NS-TEST-PAY-' . $suffix,
        'qr_token' => hash('sha256', random_bytes(32)),
    ]);
    $batchId = (int) $database->lastInsertId();
    (new InventoryService($database))->receive($batchId, $quantity, 'Payment flow test stock');
    return [
        'product_id' => $productId,
        'batch_id' => $batchId,
        'category_id' => (int) $template['category_id'],
        'price' => (string) $template['price'],
    ];
}

function signPaymentTestCallback(array $parameters, string $secret): array
{
    $parameters['vnp_SecureHash'] = VnpaySignature::sign($parameters, $secret);
    return $parameters;
}

function paymentTestReceivedTotals(PDO $database): array
{
    $today = PaymentRevenueService::today();
    $dashboard = (new ReportService($database))->dashboard();
    $report = (new ReportService($database))->report('revenue', $today, $today, 1, 10000);
    $reportTotal = array_sum(array_map(
        static fn (array $row): float => (float) $row['revenue'],
        $report['rows']
    ));
    $paymentPageTotal = array_sum(array_map(
        static fn (array $row): float => (float) $row['received_today'],
        (new PaymentRevenueService($database))->totalsByMethod()
    ));
    $dashboardTotal = (float) $dashboard['revenue']['today'];
    if (abs($dashboardTotal - $reportTotal) > 0.001 || abs($dashboardTotal - $paymentPageTotal) > 0.001) {
        throw new RuntimeException('Dashboard, daily report, and payment-page totals do not match.');
    }
    return ['dashboard' => $dashboardTotal, 'report' => $reportTotal, 'payment_page' => $paymentPageTotal];
}

function paymentTestMailCount(PDO $database, string $type, int $orderId): int
{
    $query = $database->prepare(
        "SELECT COUNT(*) FROM mail_outbox
         WHERE JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.type')) = :type
           AND CAST(JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.order_id')) AS UNSIGNED) = :order_id"
    );
    $query->execute(['type' => $type, 'order_id' => $orderId]);
    return (int) $query->fetchColumn();
}

function paymentTestNotificationCount(PDO $database, int $userId, string $sourceType, int $sourceId, ?string $title = null): int
{
    $sql = 'SELECT COUNT(*) FROM notifications
            WHERE user_id = :user_id AND source_type = :source_type AND source_id = :source_id';
    $parameters = ['user_id' => $userId, 'source_type' => $sourceType, 'source_id' => $sourceId];
    if ($title !== null) {
        $sql .= ' AND title = :title';
        $parameters['title'] = $title;
    }
    $query = $database->prepare($sql);
    $query->execute($parameters);
    return (int) $query->fetchColumn();
}

function startPaymentRaceWorker(int $userId, int $addressId, string $token): array
{
    $process = proc_open(
        [PHP_BINARY, __FILE__, '--race-worker', (string) $userId, (string) $addressId, $token],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start payment stock-race worker.');
    }
    fclose($pipes[0]);
    return [$process, $pipes];
}

function finishPaymentRaceWorker(array $worker): int
{
    [$process, $pipes] = $worker;
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    if ($code === 1) {
        throw new RuntimeException(trim($stderr . $stdout));
    }
    return $code;
}

if (($argv[1] ?? '') === '--race-worker') {
    try {
        $database = inventoryTestDatabase();
        $result = (new OrderService($database, $testPaymentConfig))->place((int) $argv[2], [
            'idempotency_token' => (string) $argv[4],
            'address_id' => (int) $argv[3],
            'payment_method' => 'vnpay',
        ]);
        exit(empty($result['existing']) ? 0 : 1);
    } catch (InventoryException | PricingException $exception) {
        exit(3);
    } catch (Throwable $exception) {
        fwrite(STDERR, $exception->getMessage() . PHP_EOL);
        exit(1);
    }
}

$database = inventoryTestDatabase();
$regionId = (int) $database->query(
    'SELECT region_id FROM shipping_fees WHERE is_active = 1 ORDER BY region_id LIMIT 1'
)->fetchColumn();
if ($regionId < 1) {
    throw new RuntimeException('Payment tests need an active shipping region.');
}
$database->prepare(
    "INSERT INTO settings (setting_key, setting_value, description) VALUES ('payment_vnpay_enabled', '1', 'test')
     ON DUPLICATE KEY UPDATE setting_value = '1'"
)->execute();
$database->prepare(
    "INSERT INTO settings (setting_key, setting_value, description) VALUES ('online_payment_hold_minutes', '30', 'test')
     ON DUPLICATE KEY UPDATE setting_value = '30'"
)->execute();
foreach ([
    'payment_vietqr_enabled' => '1',
    'payment_cod_enabled' => '1',
    'vietqr_bank_bin' => '970415',
    'vietqr_account_number' => '1234567890',
    'vietqr_account_name' => 'NGUYEN VAN A',
] as $settingKey => $settingValue) {
    $database->prepare(
        'INSERT INTO settings (setting_key, setting_value, description)
         VALUES (:key, :value, \'test\')
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    )->execute(['key' => $settingKey, 'value' => $settingValue]);
}
$adminEmail = 'payment-admin-' . bin2hex(random_bytes(6)) . '@example.test';
$database->prepare(
    "INSERT INTO users (name, email, phone, password, role, status)
     VALUES ('Payment Admin', :email, :phone, :password, 'admin', 'active')"
)->execute([
    'email' => $adminEmail,
    'phone' => '091' . random_int(10000000, 99999999),
    'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
]);
$adminId = (int) $database->lastInsertId();

$product = paymentTestProduct($database, 8);
$customer = paymentTestCustomer($database, $regionId, $product['product_id'], 1);
$quote = (new PricingService($database))->quote([[
    'product_id' => $product['product_id'],
    'category_id' => $product['category_id'],
    'quantity' => 1,
    'unit_price' => $product['price'],
]], $regionId, null, $customer['user_id']);
$dashboardBeforeOnlineOrder = (new ReportService($database))->dashboard();
$order = (new OrderService($database, $testPaymentConfig))->place($customer['user_id'], [
    'idempotency_token' => $customer['token'],
    'address_id' => $customer['address_id'],
    'payment_method' => 'vnpay',
]);
$orderQuery = $database->prepare('SELECT * FROM orders WHERE id = :id');
$orderQuery->execute(['id' => $order['id']]);
$orderRow = $orderQuery->fetch();
$paymentQuery = $database->prepare("SELECT * FROM payments WHERE order_id = :id AND method = 'vnpay' ORDER BY id DESC LIMIT 1");
$paymentQuery->execute(['id' => $order['id']]);
$payment = $paymentQuery->fetch();
$quotedTotal = PricingService::moneyToVnd((string) $quote['total']);
if (PricingService::moneyToVnd((string) $orderRow['total_amount']) !== $quotedTotal) {
    throw new RuntimeException('Online order total does not match the PricingService quote.');
}
$placedNotification = $database->prepare(
    "SELECT n.title, n.message
     FROM notifications n JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status' AND h.order_id = :order_id
     ORDER BY n.id DESC LIMIT 1"
);
$placedNotification->execute(['user_id' => $customer['user_id'], 'order_id' => $order['id']]);
$placedNotice = $placedNotification->fetch();
$pendingDashboard = (new ReportService($database))->dashboard();
$prematureSuccess = $database->prepare(
    "SELECT COUNT(*) FROM notifications n
     JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status'
       AND h.order_id = :order_id AND n.title = 'Đặt hàng thành công'"
);
$prematureSuccess->execute(['user_id' => $customer['user_id'], 'order_id' => $order['id']]);
if (!$placedNotice || $placedNotice['title'] !== 'Đơn hàng đang chờ thanh toán'
    || !str_contains($placedNotice['message'], 'VNPay')
    || !str_contains($placedNotice['message'], '30 phút')
    || (int) $prematureSuccess->fetchColumn() !== 0
    || paymentTestMailCount($database, 'paid_order_confirmation', (int) $order['id']) !== 0
    || paymentTestNotificationCount($database, (int) $adminId, 'admin_new_order', (int) $order['id']) !== 0
    || $pendingDashboard['pendingOrders'] !== $dashboardBeforeOnlineOrder['pendingOrders']
    || $pendingDashboard['pendingPaymentOrders'] !== $dashboardBeforeOnlineOrder['pendingPaymentOrders'] + 1) {
    throw new RuntimeException('A newly placed VNPay order was announced as successful or counted as actionable.');
}

$service = new PaymentService($database, $testPaymentConfig);
$originalTimezone = date_default_timezone_get();
date_default_timezone_set('UTC');
try {
    $firstGatewayUrl = $service->createVnpayAttempt((int) $order['id'], (int) $customer['user_id']);
    $firstAttemptParts = parse_url($firstGatewayUrl);
    if ($firstAttemptParts === false) {
        throw new RuntimeException('VNPay generated an invalid first-attempt URL.');
    }
    parse_str((string) ($firstAttemptParts['query'] ?? ''), $firstAttemptParameters);
    $previousAttemptReference = (string) ($firstAttemptParameters['vnp_TxnRef'] ?? '');
    $gatewayUrl = $service->createVnpayAttempt((int) $order['id'], (int) $customer['user_id']);
} finally {
    date_default_timezone_set($originalTimezone);
}
$gatewayParts = parse_url($gatewayUrl);
if ($gatewayParts === false) {
    throw new RuntimeException('VNPay generated an invalid URL.');
}
parse_str((string) ($gatewayParts['query'] ?? ''), $gatewayParameters);
$gatewaySignature = (string) ($gatewayParameters['vnp_SecureHash'] ?? '');
$createDate = DateTimeImmutable::createFromFormat(
    '!YmdHis',
    (string) ($gatewayParameters['vnp_CreateDate'] ?? ''),
    new DateTimeZone('Asia/Ho_Chi_Minh')
);
$expireDate = DateTimeImmutable::createFromFormat(
    '!YmdHis',
    (string) ($gatewayParameters['vnp_ExpireDate'] ?? ''),
    new DateTimeZone('Asia/Ho_Chi_Minh')
);
$nowInVietnam = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$paymentQuery->execute(['id' => $order['id']]);
$paymentAfterRetry = $paymentQuery->fetch();
if (
    ($gatewayParts['scheme'] ?? '') !== 'https'
    || ($gatewayParts['host'] ?? '') !== 'sandbox.vnpayment.vn'
    || ($gatewayParts['path'] ?? '') !== '/paymentv2/vpcpay.html'
    || redirect_target($gatewayUrl, $testPaymentConfig) !== $gatewayUrl
    || !VnpaySignature::verify($gatewayParameters, $testPaymentConfig['vnpay']['hash_secret'], $gatewaySignature)
    || (int) ($gatewayParameters['vnp_Amount'] ?? 0) !== $quotedTotal * 100
    || $createDate === false
    || $expireDate === false
    || abs($createDate->getTimestamp() - $nowInVietnam->getTimestamp()) > 60
    || $expireDate <= $createDate
    || filter_var($gatewayParameters['vnp_IpAddr'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
    || preg_match('/\A[A-Za-z0-9 ]+\z/', (string) ($gatewayParameters['vnp_OrderInfo'] ?? '')) !== 1
    || VnpaySignature::amountVnd($gatewayParameters['vnp_Amount'] ?? null) !== $quotedTotal
    || $firstAttemptParts === false
    || $previousAttemptReference === ''
    || (string) ($gatewayParameters['vnp_TxnRef'] ?? '') === $previousAttemptReference
    || (string) ($paymentAfterRetry['transaction_ref'] ?? '') !== (string) ($gatewayParameters['vnp_TxnRef'] ?? '')
) {
    throw new RuntimeException('VNPay redirect URL or signature is invalid.');
}
$payment = $paymentAfterRetry;
$urlCallback = [
    'vnp_Amount' => (string) $firstAttemptParameters['vnp_Amount'],
    'vnp_BankCode' => 'NCB',
    'vnp_BankTranNo' => 'VNP' . random_int(10000000, 99999999),
    'vnp_OrderInfo' => (string) $firstAttemptParameters['vnp_OrderInfo'],
    'vnp_PayDate' => date('YmdHis'),
    'vnp_ResponseCode' => '00',
    'vnp_TmnCode' => (string) $firstAttemptParameters['vnp_TmnCode'],
    'vnp_TransactionNo' => (string) random_int(10000000, 99999999),
    'vnp_TransactionStatus' => '00',
    'vnp_TxnRef' => (string) $firstAttemptParameters['vnp_TxnRef'],
];
$invalidSignature = $urlCallback;
$invalidSignature['vnp_SecureHash'] = str_repeat('0', 128);
if ($service->handleVnpay($invalidSignature)['code'] !== '97') {
    throw new RuntimeException('VNPay callback with an invalid signature was accepted.');
}
$signedWrongAmount = $urlCallback;
$signedWrongAmount['vnp_Amount'] = (string) ((int) $signedWrongAmount['vnp_Amount'] + 100);
$signedWrongAmount = signPaymentTestCallback($signedWrongAmount, 'test-only-secret');
if ($service->handleVnpay($signedWrongAmount)['code'] !== '04') {
    throw new RuntimeException('A correctly signed but database-mismatched amount was accepted.');
}
$wrongReference = $urlCallback;
$wrongReference['vnp_TxnRef'] = 'VP-UNKNOWN-TEST';
$wrongReference = signPaymentTestCallback($wrongReference, 'test-only-secret');
if ($service->handleVnpay($wrongReference)['code'] !== '01') {
    throw new RuntimeException('VNPay callback with an unknown transaction reference was accepted.');
}
$failedAttemptCallback = $urlCallback;
$failedAttemptCallback['vnp_ResponseCode'] = '24';
$failedAttemptCallback['vnp_TransactionStatus'] = '24';
$failedAttemptCallback = signPaymentTestCallback($failedAttemptCallback, 'test-only-secret');
$receivedBeforeFailures = paymentTestReceivedTotals($database);
$failedAttemptResult = $service->handleVnpay($failedAttemptCallback);
if (($failedAttemptResult['success'] ?? true) !== false) {
    throw new RuntimeException('VNPay declined attempt was not recorded as failed.');
}
$failedPaymentState = $database->prepare('SELECT status FROM payments WHERE transaction_ref = :reference');
$failedPaymentState->execute(['reference' => $firstAttemptParameters['vnp_TxnRef']]);
if ($failedPaymentState->fetchColumn() !== 'failed') {
    throw new RuntimeException('VNPay cancellation did not leave the original attempt failed.');
}
$failedPaymentIdQuery = $database->prepare('SELECT id FROM payments WHERE transaction_ref = :reference');
$failedPaymentIdQuery->execute(['reference' => $firstAttemptParameters['vnp_TxnRef']]);
$failedPaymentId = (int) $failedPaymentIdQuery->fetchColumn();
$failureNotice = $database->prepare(
    "SELECT title, message, link_url FROM notifications
     WHERE user_id = :user_id AND source_type = 'payment_failure' AND source_id = :payment_id"
);
$failureNotice->execute(['user_id' => $customer['user_id'], 'payment_id' => $failedPaymentId]);
$failureNoticeRow = $failureNotice->fetch();
if (!$failureNoticeRow || $failureNoticeRow['title'] !== 'Thanh toán chưa hoàn tất'
    || !str_contains($failureNoticeRow['message'], 'chưa hoàn tất')
    || !str_contains($failureNoticeRow['link_url'], (string) $order['id'])) {
    throw new RuntimeException('VNPay cancellation did not notify the customer with a retry link.');
}
$failedAttemptReplay = signPaymentTestCallback($urlCallback, 'test-only-secret');
$failedAttemptReplay = $service->handleVnpay($failedAttemptReplay);
if (($failedAttemptReplay['success'] ?? true) !== false
    || paymentTestReceivedTotals($database) !== $receivedBeforeFailures
    || paymentTestNotificationCount($database, (int) $customer['user_id'], 'payment_failure', $failedPaymentId) !== 1) {
    throw new RuntimeException('A successful duplicate callback revived a cancelled attempt or changed received totals.');
}
$secondFailedCallback = array_replace($urlCallback, [
    'vnp_TxnRef' => (string) $gatewayParameters['vnp_TxnRef'],
    'vnp_ResponseCode' => '51',
    'vnp_TransactionStatus' => '51',
]);
$secondFailedCallback = signPaymentTestCallback($secondFailedCallback, 'test-only-secret');
if (($service->handleVnpay($secondFailedCallback)['success'] ?? true) !== false
    || paymentTestReceivedTotals($database) !== $receivedBeforeFailures) {
    throw new RuntimeException('A VNPay error response changed received totals.');
}
$orderQuery->execute(['id' => $order['id']]);
$failedOrderState = $orderQuery->fetch();
$heldInventory = $database->prepare(
    "SELECT COUNT(*) FROM stock_reservations
     WHERE order_id = :id AND status = 'reserved' AND expires_at > NOW()"
);
$heldInventory->execute(['id' => $order['id']]);
if ($failedOrderState['status'] !== 'pending' || $failedOrderState['payment_status'] !== 'pending'
    || (int) $heldInventory->fetchColumn() < 1) {
    throw new RuntimeException('A declined VNPay attempt changed the order state or released its live reservation.');
}
$thirdGatewayUrl = $service->createVnpayAttempt((int) $order['id'], (int) $customer['user_id']);
$thirdGatewayParts = parse_url($thirdGatewayUrl);
if ($thirdGatewayParts === false) {
    throw new RuntimeException('VNPay generated an invalid retry URL.');
}
parse_str((string) ($thirdGatewayParts['query'] ?? ''), $thirdGatewayParameters);
$validCallback = array_replace($urlCallback, [
    'vnp_TxnRef' => (string) $thirdGatewayParameters['vnp_TxnRef'],
    'vnp_TransactionNo' => (string) random_int(10000000, 99999999),
    'vnp_BankTranNo' => 'VNP' . random_int(10000000, 99999999),
    'vnp_PayDate' => date('YmdHis'),
]);
$validCallback = signPaymentTestCallback($validCallback, 'test-only-secret');
$movementCount = $database->prepare(
    "SELECT COUNT(*) FROM inventory_movements WHERE reference_type = 'order' AND reference_id = :id AND movement_type = 'out'"
);
$movementCount->execute(['id' => $order['id']]);
$movementCountBefore = (int) $movementCount->fetchColumn();
$firstCallback = $service->handleVnpay($validCallback, 'return');
$movementCount->execute(['id' => $order['id']]);
$movementCountAfterFirst = (int) $movementCount->fetchColumn();
$secondCallback = $service->handleVnpay($validCallback, 'return');
$laterAttemptCallback = array_replace($urlCallback, [
    'vnp_TxnRef' => (string) $gatewayParameters['vnp_TxnRef'],
    'vnp_TransactionNo' => (string) random_int(10000000, 99999999),
    'vnp_BankTranNo' => 'VNP' . random_int(10000000, 99999999),
    'vnp_PayDate' => date('YmdHis'),
]);
$laterAttemptCallback = signPaymentTestCallback($laterAttemptCallback, 'test-only-secret');
$laterAttemptResult = $service->handleVnpay($laterAttemptCallback);
$movementCount->execute(['id' => $order['id']]);
$movementCountAfterSecond = (int) $movementCount->fetchColumn();
$paidPaymentQuery = $database->prepare(
    'SELECT COUNT(*) FROM payments WHERE order_id = :id AND method = \'vnpay\' AND status = \'paid\''
);
$paidPaymentQuery->execute(['id' => $order['id']]);
$paidPaymentCount = (int) $paidPaymentQuery->fetchColumn();
$attemptCountQuery = $database->prepare(
    "SELECT COUNT(*) FROM payments WHERE order_id = :id AND method = 'vnpay' AND transaction_ref IS NOT NULL"
);
$attemptCountQuery->execute(['id' => $order['id']]);
$attemptCount = (int) $attemptCountQuery->fetchColumn();
$failedAttemptsQuery = $database->prepare(
    "SELECT COUNT(*) FROM payments WHERE order_id = :id AND method = 'vnpay' AND status = 'failed'"
);
$failedAttemptsQuery->execute(['id' => $order['id']]);
$failedAttemptCount = (int) $failedAttemptsQuery->fetchColumn();
$orderQuery->execute(['id' => $order['id']]);
$paidOrder = $orderQuery->fetch();
if ($paidPaymentCount !== 1 || $attemptCount !== 3 || $failedAttemptCount !== 2) {
    throw new RuntimeException('A VNPay order did not record exactly one successful payment.');
}
if (($firstCallback['success'] ?? false) !== true || ($secondCallback['success'] ?? false) !== true
    || ($secondCallback['already_paid'] ?? false) !== true
    || ($laterAttemptResult['success'] ?? true) !== false
    || $movementCountAfterFirst <= $movementCountBefore || $movementCountAfterSecond !== $movementCountAfterFirst
    || ($paidOrder['payment_status'] ?? null) !== 'paid'
    || paymentTestMailCount($database, 'paid_order_confirmation', (int) $order['id']) !== 1
    || paymentTestNotificationCount($database, (int) $adminId, 'admin_new_order', (int) $order['id']) !== 1) {
    throw new RuntimeException('VNPay callback lifecycle did not complete exactly once.');
}
$paidNoticeCount = $database->prepare(
    "SELECT COUNT(*) FROM notifications n
     JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status'
       AND h.order_id = :order_id AND n.title = 'Đặt hàng thành công'"
);
$paidNoticeMessage = $database->prepare(
    "SELECT n.message FROM notifications n
     JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status'
       AND h.order_id = :order_id AND n.title = 'Đặt hàng thành công'
     ORDER BY n.id DESC LIMIT 1"
);
$paidNoticeCount->execute(['user_id' => $customer['user_id'], 'order_id' => $order['id']]);
$paidNoticeMessage->execute(['user_id' => $customer['user_id'], 'order_id' => $order['id']]);
if ((int) $paidNoticeCount->fetchColumn() !== 1
    || $paidNoticeMessage->fetchColumn() !== 'Đơn hàng ' . $order['order_no'] . ' đã được thanh toán và xác nhận.') {
    throw new RuntimeException('Successful VNPay payment did not create exactly one customer success notification.');
}
$receivedAfterSuccess = paymentTestReceivedTotals($database);
if (abs($receivedAfterSuccess['dashboard'] - $receivedBeforeFailures['dashboard'] - $quotedTotal) > 0.001) {
    throw new RuntimeException('One successful VNPay payment did not increase received totals exactly once.');
}
$database->prepare(
    'UPDATE payments SET created_at = :created_at, paid_at = :paid_at WHERE transaction_ref = :reference'
)->execute([
    'created_at' => PaymentRevenueService::today() . ' 12:00:00',
    'paid_at' => PaymentRevenueService::daysBeforeToday(1) . ' 12:00:00',
    'reference' => $thirdGatewayParameters['vnp_TxnRef'],
]);
$receivedOnPreviousDay = paymentTestReceivedTotals($database);
if (abs($receivedAfterSuccess['dashboard'] - $receivedOnPreviousDay['dashboard'] - $quotedTotal) > 0.001) {
    throw new RuntimeException('Daily received totals are not based on paid_at.');
}
$failedPaymentState->execute(['reference' => $firstAttemptParameters['vnp_TxnRef']]);
if ($failedPaymentState->fetchColumn() !== 'failed') {
    throw new RuntimeException('A declined VNPay transaction was changed back to paid after a later attempt succeeded.');
}
$database->prepare(
    "INSERT INTO payments (order_id, method, amount, status, paid_at)
     VALUES (:pending_order_id, 'vnpay', 11111, 'pending', :pending_paid_at),
            (:refunded_order_id, 'vnpay', 22222, 'refunded', :refunded_paid_at)"
)->execute([
    'pending_order_id' => $order['id'],
    'pending_paid_at' => PaymentRevenueService::now(),
    'refunded_order_id' => $order['id'],
    'refunded_paid_at' => PaymentRevenueService::now(),
]);
if (paymentTestReceivedTotals($database) !== $receivedOnPreviousDay) {
    throw new RuntimeException('Pending or refunded transactions changed received totals.');
}
$vnpayTotalsBeforeRefundRequired = [];
foreach ((new PaymentRevenueService($database))->totalsByMethod() as $methodTotal) {
    if ($methodTotal['method'] === 'vnpay') {
        $vnpayTotalsBeforeRefundRequired = $methodTotal;
        break;
    }
}
$database->prepare(
    "UPDATE payments SET refund_required = 1
     WHERE order_id = :order_id AND method = 'vnpay' AND status = 'paid'"
)->execute(['order_id' => $order['id']]);
$vnpayTotalsAfterRefundRequired = [];
foreach ((new PaymentRevenueService($database))->totalsByMethod() as $methodTotal) {
    if ($methodTotal['method'] === 'vnpay') {
        $vnpayTotalsAfterRefundRequired = $methodTotal;
        break;
    }
}
if (paymentTestReceivedTotals($database) !== $receivedOnPreviousDay
    || abs((float) $vnpayTotalsAfterRefundRequired['refund_required']
        - (float) $vnpayTotalsBeforeRefundRequired['refund_required'] - $quotedTotal) > 0.001) {
    throw new RuntimeException('A paid transaction needing a refund must remain received and show its refund amount separately.');
}

$vietqrCustomer = paymentTestCustomer($database, $regionId, $product['product_id'], 1);
$dashboardBeforeVietqrOrder = (new ReportService($database))->dashboard();
$vietqrOrder = (new OrderService($database, $testPaymentConfig))->place($vietqrCustomer['user_id'], [
    'idempotency_token' => $vietqrCustomer['token'],
    'address_id' => $vietqrCustomer['address_id'],
    'payment_method' => 'bank_transfer',
]);
$vietqrPaymentQuery = $database->prepare(
    "SELECT id, amount FROM payments WHERE order_id = :id AND method = 'bank_transfer' ORDER BY id DESC LIMIT 1"
);
$vietqrPaymentQuery->execute(['id' => $vietqrOrder['id']]);
$vietqrPayment = $vietqrPaymentQuery->fetch();
$vietqrNoticeQuery = $database->prepare(
    "SELECT n.title, n.message
     FROM notifications n JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status' AND h.order_id = :order_id
     ORDER BY n.id DESC LIMIT 1"
);
$vietqrNoticeQuery->execute(['user_id' => $vietqrCustomer['user_id'], 'order_id' => $vietqrOrder['id']]);
$vietqrNotice = $vietqrNoticeQuery->fetch();
$pendingDashboard = (new ReportService($database))->dashboard();
if (!$vietqrNotice || $vietqrNotice['title'] !== 'Đơn hàng đang chờ thanh toán'
    || !str_contains($vietqrNotice['message'], 'VietQR')
    || paymentTestMailCount($database, 'paid_order_confirmation', (int) $vietqrOrder['id']) !== 0
    || paymentTestNotificationCount($database, (int) $adminId, 'admin_new_order', (int) $vietqrOrder['id']) !== 0
    || $pendingDashboard['pendingOrders'] !== $dashboardBeforeVietqrOrder['pendingOrders']
    || $pendingDashboard['pendingPaymentOrders'] !== $dashboardBeforeVietqrOrder['pendingPaymentOrders'] + 1) {
    throw new RuntimeException('A newly placed VietQR order was announced as successful or counted as actionable.');
}
$vietqrAmount = PricingService::moneyToVnd((string) $vietqrPayment['amount']);
$service->confirmBankTransfer((int) $vietqrPayment['id'], $adminId, $vietqrAmount);
$service->confirmBankTransfer((int) $vietqrPayment['id'], $adminId, $vietqrAmount);
$paidVietqrNoticeCount = $database->prepare(
    "SELECT COUNT(*) FROM notifications n
     JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status'
       AND h.order_id = :order_id AND n.title = 'Đặt hàng thành công'"
);
$paidVietqrNoticeCount->execute(['user_id' => $vietqrCustomer['user_id'], 'order_id' => $vietqrOrder['id']]);
$paidVietqrDashboard = (new ReportService($database))->dashboard();
if ((int) $paidVietqrNoticeCount->fetchColumn() !== 1
    || paymentTestMailCount($database, 'paid_order_confirmation', (int) $vietqrOrder['id']) !== 1
    || paymentTestNotificationCount($database, (int) $adminId, 'admin_new_order', (int) $vietqrOrder['id']) !== 1
    || $paidVietqrDashboard['pendingOrders'] !== $dashboardBeforeVietqrOrder['pendingOrders']
    || $paidVietqrDashboard['pendingPaymentOrders'] !== $dashboardBeforeVietqrOrder['pendingPaymentOrders']) {
    throw new RuntimeException('Admin-confirmed VietQR payment did not notify and confirm exactly once.');
}

$codCustomer = paymentTestCustomer($database, $regionId, $product['product_id'], 1);
$dashboardBeforeCodOrder = (new ReportService($database))->dashboard();
$codOrder = (new OrderService($database, $testPaymentConfig))->place($codCustomer['user_id'], [
    'idempotency_token' => $codCustomer['token'],
    'address_id' => $codCustomer['address_id'],
    'payment_method' => 'cod',
]);
$codNoticeQuery = $database->prepare(
    "SELECT n.title
     FROM notifications n JOIN order_status_history h ON h.id = n.source_id
     WHERE n.user_id = :user_id AND n.source_type = 'order_status' AND h.order_id = :order_id
     ORDER BY n.id DESC LIMIT 1"
);
$codNoticeQuery->execute(['user_id' => $codCustomer['user_id'], 'order_id' => $codOrder['id']]);
$codDashboard = (new ReportService($database))->dashboard();
if ($codNoticeQuery->fetchColumn() !== 'Đặt hàng thành công'
    || paymentTestNotificationCount($database, (int) $adminId, 'admin_new_order', (int) $codOrder['id']) !== 1
    || $codDashboard['pendingOrders'] !== $dashboardBeforeCodOrder['pendingOrders'] + 1
    || $codDashboard['pendingPaymentOrders'] !== $dashboardBeforeCodOrder['pendingPaymentOrders']) {
    throw new RuntimeException('COD order creation did not notify customer/admin or count as actionable.');
}

$manualCustomer = paymentTestCustomer($database, $regionId, $product['product_id'], 1);
$manualOrder = (new OrderService($database, $testPaymentConfig))->place($manualCustomer['user_id'], [
    'idempotency_token' => $manualCustomer['token'],
    'address_id' => $manualCustomer['address_id'],
    'payment_method' => 'vnpay',
]);
$service->createVnpayAttempt((int) $manualOrder['id'], (int) $manualCustomer['user_id']);
$manualPaymentQuery = $database->prepare(
    "SELECT id FROM payments WHERE order_id = :id AND method = 'vnpay' ORDER BY id DESC LIMIT 1"
);
$manualPaymentQuery->execute(['id' => $manualOrder['id']]);
$manualPaymentId = (int) $manualPaymentQuery->fetchColumn();
$manualMovementCount = $database->prepare(
    "SELECT COUNT(*) FROM inventory_movements
     WHERE reference_type = 'order' AND reference_id = :id AND movement_type = 'out'"
);
$manualMovementCount->execute(['id' => $manualOrder['id']]);
$manualMovementCountBefore = (int) $manualMovementCount->fetchColumn();
$service->reconcileVnpayManually(
    $manualPaymentId,
    (int) $manualCustomer['user_id'],
    '15720044',
    'Đã xác nhận giao dịch thành công trên VNPay sandbox.'
);
$manualMovementCount->execute(['id' => $manualOrder['id']]);
$manualMovementCountAfter = (int) $manualMovementCount->fetchColumn();
$manualOrderStatus = $database->prepare('SELECT payment_status FROM orders WHERE id = :id');
$manualOrderStatus->execute(['id' => $manualOrder['id']]);
$manualPaymentState = $database->prepare('SELECT status, raw_response FROM payments WHERE id = :id');
$manualPaymentState->execute(['id' => $manualPaymentId]);
$manualPaymentRow = $manualPaymentState->fetch();
$manualAudit = $database->prepare(
    "SELECT COUNT(*) FROM audit_logs
     WHERE entity_type = 'payment' AND entity_id = :id AND action = 'vnpay_manual_reconciled'"
);
$manualAudit->execute(['id' => $manualPaymentId]);
$manualAuditCount = (int) $manualAudit->fetchColumn();
$manualRepeatRejected = false;
try {
    $service->reconcileVnpayManually(
        $manualPaymentId,
        (int) $manualCustomer['user_id'],
        '15720044',
        'Lặp lại kiểm thử'
    );
} catch (InvalidArgumentException) {
    $manualRepeatRejected = true;
}
$manualMovementCount->execute(['id' => $manualOrder['id']]);
if (!$manualRepeatRejected
    || $manualMovementCountAfter !== $manualMovementCountBefore + 1
    || (int) $manualMovementCount->fetchColumn() !== $manualMovementCountAfter
    || $manualOrderStatus->fetchColumn() !== 'paid'
    || $manualPaymentRow['status'] !== 'paid'
    || $manualAuditCount !== 1
    || !str_contains((string) $manualPaymentRow['raw_response'], '15720044')
    || !str_contains((string) $manualPaymentRow['raw_response'], 'manual_vnpay_reconciliation')) {
    throw new RuntimeException('Manual VNPay reconciliation did not audit and deduct stock exactly once.');
}

$voucherCode = 'PAY-' . strtoupper(bin2hex(random_bytes(4)));
$database->prepare(
    "INSERT INTO vouchers
        (code, description, discount_type, discount_value, minimum_order, usage_limit, per_user_limit, starts_at, ends_at, status)
     VALUES (:code, 'Payment expiry test', 'fixed', 1000, 0, 1, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), 'active')"
)->execute(['code' => $voucherCode]);
$voucherId = (int) $database->lastInsertId();
$expireCustomer = paymentTestCustomer($database, $regionId, $product['product_id'], 1);
$expireOrder = (new OrderService($database, $testPaymentConfig))->place($expireCustomer['user_id'], [
    'idempotency_token' => $expireCustomer['token'],
    'address_id' => $expireCustomer['address_id'],
    'voucher_code' => $voucherCode,
    'payment_method' => 'vnpay',
]);
$expireGatewayUrl = $service->createVnpayAttempt((int) $expireOrder['id'], (int) $expireCustomer['user_id']);
$expireGatewayParts = parse_url($expireGatewayUrl);
if ($expireGatewayParts === false) {
    throw new RuntimeException('VNPay generated an invalid URL for the expiration test.');
}
parse_str((string) ($expireGatewayParts['query'] ?? ''), $expireGatewayParameters);
$database->prepare(
    'UPDATE stock_reservations SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE order_id = :id'
)->execute(['id' => $expireOrder['id']]);
$service->expirePending();
$expiredOrderQuery = $database->prepare('SELECT status, payment_status FROM orders WHERE id = :id');
$expiredOrderQuery->execute(['id' => $expireOrder['id']]);
$expiredStatus = $expiredOrderQuery->fetch();
$reservationQuery = $database->prepare("SELECT COUNT(*) FROM stock_reservations WHERE order_id = :id AND status = 'expired'");
$reservationQuery->execute(['id' => $expireOrder['id']]);
$voucherUsage = $database->prepare('SELECT used_count FROM vouchers WHERE id = :id');
$voucherUsage->execute(['id' => $voucherId]);
$voucherUsageStatus = $database->prepare('SELECT status FROM voucher_usages WHERE order_id = :id');
$voucherUsageStatus->execute(['id' => $expireOrder['id']]);
$lateCallback = $expireGatewayParameters;
unset($lateCallback['vnp_SecureHash'], $lateCallback['vnp_SecureHashType']);
$lateCallback = array_replace($lateCallback, [
    'vnp_ResponseCode' => '00',
    'vnp_TransactionStatus' => '00',
    'vnp_TransactionNo' => (string) random_int(10000000, 99999999),
    'vnp_BankTranNo' => 'VNP' . random_int(10000000, 99999999),
    'vnp_PayDate' => date('YmdHis'),
]);
$lateCallback = signPaymentTestCallback($lateCallback, 'test-only-secret');
$lateCallbackResult = $service->handleVnpay($lateCallback);
$expiredPaymentQuery = $database->prepare('SELECT status FROM payments WHERE transaction_ref = :reference');
$expiredPaymentQuery->execute(['reference' => $expireGatewayParameters['vnp_TxnRef']]);
$expiredNotificationCount = $database->prepare(
    "SELECT COUNT(*) FROM notifications
     WHERE user_id = :user_id AND source_type = 'order_status'
       AND source_id = (
           SELECT id FROM order_status_history
           WHERE order_id = :order_id AND status = 'cancelled'
           ORDER BY id DESC LIMIT 1
       )
       AND title = 'Đơn hàng đã hết hạn giữ hàng'"
);
$expiredNotificationCount->execute(['user_id' => $expireCustomer['user_id'], 'order_id' => $expireOrder['id']]);
if ($expiredStatus['status'] !== 'cancelled' || $expiredStatus['payment_status'] !== 'failed'
    || (int) $reservationQuery->fetchColumn() < 1 || (int) $voucherUsage->fetchColumn() !== 0
    || $voucherUsageStatus->fetchColumn() !== 'reversed'
    || ($lateCallbackResult['success'] ?? true) !== false
    || $expiredPaymentQuery->fetchColumn() !== 'failed'
    || (int) $expiredNotificationCount->fetchColumn() !== 1) {
    throw new RuntimeException('Lazy expiration did not cancel the order and release inventory/voucher.');
}

$lastProduct = paymentTestProduct($database, 1);
$raceCustomers = [
    paymentTestCustomer($database, $regionId, $lastProduct['product_id'], 1),
    paymentTestCustomer($database, $regionId, $lastProduct['product_id'], 1),
];
$raceWorkers = [];
foreach ($raceCustomers as $raceCustomer) {
    $raceWorkers[] = startPaymentRaceWorker($raceCustomer['user_id'], $raceCustomer['address_id'], $raceCustomer['token']);
}
$raceResults = [];
foreach ($raceWorkers as $raceWorker) {
    $raceResults[] = finishPaymentRaceWorker($raceWorker);
}
sort($raceResults);
$batchQuery = $database->prepare('SELECT quantity_remaining FROM product_batches WHERE id = :id');
$batchQuery->execute(['id' => $lastProduct['batch_id']]);
$heldQuery = $database->prepare("SELECT COUNT(*) FROM stock_reservations WHERE batch_id = :id AND status = 'reserved' AND expires_at > NOW()");
$heldQuery->execute(['id' => $lastProduct['batch_id']]);
if ($raceResults !== [0, 3] || (int) $batchQuery->fetchColumn() !== 1 || (int) $heldQuery->fetchColumn() !== 1) {
    throw new RuntimeException('VNPay reservations did not protect the final item for exactly one customer.');
}

$payload = VietQr::payload('970415', '1234567890', 'NGUYEN VAN A', 'DH-TEST-1', 12345);
$crcPayload = substr($payload, 0, -4);
$crc = 0xFFFF;
foreach (unpack('C*', $crcPayload) as $byte) {
    $crc ^= $byte << 8;
    for ($bit = 0; $bit < 8; $bit++) {
        $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
    }
}
if (strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT)) !== substr($payload, -4)
    || !str_contains(VietQr::svg('970415', '1234567890', 'NGUYEN VAN A', 'DH-TEST-1', 12345), '<svg')) {
    throw new RuntimeException('VietQR payload CRC or SVG rendering failed.');
}

printf(
    "PASS: VNPay tamper rejection, duplicate IPN idempotency, lazy expiry/voucher reversal, final-item reservation race, PricingService total, and VietQR CRC/SVG. Order %s total=%d.\n",
    $order['order_no'],
    $quotedTotal
);
