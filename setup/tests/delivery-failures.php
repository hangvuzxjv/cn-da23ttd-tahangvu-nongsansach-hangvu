<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function deliveryFailureAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function deliveryFailureApplyMigrationTwice(): void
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
    $migration = file_get_contents(
        dirname(__DIR__) . '/database/migrations/20261117_delivery_failures.sql'
    );
    if (!is_string($migration)) {
        throw new RuntimeException('Could not read the delivery-failures migration.');
    }
    for ($run = 0; $run < 2; $run++) {
        if (!$connection->multi_query($migration)) {
            throw new RuntimeException('Delivery-failures migration failed: ' . $connection->error);
        }
        do {
            if ($result = $connection->store_result()) {
                $result->free();
            }
        } while ($connection->more_results() && $connection->next_result());
        if ($connection->errno !== 0) {
            throw new RuntimeException('Delivery-failures migration failed: ' . $connection->error);
        }
    }
    $connection->close();
}

function deliveryFailureCreateOrder(
    PDO $database,
    int $customerId,
    int $addressId,
    int $productId,
    string $orderNo,
    bool $ship = true
): int {
    $productQuery = $database->prepare(
        'SELECT COALESCE(NULLIF(sale_price, 0), price) FROM products WHERE id = :id'
    );
    $productQuery->execute(['id' => $productId]);
    $price = $productQuery->fetchColumn();
    $cartQuery = $database->prepare(
        "SELECT id FROM carts WHERE user_id = :user_id AND status = 'active' ORDER BY id LIMIT 1"
    );
    $cartQuery->execute(['user_id' => $customerId]);
    $cartId = (int) $cartQuery->fetchColumn();
    if ($cartId < 1) {
        $database->prepare("INSERT INTO carts (user_id, status) VALUES (:user_id, 'active')")
            ->execute(['user_id' => $customerId]);
        $cartId = (int) $database->lastInsertId();
    }
    $database->prepare(
        'INSERT INTO cart_items (cart_id, product_id, quantity, price_snapshot)
         VALUES (:cart_id, :product_id, 1, :price)'
    )->execute(['cart_id' => $cartId, 'product_id' => $productId, 'price' => $price]);
    $placed = (new OrderService($database))->place($customerId, [
        'idempotency_token' => bin2hex(random_bytes(32)),
        'address_id' => $addressId,
        'payment_method' => 'cod',
    ]);
    $orderId = (int) $placed['id'];
    $database->prepare('UPDATE orders SET order_no = :order_no WHERE id = :id')
        ->execute(['order_no' => $orderNo, 'id' => $orderId]);

    if ($ship) {
        $service = new OrderService($database);
        foreach (['confirmed', 'processing', 'shipping'] as $status) {
            $service->transition($orderId, $customerId, $status, 'Test delivery workflow', true);
        }
    }

    return $orderId;
}

function deliveryFailureRenderClientDetail(array $order, ?array $failure): string
{
    ob_start();
    View::render('client/order-detail', [
        'title' => 'Delivery failure test',
        'deliveryFailure' => $failure,
        'order' => $order + ['customer_note' => null],
        'items' => [],
        'history' => [],
        'success' => null,
        'error' => null,
    ], 'error');
    return (string) ob_get_clean();
}

$database = inventoryTestDatabase();
$connectionProperty = new ReflectionProperty(Database::class, 'connection');
$connectionProperty->setValue(null, $database);
$suffix = strtoupper(bin2hex(random_bytes(6)));
$customerEmail = 'delivery-failure-customer-' . strtolower($suffix) . '@example.test';
$adminEmail = 'delivery-failure-admin-' . strtolower($suffix) . '@example.test';

deliveryFailureApplyMigrationTwice();
$database->prepare(
    "UPDATE settings SET setting_value = '100'
     WHERE setting_key IN ('cod_risk_failure_threshold', 'cod_risk_open_orders_limit')"
)->execute();
deliveryFailureAssert(
    DeliveryFailureNormalizer::normalizePhone('+84 912.345.678') === '0912345678'
        && DeliveryFailureNormalizer::normalizePhone('0912 345 678') === '0912345678'
        && DeliveryFailureNormalizer::normalizePhone('0084 (912) 345-678') === '0912345678',
    'Vietnamese phone formats must normalize to the same digit-only local number.'
);
deliveryFailureAssert(
    DeliveryFailureNormalizer::addressKey(
        '12 Đường X, Phường 5',
        '',
        'Thành phố Hồ Chí Minh'
    ) === DeliveryFailureNormalizer::addressKey('12 duong x phuong 5 thanh pho ho chi minh'),
    'Address keys must ignore Vietnamese accents, case, punctuation, and extra whitespace.'
);

$deliveryPhone = '09' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
$deliveryAddress = '12 Đường X ' . $suffix;
$deliveryWard = 'Phường 5 ' . $suffix;
$database->prepare(
    "INSERT INTO users (name, email, phone, password, role, status)
     VALUES ('Delivery Failure Customer', :email, :phone, :password, 'customer', 'active')"
)->execute([
    'email' => $customerEmail,
    'phone' => $deliveryPhone,
    'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
]);
$customerId = (int) $database->lastInsertId();
$database->prepare(
    "INSERT INTO users (name, email, phone, password, role, status)
     VALUES ('Delivery Failure Admin', :email, '0900000001', :password, 'admin', 'active')"
)->execute([
    'email' => $adminEmail,
    'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
]);
$adminId = (int) $database->lastInsertId();

$regionId = (int) $database->query(
    'SELECT sf.region_id FROM shipping_fees sf JOIN regions r ON r.id = sf.region_id
     WHERE sf.is_active = 1 AND r.level = 2 ORDER BY sf.region_id LIMIT 1'
)->fetchColumn();
$product = $database->query(
    "SELECT id FROM products WHERE status = 'active' AND deleted_at IS NULL
     ORDER BY total_stock DESC, id LIMIT 1"
)->fetch();
if ($regionId < 1 || !$product) {
    throw new RuntimeException('Delivery-failure tests require a product and shipping region from seed data.');
}
$regionNameQuery = $database->prepare('SELECT name FROM regions WHERE id = :id');
$regionNameQuery->execute(['id' => $regionId]);
$regionName = (string) $regionNameQuery->fetchColumn();
$database->prepare(
    "INSERT INTO addresses (user_id, recipient_name, phone, region_id, address_line, ward, is_default)
     VALUES (:user_id, 'Delivery Failure Customer', :phone, :region_id, :address, :ward, 1)"
)->execute([
    'user_id' => $customerId,
    'phone' => $deliveryPhone,
    'region_id' => $regionId,
    'address' => $deliveryAddress,
    'ward' => $deliveryWard,
]);
$addressId = (int) $database->lastInsertId();
$productId = (int) $product['id'];
$service = new OrderService($database);
$failedOrderIds = [];
$ordersByReason = [];
$checkedManagerPermission = false;

$invalidOrderId = deliveryFailureCreateOrder(
    $database,
    $customerId,
    $addressId,
    $productId,
    'DF-NOT-SHIPPING-' . $suffix,
    false
);
try {
    $service->recordDeliveryFailure($invalidOrderId, $adminId, 'wrong_address', '', true);
    throw new RuntimeException('A non-shipping order must not be marked delivery_failed.');
} catch (InventoryException) {
    $statusQuery = $database->prepare('SELECT status FROM orders WHERE id = :id');
    $statusQuery->execute(['id' => $invalidOrderId]);
    deliveryFailureAssert($statusQuery->fetchColumn() === 'pending', 'Rejected delivery failure must not change the order.');
}

foreach (OrderService::DELIVERY_FAILURE_REASONS as $reason => $label) {
    $orderId = deliveryFailureCreateOrder(
        $database,
        $customerId,
        $addressId,
        $productId,
        'DF-' . strtoupper($reason) . '-' . $suffix
    );
    $ordersByReason[$reason] = $orderId;
    $failedOrderIds[] = $orderId;

    if (!$checkedManagerPermission) {
        try {
            $service->recordDeliveryFailure($orderId, $customerId, $reason, '', false);
            throw new RuntimeException('An actor without order-management permission must be rejected.');
        } catch (InventoryException) {
            $statusQuery = $database->prepare('SELECT status FROM orders WHERE id = :id');
            $statusQuery->execute(['id' => $orderId]);
            deliveryFailureAssert(
                $statusQuery->fetchColumn() === 'shipping',
                'A rejected actor must not change the shipping order.'
            );
            $checkedManagerPermission = true;
        }
        try {
            $service->transition($orderId, $adminId, 'delivery_failed', 'direct transition', true);
            throw new RuntimeException('The generic transition endpoint must not set delivery_failed.');
        } catch (InventoryException) {
        }
    }

    if ($reason === 'other') {
        try {
            $service->recordDeliveryFailure($orderId, $adminId, $reason, '', true);
            throw new RuntimeException('The other reason requires a note.');
        } catch (InvalidArgumentException) {
        }
    }

    $stockBeforeRestore = $database->prepare(
        "SELECT batch_id, -SUM(quantity) AS quantity
         FROM inventory_movements
         WHERE reference_type = 'order' AND reference_id = :order_id AND movement_type = 'out'
         GROUP BY batch_id ORDER BY batch_id"
    );
    $stockBeforeRestore->execute(['order_id' => $orderId]);
    $expectedByBatch = [];
    foreach ($stockBeforeRestore->fetchAll() as $row) {
        $expectedByBatch[(int) $row['batch_id']] = (int) $row['quantity'];
    }
    deliveryFailureAssert($expectedByBatch !== [], 'The shipped COD test order must have stock deducted from a batch.');

    $note = $reason === 'other' ? 'Địa chỉ chưa xác minh được' : '';
    $service->recordDeliveryFailure($orderId, $adminId, $reason, $note, true);

    $failureQuery = $database->prepare('SELECT * FROM delivery_failures WHERE order_id = :id');
    $failureQuery->execute(['id' => $orderId]);
    $failure = $failureQuery->fetch();
    $expectedCounts = in_array($reason, ['customer_refused', 'unreachable'], true) ? 1 : 0;
    deliveryFailureAssert(
        $failure
            && (int) $failure['counts_against_customer'] === $expectedCounts
            && $failure['reason'] === $reason
            && $failure['phone_norm'] === DeliveryFailureNormalizer::normalizePhone($deliveryPhone)
            && $failure['address_key'] === DeliveryFailureNormalizer::addressKey(
                $deliveryAddress . ', ' . $deliveryWard . ', ' . $regionName
            )
            && ($reason !== 'other' || $failure['note'] === $note),
        'Delivery-failure records must store the reason, customer-count flag, normalized phone and address.'
    );
    $restoredQuery = $database->prepare(
        "SELECT batch_id, SUM(quantity) AS quantity
         FROM inventory_movements
         WHERE reference_type = 'order_restore' AND reference_id = :order_id
         GROUP BY batch_id ORDER BY batch_id"
    );
    $restoredQuery->execute(['order_id' => $orderId]);
    $restoredByBatch = [];
    foreach ($restoredQuery->fetchAll() as $row) {
        $restoredByBatch[(int) $row['batch_id']] = (int) $row['quantity'];
    }
    ksort($expectedByBatch);
    ksort($restoredByBatch);
    deliveryFailureAssert(
        $expectedByBatch === $restoredByBatch,
        'Failure handling must restore the exact quantities to the original allocated batches.'
    );
}

$codOrderId = $ordersByReason['customer_refused'];
$codPaymentQuery = $database->prepare(
    'SELECT o.status, o.payment_status, p.status AS payment_state
     FROM orders o JOIN payments p ON p.order_id = o.id WHERE o.id = :id'
);
$codPaymentQuery->execute(['id' => $codOrderId]);
$codPayment = $codPaymentQuery->fetch();
deliveryFailureAssert(
    $codPayment['status'] === 'delivery_failed'
        && $codPayment['payment_status'] === 'failed'
        && $codPayment['payment_state'] === 'failed',
    'An undelivered COD order must no longer appear as awaiting payment.'
);
$notificationQuery = $database->prepare(
    "SELECT n.message FROM notifications n
     JOIN order_status_history h ON h.id = n.source_id
     WHERE h.order_id = :order_id AND h.status = 'delivery_failed' AND n.user_id = :user_id"
);
$notificationQuery->execute(['order_id' => $codOrderId, 'user_id' => $customerId]);
$notificationMessage = (string) $notificationQuery->fetchColumn();
deliveryFailureAssert(
    str_contains($notificationMessage, 'giao không thành công'),
    'The customer must receive an in-system delivery-failure notification.'
);

try {
    $service->confirmReceived($codOrderId, $customerId);
    throw new RuntimeException('The customer must not confirm receipt after delivery failure.');
} catch (InventoryException) {
    $statusQuery = $database->prepare('SELECT status FROM orders WHERE id = :id');
    $statusQuery->execute(['id' => $codOrderId]);
    deliveryFailureAssert(
        $statusQuery->fetchColumn() === 'delivery_failed',
        'A rejected receipt confirmation must leave the order delivery_failed.'
    );
}

$onlineOrderId = deliveryFailureCreateOrder(
    $database,
    $customerId,
    $addressId,
    $productId,
    'DF-ONLINE-' . $suffix
);
$database->prepare(
    "UPDATE orders SET payment_status = 'paid' WHERE id = :id"
)->execute(['id' => $onlineOrderId]);
$database->prepare(
    "UPDATE payments SET method = 'vnpay', status = 'paid', paid_at = NOW(), transaction_ref = 'VNPAY-TEST'
     WHERE order_id = :id"
)->execute(['id' => $onlineOrderId]);
$service->recordDeliveryFailure($onlineOrderId, $adminId, 'unreachable', '', true);
$onlinePaymentQuery = $database->prepare(
    'SELECT o.status, o.payment_status, p.status AS payment_state, p.refund_required
     FROM orders o JOIN payments p ON p.order_id = o.id WHERE o.id = :id'
);
$onlinePaymentQuery->execute(['id' => $onlineOrderId]);
$onlinePayment = $onlinePaymentQuery->fetch();
deliveryFailureAssert(
    $onlinePayment['status'] === 'delivery_failed'
        && $onlinePayment['payment_status'] === 'paid'
        && $onlinePayment['payment_state'] === 'paid'
        && (int) $onlinePayment['refund_required'] === 1,
    'A prepaid online payment must remain paid and be flagged as requiring a refund.'
);

$onlinePaymentIdQuery = $database->prepare('SELECT id FROM payments WHERE order_id = :id');
$onlinePaymentIdQuery->execute(['id' => $onlineOrderId]);
$onlinePaymentId = (int) $onlinePaymentIdQuery->fetchColumn();
try {
    (new PaymentService($database))->markDeliveryFailureRefunded($onlinePaymentId, $adminId, '');
    throw new RuntimeException('Marking the refund must require a reference.');
} catch (InvalidArgumentException) {
}
(new PaymentService($database))->markDeliveryFailureRefunded(
    $onlinePaymentId,
    $adminId,
    'REF-2026-' . $suffix
);
$refundedQuery = $database->prepare(
    'SELECT o.status, o.payment_status, p.status AS payment_state,
            p.refund_required, p.refund_reference, p.refunded_at
     FROM orders o JOIN payments p ON p.order_id = o.id WHERE o.id = :id'
);
$refundedQuery->execute(['id' => $onlineOrderId]);
$refunded = $refundedQuery->fetch();
deliveryFailureAssert(
    $refunded['status'] === 'delivery_failed'
        && $refunded['payment_status'] === 'refunded'
        && $refunded['payment_state'] === 'refunded'
        && (int) $refunded['refund_required'] === 0
        && $refunded['refund_reference'] === 'REF-2026-' . $suffix
        && $refunded['refunded_at'] !== null,
    'Marking a failure refund must record the reference without changing the order failure status.'
);
$refundAudit = $database->prepare(
    "SELECT COUNT(*) FROM audit_logs
     WHERE action = 'delivery_failure_refund_marked' AND entity_type = 'payment' AND entity_id = :id"
);
$refundAudit->execute(['id' => $onlinePaymentId]);
deliveryFailureAssert((int) $refundAudit->fetchColumn() === 1, 'The refund mark must create an audit-log entry.');

$clientOrderQuery = $database->prepare('SELECT * FROM orders WHERE id = :id');
$clientOrderQuery->execute(['id' => $codOrderId]);
$clientOrder = $clientOrderQuery->fetch();
$clientPaymentQuery = $database->prepare('SELECT * FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1');
$clientPaymentQuery->execute(['id' => $codOrderId]);
$clientOrder['payment'] = $clientPaymentQuery->fetch();
$failureQuery = $database->prepare('SELECT * FROM delivery_failures WHERE order_id = :id');
$failureQuery->execute(['id' => $codOrderId]);
$clientHtml = deliveryFailureRenderClientDetail($clientOrder, $failureQuery->fetch() ?: null);
deliveryFailureAssert(
    str_contains($clientHtml, 'Giao hàng không thành công')
        && str_contains($clientHtml, 'Khách từ chối nhận')
        && str_contains($clientHtml, 'href="/lien-he"')
        && str_contains($clientHtml, 'Liên hệ về giao thất bại')
        && !str_contains($clientHtml, '/ho-tro/tao')
        && !str_contains($clientHtml, '>Đã nhận hàng</button>')
        && str_contains($clientHtml, 'không thu được tiền'),
    'The customer order page must show the failure reason/contact link and hide receipt confirmation.'
);

$auditQuery = $database->prepare(
    "SELECT COUNT(*) FROM audit_logs
     WHERE action = 'order_delivery_failed' AND entity_type = 'order' AND entity_id = :id"
);
$auditQuery->execute(['id' => $codOrderId]);
deliveryFailureAssert((int) $auditQuery->fetchColumn() === 1, 'Recording delivery failure must create an audit-log entry.');

$database->prepare(
    "UPDATE settings SET setting_value = '2'
     WHERE setting_key IN ('cod_risk_failure_threshold', 'cod_risk_open_orders_limit')"
)->execute();
echo "PASS: migration idempotency, status transition guard, exact-batch stock restoration, COD and online refund handling, per-reason customer counts, normalization, notifications, audit and customer actions.\n";
