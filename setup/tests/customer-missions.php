<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function customerMissionAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function customerMissionRunSqlFile(PDO $database, string $path): void
{
    $sql = file_get_contents($path);
    if (!is_string($sql)) {
        throw new RuntimeException('Could not read migration: ' . basename($path));
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (explode(';', (string) $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $database->exec($statement);
        }
    }
}

function customerMissionCreateUser(PDO $database, string $label, string $phone, string $role = 'customer'): int
{
    $database->prepare(
        'INSERT INTO users (name, email, phone, password, role, status, email_verified_at)
         VALUES (:name, :email, :phone, :password, :role, \'active\', NOW())'
    )->execute([
        'name' => 'Mission ' . $label,
        'email' => 'mission-' . bin2hex(random_bytes(8)) . '@example.test',
        'phone' => $phone,
        'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
        'role' => $role,
    ]);
    return (int) $database->lastInsertId();
}

function customerMissionCreateOrder(PDO $database, int $userId, string $suffix, int $subtotal): int
{
    $database->prepare(
        "INSERT INTO orders
            (user_id, order_no, status, payment_status, recipient_name, recipient_phone,
             shipping_address, subtotal, shipping_fee, discount_amount, total_amount)
         VALUES (:user_id, :order_no, 'completed', 'paid', 'Mission Test', '0900000000',
                 'Mission test address', :subtotal, 0, 0, :total)"
    )->execute([
        'user_id' => $userId,
        'order_no' => 'MISSION-' . $suffix . '-' . bin2hex(random_bytes(4)),
        'subtotal' => $subtotal,
        'total' => $subtotal,
    ]);
    return (int) $database->lastInsertId();
}

$database = inventoryTestDatabase();
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
$suffix = strtoupper(bin2hex(random_bytes(5)));
$userIds = [];
$orderIds = [];
$voucherIds = [];
$passed = [];

try {
    foreach ([
        '20261102_product_reviews_engagement.sql',
        '20261117_voucher_wallet.sql',
        '20261121_customer_missions.sql',
    ] as $migration) {
        $path = __DIR__ . '/../database/migrations/' . $migration;
        customerMissionRunSqlFile($database, $path);
        customerMissionRunSqlFile($database, $path);
    }
    customerMissionAssert(
        (int) $database->query(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name IN ('customer_referral_codes','customer_referrals','customer_mission_rewards')"
        )->fetchColumn() === 3,
        'Mission migration should safely apply twice.'
    );
    $passed[] = 'repeat-safe review, voucher wallet, and mission migrations';

    $suffixPhone = (string) random_int(1000000, 9999999);
    $reviewCustomer = customerMissionCreateUser($database, 'reviewer', '091' . $suffixPhone . '01');
    $referrer = customerMissionCreateUser($database, 'referrer', '092' . $suffixPhone . '02');
    $referred = customerMissionCreateUser($database, 'referred', '093' . $suffixPhone . '03');
    $admin = customerMissionCreateUser($database, 'admin', '094' . $suffixPhone . '04', 'admin');
    array_push($userIds, $reviewCustomer, $referrer, $referred, $admin);

    $productId = (int) $database->query(
        "SELECT id FROM products WHERE status = 'active' AND deleted_at IS NULL ORDER BY id LIMIT 1"
    )->fetchColumn();
    customerMissionAssert($productId > 0, 'A seeded active product is required for review reward coverage.');

    $reviewOrderId = customerMissionCreateOrder($database, $reviewCustomer, $suffix, 500000);
    $orderIds[] = $reviewOrderId;
    $database->prepare(
        "INSERT INTO reviews (user_id, product_id, order_id, rating, content, status)
         VALUES (:user_id, :product_id, :order_id, 5, 'Mission test review', 'pending')"
    )->execute([
        'user_id' => $reviewCustomer,
        'product_id' => $productId,
        'order_id' => $reviewOrderId,
    ]);
    $reviewId = (int) $database->lastInsertId();

    $service = new CustomerMissionService($database);
    $code = $service->dashboard($referrer)['referral']['code'];
    $samePhoneRejected = false;
    try {
        $service->validateReferralCode($code, '092' . $suffixPhone . '02');
    } catch (InvalidArgumentException) {
        $samePhoneRejected = true;
    }
    customerMissionAssert($samePhoneRejected, 'A customer must not use their own referral code.');
    $service->attachReferrer($referred, $code);
    $database->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id')
        ->execute(['id' => $referred]);

    (new CustomerEngagementService($database))->setReviewStatus($reviewId, $admin, 'published');
    $service->rewardApprovedReview($reviewId);
    $service->rewardDeliveredOrderSafely($reviewOrderId);
    $service->rewardDeliveredOrderSafely($reviewOrderId);

    $referralOrderId = customerMissionCreateOrder($database, $referred, $suffix, 250000);
    $orderIds[] = $referralOrderId;
    $service->rewardDeliveredOrderSafely($referralOrderId);
    $service->rewardDeliveredOrderSafely($referralOrderId);

    $rewardCounts = $database->prepare(
        'SELECT mission_code, COUNT(*) AS reward_count
         FROM customer_mission_rewards WHERE user_id = :user_id GROUP BY mission_code'
    );
    $rewardCounts->execute(['user_id' => $reviewCustomer]);
    $customerRewards = [];
    foreach ($rewardCounts->fetchAll() as $row) {
        $customerRewards[$row['mission_code']] = (int) $row['reward_count'];
    }
    customerMissionAssert(($customerRewards['review'] ?? 0) === 1, 'An approved review should reward exactly once.');
    customerMissionAssert(($customerRewards['monthly_spend'] ?? 0) === 1, 'The monthly threshold should reward at most once.');

    $referralStatus = $database->prepare(
        "SELECT status FROM customer_referrals WHERE referred_user_id = :user_id"
    );
    $referralStatus->execute(['user_id' => $referred]);
    customerMissionAssert($referralStatus->fetchColumn() === 'rewarded', 'A qualifying delivered referral should be completed.');
    $referralRows = $database->prepare(
        "SELECT COUNT(*) FROM customer_mission_rewards
         WHERE mission_code = 'referral' AND user_id IN (:referrer_id, :referred_id)"
    );
    $referralRows->execute(['referrer_id' => $referrer, 'referred_id' => $referred]);
    customerMissionAssert((int) $referralRows->fetchColumn() === 2, 'Both referral participants should receive one reward.');
    $passed[] = 'approved-review, monthly-spend, referral rewards, and idempotency';

    $voucherQuery = $database->prepare(
        'SELECT reward.voucher_id
         FROM customer_mission_rewards reward
         JOIN user_vouchers wallet ON wallet.voucher_id = reward.voucher_id
             AND wallet.user_id = reward.user_id
         WHERE reward.user_id IN (:reviewer, :referrer, :referred)'
    );
    $voucherQuery->execute([
        'reviewer' => $reviewCustomer,
        'referrer' => $referrer,
        'referred' => $referred,
    ]);
    $voucherIds = array_map('intval', $voucherQuery->fetchAll(PDO::FETCH_COLUMN));
    customerMissionAssert(count($voucherIds) === 4, 'Review, monthly, and both referral rewards should have distinct vouchers.');
    $notifications = $database->prepare(
        "SELECT COUNT(*) FROM notifications
         WHERE user_id IN (:reviewer, :referrer, :referred) AND title = 'Bạn nhận được voucher'"
    );
    $notifications->execute([
        'reviewer' => $reviewCustomer,
        'referrer' => $referrer,
        'referred' => $referred,
    ]);
    customerMissionAssert((int) $notifications->fetchColumn() === 4, 'Each earned voucher should notify its recipient.');
    $passed[] = 'each reward is held in the customer voucher wallet and notifies its recipient';
} finally {
    if ($userIds !== []) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $query = $database->prepare(
            'SELECT voucher_id FROM customer_mission_rewards WHERE user_id IN (' . $placeholders . ')'
        );
        $query->execute($userIds);
        $voucherIds = array_values(array_unique(array_merge(
            $voucherIds,
            array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN))
        )));
    }
    if ($orderIds !== []) {
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $database->prepare('DELETE FROM orders WHERE id IN (' . $placeholders . ')')->execute($orderIds);
    }
    if ($userIds !== []) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $database->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')')->execute($userIds);
    }
    if ($voucherIds !== []) {
        $placeholders = implode(',', array_fill(0, count($voucherIds), '?'));
        $database->prepare('DELETE FROM vouchers WHERE id IN (' . $placeholders . ')')->execute($voucherIds);
    }
}

foreach ($passed as $case) {
    echo '[PASS] ' . $case . PHP_EOL;
}
echo 'Customer mission tests passed.' . PHP_EOL;
