<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function supportTicketAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function supportTicketCreateInput(int $number, int|string $orderId = ''): array
{
    return [
        'subject' => 'Yêu cầu hỗ trợ ' . $number,
        'category' => 'don_hang',
        'order_id' => (string) $orderId,
        'body' => 'Xin vui lòng kiểm tra giúp tôi yêu cầu này.',
    ];
}

function supportTicketExpectInvalid(callable $operation, string $messagePart, string $failureMessage): void
{
    try {
        $operation();
    } catch (InvalidArgumentException $exception) {
        supportTicketAssert(str_contains($exception->getMessage(), $messagePart), $failureMessage);
        return;
    }
    throw new RuntimeException($failureMessage);
}

function supportTicketExpectNotFound(callable $operation, string $failureMessage): void
{
    try {
        $operation();
    } catch (HttpException $exception) {
        supportTicketAssert($exception->status() === 404, $failureMessage);
        return;
    }
    throw new RuntimeException($failureMessage);
}

$database = inventoryTestDatabase();
$suffix = strtoupper(bin2hex(random_bytes(6)));
$userIds = [];
$orderIds = [];
$ticketIds = [];
$service = new SupportTicketService($database);

try {
    foreach (['customer', 'other'] as $label) {
        $database->prepare(
            "INSERT INTO users (name, email, phone, password, role, status)
             VALUES (:name, :email, '0900000000', :password, 'customer', 'active')"
        )->execute([
            'name' => 'Support Ticket ' . $label,
            'email' => 'support-' . $label . '-' . strtolower($suffix) . '@example.test',
            'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
        ]);
        $userIds[$label] = (int) $database->lastInsertId();

        $database->prepare(
            "INSERT INTO orders
                (user_id, order_no, status, payment_status, recipient_name, recipient_phone,
                 shipping_address, subtotal, total_amount)
             VALUES (:user_id, :order_no, 'pending', 'unpaid', 'Support Test', '0900000000',
                     'Test address', 10000, 10000)"
        )->execute([
            'user_id' => $userIds[$label],
            'order_no' => 'SUP-' . $suffix . '-' . strtoupper($label),
        ]);
        $orderIds[$label] = (int) $database->lastInsertId();
    }

    $customerId = $userIds['customer'];
    $otherId = $userIds['other'];
    $ticketId = $service->create($customerId, supportTicketCreateInput(1, $orderIds['customer']));
    $ticketIds[] = $ticketId;
    $conversation = $service->conversationForUser($ticketId, $customerId);
    supportTicketAssert(
        $conversation['ticket']['subject'] === 'Yêu cầu hỗ trợ 1'
            && (int) $conversation['ticket']['order_id'] === $orderIds['customer']
            && count($conversation['messages']) === 1,
        'A valid ticket should be created with its first customer message and owned order.'
    );
    supportTicketExpectNotFound(
        static fn () => $service->conversationForUser($ticketId, $otherId),
        'A customer must receive 404 when opening another customer ticket.'
    );
    supportTicketExpectNotFound(
        static fn () => $service->reply($ticketId, $otherId, 'Nội dung phản hồi hợp lệ.'),
        'A customer must receive 404 when replying to another customer ticket.'
    );
    supportTicketExpectNotFound(
        static fn () => $service->close($ticketId, $otherId),
        'A customer must receive 404 when closing another customer ticket.'
    );
    supportTicketExpectInvalid(
        static fn () => $service->create($customerId, supportTicketCreateInput(2, $orderIds['other'])),
        'không thuộc tài khoản',
        'A ticket must reject an order owned by another user.'
    );

    $database->prepare("UPDATE support_tickets SET status = 'answered' WHERE id = :id")->execute(['id' => $ticketId]);
    $service->reply($ticketId, $customerId, 'Tôi bổ sung thêm thông tin cho yêu cầu.');
    $reopened = $database->prepare('SELECT status FROM support_tickets WHERE id = :id');
    $reopened->execute(['id' => $ticketId]);
    supportTicketAssert($reopened->fetchColumn() === 'open', 'A customer reply must reopen an answered ticket.');

    $service->close($ticketId, $customerId);
    supportTicketExpectInvalid(
        static fn () => $service->reply($ticketId, $customerId, 'Tôi muốn trả lời phiếu đã đóng.'),
        'đã đóng',
        'A closed ticket must reject customer replies.'
    );

    foreach ([2, 3, 4] as $number) {
        $createdId = $service->create($customerId, supportTicketCreateInput($number));
        $ticketIds[] = $createdId;
    }
    supportTicketExpectInvalid(
        static fn () => $service->create($customerId, supportTicketCreateInput(5)),
        '3 phiếu mở',
        'A customer must not have more than three open tickets.'
    );
    foreach (array_slice($ticketIds, 1) as $createdId) {
        $service->close($createdId, $customerId);
    }

    $createdId = $service->create($customerId, supportTicketCreateInput(5));
    $ticketIds[] = $createdId;
    supportTicketExpectInvalid(
        static fn () => $service->create($customerId, supportTicketCreateInput(6)),
        '5 phiếu trong 1 giờ',
        'A customer must not create more than five tickets per hour.'
    );

    $permissions = require BACKEND_PATH . '/config/permissions.php';
    supportTicketAssert(
        in_array('support.access', $permissions['customer'] ?? [], true)
            && !in_array('support.access', $permissions['staff_sales'] ?? [], true)
            && !in_array('support.access', $permissions['staff_warehouse'] ?? [], true),
        'Support access must be registered for customers without granting it to staff.'
    );
} finally {
    if ($orderIds) {
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $database->prepare('DELETE FROM orders WHERE id IN (' . $placeholders . ')')->execute(array_values($orderIds));
    }
    if ($userIds) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $database->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')')->execute(array_values($userIds));
    }
}

echo "PASS support ticket creation, ownership, order validation, limits, replies and closing\n";
