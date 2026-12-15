<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function faqChatAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function faqChatApplyMigrationTwice(): void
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
        dirname(__DIR__) . '/database/migrations/20261116_faq_tawk_chat.sql'
    );
    if (!is_string($migration)) {
        throw new RuntimeException('Could not read the FAQ/chat migration.');
    }
    for ($run = 0; $run < 2; $run++) {
        if (!$connection->multi_query($migration)) {
            throw new RuntimeException('FAQ/chat migration failed: ' . $connection->error);
        }
        do {
            if ($result = $connection->store_result()) {
                $result->free();
            }
        } while ($connection->more_results() && $connection->next_result());
        if ($connection->errno !== 0) {
            throw new RuntimeException('FAQ/chat migration failed: ' . $connection->error);
        }
    }
    $connection->close();
}

function faqChatRenderClientPage(array $groups): string
{
    ob_start();
    View::render('client/faqs', [
        'title' => 'Câu hỏi thường gặp',
        'faqGroups' => $groups,
        'loadFaqSearch' => true,
    ]);
    return (string) ob_get_clean();
}

function faqChatRenderContactPage(): string
{
    ob_start();
    (new PagesController())->contact();
    return (string) ob_get_clean();
}

$database = inventoryTestDatabase();
$testToken = strtolower(bin2hex(random_bytes(6)));
$adminEmail = 'faq-chat-admin-' . $testToken . '@example.test';
$adminId = 0;
$createdFaqIds = [];
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
$originalTawk = (new TawkChatService($database))->configuration();

try {
    faqChatApplyMigrationTwice();
    $countBeforeMigration = (int) $database->query('SELECT COUNT(*) FROM faq_items')->fetchColumn();
    faqChatApplyMigrationTwice();
    $countAfterMigration = (int) $database->query('SELECT COUNT(*) FROM faq_items')->fetchColumn();
    faqChatAssert(
        $countBeforeMigration === $countAfterMigration,
        'Rerunning the migration must not duplicate seeded FAQ items.'
    );

    $database->prepare(
        "INSERT INTO users (name, email, phone, password, role, status)
         VALUES ('FAQ Chat Admin', :email, '0900000000', :password, 'admin', 'active')"
    )->execute([
        'email' => $adminEmail,
        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
    ]);
    $adminId = (int) $database->lastInsertId();

    $service = new FaqService($database);
    $activeItem = $service->create([
        'category' => 'Đặt hàng',
        'question' => 'Câu hỏi hiển thị kiểm thử?',
        'answer' => 'Câu trả lời hiển thị kiểm thử.',
        'sort_order' => '0',
        'is_active' => '1',
    ], $adminId);
    $createdFaqIds[] = $activeItem;
    $inactiveItem = $service->create([
        'category' => 'Đặt hàng',
        'question' => 'Câu hỏi ẩn kiểm thử?',
        'answer' => 'Câu trả lời đang ẩn.',
        'sort_order' => '1',
        'is_active' => '0',
    ], $adminId);
    $createdFaqIds[] = $inactiveItem;
    $activeIds = array_map(
        static fn (array $item): int => (int) $item['id'],
        $service->activeItems()
    );
    faqChatAssert(
        in_array($activeItem, $activeIds, true) && !in_array($inactiveItem, $activeIds, true),
        'The public FAQ query must include active questions and exclude inactive ones.'
    );

    $service->update($activeItem, [
        'category' => 'Tài khoản',
        'question' => 'Câu hỏi đã được cập nhật?',
        'answer' => 'Câu trả lời đã được cập nhật.',
        'sort_order' => '25',
        'is_active' => '1',
    ], $adminId);
    faqChatAssert($service->item($activeItem)['category'] === 'Tài khoản', 'FAQ update should persist category and text.');
    faqChatAssert(!$service->toggle($activeItem, $adminId), 'FAQ toggle should hide an active item.');
    $hiddenIds = array_map(
        static fn (array $item): int => (int) $item['id'],
        $service->activeItems()
    );
    faqChatAssert(!in_array($activeItem, $hiddenIds, true), 'A newly hidden FAQ must disappear from the public query.');
    faqChatAssert($service->toggle($activeItem, $adminId), 'FAQ toggle should make an inactive item active.');

    $xssItem = $service->create([
        'category' => 'Tài khoản',
        'question' => 'Câu hỏi cần escape?',
        'answer' => '<script>alert(1)</script>',
        'sort_order' => '26',
        'is_active' => '1',
    ], $adminId);
    $createdFaqIds[] = $xssItem;
    $groups = array_fill_keys(FaqService::categories(), []);
    foreach ($service->activeItems() as $item) {
        $groups[$item['category']][] = $item;
    }
    $html = faqChatRenderClientPage(array_filter($groups, static fn (array $items): bool => $items !== []));
    faqChatAssert(
        str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;')
            && !str_contains($html, '<script>alert(1)</script>')
            && !str_contains($html, 'Câu hỏi ẩn kiểm thử?'),
        'FAQ answers must render as escaped plain text, never executable HTML.'
    );

    $permissions = require BACKEND_PATH . '/config/permissions.php';
    $routes = file_get_contents(BACKEND_PATH . '/routes.php');
    faqChatAssert(
        in_array('faq.manage', $permissions['admin'] ?? [], true)
            && !in_array('faq.manage', $permissions['staff_sales'] ?? [], true)
            && !in_array('faq.manage', $permissions['staff_warehouse'] ?? [], true)
            && is_string($routes)
            && str_contains($routes, "['permission:faq.manage']")
            && str_contains($routes, "['permission:faq.manage', 'csrf']")
            && str_contains($routes, "redirect('/lien-he')")
            && !str_contains($routes, "\$router->post('/ho-tro"),
        'FAQ administration must be permission protected and every write route must require CSRF.'
    );

    $_SERVER['HTTP_ACCEPT'] = 'application/json';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/admin/content/faqs';
    $request = Request::capture();
    $router = new Router();
    $handlerReached = false;
    $router->get('/admin/content/faqs', static function () use (&$handlerReached): void {
        $handlerReached = true;
    }, ['permission:faq.manage']);
    $staffId = (int) $database->query("SELECT id FROM users WHERE role = 'staff_sales' ORDER BY id LIMIT 1")->fetchColumn();
    $staff = $database->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = :id');
    $staff->execute(['id' => $staffId]);
    try {
        Auth::login($staff->fetch());
        try {
            $router->dispatch($request);
            throw new RuntimeException('A user without faq.manage must be denied by route middleware.');
        } catch (HttpException $exception) {
            faqChatAssert($exception->status() === 403, 'A user without faq.manage must receive 403.');
        }
    } finally {
        Auth::logout();
    }
    faqChatAssert(!$handlerReached, 'The FAQ admin handler must not run for unauthorized staff.');
    $admin = $database->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = :id');
    $admin->execute(['id' => $adminId]);
    try {
        Auth::login($admin->fetch());
        $router->dispatch($request);
    } finally {
        Auth::logout();
        unset($_SERVER['HTTP_ACCEPT'], $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
    }
    faqChatAssert($handlerReached, 'An administrator must pass FAQ permission middleware.');

    $propertyId = 'A1B2C3D4E5F60718293A4B5C';
    $widgetId = 'default';
    faqChatAssert(
        TawkChatService::isValidPropertyId($propertyId)
            && TawkChatService::isValidWidgetId($widgetId)
            && !TawkChatService::isValidPropertyId('abc"><script>alert(1)</script>')
            && !TawkChatService::isValidWidgetId('widget-id/"><script>'),
        'Tawk.to ID validators must accept expected IDs and reject special characters.'
    );
    try {
        TawkChatService::validateConfiguration('', '', true);
        throw new RuntimeException('Enabling Tawk.to without IDs must be rejected.');
    } catch (InvalidArgumentException) {
    }

    $chat = new TawkChatService($database);
    $chat->saveConfiguration($adminId, $propertyId, $widgetId, false);
    faqChatAssert($chat->embedScript() === '', 'The client layout must not receive an embed when chat is disabled.');
    $disabledHtml = faqChatRenderClientPage([]);
    faqChatAssert(
        !str_contains($disabledHtml, 'embed.tawk.to')
            && str_contains($disabledHtml, 'Câu hỏi thường gặp')
            && str_contains($disabledHtml, 'Liên hệ')
            && !str_contains($disabledHtml, '/ho-tro')
            && !str_contains($disabledHtml, 'Yêu cầu hỗ trợ'),
        'The client layout must omit Tawk for guests and hide customer ticket links.'
    );
    $contactHtml = faqChatRenderContactPage();
    faqChatAssert(
        str_contains($contactHtml, 'Xem câu hỏi thường gặp')
            && !str_contains($contactHtml, 'Gửi phiếu hỗ trợ')
            && !str_contains($contactHtml, '/ho-tro')
            && !str_contains($contactHtml, 'Chat trực tiếp'),
        'The contact page must expose FAQ/contact, hide ticket UI, and omit chat for guests.'
    );

    $chat->saveConfiguration($adminId, $propertyId, $widgetId, true);
    $embed = $chat->embedScript();
    faqChatAssert(
        str_contains($embed, 'https://embed.tawk.to/' . $propertyId . '/' . $widgetId)
            && str_contains($embed, 'crossorigin')
            && !str_contains($embed, '<script>alert'),
        'A valid Tawk configuration should build only the fixed, encoded embed URL.'
    );
    $guestConfiguredHtml = faqChatRenderClientPage([]);
    faqChatAssert(
        !str_contains($guestConfiguredHtml, 'embed.tawk.to'),
        'Guests must not load Tawk.to even when it is configured.'
    );
    $admin->execute(['id' => $adminId]);
    Auth::login($admin->fetch());
    try {
        $signedInHtml = faqChatRenderClientPage([]);
        $configuredContactHtml = faqChatRenderContactPage();
    } finally {
        Auth::logout();
    }
    faqChatAssert(
        str_contains($signedInHtml, 'https://embed.tawk.to/' . $propertyId . '/' . $widgetId)
            && str_contains($configuredContactHtml, 'Chat trực tiếp'),
        'A signed-in user should load Tawk.to and see the configured chat option.'
    );

    $database->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = 'tawk_property_id'")
        ->execute(['value' => 'aaaaaaaaaaaaaaaaaaaaaa"><script>alert(1)</script>']);
    faqChatAssert($chat->embedScript() === '', 'Special characters in a stored ID must disable the embed.');
    $maliciousHtml = faqChatRenderClientPage([]);
    faqChatAssert(
        !str_contains($maliciousHtml, 'embed.tawk.to')
            && !str_contains($maliciousHtml, 'alert(1)'),
        'The client layout must not emit a script or attacker-controlled value from a malformed setting.'
    );
    $adminLayout = file_get_contents(FRONTEND_PATH . '/views/layouts/admin.php');
    $clientLayout = file_get_contents(FRONTEND_PATH . '/views/layouts/client.php');
    faqChatAssert(
        is_string($adminLayout)
            && !str_contains($adminLayout, 'TawkChatService')
            && is_string($clientLayout)
            && str_contains($clientLayout, 'TawkChatService'),
        'Tawk.to must be loaded only through the customer layout.'
    );

    $service->delete($activeItem, $adminId);
    $service->delete($inactiveItem, $adminId);
    $service->delete($xssItem, $adminId);
    faqChatAssert(
        (int) $database->query('SELECT COUNT(*) FROM audit_logs WHERE user_id = ' . $adminId . " AND action LIKE 'faq_item_%'")->fetchColumn() >= 7,
        'FAQ create, update, toggle and delete operations must be audited.'
    );
} finally {
    if ($createdFaqIds !== []) {
        $placeholders = implode(',', array_fill(0, count($createdFaqIds), '?'));
        $database->prepare(
            "DELETE FROM audit_logs WHERE entity_type = 'faq_item' AND entity_id IN ($placeholders)"
        )->execute($createdFaqIds);
        $database->prepare('DELETE FROM faq_items WHERE id IN (' . $placeholders . ')')->execute($createdFaqIds);
    }
    if ($adminId > 0) {
        $database->prepare(
            "DELETE FROM audit_logs WHERE user_id = :user_id AND action IN ('tawk_chat_settings_updated','faq_item_created','faq_item_updated','faq_item_status_changed','faq_item_deleted')"
        )->execute(['user_id' => $adminId]);
        $database->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $adminId]);
    }
    $database->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = 'tawk_property_id'")
        ->execute(['value' => $originalTawk['property_id']]);
    $database->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = 'tawk_widget_id'")
        ->execute(['value' => $originalTawk['widget_id']]);
    $database->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = 'tawk_enabled'")
        ->execute(['value' => $originalTawk['enabled'] ? '1' : '0']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        Auth::logout();
    }
    $databaseConnection->setValue(null, null);
}

echo "PASS FAQ visibility, CRUD permissions, Tawk validation, safe client embed and idempotent migration\n";
