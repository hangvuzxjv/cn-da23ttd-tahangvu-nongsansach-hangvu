<div class="auth-page">
    <section class="auth-shell auth-shell--login" aria-labelledby="authTitle">
        <?php require __DIR__ . '/auth-promo.php'; ?>
        <div class="auth-panel">
            <div class="auth-panel__content">
                <span class="auth-eyebrow">Tài khoản khách hàng</span>
                <h1 class="auth-title" id="authTitle">Chào mừng trở lại</h1>
                <p class="auth-description">Đăng nhập để tiếp tục mua sắm nông sản sạch và theo dõi đơn hàng của bạn.</p>

                <?php foreach ($errors as $error): ?>
                    <?php if (is_scalar($error) && trim((string) $error) !== ''): ?>
                        <div hidden data-app-flash-toast data-toast-type="error"><?= e((string) $error) ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <form method="post" action="<?= e(url('/login')) ?>" data-auth-form>
                    <?= csrf_field() ?>
                    <div class="auth-field">
                        <label class="form-label" for="email">Email</label>
                        <div class="auth-input-shell">
                            <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
                            <input class="form-control auth-input" id="email" name="email" type="email" autocomplete="email" required value="<?= e(old('email')) ?>">
                        </div>
                    </div>
                    <div class="auth-field">
                        <label class="form-label" for="password">Mật khẩu</label>
                        <div class="auth-input-shell">
                            <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                            <input class="form-control auth-input auth-input--password" id="password" name="password" type="password" autocomplete="current-password" required>
                            <button class="auth-password-toggle" type="button" data-password-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
                            </button>
                        </div>
                    </div>
                    <div class="auth-meta">
                        <a href="<?= e(url('/forgot-password')) ?>">Quên mật khẩu?</a>
                    </div>
                    <button class="btn btn-success auth-submit" type="submit">Đăng nhập</button>
                </form>

                <p class="auth-switch">Chưa có tài khoản? <a href="<?= e(url('/register')) ?>">Đăng ký</a></p>
                <?php if (!empty($mailLink)): ?>
                    <div hidden data-app-flash-toast data-toast-type="info"
                         data-toast-action-label="Mở liên kết" data-toast-action-url="<?= e($mailLink) ?>">Liên kết email thử nghiệm (debug)</div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
