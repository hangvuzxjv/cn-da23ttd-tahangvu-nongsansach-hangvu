<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function orderShortcutAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function orderShortcutCreateOrder(
    PDO $database,
    int $userId,
    string $orderNo,
    string $status,
    int $historyAgeDays = 0
): int {
    $database->prepare(
        'INSERT INTO orders
            (user_id, order_no, status, payment_status, recipient_name, recipient_phone,
             shipping_address, subtotal, total_amount)
         VALUES (:user_id, :order_no, :status, \'unpaid\', \'Order Shortcut Test\',
                 \'0900000000\', \'Test address\', 10000, 10000)'
    )->execute(['user_id' => $userId, 'order_no' => $orderNo, 'status' => $status]);
    $orderId = (int) $database->lastInsertId();
    $database->prepare(
        'INSERT INTO payments (order_id, method, amount, status)
         VALUES (:order_id, \'cod\', 10000, \'pending\')'
    )->execute(['order_id' => $orderId]);
    $ageDays = max(0, $historyAgeDays);
    $database->prepare(
        'INSERT INTO order_status_history (order_id, status, note, created_at)
         VALUES (:order_id, :status, \'Test setup\', DATE_SUB(NOW(), INTERVAL ' . $ageDays . ' DAY))'
    )->execute(['order_id' => $orderId, 'status' => $status]);
    return $orderId;
}

function orderShortcutRenderAdminShippingDetail(int $orderId, array $quickNextStep): string
{
    ob_start();
    View::render('admin/order-detail', [
        'title' => 'Đơn shipping test',
        'order' => [
            'id' => $orderId,
            'order_no' => 'SHIPPING-TEST',
            'status' => 'shipping',
            'payment_status' => 'unpaid',
            'customer_name' => 'Order Shortcut Test',
            'customer_email' => 'customer@example.test',
            'recipient_name' => 'Order Shortcut Test',
            'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address',
            'customer_note' => null,
            'subtotal' => 10000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 10000,
            'voucher_code' => null,
        ],
        'items' => [],
        'history' => [],
        'payments' => [],
        'canManage' => true,
        'canFulfill' => false,
        'deliveryFailureReasons' => OrderService::DELIVERY_FAILURE_REASONS,
        'quickNextStep' => $quickNextStep,
        'autoCompleteAt' => '19/11/2026 21:00',
        'autoCompletionDays' => OrderService::AUTO_COMPLETION_DAYS,
        'success' => null,
        'error' => null,
    ], 'error');
    return (string) ob_get_clean();
}

function orderShortcutRenderClientShippingDetail(int $orderId): string
{
    ob_start();
    View::render('client/order-detail', [
        'title' => 'Đơn shipping test',
        'order' => [
            'id' => $orderId,
            'order_no' => 'SHIPPING-TEST',
            'status' => 'shipping',
            'payment_status' => 'unpaid',
            'recipient_name' => 'Order Shortcut Test',
            'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 10000,
            'payment' => ['method' => 'cod', 'status' => 'pending'],
            'customer_note' => null,
        ],
        'items' => [],
        'history' => [],
        'success' => null,
        'error' => null,
    ], 'error');
    return (string) ob_get_clean();
}

$database = inventoryTestDatabase();
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
$suffix = strtoupper(bin2hex(random_bytes(6)));
$userIds = [];
$emails = [];
$autoSettingKey = 'orders.auto_completion_last_run_at';
$settingQuery = $database->prepare(
    'SELECT setting_value, description FROM settings WHERE setting_key = :setting_key'
);
$settingQuery->execute(['setting_key' => $autoSettingKey]);
$previousAutoSetting = $settingQuery->fetch();
$database->prepare(
    'INSERT INTO settings (setting_key, setting_value, description)
     VALUES (:setting_key, \'1970-01-01 00:00:00\', \'Order workflow test throttle\')
     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
)->execute(['setting_key' => $autoSettingKey]);

try {
    foreach (['customer', 'other', 'admin'] as $label) {
        $email = 'order-shortcut-' . $label . '-' . strtolower($suffix) . '@example.test';
        $role = $label === 'admin' ? 'admin' : 'customer';
        $database->prepare(
            'INSERT INTO users (name, email, phone, password, role, status)
             VALUES (:name, :email, \'0900000000\', :password, :role, \'active\')'
        )->execute([
            'name' => 'Order Shortcut ' . $label,
            'email' => $email,
            'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
            'role' => $role,
        ]);
        $userIds[$label] = (int) $database->lastInsertId();
        $emails[] = $email;
    }

    $service = new OrderService($database);
    $quickOrderId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'QUICK-' . $suffix,
        'confirmed'
    );
    $service->transitionToNext($quickOrderId, $userIds['admin'], true);
    $quickHistory = $database->prepare(
        'SELECT status, note FROM order_status_history WHERE order_id = :id ORDER BY id DESC LIMIT 1'
    );
    $quickHistory->execute(['id' => $quickOrderId]);
    $quickEvent = $quickHistory->fetch();
    orderShortcutAssert(
        $quickEvent['status'] === 'processing'
            && $quickEvent['note'] === 'Đơn hàng đang được đóng gói',
        'The quick next-step action must write a status history entry with the default note.'
    );
    $service->transitionToNext($quickOrderId, $userIds['admin'], true);
    $shippingStep = $service->nextMainlineStep($quickOrderId, true);
    orderShortcutAssert(
        $shippingStep['status'] === null && $shippingStep['reason'] === 'Chờ khách xác nhận',
        'An order already shipping must not have an admin quick-advance step.'
    );
    $shippingNotification = $database->prepare(
        'SELECT n.message, n.link_url
         FROM notifications n
         JOIN order_status_history h ON h.id = n.source_id
         WHERE n.user_id = :user_id AND h.order_id = :order_id AND h.status = \'shipping\'
         LIMIT 1'
    );
    $shippingNotification->execute([
        'user_id' => $userIds['customer'],
        'order_id' => $quickOrderId,
    ]);
    $shippingNotice = $shippingNotification->fetch();
    orderShortcutAssert(
        $shippingNotice['message'] === 'Đơn hàng đang trên đường giao. Khi nhận được hàng, vui lòng xác nhận đã nhận hàng.'
            && $shippingNotice['link_url'] === '/tai-khoan/don-hang/' . $quickOrderId,
        'Moving an order to shipping must create the requested customer notification and link.'
    );
    $adminShippingHtml = orderShortcutRenderAdminShippingDetail($quickOrderId, $shippingStep);
    orderShortcutAssert(
        !str_contains($adminShippingHtml, '/admin/orders/' . $quickOrderId . '/next')
            && str_contains($adminShippingHtml, 'Đang chờ khách xác nhận đã nhận hàng.')
            && str_contains($adminShippingHtml, '19/11/2026 21:00'),
        'The admin order detail must hide quick advance while shipping and show the expected completion time.'
    );

    $bulkValidId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'BULK-OK-' . $suffix,
        'confirmed'
    );
    $bulkSkippedId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'BULK-SKIP-' . $suffix,
        'shipping'
    );
    $bulkResult = $service->advanceMany(
        [$bulkValidId, $bulkSkippedId],
        $userIds['admin'],
        true
    );
    orderShortcutAssert(
        count($bulkResult['advanced']) === 1
            && $bulkResult['advanced'][0]['order_id'] === $bulkValidId
            && count($bulkResult['skipped']) === 1
            && $bulkResult['skipped'][0]['order_no'] === 'BULK-SKIP-' . $suffix
            && $bulkResult['skipped'][0]['reason'] === 'Chờ khách xác nhận',
        'Bulk advancement must advance eligible orders and report ineligible orders as skipped.'
    );

    $receivedOrderId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'RECEIVED-' . $suffix,
        'shipping'
    );
    $customerShippingHtml = orderShortcutRenderClientShippingDetail($receivedOrderId);
    orderShortcutAssert(
        str_contains($customerShippingHtml, '>Đã nhận hàng</button>')
            && str_contains($customerShippingHtml, 'href="/lien-he"')
            && str_contains($customerShippingHtml, 'Liên hệ về giao hàng')
            && !str_contains($customerShippingHtml, '/ho-tro/tao'),
        'The shipping customer detail must show receipt confirmation and link to contact without exposing ticket creation.'
    );
    try {
        $service->confirmReceived($receivedOrderId, $userIds['other']);
        throw new RuntimeException('A different customer must not confirm receipt of this order.');
    } catch (InventoryException) {
    }
    $statusQuery = $database->prepare('SELECT status FROM orders WHERE id = :id');
    $statusQuery->execute(['id' => $receivedOrderId]);
    orderShortcutAssert(
        $statusQuery->fetchColumn() === 'shipping',
        'A non-owner must not change an order status.'
    );
    $service->confirmReceived($receivedOrderId, $userIds['customer']);
    $receivedQuery = $database->prepare(
        'SELECT o.status, o.payment_status, p.status AS payment_row_status,
                h.changed_by, h.note
         FROM orders o
         JOIN payments p ON p.order_id = o.id
         JOIN order_status_history h ON h.order_id = o.id AND h.status = \'completed\'
         WHERE o.id = :id ORDER BY h.id DESC LIMIT 1'
    );
    $receivedQuery->execute(['id' => $receivedOrderId]);
    $received = $receivedQuery->fetch();
    orderShortcutAssert(
        $received['status'] === 'completed'
            && $received['payment_status'] === 'paid'
            && $received['payment_row_status'] === 'paid'
            && (int) $received['changed_by'] === $userIds['customer']
            && $received['note'] === 'Khách hàng xác nhận đã nhận hàng',
        'Customer receipt confirmation must use the existing completion flow and mark COD paid.'
    );

    $adminOverrideId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'ADMIN-OVERRIDE-' . $suffix,
        'shipping'
    );
    try {
        $service->adminConfirmDelivered($adminOverrideId, $userIds['admin'], '', true);
        throw new RuntimeException('An admin override must require a reason.');
    } catch (InvalidArgumentException) {
    }
    $statusQuery->execute(['id' => $adminOverrideId]);
    orderShortcutAssert(
        $statusQuery->fetchColumn() === 'shipping',
        'A missing override reason must leave the order in shipping.'
    );
    $overrideReason = 'Đơn vị vận chuyển xác nhận đã giao.';
    $service->adminConfirmDelivered($adminOverrideId, $userIds['admin'], $overrideReason, true);
    $overrideHistory = $database->prepare(
        'SELECT status, note, changed_by FROM order_status_history
         WHERE order_id = :id ORDER BY id DESC LIMIT 1'
    );
    $overrideHistory->execute(['id' => $adminOverrideId]);
    $overrideEvent = $overrideHistory->fetch();
    $overrideAudit = $database->prepare(
        "SELECT details FROM audit_logs
         WHERE user_id = :user_id AND action = 'order_status_changed'
           AND entity_type = 'order' AND entity_id = :order_id
         ORDER BY id DESC LIMIT 1"
    );
    $overrideAudit->execute(['user_id' => $userIds['admin'], 'order_id' => $adminOverrideId]);
    orderShortcutAssert(
        $overrideEvent['status'] === 'completed'
            && $overrideEvent['note'] === 'Quản trị viên xác nhận thay khách: ' . $overrideReason
            && (int) $overrideEvent['changed_by'] === $userIds['admin']
            && str_contains((string) $overrideAudit->fetchColumn(), 'source=admin_delivery_override'),
        'Admin delivery override must require a reason and record history and audit details.'
    );

    $wrongStateId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'WRONG-STATE-' . $suffix,
        'processing'
    );
    try {
        $service->confirmReceived($wrongStateId, $userIds['customer']);
        throw new RuntimeException('Receipt confirmation must reject orders not currently shipping.');
    } catch (InventoryException) {
    }

    $oldShippingIds = [];
    for ($index = 1; $index <= 51; $index++) {
        $oldShippingIds[] = orderShortcutCreateOrder(
            $database,
            $userIds['customer'],
            'AUTO-OLD-' . $suffix . '-' . $index,
            'shipping',
            4
        );
    }
    $thresholdOrderId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'AUTO-THRESHOLD-' . $suffix,
        'shipping',
        OrderService::AUTO_COMPLETION_DAYS
    );
    $recentOrderId = orderShortcutCreateOrder(
        $database,
        $userIds['customer'],
        'AUTO-RECENT-' . $suffix,
        'shipping',
        2
    );

    $firstRun = $service->autoCompleteShippingOrders();
    orderShortcutAssert(
        $firstRun['processed'] === OrderService::MAX_AUTO_COMPLETIONS_PER_RUN
            && $firstRun['failed'] === 0
            && !$firstRun['throttled'],
        'Lazy completion must process at most 50 eligible orders in one run.'
    );
    $remainingQuery = $database->prepare(
        'SELECT COUNT(*) FROM orders WHERE id IN (' . implode(',', array_fill(0, count($oldShippingIds), '?')) . ')
         AND status = \'shipping\''
    );
    $remainingQuery->execute($oldShippingIds);
    orderShortcutAssert(
        (int) $remainingQuery->fetchColumn() === 1,
        'The first lazy-completion run must leave eligible orders beyond the 50-order cap untouched.'
    );
    $throttledRun = $service->autoCompleteShippingOrders();
    orderShortcutAssert(
        $throttledRun['throttled'] && $throttledRun['processed'] === 0,
        'A repeated lazy-completion run within the throttle interval must do no work.'
    );

    $database->prepare(
        'UPDATE settings SET setting_value = \'1970-01-01 00:00:00\' WHERE setting_key = :setting_key'
    )->execute(['setting_key' => $autoSettingKey]);
    $secondRun = $service->autoCompleteShippingOrders();
    orderShortcutAssert(
        $secondRun['processed'] === 2,
        'A later run must complete the remaining old order and the order at the three-day threshold.'
    );
    $database->prepare(
        'UPDATE settings SET setting_value = \'1970-01-01 00:00:00\' WHERE setting_key = :setting_key'
    )->execute(['setting_key' => $autoSettingKey]);
    $idempotentRun = $service->autoCompleteShippingOrders();
    $statusQuery->execute(['id' => $recentOrderId]);
    orderShortcutAssert(
        $idempotentRun['processed'] === 0
            && $statusQuery->fetchColumn() === 'shipping',
        'Repeated completion must not duplicate changes, and orders younger than three days must remain shipping.'
    );
    $statusQuery->execute(['id' => $thresholdOrderId]);
    orderShortcutAssert(
        $statusQuery->fetchColumn() === 'completed',
        'An order at the three-day cutoff must be eligible for automatic completion.'
    );

    $automaticHistory = $database->prepare(
        'SELECT h.id AS history_id, h.status, h.note, h.changed_by,
                o.user_id, o.payment_status, p.status AS payment_row_status
         FROM order_status_history h
         JOIN orders o ON o.id = h.order_id
         JOIN payments p ON p.order_id = o.id
         WHERE h.order_id = :id ORDER BY h.id DESC LIMIT 1'
    );
    $automaticHistory->execute(['id' => $oldShippingIds[0]]);
    $automaticEvent = $automaticHistory->fetch();
    orderShortcutAssert(
        $automaticEvent['status'] === 'completed'
            && $automaticEvent['note'] === 'Hệ thống tự xác nhận sau 3 ngày'
            && $automaticEvent['changed_by'] === null
            && $automaticEvent['payment_status'] === 'paid'
            && $automaticEvent['payment_row_status'] === 'paid',
        'Automatic completion must record the system note, notify via the normal flow, and mark COD paid.'
    );
    $notificationQuery = $database->prepare(
        'SELECT title, link_url FROM notifications
         WHERE user_id = :user_id AND source_type = \'order_status\' AND source_id = :source_id'
    );
    $notificationQuery->execute([
        'user_id' => $automaticEvent['user_id'],
        'source_id' => $automaticEvent['history_id'],
    ]);
    $notification = $notificationQuery->fetch();
    orderShortcutAssert(
        $notification
            && $notification['title'] === 'Cập nhật đơn hàng'
            && $notification['link_url'] !== null,
        'Automatic completion must create a customer notification linked to the order.'
    );

    echo "PASS: quick-step defaults, bulk eligible/skipped handling, customer receipt ownership/state and COD payment, three-day lazy completion, idempotency, 50-order cap and throttle.\n";
} finally {
    if ($userIds) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $database->prepare(
            'DELETE FROM mail_outbox WHERE recipient IN (' . $placeholders . ')'
        )->execute($emails);
        $database->prepare(
            'DELETE FROM audit_logs
             WHERE entity_type = \'order\'
               AND entity_id IN (SELECT id FROM orders WHERE user_id IN (' . $placeholders . '))'
        )->execute(array_values($userIds));
        $database->prepare(
            'DELETE FROM audit_logs WHERE user_id IN (' . $placeholders . ')'
        )->execute(array_values($userIds));
        $database->prepare(
            'DELETE FROM orders WHERE user_id IN (' . $placeholders . ')'
        )->execute(array_values($userIds));
        $database->prepare(
            'DELETE FROM users WHERE id IN (' . $placeholders . ')'
        )->execute(array_values($userIds));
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
