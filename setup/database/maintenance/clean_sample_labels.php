<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Script này chỉ chạy bằng PHP CLI.\n");
    exit(1);
}

$mode = $argv[1] ?? '--dry-run';
if (!in_array($mode, ['--dry-run', '--apply-local'], true)) {
    fwrite(STDERR, "Cách dùng: php setup/database/maintenance/clean_sample_labels.php [--dry-run|--apply-local]\n");
    exit(2);
}

function cleanAssertUniqueTarget(PDO $database, string $table, string $column, string $value, int $id): void
{
    $query = $database->prepare(
        'SELECT id FROM `' . $table . '` WHERE `' . $column . '` = :value AND id <> :id LIMIT 1'
    );
    $query->execute(['value' => $value, 'id' => $id]);
    $collision = $query->fetchColumn();
    if ($collision !== false) {
        throw new RuntimeException(
            "Giá trị đích {$table}.{$column}={$value} đã thuộc bản ghi {$collision}; không có dữ liệu nào được đổi."
        );
    }
}

function cleanSetById(PDO $database, array &$counts, string $table, string $column, int $id, string $value, ?string $oldValue = null): void
{
    $sql = 'UPDATE `' . $table . '` SET `' . $column . '` = :value WHERE id = :id';
    $parameters = ['value' => $value, 'id' => $id];
    if ($oldValue !== null) {
        $sql .= ' AND `' . $column . '` = :old_value';
        $parameters['old_value'] = $oldValue;
    }
    $statement = $database->prepare($sql);
    $statement->execute($parameters);
    $counts[$table] = ($counts[$table] ?? 0) + $statement->rowCount();
}

function cleanReplaceText(PDO $database, array &$counts, string $table, string $column, array $replacements): void
{
    $statement = $database->prepare(
        'UPDATE `' . $table . '` SET `' . $column . '` = REPLACE(`' . $column . '`, :old_value, :new_value)
         WHERE `' . $column . '` LIKE :needle'
    );
    foreach ($replacements as $oldValue => $newValue) {
        $statement->execute([
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'needle' => '%' . $oldValue . '%',
        ]);
        $counts[$table] = ($counts[$table] ?? 0) + $statement->rowCount();
    }
}

function cleanSnapshot(PDO $database): array
{
    $queries = [
        'orders' => 'SELECT COUNT(*) records, COALESCE(SUM(subtotal), 0) subtotal,
                            COALESCE(SUM(total_amount), 0) total_amount FROM orders',
        'payments' => 'SELECT COUNT(*) records, COALESCE(SUM(amount), 0) amount FROM payments',
        'order_items' => 'SELECT COUNT(*) records, COALESCE(SUM(quantity), 0) quantity,
                                 COALESCE(SUM(line_total), 0) line_total FROM order_items',
        'products' => 'SELECT COUNT(*) records, COALESCE(SUM(total_stock), 0) total_stock FROM products',
        'product_batches' => 'SELECT COUNT(*) records, COALESCE(SUM(quantity_received), 0) received,
                                     COALESCE(SUM(quantity_remaining), 0) remaining FROM product_batches',
        'inventory_movements' => 'SELECT COUNT(*) records, COALESCE(SUM(quantity), 0) quantity,
                                         COALESCE(SUM(unit_cost), 0) unit_cost,
                                         COALESCE(SUM(balance_after), 0) balance_after FROM inventory_movements',
        'warehouse_receipt_items' => 'SELECT COUNT(*) records, COALESCE(SUM(quantity), 0) quantity,
                                             COALESCE(SUM(unit_cost), 0) unit_cost FROM warehouse_receipt_items',
        'stock_reservations' => 'SELECT COUNT(*) records, COALESCE(SUM(quantity), 0) quantity FROM stock_reservations',
        'flash_sale_items' => 'SELECT COUNT(*) records, COALESCE(SUM(quota), 0) quota,
                                      COALESCE(SUM(sold_quantity), 0) sold FROM flash_sale_items',
        'voucher_usages' => 'SELECT COUNT(*) records, COALESCE(SUM(discount_amount), 0) discount_amount FROM voucher_usages',
    ];
    $snapshot = [];
    foreach ($queries as $name => $sql) {
        $snapshot[$name] = $database->query($sql)->fetch(PDO::FETCH_ASSOC);
    }
    $snapshot['dashboard_revenue'] = (new PaymentRevenueService($database))->dashboardTotals();
    return $snapshot;
}

function cleanBuildPlan(PDO $database): array
{
    $plan = [
        'sku' => [],
        'batch' => [],
        'order' => [],
        'payment' => [],
        'receipt' => [],
        'user_email' => [],
        'contact_email' => [],
        'farm_slug' => [],
        'product_slug' => [],
        'page_slug' => [],
        'voucher' => [],
    ];

    $groupsByCategory = [
        'Rau ăn lá' => 'RAUCU',
        'Rau củ quả' => 'RAUCU',
        'Củ và thân củ' => 'RAUCU',
        'Trái cây' => 'TRAICAY',
        'Gạo ngũ cốc và đậu hạt' => 'GAO',
    ];
    $products = $database->query(
        "SELECT p.id, p.name, p.sku, c.name AS category_name
         FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.sku LIKE 'NS-DEMO-%' ORDER BY p.id"
    )->fetchAll();
    $maxByGroup = [];
    foreach ($database->query("SELECT sku FROM products WHERE sku LIKE 'NS-%' AND sku NOT LIKE 'NS-DEMO-%'") as $row) {
        if (preg_match('/^NS-([A-Z0-9]+)-([0-9]+)$/', (string) $row['sku'], $matches) === 1) {
            $maxByGroup[$matches[1]] = max($maxByGroup[$matches[1]] ?? 0, (int) $matches[2]);
        }
    }
    foreach ($products as $product) {
        $category = (string) $product['category_name'];
        $name = (string) $product['name'];
        $group = $groupsByCategory[$category] ?? null;
        if ($category === 'Nấm và hạt') {
            if (mb_stripos($name, 'tiêu', 0, 'UTF-8') !== false) {
                $group = 'GIAVI';
            } elseif (mb_stripos($name, 'cà phê', 0, 'UTF-8') !== false) {
                $group = 'CAFE';
            } elseif (mb_stripos($name, 'nhãn', 0, 'UTF-8') !== false) {
                $group = 'TRAICAY';
            } else {
                $group = 'DACSAN';
            }
        }
        if ($group === null) {
            throw new RuntimeException("Chưa xác định được nhóm SKU cho sản phẩm {$name}.");
        }
        $number = ($maxByGroup[$group] ?? 0) + 1;
        do {
            $newSku = sprintf('NS-%s-%03d', $group, $number++);
            $query = $database->prepare('SELECT id FROM products WHERE sku = :sku AND id <> :id LIMIT 1');
            $query->execute(['sku' => $newSku, 'id' => (int) $product['id']]);
        } while ($query->fetchColumn() !== false);
        $maxByGroup[$group] = $number - 1;
        cleanAssertUniqueTarget($database, 'products', 'sku', $newSku, (int) $product['id']);
        $plan['sku'][] = [
            'id' => (int) $product['id'],
            'old' => (string) $product['sku'],
            'new' => $newSku,
        ];
    }

    $batches = $database->query(
        "SELECT id, batch_code FROM product_batches WHERE batch_code LIKE 'DEMO-BATCH-%' ORDER BY batch_code"
    )->fetchAll();
    foreach ($batches as $batch) {
        if (preg_match('/^DEMO-BATCH-([0-9]{3})$/', (string) $batch['batch_code'], $matches) !== 1) {
            throw new RuntimeException('Mã lô có tiền tố DEMO nhưng không đúng định dạng dự kiến.');
        }
        $newCode = 'LO-2611' . $matches[1];
        cleanAssertUniqueTarget($database, 'product_batches', 'batch_code', $newCode, (int) $batch['id']);
        $plan['batch'][] = ['id' => (int) $batch['id'], 'old' => (string) $batch['batch_code'], 'new' => $newCode];
    }

    $orders = $database->query(
        "SELECT id, order_no, created_at FROM orders WHERE order_no LIKE 'DEMO-ORDER-%' ORDER BY created_at, id"
    )->fetchAll();
    $nextOrderNumber = [];
    foreach ($database->query("SELECT order_no FROM orders WHERE order_no LIKE 'DH-%'") as $row) {
        if (preg_match('/^DH-([0-9]{6})-([0-9]{4})$/', (string) $row['order_no'], $matches) === 1) {
            $nextOrderNumber[$matches[1]] = max($nextOrderNumber[$matches[1]] ?? 0, (int) $matches[2]);
        }
    }
    $newOrderById = [];
    foreach ($orders as $order) {
        $dateCode = (new DateTimeImmutable((string) $order['created_at']))->format('ymd');
        $number = ($nextOrderNumber[$dateCode] ?? 0) + 1;
        $newOrderNo = sprintf('DH-%s-%04d', $dateCode, $number);
        $nextOrderNumber[$dateCode] = $number;
        cleanAssertUniqueTarget($database, 'orders', 'order_no', $newOrderNo, (int) $order['id']);
        $entry = ['id' => (int) $order['id'], 'old' => (string) $order['order_no'], 'new' => $newOrderNo];
        $plan['order'][] = $entry;
        $newOrderById[(int) $order['id']] = $entry;
    }

    $paymentNumber = [];
    foreach ($database->query("SELECT transaction_ref FROM payments WHERE transaction_ref LIKE 'GD-%'") as $row) {
        if (preg_match('/^GD-([0-9]{6})-([0-9]{4})$/', (string) $row['transaction_ref'], $matches) === 1) {
            $paymentNumber[$matches[1]] = max($paymentNumber[$matches[1]] ?? 0, (int) $matches[2]);
        }
    }
    $payments = $database->query(
        "SELECT p.id, p.order_id, p.transaction_ref, o.created_at
         FROM payments p JOIN orders o ON o.id = p.order_id
         WHERE p.transaction_ref LIKE 'DEMO-PAY-%' ORDER BY o.created_at, p.id"
    )->fetchAll();
    foreach ($payments as $payment) {
        $dateCode = (new DateTimeImmutable((string) $payment['created_at']))->format('ymd');
        $number = ($paymentNumber[$dateCode] ?? 0) + 1;
        $newReference = sprintf('GD-%s-%04d', $dateCode, $number);
        $paymentNumber[$dateCode] = $number;
        cleanAssertUniqueTarget($database, 'payments', 'transaction_ref', $newReference, (int) $payment['id']);
        $plan['payment'][] = [
            'id' => (int) $payment['id'],
            'old' => (string) $payment['transaction_ref'],
            'new' => $newReference,
        ];
    }

    $receipts = $database->query(
        "SELECT id, receipt_no, COALESCE(received_at, created_at) AS receipt_date
         FROM warehouse_receipts WHERE receipt_no LIKE 'DEMO-RECEIPT-%' ORDER BY id"
    )->fetchAll();
    $receiptNumber = [];
    foreach ($database->query("SELECT receipt_no FROM warehouse_receipts WHERE receipt_no LIKE 'PN-%'") as $row) {
        if (preg_match('/^PN-([0-9]{4})-([0-9]{4})$/', (string) $row['receipt_no'], $matches) === 1) {
            $receiptNumber[$matches[1]] = max($receiptNumber[$matches[1]] ?? 0, (int) $matches[2]);
        }
    }
    foreach ($receipts as $receipt) {
        $monthCode = (new DateTimeImmutable((string) $receipt['receipt_date']))->format('ym');
        $number = ($receiptNumber[$monthCode] ?? 0) + 1;
        $newReceiptNo = sprintf('PN-%s-%04d', $monthCode, $number);
        $receiptNumber[$monthCode] = $number;
        cleanAssertUniqueTarget($database, 'warehouse_receipts', 'receipt_no', $newReceiptNo, (int) $receipt['id']);
        $plan['receipt'][] = [
            'id' => (int) $receipt['id'],
            'old' => (string) $receipt['receipt_no'],
            'new' => $newReceiptNo,
        ];
    }

    $userEmails = [
        'demo.customer01@example.test' => 'nguyenminhanh.01@example.com',
        'demo.customer02@example.test' => 'tranquocbao.02@example.com',
        'demo.customer03@example.test' => 'lehoangchau.03@example.com',
        'demo.customer04@example.test' => 'phamgiahan.04@example.com',
        'demo.customer05@example.test' => 'voduckhai.05@example.com',
        'demo.customer06@example.test' => 'dangngoclan.06@example.com',
        'demo.customer07@example.test' => 'buithanhnam.07@example.com',
        'demo.customer08@example.test' => 'huynhmaiphuong.08@example.com',
        'demo.customer09@example.test' => 'donhatquang.09@example.com',
        'demo.customer10@example.test' => 'ngokhanhvy.10@example.com',
    ];
    foreach ($userEmails as $oldEmail => $newEmail) {
        $query = $database->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $query->execute(['email' => $oldEmail]);
        $id = $query->fetchColumn();
        if ($id !== false) {
            cleanAssertUniqueTarget($database, 'users', 'email', $newEmail, (int) $id);
            $plan['user_email'][] = ['id' => (int) $id, 'old' => $oldEmail, 'new' => $newEmail];
        }
    }

    $contactEmails = [
        'demo.contact01@example.test' => 'nguyenha.01@example.com',
        'demo.contact02@example.test' => 'trannam.02@example.com',
        'demo.contact03@example.test' => 'lemai.03@example.com',
        'demo.contact04@example.test' => 'phaman.04@example.com',
        'demo.contact05@example.test' => 'voduy.05@example.com',
        'demo.contact06@example.test' => 'dovy.06@example.com',
    ];
    foreach ($contactEmails as $oldEmail => $newEmail) {
        $query = $database->prepare('SELECT id FROM contacts WHERE email = :email LIMIT 1');
        $query->execute(['email' => $oldEmail]);
        $id = $query->fetchColumn();
        if ($id !== false) {
            cleanAssertUniqueTarget($database, 'contacts', 'email', $newEmail, (int) $id);
            $plan['contact_email'][] = ['id' => (int) $id, 'old' => $oldEmail, 'new' => $newEmail];
        }
    }

    foreach ($database->query("SELECT id, slug FROM farms WHERE slug LIKE '%-demo'") as $farm) {
        $newSlug = substr((string) $farm['slug'], 0, -5);
        cleanAssertUniqueTarget($database, 'farms', 'slug', $newSlug, (int) $farm['id']);
        $plan['farm_slug'][] = ['id' => (int) $farm['id'], 'old' => (string) $farm['slug'], 'new' => $newSlug];
    }

    $product = $database->query("SELECT id, slug FROM products WHERE slug = 'buoi-da-xanh-demo'")->fetch();
    if ($product) {
        cleanAssertUniqueTarget($database, 'products', 'slug', 'buoi-da-xanh-mien-nam', (int) $product['id']);
        $plan['product_slug'][] = [
            'id' => (int) $product['id'],
            'old' => (string) $product['slug'],
            'new' => 'buoi-da-xanh-mien-nam',
        ];
    }

    $pageSlugs = [
        'demo-gioi-thieu' => 'gioi-thieu-nong-san-sach',
        'demo-chinh-sach' => 'chinh-sach-mua-hang',
        'demo-huong-dan-mua-hang' => 'huong-dan-mua-hang',
        'demo-lien-he' => 'lien-he-cua-hang',
    ];
    foreach ($pageSlugs as $oldSlug => $newSlug) {
        $query = $database->prepare('SELECT id FROM pages WHERE slug = :slug LIMIT 1');
        $query->execute(['slug' => $oldSlug]);
        $id = $query->fetchColumn();
        if ($id !== false) {
            cleanAssertUniqueTarget($database, 'pages', 'slug', $newSlug, (int) $id);
            $plan['page_slug'][] = ['id' => (int) $id, 'old' => $oldSlug, 'new' => $newSlug];
        }
    }

    $voucherCodes = [
        'DEMO-GIAM50K' => 'GIAM50K',
        'DEMO-GIAM10' => 'GIAM10',
        'DEMO-HET-LUOT' => 'UUDAI10K',
        'DEMO-HET-HAN' => 'UUDAI20K',
    ];
    foreach ($voucherCodes as $oldCode => $newCode) {
        $query = $database->prepare('SELECT id FROM vouchers WHERE code = :code LIMIT 1');
        $query->execute(['code' => $oldCode]);
        $id = $query->fetchColumn();
        if ($id !== false) {
            cleanAssertUniqueTarget($database, 'vouchers', 'code', $newCode, (int) $id);
            $plan['voucher'][] = ['id' => (int) $id, 'old' => $oldCode, 'new' => $newCode];
        }
    }

    return $plan;
}

function cleanApplyPlan(PDO $database, array &$counts, array $plan): void
{
    foreach ($plan['sku'] as $entry) {
        cleanSetById($database, $counts, 'products', 'sku', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['batch'] as $entry) {
        cleanSetById($database, $counts, 'product_batches', 'batch_code', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['order'] as $entry) {
        cleanSetById($database, $counts, 'orders', 'order_no', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['payment'] as $entry) {
        cleanSetById($database, $counts, 'payments', 'transaction_ref', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['receipt'] as $entry) {
        cleanSetById($database, $counts, 'warehouse_receipts', 'receipt_no', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['user_email'] as $entry) {
        cleanSetById($database, $counts, 'users', 'email', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['contact_email'] as $entry) {
        cleanSetById($database, $counts, 'contacts', 'email', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['farm_slug'] as $entry) {
        cleanSetById($database, $counts, 'farms', 'slug', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['product_slug'] as $entry) {
        cleanSetById($database, $counts, 'products', 'slug', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['page_slug'] as $entry) {
        cleanSetById($database, $counts, 'pages', 'slug', $entry['id'], $entry['new'], $entry['old']);
    }
    foreach ($plan['voucher'] as $entry) {
        cleanSetById($database, $counts, 'vouchers', 'code', $entry['id'], $entry['new'], $entry['old']);
    }

    $skuMap = [];
    foreach ($plan['sku'] as $entry) {
        $skuMap[$entry['old']] = $entry['new'];
        $items = $database->prepare('UPDATE order_items SET sku = :new_value WHERE sku = :old_value');
        $items->execute(['new_value' => $entry['new'], 'old_value' => $entry['old']]);
        $counts['order_items'] = ($counts['order_items'] ?? 0) + $items->rowCount();
    }
    $batchMap = [];
    foreach ($plan['batch'] as $entry) {
        $batchMap[$entry['old']] = $entry['new'];
    }
    $orderMap = [];
    foreach ($plan['order'] as $entry) {
        $orderMap[$entry['old']] = $entry['new'];
    }
    $receiptMap = [];
    foreach ($plan['receipt'] as $entry) {
        $receiptMap[$entry['old']] = $entry['new'];
    }
    $voucherMap = [];
    foreach ($plan['voucher'] as $entry) {
        $voucherMap[$entry['old']] = $entry['new'];
        $orders = $database->prepare('UPDATE orders SET voucher_code = :new_value WHERE voucher_code = :old_value');
        $orders->execute(['new_value' => $entry['new'], 'old_value' => $entry['old']]);
        $counts['orders'] = ($counts['orders'] ?? 0) + $orders->rowCount();
    }
    $emailMap = [];
    foreach (array_merge($plan['user_email'], $plan['contact_email']) as $entry) {
        $emailMap[$entry['old']] = $entry['new'];
    }

    foreach ($plan['farm_slug'] as $entry) {
        $farmSlugs[$entry['old']] = $entry['new'];
    }
    $replacements = array_merge($skuMap, $batchMap, $orderMap, $receiptMap, $voucherMap, $emailMap, $farmSlugs ?? []);
    cleanReplaceText($database, $counts, 'audit_logs', 'details', $replacements);
    foreach (['subject', 'text_body', 'html_body', 'recipient'] as $column) {
        cleanReplaceText($database, $counts, 'mail_outbox', $column, $replacements);
    }
    cleanReplaceText($database, $counts, 'notifications', 'message', $replacements);
    cleanReplaceText($database, $counts, 'trace_events', 'description', $batchMap);

    $receiptMovementNotesChanged = $database->exec(
        "UPDATE inventory_movements m
         JOIN warehouse_receipts r ON r.id = m.reference_id
         SET m.notes = CONCAT('Nhập kho theo phiếu ', r.receipt_no)
         WHERE m.reference_type = 'warehouse_receipt'
           AND m.notes IN ('Nhập kho dữ liệu mẫu', 'Dữ liệu mẫu')"
    );
    $counts['inventory_movements'] = ($counts['inventory_movements'] ?? 0) + $receiptMovementNotesChanged;
    $unlinkedReceiptNotes = (int) $database->query(
        "SELECT COUNT(*) FROM inventory_movements
         WHERE reference_type = 'warehouse_receipt'
           AND notes IN ('Nhập kho dữ liệu mẫu', 'Dữ liệu mẫu')"
    )->fetchColumn();
    if ($unlinkedReceiptNotes > 0) {
        throw new RuntimeException('Còn nhật ký nhập kho chưa đối chiếu được với phiếu nhập tương ứng.');
    }
    $movementNotesChanged = $database->exec(
        "UPDATE inventory_movements m
         JOIN orders o ON o.id = m.reference_id
         SET m.notes = CONCAT('Xuất bán đơn hàng #', o.order_no)
         WHERE m.reference_type = 'demo_order' AND m.notes = 'Xuất lô cho đơn dữ liệu mẫu.'"
    );
    $counts['inventory_movements'] = ($counts['inventory_movements'] ?? 0) + $movementNotesChanged;
    $referenceCheck = (int) $database->query(
        "SELECT COUNT(*) FROM inventory_movements
         WHERE reference_type = 'demo_order' AND notes = 'Xuất lô cho đơn dữ liệu mẫu.'"
    )->fetchColumn();
    if ($referenceCheck > 0) {
        throw new RuntimeException('Còn nhật ký đơn hàng chưa đối chiếu được với đơn tương ứng.');
    }
    $referenceUpdate = $database->exec(
        "UPDATE inventory_movements SET reference_type = 'order' WHERE reference_type = 'demo_order'"
    );
    $counts['inventory_movements'] = ($counts['inventory_movements'] ?? 0) + $referenceUpdate;

    $historyChanged = $database->exec(
        "UPDATE order_status_history
         SET note = CASE
             WHEN note = 'Đơn hàng mẫu đã được xác nhận.' THEN 'Đơn hàng đã được xác nhận.'
             WHEN note = 'Cập nhật trạng thái đơn mẫu.' THEN 'Trạng thái đơn hàng được cập nhật.'
             ELSE note
         END
         WHERE note IN ('Đơn hàng mẫu đã được xác nhận.', 'Cập nhật trạng thái đơn mẫu.')"
    );
    $counts['order_status_history'] = ($counts['order_status_history'] ?? 0) + $historyChanged;

    $inspectionChanged = $database->exec(
        "UPDATE product_batches
         SET inspection_notes = 'Kết quả kiểm định đạt.'
         WHERE inspection_notes = 'Kiểm định mẫu đạt.'"
    );
    $counts['product_batches'] = ($counts['product_batches'] ?? 0) + $inspectionChanged;

    foreach (['farms', 'products'] as $table) {
        $statement = $database->query('SELECT id, certifications FROM `' . $table . '` WHERE certifications IS NOT NULL');
        foreach ($statement as $row) {
            if (preg_match('/dữ liệu mẫu|dữ liệu demo|chứng nhận mẫu/iu', (string) $row['certifications']) === 1) {
                cleanSetById(
                    $database,
                    $counts,
                    $table,
                    'certifications',
                    (int) $row['id'],
                    'Thông tin chứng nhận đang được xác minh.'
                );
            }
        }
    }

    $productDescriptionChanged = $database->exec(
        "UPDATE products SET description = 'Trà xanh tiện dụng, phù hợp pha uống hằng ngày.'
         WHERE description = 'Trà xanh tiện dụng, sản phẩm mẫu.'"
    );
    $counts['products'] = ($counts['products'] ?? 0) + $productDescriptionChanged;

    $flashNames = [
        'DEMO-Flash Sale đang diễn ra' => 'Ưu đãi nông sản đang diễn ra',
        'DEMO-Flash Sale tháng tới' => 'Ưu đãi nông sản sắp bắt đầu',
        'DEMO-Flash Sale rau củ tháng trước' => 'Ưu đãi rau củ theo mùa',
        'DEMO-Flash Sale trái cây cuối tháng' => 'Ưu đãi trái cây theo mùa',
        '[Demo] Mùa trái cây tươi' => 'Mùa trái cây tươi',
        '[Demo] Rau củ giá sốc' => 'Rau củ giá tốt',
        '[Demo] Combo gạo và hạt' => 'Gạo và hạt theo mùa',
    ];
    $nameUpdate = $database->prepare('UPDATE flash_sales SET name = :new_name WHERE name = :old_name');
    foreach ($flashNames as $oldName => $newName) {
        $nameUpdate->execute(['new_name' => $newName, 'old_name' => $oldName]);
        $counts['flash_sales'] = ($counts['flash_sales'] ?? 0) + $nameUpdate->rowCount();
    }
    $flashDescriptionChanged = $database->exec(
        "UPDATE flash_sales
         SET description = CASE
             WHEN description = 'Ưu đãi theo mùa, số lượng có hạn và được cập nhật theo đơn mẫu.'
                 THEN 'Ưu đãi theo mùa, số lượng có hạn.'
             WHEN description = 'Dữ liệu demo giao diện; số đã bán chỉ là bộ đếm mẫu, không tạo đơn hàng.'
                 THEN 'Chương trình có giới hạn suất; giá và số lượng được cập nhật theo thời gian.'
             ELSE description
         END
         WHERE description IN (
             'Ưu đãi theo mùa, số lượng có hạn và được cập nhật theo đơn mẫu.',
             'Dữ liệu demo giao diện; số đã bán chỉ là bộ đếm mẫu, không tạo đơn hàng.'
         )"
    );
    $counts['flash_sales'] = ($counts['flash_sales'] ?? 0) + $flashDescriptionChanged;

    $voucherDescriptionsChanged = $database->exec(
        "UPDATE vouchers SET description = CASE
             WHEN code = 'NONGSAN20' THEN 'Giảm 20.000 đồng.'
             WHEN code = 'CHAOMUNG' THEN 'Giảm giá đơn hàng đầu tiên.'
             WHEN code = 'UUDAI20K' THEN 'Ưu đãi này đã hết hạn.'
             WHEN code = 'UUDAI10K' THEN 'Ưu đãi này đã hết lượt sử dụng.'
             ELSE description
         END
         WHERE code IN ('NONGSAN20', 'CHAOMUNG', 'UUDAI20K', 'UUDAI10K')
            OR description IN (
                'Giảm giá đơn hàng đầu tiên (mẫu).',
                'Giảm 20.000 đồng (mẫu).',
                'Mã mẫu đã hết hạn.',
                'Mã mẫu đã dùng hết lượt.'
            )"
    );
    $counts['vouchers'] = ($counts['vouchers'] ?? 0) + $voucherDescriptionsChanged;

    $contactTextChanged = $database->exec(
        "UPDATE contacts
         SET name = 'Nguyễn Thảo Vy', message = 'Tôi muốn tìm hiểu thêm về nguồn gốc sản phẩm.'
         WHERE name = 'Khách hàng mẫu' OR message = 'Nội dung liên hệ mẫu.'"
    );
    $counts['contacts'] = ($counts['contacts'] ?? 0) + $contactTextChanged;

    $notificationTitlesChanged = $database->exec(
        "UPDATE notifications
         SET title = REPLACE(title, '[DEMO] ', '')
         WHERE title LIKE '[DEMO] %'"
    );
    $counts['notifications'] = ($counts['notifications'] ?? 0) + $notificationTitlesChanged;
    $notificationMessagesChanged = $database->exec(
        "UPDATE notifications SET message = CASE
             WHEN message = 'Tài khoản dữ liệu mẫu đã sẵn sàng.' THEN 'Tài khoản đã sẵn sàng.'
             WHEN message = 'Thông tin mẫu để kiểm tra trạng thái đã đọc và chưa đọc.' THEN 'Thông báo đã được cập nhật.'
             ELSE message
         END
         WHERE message IN (
             'Tài khoản dữ liệu mẫu đã sẵn sàng.',
             'Thông tin mẫu để kiểm tra trạng thái đã đọc và chưa đọc.'
         )"
    );
    $counts['notifications'] = ($counts['notifications'] ?? 0) + $notificationMessagesChanged;

    $receiptSupplierChanged = $database->exec(
        "UPDATE warehouse_receipts SET supplier_name = 'Hợp tác xã và nông trại liên kết'
         WHERE supplier_name IN ('Các nông trại trong danh sách mẫu', 'Các nông trại minh họa')"
    );
    $counts['warehouse_receipts'] = ($counts['warehouse_receipts'] ?? 0) + $receiptSupplierChanged;
    $receiptNotesChanged = $database->exec(
        "UPDATE warehouse_receipts SET notes = CASE
             WHEN notes = 'Phiếu nhập mẫu cho 30 lô hàng.' THEN 'Phiếu nhập hàng theo 30 lô đã đóng gói.'
             WHEN notes IN ('Dữ liệu mẫu', 'Nhập kho dữ liệu mẫu') THEN 'Nhập hàng theo các lô đã đóng gói.'
             ELSE notes
         END
         WHERE notes IN ('Phiếu nhập mẫu cho 30 lô hàng.', 'Dữ liệu mẫu', 'Nhập kho dữ liệu mẫu')"
    );
    $counts['warehouse_receipts'] = ($counts['warehouse_receipts'] ?? 0) + $receiptNotesChanged;

    $reviewChanged = $database->exec(
        "UPDATE reviews SET title = 'Bưởi tươi ngon',
             content = 'Sản phẩm tươi, đóng gói cẩn thận và giao đúng hẹn.'
         WHERE title = 'Sản phẩm mẫu' OR content = 'Đánh giá mẫu cho dữ liệu phát triển.'"
    );
    $counts['reviews'] = ($counts['reviews'] ?? 0) + $reviewChanged;

    $pageContentChanged = $database->exec(
        "UPDATE pages SET content = '<p>Nông Sản Sạch kết nối người tiêu dùng với nông trại và hợp tác xã Việt Nam.</p>'
         WHERE content = '<p>Trang giới thiệu mẫu.</p>'"
    );
    $counts['pages'] = ($counts['pages'] ?? 0) + $pageContentChanged;
    $faqChanged = $database->exec(
        "UPDATE faq_items
         SET answer = REPLACE(answer, 'gửi biểu mẫu tại trang Liên hệ', 'gửi yêu cầu tại trang Liên hệ')
         WHERE answer LIKE '%gửi biểu mẫu tại trang Liên hệ%'"
    );
    $counts['faq_items'] = ($counts['faq_items'] ?? 0) + $faqChanged;

    $auditSeedChanged = $database->exec(
        "UPDATE audit_logs SET details = 'Tạo dữ liệu khởi tạo ban đầu.'
         WHERE details = 'Tạo dữ liệu mẫu ban đầu.'"
    );
    $counts['audit_logs'] = ($counts['audit_logs'] ?? 0) + $auditSeedChanged;
}

try {
    $root = dirname(__DIR__, 3);
    $configPath = $root . DIRECTORY_SEPARATOR . 'scr' . DIRECTORY_SEPARATOR . 'backend'
        . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Không tìm thấy cấu hình ứng dụng.');
    }
    $config = require $configPath;
    $databaseConfig = $config['database'] ?? [];
    $host = strtolower(trim((string) ($databaseConfig['host'] ?? '')));
    if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        || ($config['app']['debug'] ?? false) !== true) {
        throw new RuntimeException('Chỉ chạy với cấu hình DB local và app.debug=true.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $host,
        (int) ($databaseConfig['port'] ?? 3306),
        (string) ($databaseConfig['name'] ?? '')
    );
    $database = new PDO($dsn, (string) ($databaseConfig['username'] ?? ''), (string) ($databaseConfig['password'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $database->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

    require_once $root . DIRECTORY_SEPARATOR . 'scr' . DIRECTORY_SEPARATOR . 'backend'
        . DIRECTORY_SEPARATOR . 'Core' . DIRECTORY_SEPARATOR . 'PaymentRevenueService.php';

    $tables = [
        'audit_logs', 'contacts', 'faq_items', 'farms', 'flash_sales', 'inventory_movements',
        'mail_outbox', 'notifications', 'order_items', 'order_status_history', 'orders',
        'pages', 'payments', 'product_batches', 'products', 'reviews', 'trace_events',
        'users', 'vouchers', 'warehouse_receipts', 'warehouse_receipt_items', 'stock_reservations',
        'flash_sale_items', 'voucher_usages',
    ];
    $tablePlaceholders = implode(',', array_fill(0, count($tables), '?'));
    $engineQuery = $database->prepare(
        'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (' . $tablePlaceholders . ')'
    );
    $engineQuery->execute($tables);
    $engines = [];
    foreach ($engineQuery->fetchAll() as $row) {
        $engines[(string) $row['TABLE_NAME']] = (string) $row['ENGINE'];
    }
    foreach ($tables as $table) {
        if (($engines[$table] ?? null) !== 'InnoDB') {
            throw new RuntimeException("Bảng {$table} chưa dùng InnoDB; không thể bảo đảm transaction.");
        }
    }

    $before = cleanSnapshot($database);
    $database->beginTransaction();
    $plan = cleanBuildPlan($database);
    $counts = [];
    cleanApplyPlan($database, $counts, $plan);
    $after = cleanSnapshot($database);
    if ($before !== $after) {
        throw new RuntimeException('Số liệu đơn hàng, thanh toán, doanh thu, tồn kho hoặc nhật ký đã thay đổi; transaction bị hủy.');
    }
    if ($mode === '--dry-run') {
        $database->rollBack();
        ksort($counts);
        foreach ($counts as $table => $count) {
            if ($count > 0) {
                echo $table . ': ' . $count . " bản ghi/cột sẽ đổi\n";
            }
        }
        echo "Dry run hoàn tất; transaction đã rollback và các tổng số nghiệp vụ không đổi.\n";
        exit(0);
    }

    $database->commit();

    ksort($counts);
    foreach ($counts as $table => $count) {
        if ($count > 0) {
            echo $table . ': ' . $count . " bản ghi/cột đã đổi\n";
        }
    }
    echo "Đã làm sạch dữ liệu; các tổng số nghiệp vụ được giữ nguyên.\n";
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }
    fwrite(STDERR, 'Lỗi: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
