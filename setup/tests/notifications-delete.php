<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$database = inventoryTestDatabase();
$database->beginTransaction();

try {
    $users = [];
    foreach (['owner', 'other'] as $label) {
        $email = 'notification-delete-' . $label . '-' . bin2hex(random_bytes(5)) . '@example.test';
        $database->prepare(
            "INSERT INTO users (name, email, phone, password, role, status)
             VALUES ('Notification Test', :email, :phone, :password, 'customer', 'active')"
        )->execute([
            'email' => $email,
            'phone' => '09' . random_int(100000000, 999999999),
            'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
        ]);
        $users[$label] = (int) $database->lastInsertId();
    }

    $insert = $database->prepare(
        'INSERT INTO notifications (user_id, title, message, read_at)
         VALUES (:user_id, :title, :message, :read_at)'
    );
    $addNotification = static function (int $userId, bool $read) use ($insert, $database): int {
        $insert->execute([
            'user_id' => $userId,
            'title' => 'Notification test',
            'message' => 'Test notification message.',
            'read_at' => $read ? date('Y-m-d H:i:s') : null,
        ]);
        return (int) $database->lastInsertId();
    };

    $service = new NotificationService($database);
    $readId = $addNotification($users['owner'], true);
    $unreadId = $addNotification($users['owner'], false);
    $foreignId = $addNotification($users['other'], false);

    if (!$service->deleteForUser($users['owner'], $readId)
        || $service->deleteForUser($users['owner'], $foreignId)) {
        throw new RuntimeException('An owner could not delete their notification or affected another user\'s notification.');
    }
    $foreignExists = $database->prepare('SELECT COUNT(*) FROM notifications WHERE id = :id AND user_id = :user_id');
    $foreignExists->execute(['id' => $foreignId, 'user_id' => $users['other']]);
    if ((int) $foreignExists->fetchColumn() !== 1
        || $service->forUserPage($users['owner'], 1)['unread_count'] !== 1) {
        throw new RuntimeException('Notification ownership or unread badge count was not preserved.');
    }

    $addNotification($users['owner'], true);
    $addNotification($users['owner'], true);
    $addNotification($users['owner'], false);
    if ($service->deleteReadForUser($users['owner']) !== 2
        || $service->forUserPage($users['owner'], 1)['unread_count'] !== 2) {
        throw new RuntimeException('Deleting read notifications removed unread notifications or left a stale badge count.');
    }

    for ($index = 0; $index < 19; $index++) {
        $addNotification($users['owner'], false);
    }
    $secondPage = $service->forUserPage($users['owner'], 2);
    if ($secondPage['page'] !== 2 || count($secondPage['items']) !== 1) {
        throw new RuntimeException('Notification pagination fixture did not produce a final page.');
    }
    $lastPageNotificationId = (int) $secondPage['items'][0]['id'];
    if (!$service->deleteForUser($users['owner'], $lastPageNotificationId)
        || $service->pageAfterDelete($users['owner'], 2) !== 1
        || $service->forUserPage($users['owner'], 2)['page'] !== 1) {
        throw new RuntimeException('The notification list did not move back when its final page became empty.');
    }

    $deletedAll = $service->deleteAllForUser($users['owner']);
    if ($deletedAll !== 20 || $service->forUserPage($users['owner'], 1)['unread_count'] !== 0) {
        throw new RuntimeException('Deleting all notifications failed or the unread badge was not cleared.');
    }
    $foreignExists->execute(['id' => $foreignId, 'user_id' => $users['other']]);
    if ((int) $foreignExists->fetchColumn() !== 1) {
        throw new RuntimeException('Deleting all notifications affected another user.');
    }

    $routes = file_get_contents(BACKEND_PATH . '/routes.php');
    $view = file_get_contents(FRONTEND_PATH . '/views/client/notifications.php');
    if (!is_string($routes)
        || !str_contains($routes, "'/notifications/{id}/delete', [NotificationController::class, 'delete'], ['auth', 'csrf']")
        || !str_contains($routes, "'/notifications/delete-read', [NotificationController::class, 'deleteRead'], ['auth', 'csrf']")
        || !str_contains($routes, "'/notifications/delete-all', [NotificationController::class, 'deleteAll'], ['auth', 'csrf']")
        || !is_string($view)
        || substr_count($view, 'csrf_field()') < 3) {
        throw new RuntimeException('Notification delete routes or forms are missing CSRF protection.');
    }

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/notifications/delete-all';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';
    $_POST = [];
    $csrfRejected = false;
    try {
        Csrf::verify(Request::capture());
    } catch (HttpException $exception) {
        $csrfRejected = $exception->status() === 419;
    }
    if (!$csrfRejected) {
        throw new RuntimeException('A notification delete request without a CSRF token was accepted.');
    }

    echo "PASS: owned deletion, foreign ownership, read-only and bulk deletion, unread count, CSRF, and pagination.\n";
} finally {
    $database->rollBack();
}
