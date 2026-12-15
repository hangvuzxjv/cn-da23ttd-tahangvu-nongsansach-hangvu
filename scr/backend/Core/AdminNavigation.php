<?php

declare(strict_types=1);

final class AdminNavigation
{
    private static ?array $cachedGroups = null;

    public static function groups(): array
    {
        if (self::$cachedGroups !== null) {
            return self::$cachedGroups;
        }

        $user = Auth::user();
        $permissions = require BACKEND_PATH . '/config/permissions.php';
        $rolePermissions = $user === null ? [] : ($permissions[$user['role']] ?? []);
        $can = static fn (string $permission): bool => in_array('*', $rolePermissions, true)
            || in_array($permission, $rolePermissions, true);
        $supportBadge = $can('support.manage') ? (new SupportTicketService())->openTicketCount() : null;
        $groups = [
            [
                'id' => 'overview',
                'label' => 'Tổng quan',
                'icon' => 'grid',
                'items' => [
                    ['permission' => 'dashboard.view', 'label' => 'Bảng điều khiển', 'url' => '/admin', 'icon' => 'grid'],
                ],
            ],
            [
                'id' => 'sales',
                'label' => 'Bán hàng',
                'icon' => 'cart',
                'items' => [
                    ['permission' => 'orders.view', 'label' => 'Đơn hàng', 'url' => '/admin/orders', 'icon' => 'cart'],
                    ['permission' => 'orders.view', 'label' => 'Thanh toán', 'url' => '/admin/payments', 'icon' => 'card'],
                    ['permission' => 'delivery_failures.view', 'label' => 'Giao thất bại', 'url' => '/admin/delivery-failures', 'icon' => 'truck'],
                    ['permission' => 'cod_risk.manage', 'label' => 'Rủi ro COD', 'url' => '/admin/cod-risk', 'icon' => 'shield'],
                    ['permission' => 'returns.manage', 'label' => 'Trả hàng / Hoàn tiền', 'url' => '/admin/returns', 'icon' => 'return'],
                ],
            ],
            [
                'id' => 'products',
                'label' => 'Sản phẩm',
                'icon' => 'box',
                'items' => [
                    ['permission' => 'products.view', 'label' => 'Danh sách sản phẩm', 'url' => '/admin/products', 'icon' => 'box'],
                    ['permission' => 'categories.view', 'label' => 'Danh mục', 'url' => '/admin/categories', 'icon' => 'layers'],
                    ['permission' => 'content.view', 'label' => 'Banner', 'url' => '/admin/content/banners', 'icon' => 'image'],
                    ['permission' => 'products.view', 'label' => 'Sản phẩm thiếu ảnh', 'url' => '/admin/products/missing-images', 'icon' => 'image'],
                ],
            ],
            [
                'id' => 'inventory',
                'label' => 'Kho và nguồn gốc',
                'icon' => 'warehouse',
                'items' => [
                    ['permission' => 'inventory.view', 'label' => 'Tổng quan kho', 'url' => '/admin/inventory', 'icon' => 'warehouse'],
                    ['permission' => 'inventory.view', 'label' => 'Nhập hàng', 'url' => '/admin/inventory/receipts', 'icon' => 'inbox'],
                    [
                        'permission' => 'inventory.view',
                        'label' => 'Hàng trong kho',
                        'url' => '/admin/inventory/stock',
                        'icon' => 'box',
                    ],
                    [
                        'permission' => 'inventory.view',
                        'label' => 'Kiểm kê và nhật ký',
                        'url' => '/admin/inventory/stocktakes',
                        'activeUrls' => ['/admin/inventory/stocktakes', '/admin/inventory/movements'],
                        'icon' => 'clipboard',
                    ],
                    [
                        'permission' => 'batches.view',
                        'label' => 'Lô hàng và truy xuất',
                        'url' => '/admin/batches',
                        'activeUrls' => ['/admin/batches', '/admin/labels'],
                        'icon' => 'qr',
                    ],
                    ['permission' => 'farms.view', 'label' => 'Nông trại', 'url' => '/admin/farms', 'icon' => 'leaf'],
                    ['permission' => 'regions.view', 'label' => 'Vùng miền', 'url' => '/admin/regions', 'icon' => 'map'],
                    ['permission' => 'inventory.manage', 'label' => 'Cài đặt kho', 'url' => '/admin/inventory/settings', 'icon' => 'settings'],
                ],
            ],
            [
                'id' => 'promotions',
                'label' => 'Khuyến mãi',
                'icon' => 'ticket',
                'items' => [
                    ['permission' => 'flash_sales.view', 'label' => 'Flash Sale', 'url' => '/admin/flash-sales', 'icon' => 'tag'],
                    ['permission' => 'vouchers.view', 'label' => 'Voucher', 'url' => '/admin/vouchers', 'icon' => 'ticket'],
                    ['permission' => 'vouchers.manage', 'label' => 'Thưởng nhiệm vụ', 'url' => '/admin/vouchers/missions', 'icon' => 'gift'],
                ],
            ],
            [
                'id' => 'customers',
                'label' => 'Khách hàng',
                'icon' => 'users',
                'items' => [
                    ['permission' => 'customers.view', 'label' => 'Khách hàng', 'url' => '/admin/customers', 'icon' => 'users'],
                    ['permission' => 'reviews.view', 'label' => 'Đánh giá', 'url' => '/admin/reviews', 'icon' => 'star'],
                    ['permission' => 'contacts.view', 'label' => 'Liên hệ', 'url' => '/admin/contacts', 'icon' => 'chat'],
                    ['permission' => 'support.manage', 'label' => 'Hỗ trợ', 'url' => '/admin/support', 'badge' => $supportBadge, 'icon' => 'chat'],
                ],
            ],
            [
                'id' => 'system',
                'label' => 'Hệ thống',
                'icon' => 'settings',
                'items' => [
                    ['permission' => 'shipping.view', 'label' => 'Phí vận chuyển', 'url' => '/admin/shipping', 'icon' => 'truck'],
                    ['permission' => 'users.view', 'label' => 'Tài khoản quản trị', 'url' => '/admin/users', 'icon' => 'user'],
                    ['permission' => 'orders.manage', 'label' => 'Cài đặt thanh toán', 'url' => '/admin/payments/settings', 'icon' => 'settings'],
                    ['permission' => 'reports.view', 'label' => 'Báo cáo', 'url' => '/admin/reports', 'icon' => 'chart'],
                    ['permission' => 'content.view', 'label' => 'Nội dung', 'url' => '/admin/content/pages', 'icon' => 'document'],
                    ['permission' => 'faq.manage', 'label' => 'Câu hỏi thường gặp', 'url' => '/admin/content/faqs', 'icon' => 'help'],
                    ['permission' => 'mail.view', 'label' => 'Email / Hộp thư chờ', 'url' => '/admin/mail', 'icon' => 'mail'],
                ],
            ],
        ];

        $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
        if (defined('BASE_URL') && BASE_URL !== '' && str_starts_with($requestPath, BASE_URL . '/')) {
            $requestPath = substr($requestPath, strlen(BASE_URL));
        }
        $items = [];
        foreach ($groups as &$group) {
            $group['items'] = array_values(array_filter(
                $group['items'],
                static function (array $item) use ($can): bool {
                    if (isset($item['permissions'])) {
                        foreach ($item['permissions'] as $permission) {
                            if ($can($permission)) {
                                return true;
                            }
                        }
                        return false;
                    }

                    return $can($item['permission']);
                }
            ));
            foreach ($group['items'] as $item) {
                $items[] = $item;
            }
        }
        unset($group);

        $activeUrl = '';
        foreach ($items as $item) {
            $candidatePaths = $item['activeUrls'] ?? [$item['url']];
            foreach ($candidatePaths as $candidatePath) {
                $matches = $requestPath === $candidatePath
                    || ($candidatePath !== '/admin' && str_starts_with($requestPath, $candidatePath . '/'));
                if ($matches && strlen($candidatePath) > strlen($activeUrl)) {
                    $activeUrl = $item['url'];
                }
            }
        }

        foreach ($groups as &$group) {
            $group['items'] = array_map(
                static function (array $item) use ($activeUrl): array {
                    $item['active'] = $item['url'] === $activeUrl;
                    return $item;
                },
                $group['items']
            );
            $group['active'] = count(array_filter(
                $group['items'],
                static fn (array $item): bool => $item['active']
            )) > 0;
        }
        unset($group);

        self::$cachedGroups = array_values(array_filter(
            $groups,
            static fn (array $group): bool => $group['items'] !== []
        ));
        return self::$cachedGroups;
    }

    public static function iconSvg(string $name): string
    {
        $icons = [
            'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
            'cart' => '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 2-1.6L21 8H6"/>',
            'card' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M3 9h18M7 15h4"/>',
            'truck' => '<path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/>',
            'shield' => '<path d="M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/>',
            'return' => '<path d="M4 8h11a5 5 0 0 1 0 10h-3M8 4 4 8l4 4"/>',
            'box' => '<path d="m12 3 9 5-9 5-9-5zM3 8v9l9 5 9-5V8M12 13v9"/>',
            'layers' => '<path d="m12 3 9 5-9 5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/>',
            'warehouse' => '<path d="m3 10 9-7 9 7v11H3zM7 21v-7h10v7M8 10h.01M12 10h.01M16 10h.01"/>',
            'inbox' => '<path d="M4 4h16l2 11v5H2v-5zM2 14h6l1.5 2h5L16 14h6"/>',
            'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M8 10h8M8 14h8M8 18h5"/>',
            'qr' => '<path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM19 14h2M19 18v3M14 20h3"/>',
            'leaf' => '<path d="M20 4C11 4 5 7 5 14a6 6 0 0 0 6 6c7 0 9-7 9-16Z"/><path d="M4 21c3-5 7-8 12-11"/>',
            'map' => '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15"/>',
            'tag' => '<path d="M3 12V4h8l10 10-7 7z"/><circle cx="7.5" cy="8" r="1"/>',
            'ticket' => '<path d="M4 5h16v4a3 3 0 0 0 0 6v4H4v-4a3 3 0 0 0 0-6z"/><path d="M12 7v2m0 3v2m0 3v1"/>',
            'gift' => '<path d="M3 10h18v11H3zM2 6h20v4H2zM12 6v15M12 6H8a2 2 0 1 1 2-2c0 2 2 2 2 2Zm0 0h4a2 2 0 1 0-2-2c0 2-2 2-2 2Z"/>',
            'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1zM16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 5v1h-3"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/>',
            'chat' => '<path d="M4 4h16v13H9l-5 4z"/><path d="M8 9h8M8 13h5"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4L7.9 15a8 8 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a8 8 0 0 1 0 2Z"/>',
            'chart' => '<path d="M4 20V4M4 20h17M8 16v-5m5 5V7m5 9V4"/>',
            'document' => '<path d="M6 3h8l5 5v13H6zM14 3v5h5M9 13h7M9 17h7"/>',
            'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4.1 1.9c-1 .8-1.6 1.2-1.6 2.6M12 17h.01"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        ];
        $paths = $icons[$name] ?? $icons['grid'];

        return '<svg class="admin-navigation__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . $paths
            . '</svg>';
    }

    public static function quickLinks(): array
    {
        $links = [];
        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if ($item['url'] !== '/admin') {
                    $links[] = ['label' => $item['label'], 'url' => $item['url'], 'group' => $group['label']];
                }
            }
        }

        return $links;
    }
}
