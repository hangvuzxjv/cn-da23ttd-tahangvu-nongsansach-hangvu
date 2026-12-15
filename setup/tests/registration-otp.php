<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function registrationOtpAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function registrationOtpApplyMigration(PDO $database): void
{
    $migration = file_get_contents(
        dirname(__DIR__) . '/database/migrations/20261120_registration_email_otp.sql'
    );
    if (!is_string($migration)) {
        throw new RuntimeException('Could not read the registration OTP migration.');
    }
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) {
        $database->exec($statement);
    }
}

$database = inventoryTestDatabase();
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
registrationOtpApplyMigration($database);
registrationOtpApplyMigration($database);
$existingUserMaxId = (int) $database->query(
    "SELECT existing_user_max_id FROM registration_otp_migration_state
     WHERE migration_key = 'existing-users-verified-v1'"
)->fetchColumn();
$unverifiedExistingUsers = $database->prepare(
    'SELECT COUNT(*) FROM users WHERE id <= :max_id AND email_verified_at IS NULL'
);
$unverifiedExistingUsers->execute(['max_id' => $existingUserMaxId]);
registrationOtpAssert(
    (int) $unverifiedExistingUsers->fetchColumn() === 0,
    'Accounts present when the migration first runs must be considered verified.'
);
$suffix = strtolower(bin2hex(random_bytes(8)));
$emails = [
    'registration-otp-' . $suffix . '@gmail.com',
    'registration-otp-expired-' . $suffix . '@gmail.com',
];
$userIds = [];
$auth = new AuthController();
$registrationValidator = new ReflectionMethod($auth, 'validateRegistration');
$registrationValidator->setAccessible(true);
$validInput = [
    'name' => 'Kiểm thử OTP',
    'email' => 'registration-otp-validation-' . $suffix . '@gmail.com',
    'phone' => '0900000000',
    'terms_accepted' => '1',
];
registrationOtpAssert(
    !isset($registrationValidator->invoke($auth, $validInput, 'ValidPass123', 'ValidPass123')['email']),
    'A valid Gmail registration address should be accepted.'
);
$missingTermsInput = $validInput;
$missingTermsInput['terms_accepted'] = '';
registrationOtpAssert(
    isset($registrationValidator->invoke($auth, $missingTermsInput, 'ValidPass123', 'ValidPass123')['terms_accepted']),
    'Registration must require terms acceptance.'
);
$nonGmailInput = $validInput;
$nonGmailInput['email'] = 'registration-otp-validation-' . $suffix . '@example.com';
registrationOtpAssert(
    isset($registrationValidator->invoke($auth, $nonGmailInput, 'ValidPass123', 'ValidPass123')['email']),
    'A non-Gmail registration address should be rejected.'
);
$mailIds = [];

try {
    foreach ($emails as $email) {
        $database->prepare(
            'INSERT INTO users (name, email, phone, password, role, status, email_verified_at)
             VALUES (:name, :email, :phone, :password, \'customer\', \'active\', NULL)'
        )->execute([
            'name' => 'Registration OTP Test',
            'email' => $email,
            'phone' => '0900000000',
            'password' => password_hash('ValidPass123', PASSWORD_BCRYPT),
        ]);
        $userIds[] = (int) $database->lastInsertId();
    }
    registrationOtpApplyMigration($database);
    $newUsersRemainUnverified = $database->prepare(
        'SELECT COUNT(*) FROM users
         WHERE id IN (' . implode(',', array_fill(0, count($userIds), '?')) . ')
           AND email_verified_at IS NOT NULL'
    );
    $newUsersRemainUnverified->execute($userIds);
    registrationOtpAssert(
        (int) $newUsersRemainUnverified->fetchColumn() === 0,
        'Rerunning the migration must not verify accounts created after its initial user snapshot.'
    );

    $service = new RegistrationOtpService($database);
    $userId = $userIds[0];
    $issued = $service->issue($userId);
    registrationOtpAssert(
        $issued['status'] === 'issued' && preg_match('/\A[0-9]{6}\z/', (string) $issued['code']) === 1,
        'The registration OTP must contain exactly six digits.'
    );
    $stored = $database->prepare(
        'SELECT otp_hash, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, expires_at) AS seconds_left
         FROM registration_email_otps WHERE user_id = :user_id'
    );
    $stored->execute(['user_id' => $userId]);
    $storedOtp = $stored->fetch();
    registrationOtpAssert(
        password_verify((string) $issued['code'], (string) $storedOtp['otp_hash'])
            && (int) $storedOtp['seconds_left'] <= 600
            && (int) $storedOtp['seconds_left'] >= 595,
        'The OTP must be stored as a hash and expire after ten minutes.'
    );
    $sendRegistrationOtp = new ReflectionMethod($auth, 'sendRegistrationOtp');
    $sendRegistrationOtp->setAccessible(true);
    $mailResult = $sendRegistrationOtp->invoke(
        $auth,
        $userId,
        $emails[0],
        'Registration OTP Test',
        (string) $issued['code']
    );
    registrationOtpAssert(
        $mailResult['accepted'] && $mailResult['queued'],
        'The registration OTP must be handed to the existing mail service.'
    );
    $mailIds[] = (int) $mailResult['id'];
    $mailQuery = $database->prepare('SELECT text_body FROM mail_outbox WHERE id = :id');
    $mailQuery->execute(['id' => $mailResult['id']]);
    registrationOtpAssert(
        str_contains((string) $mailQuery->fetchColumn(), (string) $issued['code']),
        'The email body must contain the generated OTP.'
    );
    $cooldown = $service->issue($userId);
    registrationOtpAssert(
        $cooldown['status'] === 'cooldown'
            && (int) $cooldown['retry_after'] > 0
            && (int) $cooldown['retry_after'] <= 60,
        'A resend must be blocked for 60 seconds.'
    );

    $wrongCode = $issued['code'] === '000000' ? '000001' : '000000';
    for ($attempt = 1; $attempt < 5; $attempt++) {
        registrationOtpAssert($service->verify($userId, $wrongCode) === 'invalid', 'An incorrect OTP was not counted.');
    }
    registrationOtpAssert($service->verify($userId, $wrongCode) === 'locked', 'The fifth incorrect OTP must lock verification.');
    registrationOtpAssert($service->verify($userId, (string) $issued['code']) === 'locked', 'A locked OTP must not verify.');

    $database->prepare(
        'UPDATE registration_email_otps SET last_sent_at = DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 61 SECOND)
         WHERE user_id = :user_id'
    )->execute(['user_id' => $userId]);
    $resent = $service->issue($userId);
    registrationOtpAssert($resent['status'] === 'issued', 'A new OTP could not be issued after the resend delay.');
    $attempts = $database->prepare('SELECT attempts FROM registration_email_otps WHERE user_id = :user_id');
    $attempts->execute(['user_id' => $userId]);
    registrationOtpAssert((int) $attempts->fetchColumn() === 0, 'Resending an OTP must reset failed attempts.');
    registrationOtpAssert($service->verify($userId, (string) $resent['code']) === 'verified', 'A valid resent OTP was rejected.');
    $verified = $database->prepare('SELECT email_verified_at FROM users WHERE id = :id');
    $verified->execute(['id' => $userId]);
    registrationOtpAssert($verified->fetchColumn() !== null, 'Successful OTP verification did not verify the account.');
    $attempts->execute(['user_id' => $userId]);
    registrationOtpAssert($attempts->fetchColumn() === false, 'A verified OTP should be deleted.');

    $expiredUserId = $userIds[1];
    $expired = $service->issue($expiredUserId);
    $database->prepare(
        'UPDATE registration_email_otps SET expires_at = DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 SECOND)
         WHERE user_id = :user_id'
    )->execute(['user_id' => $expiredUserId]);
    registrationOtpAssert($service->verify($expiredUserId, (string) $expired['code']) === 'expired', 'An expired OTP was accepted.');

    echo "PASS: Gmail validation, hashed six-digit OTP, ten-minute expiry, five attempts, resend cooldown and verification.\n";
} finally {
    foreach ($mailIds as $mailId) {
        $database->prepare('DELETE FROM mail_outbox WHERE id = :id')->execute(['id' => $mailId]);
    }
    if ($userIds !== []) {
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $database->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')')->execute($userIds);
    }
    $databaseConnection->setValue(null, null);
}
