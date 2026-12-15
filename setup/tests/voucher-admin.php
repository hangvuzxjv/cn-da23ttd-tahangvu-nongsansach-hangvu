<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function voucherAdminAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$database = inventoryTestDatabase();
$service = new VoucherAdminService($database);
$voucherIds = [];
$orderId = 0;
$userId = 0;
$passed = [];
$now = new DateTimeImmutable('2026-01-15 12:00:00', new DateTimeZone('UTC'));

try {
    $database->prepare(
        "INSERT INTO users (name, email, phone, password, role, status)
         VALUES ('Voucher Admin Test', :email, '0900000000', :password, 'customer', 'active')"
    )->execute([
        'email' => 'voucher-admin-' . bin2hex(random_bytes(8)) . '@example.test',
        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
    ]);
    $userId = (int) $database->lastInsertId();

    $states = [
        ['status' => 'inactive', 'starts_at' => '2026-01-15 13:00:00', 'ends_at' => '2026-01-15 14:00:00', 'usage_limit' => 1, 'used_count' => 1, 'expected' => 'inactive'],
        ['status' => 'active', 'starts_at' => '2026-01-15 13:00:00', 'ends_at' => '2026-01-15 14:00:00', 'usage_limit' => 5, 'used_count' => 0, 'expected' => 'upcoming'],
        ['status' => 'active', 'starts_at' => '2026-01-15 11:00:00', 'ends_at' => '2026-01-15 13:00:00', 'usage_limit' => 5, 'used_count' => 2, 'expected' => 'running'],
        ['status' => 'active', 'starts_at' => '2026-01-15 10:00:00', 'ends_at' => '2026-01-15 11:00:00', 'usage_limit' => null, 'used_count' => 0, 'expected' => 'expired'],
        ['status' => 'active', 'starts_at' => '2026-01-15 10:00:00', 'ends_at' => '2026-01-15 13:00:00', 'usage_limit' => 2, 'used_count' => 2, 'expected' => 'exhausted'],
    ];
    foreach ($states as $state) {
        $expected = $state['expected'];
        unset($state['expected']);
        voucherAdminAssert(
            VoucherAdminService::status($state, $now) === $expected,
            'Voucher status should be calculated as ' . $expected . '.'
        );
    }
    $passed[] = 'computed states: inactive, upcoming, running, expired and exhausted';

    $validInput = [
        'code' => 'ADMIN-' . strtoupper(bin2hex(random_bytes(4))),
        'description' => 'Voucher admin test',
        'discount_type' => 'percent',
        'discount_value' => '10',
        'minimum_order' => '0',
        'maximum_discount' => '0',
        'usage_limit' => '5',
        'per_user_limit' => '2',
        'starts_at' => '2027-01-15T11:00',
        'ends_at' => '2027-01-15T13:00',
        'status' => 'active',
        'audience' => 'code',
        'auto_rule' => 'none',
        'valid_days_after_grant' => '',
    ];
    $invalidCases = [
        ['code' => 'bad code!', 'field' => 'code'],
        ['discount_type' => 'percent', 'discount_value' => '0', 'field' => 'discount_value'],
        ['discount_type' => 'percent', 'discount_value' => '101', 'field' => 'discount_value'],
        ['discount_type' => 'fixed', 'discount_value' => '0', 'field' => 'discount_value'],
        ['maximum_discount' => '-1', 'field' => 'maximum_discount'],
        ['minimum_order' => '-1', 'field' => 'minimum_order'],
        ['usage_limit' => '0', 'field' => 'usage_limit'],
        ['per_user_limit' => '0', 'field' => 'per_user_limit'],
        ['per_user_limit' => '6', 'field' => 'per_user_limit'],
        ['ends_at' => '2027-01-15T10:00', 'field' => 'ends_at'],
        ['category_ids' => ['not-an-id'], 'field' => 'category_ids'],
        ['product_ids' => ['not-an-id'], 'field' => 'product_ids'],
    ];
    foreach ($invalidCases as $invalidCase) {
        $input = array_merge($validInput, $invalidCase);
        $field = $input['field'];
        unset($input['field']);
        $errors = $service->validateInput($input)['errors'];
        voucherAdminAssert(isset($errors[$field]), 'Voucher validation should reject invalid ' . $field . '.');
    }
    voucherAdminAssert(
        $service->validateInput($validInput)['errors'] === [],
        'A valid voucher with a zero maximum discount and per-user limit below the total should pass.'
    );
    $passed[] = 'server validation rules and accepted boundary values';
    $shippingInput = array_merge($validInput, [
        'code' => 'SHIP-' . strtoupper(bin2hex(random_bytes(4))),
        'discount_type' => 'shipping',
        'discount_value' => '',
        'minimum_order' => '300000',
        'maximum_discount' => '',
    ]);
    $shippingVoucher = $service->validateInput($shippingInput);
    voucherAdminAssert(
        $shippingVoucher['errors'] === [] && $shippingVoucher['values']['discount_value'] === 1,
        'A shipping voucher should not require a monetary discount value.'
    );
    $passed[] = 'shipping voucher validation';

    $validated = $service->validateInput($validInput);
    $categoryId = (int) $database->query('SELECT id FROM categories ORDER BY id LIMIT 1')->fetchColumn();
    $productId = (int) $database->query("SELECT id FROM products WHERE status = 'active' AND deleted_at IS NULL ORDER BY id LIMIT 1")->fetchColumn();
    $categoryIds = $categoryId > 0 ? [$categoryId] : [];
    $productIds = $productId > 0 ? [$productId] : [];
    $voucherId = $service->save($validated['values'], $categoryIds, $productIds, null, $userId);
    $voucherIds[] = $voucherId;
    voucherAdminAssert(
        isset($service->validateInput($validInput)['errors']['code']),
        'Duplicate voucher codes should be rejected.'
    );
    $passed[] = 'voucher code uniqueness';

    $copyId = $service->duplicate($voucherId, $userId);
    $voucherIds[] = $copyId;
    $copyQuery = $database->prepare('SELECT code, status, used_count, discount_type, discount_value FROM vouchers WHERE id = :id');
    $copyQuery->execute(['id' => $copyId]);
    $copy = $copyQuery->fetch();
    $copyCategories = $database->prepare('SELECT COUNT(*) FROM voucher_categories WHERE voucher_id = :id');
    $copyCategories->execute(['id' => $copyId]);
    $copyProducts = $database->prepare('SELECT COUNT(*) FROM voucher_products WHERE voucher_id = :id');
    $copyProducts->execute(['id' => $copyId]);
    voucherAdminAssert(
        $copy !== false && $copy['status'] === 'inactive' && (int) $copy['used_count'] === 0
            && str_starts_with($copy['code'], 'ADMIN-') && str_ends_with($copy['code'], '-COPY')
            && $copy['discount_type'] === 'percent' && (float) $copy['discount_value'] === 10.0
            && (int) $copyCategories->fetchColumn() === count($categoryIds)
            && (int) $copyProducts->fetchColumn() === count($productIds),
        'A voucher duplicate should copy its settings with a suggested suffix, disabled status and zero uses.'
    );
    voucherAdminAssert($service->delete($copyId, $userId), 'An unused duplicate should be deletable.');
    $passed[] = 'duplicate is disabled and only unused voucher can be deleted';

    $database->prepare(
        "INSERT INTO orders (user_id, order_no, recipient_name, recipient_phone, shipping_address, subtotal, total_amount)
         VALUES (:user_id, :order_no, 'Voucher Admin Test', '0900000000', 'Test address', 10000, 10000)"
    )->execute([
        'user_id' => $userId,
        'order_no' => 'VOUCHER-ADMIN-' . strtoupper(bin2hex(random_bytes(6))),
    ]);
    $orderId = (int) $database->lastInsertId();
    $database->prepare(
        "INSERT INTO voucher_usages (voucher_id, user_id, order_id, discount_amount, status)
         VALUES (:voucher_id, :user_id, :order_id, 1000, 'used')"
    )->execute(['voucher_id' => $voucherId, 'user_id' => $userId, 'order_id' => $orderId]);
    $database->prepare('UPDATE vouchers SET used_count = 1 WHERE id = :id')->execute(['id' => $voucherId]);
    voucherAdminAssert(!$service->delete($voucherId, $userId), 'A voucher with a usage record must not be deleted.');
    $blockedDeleteLog = $database->prepare(
        "SELECT action FROM audit_logs WHERE entity_type = 'voucher' AND entity_id = :id
         AND action = 'voucher_delete_blocked' ORDER BY id DESC LIMIT 1"
    );
    $blockedDeleteLog->execute(['id' => $voucherId]);
    voucherAdminAssert($blockedDeleteLog->fetchColumn() === 'voucher_delete_blocked', 'A blocked delete attempt should be audited.');
    voucherAdminAssert($service->toggle($voucherId, $userId) === 'inactive', 'A used voucher should still be turn-off-able.');
    $passed[] = 'used voucher cannot be deleted and can be turned off';

    $permissions = require BACKEND_PATH . '/config/permissions.php';
    voucherAdminAssert(
        in_array('vouchers.view', $permissions['staff_sales'], true)
            && in_array('vouchers.manage', $permissions['staff_sales'], true)
            && in_array('*', $permissions['admin'], true)
            && !in_array('vouchers.view', $permissions['staff_warehouse'], true)
            && !in_array('vouchers.manage', $permissions['customer'], true),
        'Voucher access should remain limited to the configured admin and sales roles.'
    );
    $routes = file_get_contents(BACKEND_PATH . '/routes.php');
    voucherAdminAssert(
        is_string($routes)
            && str_contains($routes, "get('/admin/vouchers', [CommerceAdminController::class, 'vouchers'], ['permission:vouchers.view'])")
            && str_contains($routes, "get('/admin/vouchers/create', [CommerceAdminController::class, 'createVoucher'], ['permission:vouchers.view'])")
            && str_contains($routes, "get('/admin/vouchers/{id}/edit', [CommerceAdminController::class, 'editVoucher'], ['permission:vouchers.view'])")
            && substr_count($routes, "'permission:vouchers.manage', 'csrf'") >= 5,
        'Voucher edit and mutation routes should require the same permissions and CSRF middleware.'
    );
    $passed[] = 'view/manage permissions and CSRF-protected mutation routes';

    echo 'Passed Voucher admin tests:' . PHP_EOL;
    foreach ($passed as $test) {
        echo '- ' . $test . PHP_EOL;
    }
} finally {
    if ($voucherIds) {
        $placeholders = implode(',', array_fill(0, count($voucherIds), '?'));
        $database->prepare("DELETE FROM audit_logs WHERE entity_type = 'voucher' AND entity_id IN ($placeholders)")
            ->execute($voucherIds);
        $database->prepare("DELETE FROM voucher_usages WHERE voucher_id IN ($placeholders)")
            ->execute($voucherIds);
        $database->prepare("DELETE FROM vouchers WHERE id IN ($placeholders)")
            ->execute($voucherIds);
    }
    if ($orderId > 0) {
        $database->prepare('DELETE FROM orders WHERE id = :id')->execute(['id' => $orderId]);
    }
    if ($userId > 0) {
        $database->prepare('DELETE FROM audit_logs WHERE user_id = :id')->execute(['id' => $userId]);
        $database->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
    }
}
