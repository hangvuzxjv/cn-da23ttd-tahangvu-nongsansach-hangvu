<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$database = inventoryTestDatabase();
$_SERVER['REMOTE_ADDR'] = '192.0.2.' . random_int(1, 254);
$migration = file_get_contents(__DIR__ . '/../database/migrations/20261118_order_returns.sql');
if (!is_string($migration)) {
    throw new RuntimeException('Could not read the order returns migration.');
}
$migration = preg_replace('/^--.*(?:\R|$)/m', '', $migration) ?? $migration;
foreach (explode(';', $migration) as $statement) {
    if (trim($statement) !== '') {
        $database->exec($statement);
    }
}
foreach (explode(';', $migration) as $statement) {
    if (trim($statement) !== '') {
        $database->exec($statement);
    }
}

$newTables = ['order_returns', 'order_return_items', 'order_return_images', 'order_return_history'];
$collationQuery = $database->prepare(
    'SELECT table_name, table_collation FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_name = :table_name'
);
foreach ($newTables as $tableName) {
    $collationQuery->execute(['table_name' => $tableName]);
    $collation = $collationQuery->fetch(PDO::FETCH_ASSOC);
    $tableCollation = $collation['table_collation'] ?? $collation['TABLE_COLLATION'] ?? null;
    if ($tableCollation !== 'utf8mb4_unicode_ci') {
        throw new RuntimeException('Unexpected collation for ' . $tableName . ': ' . (string) ($tableCollation ?? 'missing'));
    }
}

$permissions = require BACKEND_PATH . '/config/permissions.php';
if (!in_array('*', $permissions['admin'], true) || !in_array('returns.manage', $permissions['staff_sales'], true)) {
    throw new RuntimeException('Return management permissions are not configured for admin staff.');
}
$routes = file_get_contents(BACKEND_PATH . '/routes.php');
if (!is_string($routes)
    || !str_contains($routes, "'/admin/returns/{id}/approve'")
    || !str_contains($routes, "'/admin/returns/{id}/reject'")
    || !str_contains($routes, "'/admin/returns/{id}/refunded'")
    || substr_count($routes, "'permission:returns.manage', 'csrf'") < 3) {
    throw new RuntimeException('Admin return actions must be permission- and CSRF-protected.');
}

$product = $database->query(
    "SELECT p.id, p.name, p.sku, b.id AS batch_id, b.quantity_remaining
     FROM products p
     JOIN product_batches b ON b.product_id = p.id
     WHERE p.status = 'active' AND p.deleted_at IS NULL
       AND b.status = 'selling' AND b.quantity_remaining >= 5
     ORDER BY p.id, b.id LIMIT 1"
)->fetch();
$adminId = (int) $database->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
if (!$product || $adminId < 1) {
    throw new RuntimeException('Return tests require a stocked product batch and an admin account.');
}

$token = strtoupper(bin2hex(random_bytes(5)));
$email = 'returns-' . strtolower($token) . '@example.test';
$phone = '09' . random_int(100000000, 999999999);
$database->prepare(
    "INSERT INTO users (name, email, phone, password, role, status)
     VALUES ('Return Test Customer', :email, :phone, :password, 'customer', 'active')"
)->execute([
    'email' => $email,
    'phone' => $phone,
    'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
]);
$userId = (int) $database->lastInsertId();
$orderIds = [];
$returnIds = [];
$createdMovementIds = [];
$batchId = (int) $product['batch_id'];
$originalBatchStock = (int) $product['quantity_remaining'];

$makeOrder = static function (string $suffix, int $quantity, string $deliveredAt, bool $withPayment = false) use (
    $database,
    $userId,
    $product,
    $batchId,
    &$orderIds
): array {
    $orderNo = 'RET-' . $suffix . '-' . strtoupper(bin2hex(random_bytes(3)));
    $database->prepare(
        'INSERT INTO orders
            (user_id, order_no, status, payment_status, recipient_name, recipient_phone, shipping_address,
             subtotal, shipping_fee, discount_amount, total_amount, placed_at, created_at)
         VALUES
            (:user_id, :order_no, \'completed\', :payment_status, \'Return Test Customer\', \'0900000000\',
             \'Return test address\', :subtotal, 0, :discount_amount, :total_amount, DATE_SUB(NOW(), INTERVAL 2 DAY),
             DATE_SUB(NOW(), INTERVAL 2 DAY))'
    )->execute([
        'user_id' => $userId,
        'order_no' => $orderNo,
        'payment_status' => $withPayment ? 'paid' : 'unpaid',
        'subtotal' => 1000 * $quantity,
        'discount_amount' => $withPayment && $quantity === 2 ? 500 : 0,
        'total_amount' => $withPayment && $quantity === 2 ? 1500 : 1000 * $quantity,
    ]);
    $orderId = (int) $database->lastInsertId();
    $orderIds[] = $orderId;
    $database->prepare(
        'INSERT INTO order_items (order_id, product_id, batch_id, product_name, sku, unit, unit_price, quantity, line_total)
         VALUES (:order_id, :product_id, :batch_id, :product_name, :sku, \'kg\', 1000, :quantity, :line_total)'
    )->execute([
        'order_id' => $orderId,
        'product_id' => $product['id'],
        'batch_id' => $batchId,
        'product_name' => $product['name'],
        'sku' => $product['sku'],
        'quantity' => $quantity,
        'line_total' => 1000 * $quantity,
    ]);
    $database->prepare(
        'INSERT INTO order_status_history (order_id, status, note, created_at)
         VALUES (:order_id, \'completed\', \'Return test delivery\', :delivered_at)'
    )->execute(['order_id' => $orderId, 'delivered_at' => $deliveredAt]);
    if ($withPayment) {
        $database->prepare(
            'INSERT INTO payments (order_id, method, amount, status, paid_at)
             VALUES (:order_id, \'bank_transfer\', :amount, \'paid\', :paid_at)'
        )->execute([
            'order_id' => $orderId,
            'amount' => $withPayment && $quantity === 2 ? 1500 : 1000 * $quantity,
            'paid_at' => PaymentRevenueService::now(),
        ]);
    }
    return ['id' => $orderId, 'order_no' => $orderNo];
};

$fakeImage = static fn (): array => [[
    'path' => 'uploads/order-returns/' . bin2hex(random_bytes(20)) . '.png',
    'original_name' => 'proof.png',
    'size' => 68,
]];
$service = new OrderReturnService($database);
$startedReturns = [];

try {
    $pngPath = tempnam(sys_get_temp_dir(), 'return-png-');
    file_put_contents($pngPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf5sAAAAASUVORK5CYII=', true));
    $validImage = OrderReturnService::validateEvidenceFile([
        'error' => UPLOAD_ERR_OK,
        'tmp_name' => $pngPath,
        'name' => 'proof.png',
    ], false);
    if ($validImage['mime'] !== 'image/png') {
        throw new RuntimeException('Valid PNG evidence was not accepted.');
    }
    $fakeMimeRejected = false;
    file_put_contents($pngPath, 'This is not an image.');
    try {
        OrderReturnService::validateEvidenceFile([
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => $pngPath,
            'name' => 'fake.jpg',
        ], false);
    } catch (InvalidArgumentException) {
        $fakeMimeRejected = true;
    }
    if (!$fakeMimeRejected) {
        throw new RuntimeException('A fake image MIME payload was accepted.');
    }
    file_put_contents($pngPath, str_repeat('x', 2 * 1024 * 1024 + 1));
    $largeImageRejected = false;
    try {
        OrderReturnService::validateEvidenceFile([
            'error' => UPLOAD_ERR_OK,
            'tmp_name' => $pngPath,
            'name' => 'large.png',
        ], false);
    } catch (InvalidArgumentException) {
        $largeImageRejected = true;
    }
    unlink($pngPath);
    if (!$largeImageRejected) {
        throw new RuntimeException('An evidence image larger than 2 MB was accepted.');
    }

    $today = PaymentRevenueService::today();
    $revenueService = new PaymentRevenueService($database);
    $baselineToday = (float) $revenueService->dashboardTotals()['today'];
    $baselineReport = (new ReportService($database))->report('revenue', $today, $today);
    $baselineReportToday = array_sum(array_map(
        static fn (array $row): float => (float) $row['revenue'],
        $baselineReport['rows']
    ));
    $baselineMethodsToday = array_sum(array_map(
        static fn (array $row): float => (float) $row['received_today'],
        $revenueService->totalsByMethod()
    ));
    $firstOrder = $makeOrder('MAIN', 2, PaymentRevenueService::now(), true);
    $stockUpdate = $database->prepare('UPDATE product_batches SET quantity_remaining = :quantity WHERE id = :id');
    $stockUpdate->execute(['quantity' => $originalBatchStock - 2, 'id' => $batchId]);
    $database->prepare(
        'UPDATE products SET total_stock = (SELECT COALESCE(SUM(quantity_remaining), 0)
         FROM product_batches WHERE product_id = :product_id) WHERE id = :id'
    )->execute(['product_id' => $product['id'], 'id' => $product['id']]);
    $database->prepare(
        "INSERT INTO inventory_movements
            (product_id, batch_id, movement_type, quantity, reference_type, reference_id,
             performed_by, notes, unit_cost, balance_after)
         VALUES (:product_id, :batch_id, 'out', -2, 'order', :order_id, :admin_id,
                 'Synthetic return test sale', 0, :balance)"
    )->execute([
        'product_id' => $product['id'],
        'batch_id' => $batchId,
        'order_id' => $firstOrder['id'],
        'admin_id' => $adminId,
        'balance' => $originalBatchStock - 2,
    ]);
    $createdMovementIds[] = (int) $database->lastInsertId();

    $context = $service->customerOrderContext($firstOrder['id'], $userId);
    if (!$context['eligible'] || (int) $context['items'][0]['available_quantity'] !== 2) {
        throw new RuntimeException('A delivered order within the return window was not eligible.');
    }
    $excessQuantityRejected = false;
    try {
        $service->createRequest(
            $firstOrder['id'],
            $userId,
            [
                'reason_code' => 'damaged',
                'description' => 'This request exceeds the quantity purchased.',
                'quantities' => [(string) $context['items'][0]['id'] => '3'],
            ],
            $fakeImage()
        );
    } catch (InvalidArgumentException) {
        $excessQuantityRejected = true;
    }
    if (!$excessQuantityRejected) {
        throw new RuntimeException('A return quantity greater than the purchased quantity was accepted.');
    }
    $input = [
        'reason_code' => 'damaged',
        'description' => 'The produce arrived bruised and damaged.',
        'quantities' => [(string) $context['items'][0]['id'] => '1'],
    ];
    $pendingId = $service->createRequest($firstOrder['id'], $userId, $input, $fakeImage());
    $returnIds[] = $pendingId;
    $startedReturns[] = $pendingId;

    $duplicateRejected = false;
    try {
        $service->createRequest($firstOrder['id'], $userId, $input, $fakeImage());
    } catch (InvalidArgumentException) {
        $duplicateRejected = true;
    }
    if (!$duplicateRejected) {
        throw new RuntimeException('A second open request for the same order was accepted.');
    }
    $foreignOwnerRejected = false;
    try {
        $service->customerReturn($pendingId, $adminId);
    } catch (HttpException $exception) {
        $foreignOwnerRejected = $exception->status() === 404;
    }
    if (!$foreignOwnerRejected) {
        throw new RuntimeException('A different user could read a return request.');
    }
    $service->cancelRequest($pendingId, $userId);
    if ($service->customerReturn($pendingId, $userId)['status'] !== 'cancelled') {
        throw new RuntimeException('A pending return request was not cancellable.');
    }

    $partialId = $service->createRequest($firstOrder['id'], $userId, $input, $fakeImage());
    $returnIds[] = $partialId;
    $service->approve($partialId, $adminId, [
        'resolution' => 'refund',
        'refund_amount' => '500',
    ]);
    $service->markRefunded($partialId, $adminId, 'TEST-PARTIAL-REFUND', false);
    $partialNet = $database->prepare(
        'SELECT SUM(event.amount) FROM ' . PaymentRevenueService::revenueEventsSubquery() . ' event
         WHERE event.order_id = :order_id'
    );
    $partialNet->execute(['order_id' => $firstOrder['id']]);
    if ((float) $partialNet->fetchColumn() !== 1000.0) {
        throw new RuntimeException('Partial refund was not deducted exactly once from received revenue.');
    }
    $todayAfterPartialRefund = (float) $revenueService->dashboardTotals()['today'];
    $reportAfterPartial = (new ReportService($database))->report('revenue', $today, $today);
    $reportAfterPartialToday = array_sum(array_map(
        static fn (array $row): float => (float) $row['revenue'],
        $reportAfterPartial['rows']
    ));
    $methodsAfterPartialToday = array_sum(array_map(
        static fn (array $row): float => (float) $row['received_today'],
        $revenueService->totalsByMethod()
    ));
    if (abs(($todayAfterPartialRefund - $baselineToday) - 1000.0) > 0.01
        || abs(($reportAfterPartialToday - $baselineReportToday) - 1000.0) > 0.01
        || abs(($methodsAfterPartialToday - $baselineMethodsToday) - 1000.0) > 0.01) {
        throw new RuntimeException('Dashboard, reports and payment summaries did not deduct refunds on event dates.');
    }
    if ((new NotificationService($database))->notifyOrderReturnEvent(
        $userId,
        $partialId,
        $firstOrder['id'],
        'refunded',
        'Duplicate test event',
        'This duplicate should be ignored.'
    )) {
        throw new RuntimeException('A duplicate return event notification was inserted.');
    }

    $secondItem = $database->prepare(
        'SELECT id FROM order_items WHERE order_id = :order_id ORDER BY id LIMIT 1'
    );
    $secondItem->execute(['order_id' => $firstOrder['id']]);
    $secondOrderItemId = (int) $secondItem->fetchColumn();
    $secondReturn = $service->createRequest(
        $firstOrder['id'],
        $userId,
        [
            'reason_code' => 'quality',
            'description' => 'The remaining product quality is below expectations.',
            'quantities' => [$secondOrderItemId => '1'],
        ],
        $fakeImage()
    );
    $returnIds[] = $secondReturn;
    $service->approve($secondReturn, $adminId, [
        'resolution' => 'refund',
        'refund_amount' => '1000',
    ]);
    $service->markRefunded($secondReturn, $adminId, 'TEST-FULL-REFUND', true);
    $fullNet = $database->prepare(
        'SELECT SUM(event.amount) FROM ' . PaymentRevenueService::revenueEventsSubquery() . ' event
         WHERE event.order_id = :order_id'
    );
    $fullNet->execute(['order_id' => $firstOrder['id']]);
    if ((float) $fullNet->fetchColumn() !== 0.0) {
        throw new RuntimeException('A full return was counted twice or not fully deducted.');
    }
    $batchQuery = $database->prepare('SELECT quantity_remaining FROM product_batches WHERE id = :id');
    $batchQuery->execute(['id' => $batchId]);
    if ((int) $batchQuery->fetchColumn() !== $originalBatchStock - 1) {
        throw new RuntimeException('Optional restocking did not return one unit to its original batch.');
    }
    $orderStatus = $database->prepare('SELECT status FROM orders WHERE id = :id');
    $orderStatus->execute(['id' => $firstOrder['id']]);
    if ($orderStatus->fetchColumn() !== 'refunded') {
        throw new RuntimeException('An order fully refunded by return requests was not marked refunded.');
    }
    $returnMovement = $database->prepare(
        "SELECT COUNT(*) FROM inventory_movements
         WHERE reference_type = 'order_return' AND reference_id = :return_id
           AND batch_id = :batch_id AND quantity = 1"
    );
    $returnMovement->execute(['return_id' => $secondReturn, 'batch_id' => $batchId]);
    if ((int) $returnMovement->fetchColumn() !== 1) {
        throw new RuntimeException('The return stock movement was not linked to the source batch.');
    }
    $duplicateRefundRejected = false;
    try {
        $service->markRefunded($secondReturn, $adminId, 'TEST-DUPLICATE', false);
    } catch (InvalidArgumentException) {
        $duplicateRefundRejected = true;
    }
    if (!$duplicateRefundRejected) {
        throw new RuntimeException('A completed refund could be recorded twice.');
    }

    $rejectOrder = $makeOrder('REJECT', 1, PaymentRevenueService::now());
    $rejectItem = $database->prepare('SELECT id FROM order_items WHERE order_id = :order_id');
    $rejectItem->execute(['order_id' => $rejectOrder['id']]);
    $rejectId = $service->createRequest(
        $rejectOrder['id'],
        $userId,
        ['reason_code' => 'other', 'description' => 'Please review this test return request.', 'quantities' => [(int) $rejectItem->fetchColumn() => '1']],
        $fakeImage()
    );
    $returnIds[] = $rejectId;
    $emptyRejectReasonRejected = false;
    try {
        $service->reject($rejectId, $adminId, '');
    } catch (InvalidArgumentException) {
        $emptyRejectReasonRejected = true;
    }
    if (!$emptyRejectReasonRejected) {
        throw new RuntimeException('A rejection without a reason was accepted.');
    }
    $service->reject($rejectId, $adminId, 'The return does not meet the policy.');
    if ($service->customerReturn($rejectId, $userId)['status'] !== 'rejected') {
        throw new RuntimeException('A valid rejection did not update the request.');
    }

    $openOrders = [];
    for ($index = 1; $index <= 4; $index++) {
        $openOrders[] = $makeOrder('OPEN' . $index, 1, PaymentRevenueService::now());
    }
    foreach (array_slice($openOrders, 0, 3) as $index => $openOrder) {
        $itemQuery = $database->prepare('SELECT id FROM order_items WHERE order_id = :order_id');
        $itemQuery->execute(['order_id' => $openOrder['id']]);
        $returnId = $service->createRequest(
            $openOrder['id'],
            $userId,
            [
                'reason_code' => 'other',
                'description' => 'This request tests the active customer limit.',
                'quantities' => [(int) $itemQuery->fetchColumn() => '1'],
            ],
            $fakeImage()
        );
        $returnIds[] = $returnId;
    }
    $fourthItem = $database->prepare('SELECT id FROM order_items WHERE order_id = :order_id');
    $fourthItem->execute(['order_id' => $openOrders[3]['id']]);
    $customerLimitRejected = false;
    try {
        $service->createRequest(
            $openOrders[3]['id'],
            $userId,
            [
                'reason_code' => 'other',
                'description' => 'This request exceeds the active customer limit.',
                'quantities' => [(int) $fourthItem->fetchColumn() => '1'],
            ],
            $fakeImage()
        );
    } catch (InvalidArgumentException) {
        $customerLimitRejected = true;
    }
    if (!$customerLimitRejected) {
        throw new RuntimeException('More than three active return requests were accepted for one customer.');
    }

    $expiredOrder = $makeOrder(
        'EXPIRED',
        1,
        (new DateTimeImmutable('-49 hours', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s')
    );
    $expiredContext = $service->customerOrderContext($expiredOrder['id'], $userId);
    if ($expiredContext['eligible']) {
        throw new RuntimeException('A delivered order beyond the return window was eligible.');
    }
    $expiredItem = $database->prepare('SELECT id FROM order_items WHERE order_id = :order_id');
    $expiredItem->execute(['order_id' => $expiredOrder['id']]);
    $expiredRejected = false;
    try {
        $service->createRequest(
            $expiredOrder['id'],
            $userId,
            [
                'reason_code' => 'other',
                'description' => 'This request is outside the return time window.',
                'quantities' => [(int) $expiredItem->fetchColumn() => '1'],
            ],
            $fakeImage()
        );
    } catch (InvalidArgumentException) {
        $expiredRejected = true;
    }
    if (!$expiredRejected) {
        throw new RuntimeException('A return request beyond the configured deadline was accepted.');
    }
    $notDeliveredOrder = $makeOrder('NOTDELIVERED', 1, PaymentRevenueService::now());
    $database->prepare("UPDATE orders SET status = 'shipping' WHERE id = :id")->execute(['id' => $notDeliveredOrder['id']]);
    if ($service->customerOrderContext($notDeliveredOrder['id'], $userId)['eligible']) {
        throw new RuntimeException('An order that has not been delivered was eligible for a return.');
    }
    $notDeliveredItem = $database->prepare('SELECT id FROM order_items WHERE order_id = :order_id');
    $notDeliveredItem->execute(['order_id' => $notDeliveredOrder['id']]);
    $notDeliveredRejected = false;
    try {
        $service->createRequest(
            $notDeliveredOrder['id'],
            $userId,
            [
                'reason_code' => 'other',
                'description' => 'This request is before successful delivery.',
                'quantities' => [(int) $notDeliveredItem->fetchColumn() => '1'],
            ],
            $fakeImage()
        );
    } catch (InvalidArgumentException) {
        $notDeliveredRejected = true;
    }
    if (!$notDeliveredRejected) {
        throw new RuntimeException('A return request for an undelivered order was accepted.');
    }

    $dashboard = $revenueService->dashboardTotals();
    $report = (new ReportService($database))->report('revenue', $today, $today);
    $reportRevenue = array_sum(array_map(static fn (array $row): float => (float) $row['revenue'], $report['rows']));
    $methodRevenue = array_sum(array_map(
        static fn (array $row): float => (float) $row['received_today'],
        $revenueService->totalsByMethod()
    ));
    if (abs((float) $dashboard['today'] - $reportRevenue) > 0.01
        || abs((float) $dashboard['today'] - $methodRevenue) > 0.01) {
        throw new RuntimeException('Dashboard, reports and payment summaries disagree on received revenue.');
    }
    $paymentReport = (new ReportService($database))->report('payments', $today, $today);
    $paymentReportRevenue = array_sum(array_map(
        static fn (array $row): float => (float) $row['revenue'],
        $paymentReport['rows']
    ));
    if (abs((float) $dashboard['today'] - $paymentReportRevenue) > 0.01) {
        throw new RuntimeException('Payment method report disagrees with dashboard received revenue.');
    }

    $notificationCount = $database->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE user_id = :user_id AND source_type = :source_type'
    );
    foreach (['requested', 'approved', 'rejected', 'refunded'] as $event) {
        $notificationCount->execute([
            'user_id' => $userId,
            'source_type' => 'order_return_' . $event,
        ]);
        if ((int) $notificationCount->fetchColumn() < 1) {
            throw new RuntimeException('Missing customer notification for return event: ' . $event);
        }
    }
    $duplicateEmailNotification = $database->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE user_id = :user_id AND source_type = \'order_return_refunded\' AND source_id = :return_id'
    );
    $duplicateEmailNotification->execute(['user_id' => $userId, 'return_id' => $secondReturn]);
    if ((int) $duplicateEmailNotification->fetchColumn() !== 1) {
        throw new RuntimeException('Refund notification is not idempotent.');
    }
    $adminNotification = $database->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE source_type = \'admin_order_return\' AND source_id = :return_id'
    );
    $adminNotification->execute(['return_id' => $pendingId]);
    if ((int) $adminNotification->fetchColumn() < 1) {
        throw new RuntimeException('Admin was not notified about a new return request.');
    }

    echo "Order return tests passed.\n";
} finally {
    if (is_file($pngPath ?? '')) {
        unlink($pngPath);
    }
    $returnIds = array_values(array_unique(array_merge($returnIds, $startedReturns)));
    if ($returnIds !== []) {
        $placeholders = implode(',', array_fill(0, count($returnIds), '?'));
        $database->prepare(
            'DELETE FROM notifications WHERE source_id IN (' . $placeholders . ')
             AND (source_type LIKE \'order_return_%\' OR source_type = \'admin_order_return\')'
        )->execute($returnIds);
        $database->prepare(
            'DELETE FROM audit_logs WHERE entity_type = \'order_return\' AND entity_id IN (' . $placeholders . ')'
        )->execute($returnIds);
        $database->prepare(
            'DELETE FROM inventory_movements WHERE reference_type = \'order_return\'
             AND reference_id IN (' . $placeholders . ')'
        )->execute($returnIds);
        foreach ($returnIds as $returnId) {
            $database->prepare('DELETE FROM mail_outbox WHERE metadata LIKE :metadata')
                ->execute(['metadata' => '%"return_id":' . $returnId . '%']);
        }
        $database->prepare('DELETE FROM order_returns WHERE id IN (' . $placeholders . ')')->execute($returnIds);
    }
    foreach ($orderIds as $orderId) {
        $database->prepare(
            'DELETE FROM inventory_movements
             WHERE reference_type = \'order\' AND reference_id = :order_id'
        )->execute(['order_id' => $orderId]);
        $database->prepare('DELETE FROM orders WHERE id = :id')->execute(['id' => $orderId]);
    }
    if (isset($batchId, $originalBatchStock)) {
        $database->prepare('UPDATE product_batches SET quantity_remaining = :quantity WHERE id = :id')
            ->execute(['quantity' => $originalBatchStock, 'id' => $batchId]);
        $database->prepare(
            'UPDATE products SET total_stock = (SELECT COALESCE(SUM(quantity_remaining), 0)
             FROM product_batches WHERE product_id = :product_id) WHERE id = :id'
        )->execute(['product_id' => $product['id'], 'id' => $product['id']]);
    }
    $database->exec('DELETE FROM mail_outbox WHERE metadata LIKE \'%"type":"order_return_%\'');
    if (isset($userId)) {
        $rateLimitHashes = [];
        foreach (['requested', 'approved', 'rejected', 'refunded', 'cancelled'] as $event) {
            $scope = 'order_return_' . $event;
            $rateLimitHashes[] = hash('sha256', $scope . ':email:' . mb_strtolower(trim($email), 'UTF-8'));
            $rateLimitHashes[] = hash('sha256', $scope . ':ip:' . trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')));
        }
        $ratePlaceholders = implode(',', array_fill(0, count($rateLimitHashes), '?'));
        $database->prepare('DELETE FROM mail_rate_limits WHERE key_hash IN (' . $ratePlaceholders . ')')
            ->execute($rateLimitHashes);
        $database->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    }
}
