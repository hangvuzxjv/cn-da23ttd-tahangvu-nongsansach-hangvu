<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function shippingProvincesAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function shippingProvincesApplyMigration(PDO $database): void
{
    $migration = file_get_contents(
        dirname(__DIR__) . '/database/migrations/20261120_vietnamese_provinces_shipping.sql'
    );
    if (!is_string($migration)) {
        throw new RuntimeException('Could not read the provinces and shipping migration.');
    }
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) {
        $database->exec($statement);
    }
}

$database = inventoryTestDatabase();
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);

try {
    $freeShippingMinimumBefore = $database->query(
        "SELECT setting_value FROM settings WHERE setting_key = 'free_shipping_minimum'"
    )->fetchColumn();

    shippingProvincesApplyMigration($database);
    shippingProvincesApplyMigration($database);

    $freeShippingMinimumAfter = $database->query(
        "SELECT setting_value FROM settings WHERE setting_key = 'free_shipping_minimum'"
    )->fetchColumn();
    shippingProvincesAssert(
        $freeShippingMinimumAfter === $freeShippingMinimumBefore,
        'The existing free-shipping threshold must not change during migration.'
    );

    $activeProvinceCount = (int) $database->query(
        'SELECT COUNT(*) FROM regions WHERE level = 2 AND is_active = 1'
    )->fetchColumn();
    shippingProvincesAssert($activeProvinceCount === 34, 'The address list must contain exactly 34 current provinces.');

    $expectedFees = [
        'mien-bac' => 40000,
        'mien-trung-tay-nguyen' => 35000,
        'mien-nam' => 25000,
    ];
    $feeQuery = $database->query(
        'SELECT parent.slug AS parent_slug, MIN(fee.fee) AS minimum_fee, MAX(fee.fee) AS maximum_fee,
                COUNT(*) AS fee_count
         FROM shipping_fees AS fee
         JOIN regions AS province ON province.id = fee.region_id
         JOIN regions AS parent ON parent.id = province.parent_id
         WHERE province.level = 2 AND province.is_active = 1 AND fee.is_active = 1
         GROUP BY parent.slug'
    );
    $feesByRegion = [];
    foreach ($feeQuery->fetchAll() as $row) {
        $feesByRegion[$row['parent_slug']] = $row;
    }
    foreach ($expectedFees as $parentSlug => $expectedFee) {
        shippingProvincesAssert(
            isset($feesByRegion[$parentSlug])
                && (int) $feesByRegion[$parentSlug]['fee_count'] > 0
                && (int) $feesByRegion[$parentSlug]['minimum_fee'] === $expectedFee
                && (int) $feesByRegion[$parentSlug]['maximum_fee'] === $expectedFee,
            'Every province in ' . $parentSlug . ' must use its configured regional shipping fee.'
        );
    }
    shippingProvincesAssert(
        array_sum(array_map(static fn (array $row): int => (int) $row['fee_count'], $feesByRegion)) === 34,
        'All 34 current provinces must have an active shipping fee.'
    );

    $legacyQuery = $database->prepare(
        'SELECT alias.legacy_region_id, alias.region_id, legacy.name AS stored_legacy_name, current_region.slug AS current_slug
         FROM region_aliases AS alias
         JOIN regions AS legacy ON legacy.id = alias.legacy_region_id
         JOIN regions AS current_region ON current_region.id = alias.region_id
         WHERE legacy.slug = :slug LIMIT 1'
    );
    $legacyQuery->execute(['slug' => 'ben-tre']);
    $legacy = $legacyQuery->fetch();
    shippingProvincesAssert(
        $legacy && (int) $legacy['legacy_region_id'] !== (int) $legacy['region_id']
            && $legacy['current_slug'] === 'vinh-long',
        'The old Bến Tre region must map to current Vĩnh Long.'
    );

    $legacyRegionId = (int) $legacy['legacy_region_id'];
    $currentRegionId = (int) $legacy['region_id'];
    $legacyFeeQuote = (new PricingService($database))->quote([[
        'product_id' => 0,
        'quantity' => 1,
        'unit_price' => '1000',
    ]], $legacyRegionId);
    shippingProvincesAssert(
        (int) $legacyFeeQuote['shipping']['region_id'] === $currentRegionId
            && (int) $legacyFeeQuote['shipping_fee'] === 25000,
        'A quote using the old province ID must use its current province fee.'
    );

    $fallbackRegion = $database->query(
        "SELECT province.id, province.parent_id
         FROM regions AS province
         WHERE province.level = 2 AND province.is_active = 1
           AND province.slug = 'cao-bang' LIMIT 1"
    )->fetch();
    $database->beginTransaction();
    try {
        $database->prepare(
            'UPDATE shipping_fees SET is_active = 0 WHERE region_id IN (:province_id, :parent_id)'
        )->execute([
            'province_id' => (int) $fallbackRegion['id'],
            'parent_id' => (int) $fallbackRegion['parent_id'],
        ]);
        $fallbackQuote = (new PricingService($database))->quote([[
            'product_id' => 0,
            'quantity' => 1,
            'unit_price' => '1000',
        ]], (int) $fallbackRegion['id']);
        shippingProvincesAssert(
            (int) $fallbackQuote['shipping_fee'] === 35000,
            'A province without a configured regional fee must use the default shipping fee.'
        );
    } finally {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
    }

    $unmappedAddressCount = (int) $database->query(
        'SELECT COUNT(*) FROM addresses AS address
         JOIN region_aliases AS alias ON alias.legacy_region_id = address.region_id
         WHERE alias.legacy_region_id <> alias.region_id'
    )->fetchColumn();
    shippingProvincesAssert(
        $unmappedAddressCount === 0,
        'Existing addresses must be moved to their current province IDs during migration.'
    );

    echo "PASS: 34 provinces, regional fees, legacy province mapping, address migration and default fee fallback.\n";
} finally {
    $databaseConnection->setValue(null, null);
}
