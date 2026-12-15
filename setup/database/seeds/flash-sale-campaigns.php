<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This seed is CLI-only.\n");
    exit(1);
}

$mode = $argv[1] ?? '--dry-run';
if (!in_array($mode, ['--dry-run', '--apply-local', '--remove-local'], true)) {
    fwrite(STDERR, "Cách dùng: php setup/database/seeds/flash-sale-campaigns.php [--dry-run|--apply-local|--remove-local]\n");
    exit(2);
}

function flashSaleCampaignSalePrice(int $regularPrice, int $targetDiscount): ?array
{
    if ($regularPrice < 1) {
        return null;
    }

    $minimumSalePrice = intdiv($regularPrice * 60 + 99999, 100000) * 1000;
    $maximumSalePrice = intdiv($regularPrice * 85, 100000) * 1000;
    if ($minimumSalePrice > $maximumSalePrice) {
        return null;
    }

    $targetPrice = (int) round(
        $regularPrice * (100 - $targetDiscount) / 100 / 1000,
        0,
        PHP_ROUND_HALF_UP
    ) * 1000;
    $salePrice = max($minimumSalePrice, min($maximumSalePrice, $targetPrice));
    $discountPercent = (int) round(($regularPrice - $salePrice) * 100 / $regularPrice);

    if ($salePrice < 1000 || $salePrice >= $regularPrice || $discountPercent < 15 || $discountPercent > 40) {
        return null;
    }

    return ['sale_price' => $salePrice, 'discount_percent' => $discountPercent];
}

function flashSaleCampaignAssertCollations(PDO $database): void
{
    $requiredTables = [
        'flash_sales',
        'flash_sale_items',
        'flash_sale_purchases',
        'products',
        'categories',
        'product_images',
        'product_batches',
        'stock_reservations',
        'order_items',
    ];
    $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
    $query = $database->prepare(
        'SELECT TABLE_NAME, TABLE_COLLATION
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (' . $placeholders . ')'
    );
    $query->execute($requiredTables);
    $collations = [];
    foreach ($query->fetchAll() as $row) {
        $row = array_change_key_case($row, CASE_LOWER);
        $collations[$row['table_name']] = $row['table_collation'];
    }

    foreach ($requiredTables as $table) {
        if (($collations[$table] ?? null) !== 'utf8mb4_unicode_ci') {
            throw new RuntimeException("Bảng {$table} chưa dùng utf8mb4_unicode_ci; seed dừng và không đổi schema.");
        }
    }
}

function flashSaleCampaignAssertNoHistory(PDO $database): void
{
    $query = $database->prepare(
        "SELECT COUNT(*)
         FROM flash_sales fs
         WHERE fs.name IN ('Mùa trái cây tươi', 'Rau củ giá tốt', 'Gạo và hạt theo mùa')
           AND (
               EXISTS (
                   SELECT 1
                   FROM flash_sale_items fsi
                   JOIN flash_sale_purchases fsp ON fsp.flash_sale_item_id = fsi.id
                   WHERE fsi.flash_sale_id = fs.id
               )
               OR EXISTS (
                   SELECT 1
                   FROM flash_sale_items fsi
                   JOIN order_items oi ON oi.flash_sale_item_id = fsi.id
                   WHERE fsi.flash_sale_id = fs.id
               )
           )"
    );
    if ((int) $query->fetchColumn() > 0) {
        throw new RuntimeException('Đợt ưu đãi đã có lịch sử mua hàng; từ chối xóa để bảo toàn dữ liệu.');
    }
}

function flashSaleCampaignEligibleProducts(PDO $database): array
{
    return $database->query(
        "SELECT p.id, p.name, c.name AS category_name,
                COALESCE(NULLIF(p.sale_price, 0), p.price) AS regular_price,
                COALESCE(stock.available, 0) AS available_stock,
                EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id) AS has_image
         FROM products p
         JOIN categories c ON c.id = p.category_id
         LEFT JOIN (
             SELECT b.product_id,
                    SUM(GREATEST(0, b.quantity_remaining - COALESCE(r.reserved, 0))) AS available
             FROM product_batches b
             LEFT JOIN (
                 SELECT batch_id, SUM(quantity) AS reserved
                 FROM stock_reservations
                 WHERE status = 'reserved' AND expires_at > NOW()
                 GROUP BY batch_id
             ) r ON r.batch_id = b.id
             WHERE b.status = 'selling'
               AND b.inspection_result <> 'failed'
               AND (b.expires_at IS NULL OR b.expires_at >= CURDATE())
             GROUP BY b.product_id
         ) stock ON stock.product_id = p.id
         WHERE p.status = 'active'
           AND p.deleted_at IS NULL
           AND COALESCE(NULLIF(p.sale_price, 0), p.price) > 0
           AND COALESCE(stock.available, 0) >= 5
         ORDER BY has_image DESC, available_stock DESC, p.id"
    )->fetchAll();
}

function flashSaleCampaignBuildPlan(array $products): array
{
    $campaigns = [
        ['name' => 'Mùa trái cây tươi', 'items' => 8, 'status' => 'active', 'categories' => ['Trái cây']],
        ['name' => 'Rau củ giá tốt', 'items' => 6, 'status' => 'scheduled', 'categories' => ['Rau ăn lá', 'Rau củ quả', 'Củ và thân củ']],
        ['name' => 'Gạo và hạt theo mùa', 'items' => 3, 'status' => 'ended', 'categories' => ['Gạo ngũ cốc và đậu hạt', 'Nấm và hạt']],
    ];
    $quotaTargets = [20, 35, 50, 40, 25, 30, 45, 50, 30, 20, 40, 50, 25, 35, 45, 30, 50];
    $discountTargets = [15, 20, 25, 30, 35, 40, 20, 30, 15, 25, 35, 40, 20, 30, 15, 25, 40];
    $soldPercentages = [0, 30, 60, 85, 0, 30, 60, 100, 0, 30, 60, 85, 0, 30, 30, 60, 85];
    $usableProducts = array_values(array_filter(
        $products,
        static fn (array $product): bool => flashSaleCampaignSalePrice(
            (int) round((float) $product['regular_price']),
            20
        ) !== null
    ));
    $selectedProducts = array_fill(0, count($campaigns), []);
    $usedProducts = [];

    foreach ($campaigns as $campaignIndex => $campaign) {
        foreach ($usableProducts as $product) {
            $productId = (int) $product['id'];
            if (count($selectedProducts[$campaignIndex]) >= $campaign['items']) {
                break;
            }
            if (!isset($usedProducts[$productId])
                && in_array($product['category_name'], $campaign['categories'], true)) {
                $selectedProducts[$campaignIndex][] = $product;
                $usedProducts[$productId] = true;
            }
        }
    }

    foreach ($campaigns as $campaignIndex => $campaign) {
        foreach ($usableProducts as $product) {
            if (count($selectedProducts[$campaignIndex]) >= $campaign['items']) {
                break;
            }
            $productId = (int) $product['id'];
            if (!isset($usedProducts[$productId])) {
                $selectedProducts[$campaignIndex][] = $product;
                $usedProducts[$productId] = true;
            }
        }
        if (count($selectedProducts[$campaignIndex]) !== $campaign['items']) {
            throw new RuntimeException(
                'Đợt ' . $campaign['name'] . ' cần ' . $campaign['items'] . ' sản phẩm; chỉ có '
                . count($selectedProducts[$campaignIndex]) . ' sản phẩm đủ tồn và giá phù hợp.'
            );
        }
    }

    $plan = [];
    $itemIndex = 0;
    foreach ($campaigns as $campaignIndex => $campaign) {
        $items = [];
        foreach ($selectedProducts[$campaignIndex] as $product) {
            $index = $itemIndex++;
            $quota = min($quotaTargets[$index], (int) $product['available_stock']);
            $regularPrice = (int) round((float) $product['regular_price']);
            $pricing = flashSaleCampaignSalePrice($regularPrice, $discountTargets[$index]);
            $sold = $soldPercentages[$index] === 100
                ? $quota
                : min($quota - 1, (int) round($quota * $soldPercentages[$index] / 100));
            $items[] = [
                'product_id' => (int) $product['id'],
                'product_name' => $product['name'],
                'regular_price' => $regularPrice,
                'sale_price' => $pricing['sale_price'],
                'discount_percent' => $pricing['discount_percent'],
                'quota' => $quota,
                'sold_quantity' => $sold,
            ];
        }
        $plan[] = ['campaign' => $campaign, 'items' => $items];
    }

    return $plan;
}

function flashSaleCampaignPrintSummary(PDO $database): void
{
    $query = $database->query(
        "SELECT fs.name AS campaign_name,
                DATE_FORMAT(fs.starts_at, '%Y-%m-%d %H:%i') AS starts_at,
                DATE_FORMAT(fs.ends_at, '%Y-%m-%d %H:%i') AS ends_at,
                p.name AS product_name,
                COALESCE(NULLIF(p.sale_price, 0), p.price) AS regular_price,
                fsi.sale_price,
                ROUND((COALESCE(NULLIF(p.sale_price, 0), p.price) - fsi.sale_price)
                      * 100 / COALESCE(NULLIF(p.sale_price, 0), p.price)) AS discount_percent,
                fsi.quota, fsi.sold_quantity
         FROM flash_sales fs
         JOIN flash_sale_items fsi ON fsi.flash_sale_id = fs.id
         JOIN products p ON p.id = fsi.product_id
         WHERE fs.name IN ('Mùa trái cây tươi', 'Rau củ giá tốt', 'Gạo và hạt theo mùa')
         ORDER BY CASE fs.name
                    WHEN 'Mùa trái cây tươi' THEN 1
                    WHEN 'Rau củ giá tốt' THEN 2
                    ELSE 3
                  END, fsi.sort_order, fsi.id"
    );

    echo "| Chương trình | Thời gian (VN) | Sản phẩm | Giá gốc | Giá Flash Sale | Giảm | Suất | Đã bán |\n";
    echo "|---|---|---|---:|---:|---:|---:|---:|\n";
    foreach ($query->fetchAll() as $row) {
        $row = array_change_key_case($row, CASE_LOWER);
        $campaign = str_replace('|', '\\|', $row['campaign_name']);
        $product = str_replace(["\r", "\n", '|'], ['', ' ', '\\|'], $row['product_name']);
        $time = $row['starts_at'] . ' – ' . $row['ends_at'];
        printf(
            "| %s | %s | %s | %s ₫ | %s ₫ | %s%% | %d | %d |\n",
            $campaign,
            $time,
            $product,
            number_format((float) $row['regular_price'], 0, ',', '.'),
            number_format((float) $row['sale_price'], 0, ',', '.'),
            (int) $row['discount_percent'],
            (int) $row['quota'],
            (int) $row['sold_quantity']
        );
    }
}

try {
    $configPath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'scr'
        . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'config'
        . DIRECTORY_SEPARATOR . 'config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Không tìm thấy cấu hình ứng dụng tại ' . $configPath);
    }

    $config = require $configPath;
    $databaseConfig = $config['database'] ?? [];
    $host = strtolower(trim((string) ($databaseConfig['host'] ?? '')));
    $debugEnabled = (bool) ($config['app']['debug'] ?? false);
    if (!in_array($host, ['localhost', '127.0.0.1', '::1'], true) || !$debugEnabled) {
        throw new RuntimeException('Chỉ chạy với cấu hình DB loopback và app.debug=true của môi trường local.');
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
    $database->exec("SET SESSION time_zone = '+07:00'");
    flashSaleCampaignAssertCollations($database);

    if ($mode === '--remove-local') {
        $database->beginTransaction();
        flashSaleCampaignAssertNoHistory($database);
        $delete = $database->prepare(
            "DELETE FROM flash_sales
             WHERE name IN ('Mùa trái cây tươi', 'Rau củ giá tốt', 'Gạo và hạt theo mùa')"
        );
        $delete->execute();
        $removed = $delete->rowCount();
        $database->commit();
        echo "Đã xóa {$removed} chương trình (chỉ xóa khi chưa có lịch sử mua hàng).\n";
        exit(0);
    }

    if ($mode === '--apply-local') {
        $database->beginTransaction();
    }
    $plan = flashSaleCampaignBuildPlan(flashSaleCampaignEligibleProducts($database));

    if ($mode === '--dry-run') {
        $itemCount = array_sum(array_column(array_column($plan, 'campaign'), 'items'));
        echo "Chạy thử: đủ {$itemCount} sản phẩm phù hợp; không ghi dữ liệu.\n";
        echo "Tạo chiến dịch local bằng: php setup/database/seeds/flash-sale-campaigns.php --apply-local\n";
        exit(0);
    }

    flashSaleCampaignAssertNoHistory($database);
    $database->exec(
        "DELETE FROM flash_sales
         WHERE name IN ('Mùa trái cây tươi', 'Rau củ giá tốt', 'Gạo và hạt theo mùa')"
    );

    foreach ($plan as $campaignIndex => $group) {
        $dateExpressions = match ($campaignIndex) {
            0 => ['DATE_SUB(NOW(), INTERVAL 1 HOUR)', 'DATE_ADD(NOW(), INTERVAL 5 HOUR)'],
            1 => ['DATE_ADD(NOW(), INTERVAL 20 HOUR)', 'DATE_ADD(NOW(), INTERVAL 26 HOUR)'],
            default => ['DATE_SUB(NOW(), INTERVAL 2 DAY)', 'DATE_SUB(NOW(), INTERVAL 1 DAY)'],
        };
        $insertCampaign = $database->prepare(
            'INSERT INTO flash_sales (name, description, starts_at, ends_at, status)
             VALUES (:name, :description, ' . $dateExpressions[0] . ', ' . $dateExpressions[1] . ', :status)'
        );
        $insertCampaign->execute([
            'name' => $group['campaign']['name'],
            'description' => 'Chương trình có giới hạn suất; giá và số lượng được cập nhật theo thời gian.',
            'status' => $group['campaign']['status'],
        ]);
        $campaignId = (int) $database->lastInsertId();
        $insertItem = $database->prepare(
            'INSERT INTO flash_sale_items
                (flash_sale_id, product_id, sale_price, quota, sold_quantity, per_user_limit, sort_order)
             VALUES (:campaign_id, :product_id, :sale_price, :quota, :sold_quantity, :per_user_limit, :sort_order)'
        );
        foreach ($group['items'] as $sortOrder => $item) {
            $insertItem->execute([
                'campaign_id' => $campaignId,
                'product_id' => $item['product_id'],
                'sale_price' => $item['sale_price'],
                'quota' => $item['quota'],
                'sold_quantity' => $item['sold_quantity'],
                'per_user_limit' => min(5, $item['quota']),
                'sort_order' => $sortOrder + 1,
            ]);
        }
    }

    flashSaleCampaignPrintSummary($database);
    $database->commit();
    echo "Tồn kho/lô, đơn hàng, suất giữ chỗ và flash_sale_purchases không bị thay đổi.\n";
    echo "Gỡ chương trình local bằng: php setup/database/seeds/flash-sale-campaigns.php --remove-local\n";
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }
    fwrite(STDERR, 'Lỗi: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
