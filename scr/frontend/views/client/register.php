<?php
$oldReferralCode = old('referral_code');
$referralValue = is_string($oldReferralCode) && $oldReferralCode !== ''
    ? $oldReferralCode
    : (string) ($referralCode ?? '');
$referralExpanded = $referralValue !== '';
$termsAccepted = old('terms_accepted') === '1';
?>
<div class="auth-page">
    <section class="auth-shell auth-shell--register" aria-labelledby="authTitle">
        <?php require __DIR__ . '/auth-promo.php'; ?>
        <div class="auth-panel">
            <div class="auth-panel__content">
                <span class="auth-eyebrow">Tài khoản khách hàng</span>
                <h1 class="auth-title" id="authTitle">Tạo tài khoản</h1>
                <p class="auth-description">Xác minh tài khoản qua Gmail để mua sắm và nhận ưu đãi thành viên.</p>

                <form method="post" action="<?= e(url('/register')) ?>" novalidate data-auth-form data-register-form>
                    <?= csrf_field() ?>
                    <div class="auth-grid auth-grid--pair">
                        <div class="auth-field<?= isset($errors['name']) ? ' auth-field--invalid' : '' ?>">
                            <label class="form-label" for="name">Họ tên</label>
                            <div class="auth-input-shell">
                                <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"></circle><path d="M4.5 20a7.5 7.5 0 0 1 15 0"></path></svg>
                                <input class="form-control auth-input" id="name" name="name" type="text" autocomplete="name" maxlength="150" required value="<?= e(old('name')) ?>" <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
                            </div>
                            <?php if (isset($errors['name'])): ?><div class="auth-field-error" data-server-error><?= e($errors['name']) ?></div><?php endif; ?>
                            <div class="auth-field-error" data-client-error hidden></div>
                        </div>
                        <div class="auth-field<?= isset($errors['phone']) ? ' auth-field--invalid' : '' ?>">
                            <label class="form-label" for="phone">Số điện thoại</label>
                            <div class="auth-input-shell">
                                <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h3l1.5 4-2 1.5a15 15 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A17 17 0 0 1 5 5.2 2 2 0 0 1 7 3Z"></path></svg>
                                <input class="form-control auth-input" id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" required value="<?= e(old('phone')) ?>" <?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>>
                            </div>
                            <?php if (isset($errors['phone'])): ?><div class="auth-field-error" data-server-error><?= e($errors['phone']) ?></div><?php endif; ?>
                            <div class="auth-field-error" data-client-error hidden></div>
                        </div>
                    </div>

                    <div class="auth-field<?= isset($errors['email']) ? ' auth-field--invalid' : '' ?>">
                        <label class="form-label" for="email">Email Gmail</label>
                        <div class="auth-input-shell">
                            <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
                            <input class="form-control auth-input" id="email" name="email" type="email" autocomplete="email" maxlength="190" placeholder="tenban@gmail.com" required value="<?= e(old('email')) ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <?php if (isset($errors['email'])): ?><div class="auth-field-error" data-server-error><?= e($errors['email']) ?></div><?php endif; ?>
                        <div class="auth-field-error" data-client-error hidden></div>
                    </div>

                    <div class="auth-grid auth-grid--pair">
                        <div class="auth-field<?= isset($errors['password']) ? ' auth-field--invalid' : '' ?>">
                            <label class="form-label" for="password">Mật khẩu</label>
                            <div class="auth-input-shell">
                                <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                                <input class="form-control auth-input auth-input--password" id="password" name="password" type="password" autocomplete="new-password" required <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
                                <button class="auth-password-toggle" type="button" data-password-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
                                </button>
                            </div>
                            <?php if (isset($errors['password'])): ?><div class="auth-field-error" data-server-error><?= e($errors['password']) ?></div><?php endif; ?>
                            <div class="auth-field-error" data-client-error hidden></div>
                            <div class="auth-password-strength" data-password-strength aria-live="polite">
                                <span class="auth-password-strength__label" data-strength-label>Độ mạnh: Chưa nhập</span>
                                <span class="auth-password-strength__bars" aria-hidden="true"><i></i><i></i><i></i></span>
                            </div>
                            <p class="auth-field-hint">Ít nhất 8 ký tự, có chữ và số.</p>
                        </div>
                        <div class="auth-field<?= isset($errors['password_confirmation']) ? ' auth-field--invalid' : '' ?>">
                            <label class="form-label" for="password_confirmation">Nhập lại mật khẩu</label>
                            <div class="auth-input-shell">
                                <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                                <input class="form-control auth-input auth-input--password" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required <?= isset($errors['password_confirmation']) ? 'aria-invalid="true"' : '' ?>>
                                <button class="auth-password-toggle" type="button" data-password-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
                                </button>
                            </div>
                            <?php if (isset($errors['password_confirmation'])): ?><div class="auth-field-error" data-server-error><?= e($errors['password_confirmation']) ?></div><?php endif; ?>
                            <div class="auth-field-error" data-client-error hidden></div>
                        </div>
                    </div>

                    <div class="auth-referral">
                        <button class="auth-referral__toggle" type="button" data-referral-toggle aria-expanded="<?= $referralExpanded ? 'true' : 'false' ?>" aria-controls="referralPanel">Bạn có mã giới thiệu?</button>
                        <div class="auth-referral__panel" id="referralPanel" data-referral-panel<?= $referralExpanded ? '' : ' hidden' ?>>
                            <div class="auth-field<?= isset($errors['referral_code']) ? ' auth-field--invalid' : '' ?>">
                                <label class="form-label" for="referral_code">Mã giới thiệu <span class="text-secondary">(không bắt buộc)</span></label>
                                <div class="auth-input-shell">
                                    <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12 12 20H5a2 2 0 0 1-2-2v-7l8-8h7l2 2v7Z"></path><circle cx="16" cy="8" r="1"></circle></svg>
                                    <input class="form-control auth-input" id="referral_code" name="referral_code" value="<?= e($referralValue) ?>" maxlength="16" autocomplete="off" placeholder="Nhập mã của bạn bè" <?= isset($errors['referral_code']) ? 'aria-invalid="true"' : '' ?>>
                                </div>
                                <?php if (isset($errors['referral_code'])): ?><div class="auth-field-error" data-server-error><?= e($errors['referral_code']) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="auth-terms<?= isset($errors['terms_accepted']) ? ' auth-field--invalid' : '' ?>">
                        <input class="form-check-input" id="terms_accepted" name="terms_accepted" type="checkbox" value="1" required<?= $termsAccepted ? ' checked' : '' ?> <?= isset($errors['terms_accepted']) ? 'aria-invalid="true"' : '' ?>>
                        <label for="terms_accepted">Tôi đồng ý với <a href="<?= e(url('/gioi-thieu')) ?>">điều khoản sử dụng</a> và <a href="<?= e(url('/chinh-sach-bao-mat')) ?>">chính sách bảo mật</a>.</label>
                        <?php if (isset($errors['terms_accepted'])): ?><div class="auth-field-error" data-server-error><?= e($errors['terms_accepted']) ?></div><?php endif; ?>
                        <div class="auth-field-error" data-client-error hidden></div>
                    </div>

                    <?php if (!empty($hasWelcomeVoucher)): ?>
                        <div class="auth-welcome-offer" role="note">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7V4h18v3a3 3 0 0 0 0 6v7H3v-7a3 3 0 0 0 0-6Z"></path><path d="M13 8v1m0 3v1m0 3v1"></path></svg>
                            <span>Thành viên mới nhận voucher chào mừng.</span>
                        </div>
                    <?php endif; ?>

                    <button class="btn btn-success auth-submit" type="submit">Tạo tài khoản</button>
                </form>

                <p class="auth-switch">Đã có tài khoản? <a href="<?= e(url('/login')) ?>">Đăng nhập</a></p>
            </div>
        </div>
    </section>
</div>
