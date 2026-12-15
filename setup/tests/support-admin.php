<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function supportAdminAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function supportAdminExpectInvalid(callable $operation, string $messagePart, string $failureMessage): void
{
    try {
        $operation();
    } catch (InvalidArgumentException $exception) {
        supportAdminAssert(str_contains($exception->getMessage(), $messagePart), $failureMessage);
        return;
    }
    throw new RuntimeException($failureMessage);
}

$database = inventoryTestDatabase();
$suffix = strtolower(bin2hex(random_bytes(6)));
$customerEmail = 'support-admin-' . $suffix . '@example.test';
$adminEmail = 'support-staff-' . $suffix . '@example.test';
$ipAddress = '192.0.2.77';
$userIds = [];
$ticketIds = [];
$service = new SupportTicketService($database);
$_SERVER['REMOTE_ADDR'] = $ipAddress;

try {
    foreach ([
        ['name' => 'Support Ticket Customer ' . $suffix, 'email' => $customerEmail, 'role' => 'customer'],
        ['name' => 'Support Ticket Admin ' . $suffix, 'email' => $adminEmail, 'role' => 'admin'],
        ['name' => 'Support Ticket Staff ' . $suffix, 'email' => 'support-staff-role-' . $suffix . '@example.test', 'role' => 'staff_sales'],
    ] as $user) {
        $database->prepare(
            'INSERT INTO users (name, email, phone, password, role, status)
             VALUES (:name, :email, \'0900000000\', :password, :role, \'active\')'
        )->execute([
            'name' => $user['name'],
            'email' => $user['email'],
            'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
            'role' => $user['role'],
        ]);
        $userIds[$user['role']] = (int) $database->lastInsertId();
    }

    $customerId = $userIds['customer'];
    $adminId = $userIds['admin'];
    $input = [
        'subject' => 'Khách cần được hỗ trợ',
        'category' => 'khac',
        'order_id' => '',
        'body' => 'Khách hàng gửi nội dung yêu cầu hỗ trợ.',
    ];
    $ticketId = $service->create($customerId, $input);
    $ticketIds[] = $ticketId;

    $messageId = $service->adminReply($ticketId, $adminId, 'Chúng tôi đã tiếp nhận yêu cầu của bạn.');
    $ticket = $database->prepare('SELECT status, closed_at FROM support_tickets WHERE id = :id');
    $ticket->execute(['id' => $ticketId]);
    $ticketRow = $ticket->fetch();
    $lastMessage = $database->prepare(
        'SELECT sender_type, sender_id FROM support_messages WHERE ticket_id = :ticket_id ORDER BY id DESC LIMIT 1'
    );
    $lastMessage->execute(['ticket_id' => $ticketId]);
    $messageRow = $lastMessage->fetch();
    supportAdminAssert(
        $ticketRow['status'] === 'answered'
            && $ticketRow['closed_at'] === null
            && $messageId > 0
            && $messageRow['sender_type'] === 'admin'
            && (int) $messageRow['sender_id'] === $adminId,
        'An admin reply must be saved as an admin message and set the ticket to answered.'
    );

    $notification = $database->prepare(
        'SELECT title, message, link_url FROM notifications
         WHERE user_id = :user_id AND link_url = :link ORDER BY id DESC LIMIT 1'
    );
    $notification->execute(['user_id' => $customerId, 'link' => '/lien-he']);
    $notificationRow = $notification->fetch();
    supportAdminAssert(
        $notificationRow
            && $notificationRow['title'] === 'Cửa hàng đã phản hồi yêu cầu hỗ trợ'
            && str_contains($notificationRow['message'], 'liên hệ cửa hàng'),
        'An admin reply must notify the customer and link to the contact page.'
    );

    $mail = $database->prepare(
        'SELECT recipient, subject FROM mail_outbox WHERE recipient = :recipient AND subject = :subject'
    );
    $mail->execute([
        'recipient' => $customerEmail,
        'subject' => 'Phiếu hỗ trợ #' . $ticketId . ' đã có phản hồi',
    ]);
    supportAdminAssert((bool) $mail->fetch(), 'The rate-limited MailService should queue the support reply email.');

    $conversation = $service->adminConversation($ticketId);
    supportAdminAssert(
        $conversation['messages'][0]['sender_name'] === 'Support Ticket Customer ' . $suffix
            && $conversation['messages'][1]['sender_name'] === 'Nông Sản Sạch',
        'The admin conversation must label customer messages by name and admin messages as Nông Sản Sạch.'
    );

    $listing = $service->adminTickets(['status' => 'answered', 'category' => 'khac', 'q' => '#' . $ticketId], 1);
    supportAdminAssert(
        $listing['total'] === 1
            && (int) $listing['tickets'][0]['id'] === $ticketId
            && $listing['filters']['status'] === 'answered'
            && $listing['filters']['category'] === 'khac',
        'Admin ticket filters must support status, category and ticket number.'
    );

    supportAdminAssert($service->adminSetStatus($ticketId, $adminId, 'open'), 'Changing status to open should succeed.');
    supportAdminAssert($service->adminSetStatus($ticketId, $adminId, 'closed'), 'Changing status to closed should succeed.');
    $ticket->execute(['id' => $ticketId]);
    supportAdminAssert($ticket->fetch()['closed_at'] !== null, 'Closing a ticket must set closed_at.');
    supportAdminAssert($service->adminSetStatus($ticketId, $adminId, 'answered'), 'Reopening as answered should succeed.');
    $ticket->execute(['id' => $ticketId]);
    supportAdminAssert($ticket->fetch()['closed_at'] === null, 'Reopening a ticket must clear closed_at.');
    supportAdminAssert(!$service->adminSetStatus($ticketId, $adminId, 'answered'), 'Unchanged status should be a no-op.');
    supportAdminExpectInvalid(
        static fn () => $service->adminSetStatus($ticketId, $adminId, 'invalid'),
        'không hợp lệ',
        'An unsupported ticket status must be rejected.'
    );

    $closedTicketId = $service->create($customerId, $input);
    $ticketIds[] = $closedTicketId;
    $service->adminSetStatus($closedTicketId, $adminId, 'closed');
    $messageCount = $database->prepare('SELECT COUNT(*) FROM support_messages WHERE ticket_id = :ticket_id');
    $messageCount->execute(['ticket_id' => $closedTicketId]);
    $messagesBeforeClosedReply = (int) $messageCount->fetchColumn();
    supportAdminExpectInvalid(
        static fn () => $service->adminReply($closedTicketId, $adminId, 'Phản hồi không được phép.'),
        'đã đóng',
        'A closed ticket must reject admin replies until reopened.'
    );
    $messageCount->execute(['ticket_id' => $closedTicketId]);
    supportAdminAssert(
        (int) $messageCount->fetchColumn() === $messagesBeforeClosedReply,
        'A rejected reply to a closed ticket must not add a message.'
    );

    $database->prepare('UPDATE users SET email = :email WHERE id = :id')
        ->execute(['email' => 'not-an-email', 'id' => $customerId]);
    $service->adminSetStatus($closedTicketId, $adminId, 'open');
    $service->adminReply($closedTicketId, $adminId, 'Phản hồi vẫn được lưu dù email không hợp lệ.');
    $ticket->execute(['id' => $closedTicketId]);
    $messageCount->execute(['ticket_id' => $closedTicketId]);
    supportAdminAssert(
        $ticket->fetch()['status'] === 'answered'
            && (int) $messageCount->fetchColumn() === $messagesBeforeClosedReply + 1,
        'A failed email delivery must not roll back an admin reply or its status update.'
    );

    $permissions = require BACKEND_PATH . '/config/permissions.php';
    $routes = file_get_contents(BACKEND_PATH . '/routes.php');
    supportAdminAssert(
        in_array('support.manage', $permissions['admin'] ?? [], true)
            && !in_array('support.manage', $permissions['staff_sales'] ?? [], true)
            && !in_array('support.manage', $permissions['staff_warehouse'] ?? [], true)
            && is_string($routes)
            && str_contains($routes, "['permission:support.manage']")
            && str_contains($routes, "['permission:support.manage', 'csrf']"),
        'Only authorized roles may use protected support routes, and all admin writes require CSRF.'
    );

    $databaseConnection = new ReflectionProperty(Database::class, 'connection');
    $databaseConnection->setValue(null, $database);
    $_SERVER['HTTP_ACCEPT'] = 'application/json';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/admin/support';
    $request = Request::capture();
    $router = new Router();
    $handlerReached = false;
    $router->get('/admin/support', static function () use (&$handlerReached): void {
        $handlerReached = true;
    }, ['permission:support.manage']);
    try {
        Auth::login($database->query("SELECT id, name, email, phone, role, status FROM users WHERE id = " . $userIds['staff_sales'])->fetch());
        $router->dispatch($request);
        throw new RuntimeException('A user without support.manage must be denied by route middleware.');
    } catch (HttpException $exception) {
        supportAdminAssert($exception->status() === 403, 'A user without support.manage must receive 403.');
    } finally {
        Auth::logout();
    }
    supportAdminAssert(!$handlerReached, 'The protected route handler must not run for staff without support.manage.');
    try {
        Auth::login($database->query("SELECT id, name, email, phone, role, status FROM users WHERE id = " . $adminId)->fetch());
        $router->dispatch($request);
    } finally {
        Auth::logout();
        $databaseConnection->setValue(null, null);
        unset($_SERVER['HTTP_ACCEPT'], $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
    }
    supportAdminAssert($handlerReached, 'An admin with support.manage must pass route middleware.');

    $auditCount = $database->prepare(
        "SELECT COUNT(*) FROM audit_logs
         WHERE user_id = :admin_id AND entity_type = 'support_ticket'
           AND entity_id = :ticket_id AND action IN ('support_ticket_replied','support_ticket_status_changed')"
    );
    $auditCount->execute(['admin_id' => $adminId, 'ticket_id' => $ticketId]);
    supportAdminAssert((int) $auditCount->fetchColumn() >= 4, 'Admin replies and status changes must be audited.');
} finally {
    if ($ticketIds) {
        $placeholders = implode(',', array_fill(0, count($ticketIds), '?'));
        $database->prepare(
            "DELETE FROM audit_logs WHERE entity_type = 'support_ticket' AND entity_id IN ($placeholders)"
        )->execute(array_values($ticketIds));
    }
    if ($customerEmail !== '') {
        $subjectPattern = 'Phiếu hỗ trợ #% đã có phản hồi';
        $database->prepare('DELETE FROM mail_outbox WHERE recipient IN (:email, \'not-an-email\') AND subject LIKE :subject')
            ->execute(['email' => $customerEmail, 'subject' => $subjectPattern]);
        $rateLimitHashes = [
            hash('sha256', 'support_ticket_reply:email:' . mb_strtolower(trim($customerEmail), 'UTF-8')),
            hash('sha256', 'support_ticket_reply:email:not-an-email'),
            hash('sha256', 'support_ticket_reply:ip:' . $ipAddress),
        ];
        $database->prepare('DELETE FROM mail_rate_limits WHERE key_hash IN (?, ?, ?)')->execute($rateLimitHashes);
    }
    if ($userIds) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $database->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')')->execute(array_values($userIds));
    }
}

echo "PASS admin support replies, notifications, permissions, status changes, audit and mail failures\n";
