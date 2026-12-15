<?php
$voucherStatuses = [
    'inactive' => ['Tạm tắt', 'secondary'],
    'upcoming' => ['Chưa bắt đầu', 'info'],
    'running' => ['Đang chạy', 'success'],
    'expired' => ['Hết hạn', 'dark'],
    'exhausted' => ['Hết lượt', 'warning'],
];
$voucherAudiences = [
    'code' => 'Nhập mã',
    'public' => 'Kho công khai',
    'targeted' => 'Chỉ người được tặng',
];
$formatVoucherMoney = static fn (mixed $amount): string => number_format((float) $amount, 0, ',', '.') . ' đ';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h2 mb-1">Quản lý voucher</h1>
        <p class="text-muted mb-0">Tìm, theo dõi và chỉnh sửa mã giảm giá.</p>
    </div>
    <?php if ($canManage): ?>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-success" href="<?= e(url('/admin/vouchers/missions')) ?>">Thưởng nhiệm vụ</a>
            <a class="btn btn-success" href="<?= e(url('/admin/vouchers/create')) ?>">Tạo voucher</a>
        </div>
    <?php endif; ?>
</div>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form class="card card-body mb-3" method="get" action="<?= e(url('/admin/vouchers')) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="voucher-search">Tìm theo mã</label>
            <input class="form-control" id="voucher-search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nhập mã voucher">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="voucher-status-filter">Lọc theo trạng thái</label>
            <select class="form-select" id="voucher-status-filter" name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($voucherStatuses as $key => [$label]): ?>
                    <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="voucher-audience-filter">Lọc theo đối tượng</label>
            <select class="form-select" id="voucher-audience-filter" name="audience">
                <option value="">Tất cả đối tượng</option>
                <?php foreach ($voucherAudiences as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $filters['audience'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Lọc</button>
            <a class="btn btn-outline-secondary" href="<?= e(url('/admin/vouchers')) ?>">Xóa lọc</a>
        </div>
    </div>
</form>
<div class="text-muted small mb-2">Tìm thấy <?= number_format((int) $total) ?> voucher.</div>
<div class="card">
    <div class="table-responsive voucher-table-wrap">
        <table class="table table-hover align-middle mb-0 voucher-table">
            <colgroup>
                <col style="width: 20%">
                <col style="width: 16%">
                <col style="width: 16%">
                <col style="width: 10%">
                <col style="width: 11%">
                <col style="width: 10%">
                <col style="width: 10rem">
            </colgroup>
            <thead class="table-light">
            <tr>
                <th>Mã voucher</th>
                <th>Mức giảm & điều kiện</th>
                <th>Hiệu lực</th>
                <th>Lượt sử dụng</th>
                <th>Đối tượng</th>
                <th>Trạng thái</th>
                <th class="voucher-actions-heading text-end"><span class="visually-hidden">Thao tác</span></th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$vouchers): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Không tìm thấy voucher phù hợp.</td></tr>
            <?php endif; ?>
            <?php foreach ($vouchers as $voucher): ?>
                <?php [$statusLabel, $statusColor] = $voucherStatuses[$voucher['computed_status']] ?? ['Không xác định', 'secondary']; ?>
                <?php
                $description = trim((string) ($voucher['description'] ?? ''));
                $usedCount = max(0, (int) $voucher['used_count']);
                $usageLimit = $voucher['usage_limit'] === null ? null : max(0, (int) $voucher['usage_limit']);
                $usagePercentage = $usageLimit === null
                    ? 0
                    : ($usageLimit > 0 ? min(100, (int) round($usedCount / $usageLimit * 100)) : 100);
                $usageLabel = $usageLimit === null ? '∞' : number_format($usageLimit);
                ?>
                <tr class="<?= $voucher['computed_status'] === 'expired' ? 'voucher-row--expired' : '' ?>">
                    <td>
                        <div class="voucher-code-line">
                            <code class="voucher-code fw-semibold" title="<?= e($voucher['code']) ?>"><?= e($voucher['code']) ?></code>
                            <?php if (!empty($voucher['is_auto_generated'])): ?><span class="badge text-bg-info">Tự động</span><?php endif; ?>
                        </div>
                        <span class="voucher-description" title="<?= e($description) ?>"><?= e($description !== '' ? $description : '—') ?></span>
                    </td>
                    <td>
                        <span class="voucher-discount-primary">
                        <?php if ($voucher['discount_type'] === 'shipping'): ?>
                            Miễn phí vận chuyển
                        <?php elseif ($voucher['discount_type'] === 'percent'): ?>
                            Giảm <?= e(number_format((float) $voucher['discount_value'], 0, ',', '.')) ?>%<?php if ($voucher['maximum_discount'] !== null): ?>, tối đa <?= e($formatVoucherMoney($voucher['maximum_discount'])) ?><?php endif; ?>
                        <?php else: ?>
                            Giảm <?= e($formatVoucherMoney($voucher['discount_value'])) ?>
                        <?php endif; ?>
                        </span>
                        <span class="voucher-discount-condition"><?= (float) $voucher['minimum_order'] > 0 ? 'Đơn từ ' . e($formatVoucherMoney($voucher['minimum_order'])) : 'Không yêu cầu điều kiện đơn hàng' ?></span>
                    </td>
                    <td class="text-nowrap">
                        <?= e(date('d/m/Y H:i', strtotime($voucher['starts_at']))) ?><br>
                        <span class="text-muted">đến <?= e(date('d/m/Y H:i', strtotime($voucher['ends_at']))) ?></span>
                    </td>
                    <td>
                        <div class="voucher-usage">
                            <span class="voucher-usage__count"><?= number_format($usedCount) ?> / <?= e($usageLabel) ?></span>
                            <div class="voucher-usage__track" role="progressbar"
                                 aria-label="<?= e($usageLimit === null ? 'Đã dùng ' . number_format($usedCount) . ' lượt, không giới hạn' : 'Đã dùng ' . number_format($usedCount) . ' trên ' . number_format($usageLimit) . ' lượt') ?>"
                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $usagePercentage ?>">
                                <span class="voucher-usage__fill" style="width: <?= $usagePercentage ?>%"></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e($voucherAudiences[$voucher['audience']] ?? 'Không xác định') ?></td>
                    <td><span class="badge text-bg-<?= e($statusColor) ?>"><?= e($statusLabel) ?></span></td>
                    <td class="voucher-actions-cell">
                        <div class="voucher-row-actions">
                            <a class="btn btn-outline-primary admin-table-action-btn" href="<?= e(url('/admin/vouchers/' . $voucher['id'] . '/edit')) ?>" title="Sửa voucher <?= e($voucher['code']) ?>" aria-label="Sửa voucher <?= e($voucher['code']) ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10z"/></svg>
                            </a>
                            <?php if ($canManage): ?>
                                <form method="post" action="<?= e(url('/admin/vouchers/' . $voucher['id'] . '/toggle')) ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-outline-secondary admin-table-action-btn" type="submit"
                                            title="<?= $voucher['status'] === 'active' ? 'Tắt' : 'Bật' ?> voucher"
                                            aria-label="<?= $voucher['status'] === 'active' ? 'Tắt' : 'Bật' ?> voucher <?= e($voucher['code']) ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v9"/><path d="M6.2 6.2a8 8 0 1 0 11.6 0"/></svg>
                                    </button>
                                </form>
                                <?php if (!(int) $voucher['has_ever_been_used'] && $usedCount === 0): ?>
                                    <form method="post" action="<?= e(url('/admin/vouchers/' . $voucher['id'] . '/delete')) ?>" data-confirm="Xóa voucher chưa từng được sử dụng?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-outline-danger admin-table-action-btn" type="submit" title="Xóa voucher" aria-label="Xóa voucher <?= e($voucher['code']) ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-outline-danger admin-table-action-btn" type="button" disabled title="Voucher đã được sử dụng, chỉ có thể tắt." aria-label="Không thể xóa voucher <?= e($voucher['code']) ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    </button>
                                <?php endif; ?>
                                <?php $actionsMenuId = 'voucher-actions-' . (int) $voucher['id']; ?>
                                <div class="voucher-actions-menu">
                                    <button class="btn btn-outline-secondary admin-table-action-btn voucher-actions-toggle" type="button" title="Thao tác khác" aria-label="Thao tác khác với voucher <?= e($voucher['code']) ?>" aria-controls="<?= e($actionsMenuId) ?>" aria-expanded="false" data-voucher-menu-toggle>⋯</button>
                                    <div class="voucher-actions-dropdown" id="<?= e($actionsMenuId) ?>" hidden>
                                        <?php if ($voucher['audience'] === 'targeted'): ?>
                                            <a class="voucher-actions-dropdown__item" href="<?= e(url('/admin/vouchers/' . $voucher['id'] . '/gift')) ?>">Tặng voucher</a>
                                        <?php endif; ?>
                                        <form class="voucher-actions-dropdown__form" method="post" action="<?= e(url('/admin/vouchers/' . $voucher['id'] . '/duplicate')) ?>">
                                            <?= csrf_field() ?>
                                            <button class="voucher-actions-dropdown__item" type="submit">Nhân bản</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include FRONTEND_PATH . '/views/admin/_pagination.php'; ?>
<script src="<?= e(asset('/js/voucher-actions.js')) ?>" defer></script>
