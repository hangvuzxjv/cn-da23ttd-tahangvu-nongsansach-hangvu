<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function passwordResetOtpAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function passwordResetOtpApplyMigration(PDO $database): void
{
    $migration = file_get_contents(
        dirname(__DIR__) . '/database/migrations/20261121_password_reset_email_otp.sql'
    );
    if (!is_string($migration)) {
        throw new RuntimeException('Could not read the password reset OTP migration.');
    }
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) {
        $database->exec($statement);
    }
}

$database = inventoryTestDatabase();
$databaseConnection = new ReflectionProperty(Database::class, 'connection');
$databaseConnection->setValue(null, $database);
passwordResetOtpApplyMigration($database);
passwordResetOtpApplyMigration($database);

$suffix = strtolower(bin2hex(random_bytes(8)));
$userIds = [];
$mailIds = [];

try {
    foreach (['reset-otp-' . $suffix, 'reset-otp-expired-' . $suffix] as $prefix) {
        $database->prepare(
            'INSERT INTO users (name, email, password, role, status, email_verified_at)
             VALUES (:name, :email, :password, \'customer\', \'active\', NULL)'
        )->execute([
            'name' => 'Password Reset OTP Test',
            'email' => $prefix . '@example.com',
            'password' => password_hash('OldPass123', PASSWORD_BCRYPT),
        ]);
        $userIds[] = (int) $database->lastInsertId();
    }

    $service = new RegistrationOtpService($database);
    $userId = $userIds[0];
    $issued = $service->issuePasswordReset($userId);
    passwordResetOtpAssert(
        $issued['status'] === 'issued' && preg_match('/\A[0-9]{6}\z/', (string) $issued['code']) === 1,
        'The password reset OTP must contain exactly six digits.'
    );

    $stored = $database->prepare(
        'SELECT otp_hash, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, expires_at) AS seconds_left
         FROM password_reset_otps WHERE user_id = :user_id'
    );
    $stored->execute(['user_id' => $userId]);
    $storedOtp = $stored->fetch();
    passwordResetOtpAssert(
        password_verify((string) $issued['code'], (string) $storedOtp['otp_hash'])
            && (int) $storedOtp['seconds_left'] <= 600
            && (int) $storedOtp['seconds_left'] >= 595,
        'The password reset OTP must be hashed and expire after ten minutes.'
    );
    passwordResetOtpAssert(
        $service->issuePasswordReset($userId)['status'] === 'cooldown',
        'A password reset OTP resend must be blocked for 60 seconds.'
    );

    $auth = new AuthController();
    $sendOtp = new ReflectionMethod($auth, 'sendPasswordResetOtp');
    $sendOtp->setAccessible(true);
    $mailResult = $sendOtp->invoke(
        $auth,
        $userId,
        (string) $issued['email'],
        'Password Reset OTP Test',
        (string) $issued['code']
    );
    passwordResetOtpAssert(
        $mailResult['accepted'] && $mailResult['queued'],
        'The password reset OTP must use the existing mail service.'
    );
    $mailIds[] = (int) $mailResult['id'];
    $mailQuery = $database->prepare('SELECT text_body FROM mail_outbox WHERE id = :id');
    $mailQuery->execute(['id' => $mailResult['id']]);
    passwordResetOtpAssert(
        str_contains((string) $mailQuery->fetchColumn(), (string) $issued['code']),
        'The reset email must contain the generated OTP.'
    );

    $wrongCode = $issued['code'] === '000000' ? '000001' : '000000';
    for ($attempt = 1; $attempt < 5; $attempt++) {
        passwordResetOtpAssert(
            $service->verifyPasswordReset($userId, $wrongCode) === 'invalid',
            'An incorrect password reset OTP was not counted.'
        );
    }
    passwordResetOtpAssert(
        $service->verifyPasswordReset($userId, $wrongCode) === 'locked',
        'The fifth incorrect password reset OTP must lock verification.'
    );

    $database->prepare(
        'UPDATE password_reset_otps SET last_sent_at = DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 61 SECOND)
         WHERE user_id = :user_id'
    )->execute(['user_id' => $userId]);
    $resent = $service->issuePasswordReset($userId);
    passwordResetOtpAssert($resent['status'] === 'issued', 'A new reset OTP could not be issued after cooldown.');
    passwordResetOtpAssert(
        $service->verifyPasswordReset($userId, (string) $resent['code']) === 'verified',
        'A valid password reset OTP was rejected.'
    );
    $verifiedAt = $database->prepare('SELECT email_verified_at FROM users WHERE id = :id');
    $verifiedAt->execute(['id' => $userId]);
    passwordResetOtpAssert(
        $verifiedAt->fetchColumn() === null,
        'Password reset verification must not verify the account email.'
    );
    $stored->execute(['user_id' => $userId]);
    passwordResetOtpAssert($stored->fetch() === false, 'A verified reset OTP must be consumed.');

    $tokenService = new AccountTokenService($database);
    $token = $tokenService->issuePasswordReset($userId, 10);
    $tokenQuery = $database->prepare(
        'SELECT TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, expires_at)
         FROM password_resets WHERE user_id = :user_id AND used_at IS NULL'
    );
    $tokenQuery->execute(['user_id' => $userId]);
    $tokenLifetime = (int) $tokenQuery->fetchColumn();
    passwordResetOtpAssert(
        $tokenLifetime <= 600 && $tokenLifetime >= 595,
        'A verified OTP must produce a short-lived reset token.'
    );
    passwordResetOtpAssert(
        $tokenService->resetPassword($token, 'NewPass123'),
        'The one-time reset token could not update the password.'
    );
    passwordResetOtpAssert(
        !$tokenService->resetPassword($token, 'AnotherPass123'),
        'A consumed password reset token must not be reusable.'
    );

    $expiredUserId = $userIds[1];
    $expired = $service->issuePasswordReset($expiredUserId);
    $database->prepare(
        'UPDATE password_reset_otps SET expires_at = DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 SECOND)
         WHERE user_id = :user_id'
    )->execute(['user_id' => $expiredUserId]);
    passwordResetOtpAssert(
        $service->verifyPasswordReset($expiredUserId, (string) $expired['code']) === 'expired',
        'An expired password reset OTP was accepted.'
    );

    echo "PASS: hashed reset OTP, expiry, attempt limit, resend cooldown, email verification isolation and one-time reset token.\n";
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
