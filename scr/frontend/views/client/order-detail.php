<?php $statusLabels = ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','processing'=>'Đang đóng gói','shipping'=>'Đang giao','completed'=>'Đã giao','cancelled'=>'Đã hủy','refunded'=>'Hoàn trả','delivery_failed'=>'Giao hàng không thành công']; ?>
<?php $statusLabel = $order['status'] === 'pending' && $order['payment_status'] === 'pending'
    ? (($order['payment']['method'] ?? '') === 'vnpay' && ($order['payment']['status'] ?? '') === 'failed'
        ? 'Thanh toán không thành công/đã hủy'
        : (($order['payment']['method'] ?? '') === 'bank_transfer' ? 'Chờ xác nhận thanh toán' : 'Chờ thanh toán'))
    : ($statusLabels[$order['status']] ?? $order['status']); ?>
<?php $statusTone = in_array($order['status'], ['completed'], true) ? 'success' : (in_array($order['status'], ['cancelled', 'refunded', 'delivery_failed'], true) ? 'danger' : (in_array($order['status'], ['pending', 'confirmed', 'processing'], true) ? 'warning' : 'neutral')); ?>
<?php $activeAccountTab = 'orders'; ?>
<div class="client-account-layout">
    <aside class="client-account-layout__sidebar">
        <?php include FRONTEND_PATH . '/views/client/_account-navigation.php'; ?>
    </aside>
    <div class="client-account-layout__content">
<header class="page-heading">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Trang chủ</a></li><li class="breadcrumb-item"><a href="<?= e(url('/tai-khoan/don-hang')) ?>">Đơn hàng của tôi</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($order['order_no']) ?></li></ol></nav>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div><h1 class="h2 mb-1">Đơn <?= e($order['order_no']) ?></h1><span class="status-badge status-badge--<?= $statusTone ?>"><?= e($statusLabel) ?></span></div>
    <a class="btn btn-outline-secondary" href="<?= e(url('/tai-khoan/don-hang')) ?>">Danh sách đơn</a>
</div></header>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($order['status'] === 'pending' && $order['payment_status'] === 'pending' && ($order['payment']['method'] ?? '') === 'vnpay' && ($order['payment']['status'] ?? '') === 'failed'): ?><div class="alert alert-warning"><strong>Thanh toán không thành công hoặc đã bị hủy.</strong> Đơn hàng chưa được thanh toán; bạn có thể thử lại qua VNPay.</div><?php endif; ?>
<?php if ($order['status'] === 'delivery_failed'): ?><div class="alert alert-danger"><strong>Giao hàng không thành công.</strong><?php if (!empty($deliveryFailure)): ?> Lý do: <?= e(OrderService::DELIVERY_FAILURE_REASONS[$deliveryFailure['reason']] ?? $deliveryFailure['reason']) ?>.<?php if (!empty($deliveryFailure['note'])): ?> <?= e($deliveryFailure['note']) ?><?php endif; ?><?php endif; ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4"><div class="card-header"><h2 class="h5 mb-0">Sản phẩm</h2></div><div class="card-body">
            <?php foreach ($items as $item): ?><div class="d-flex justify-content-between gap-3 border-bottom py-2">
                <div class="d-flex align-items-start gap-2">
                    <img src="<?= e(asset($item['image_url'] ?: '/public/images/no-image.svg')) ?>"<?= product_image_fallback_attributes() ?> alt="<?= e($item['product_name']) ?>" width="56" height="56" class="rounded object-fit-cover flex-shrink-0">
                    <div><?php if (!empty($item['flash_sale_item_id'])): ?><span class="badge text-bg-danger">Flash Sale</span> <?php endif; ?><strong><?= e($item['product_name']) ?></strong> · <?= e($item['unit']) ?>
                        <div class="small text-secondary"><?= (int) $item['quantity'] ?> × <?= number_format((float) $item['unit_price'], 0, ',', '.') ?> ₫</div>
                        <?php $estimatedWeight = ProductUnitFormatter::approximateWeightLabel((string) $item['unit'], (int) $item['quantity']); ?>
                        <?php if ($estimatedWeight !== null): ?><div class="small text-secondary"><?= e($estimatedWeight) ?></div><?php endif; ?>
                        <?php if ($item['batch_code']): ?><div class="small"><a href="<?= e(url('/truy-xuat/' . $item['batch_code'])) ?>">Truy xuất lô <?= e($item['batch_code']) ?></a></div><?php endif; ?>
                    </div>
                </div><span><?= number_format((float) $item['line_total'], 0, ',', '.') ?> ₫</span>
            </div><?php endforeach; ?>
        </div></div>
        <div class="card"><div class="card-header"><h2 class="h5 mb-0">Lịch sử trạng thái</h2></div><div class="card-body">
            <ol class="mb-0"><?php foreach ($history as $event): ?><li class="mb-2"><strong><?= e($statusLabels[$event['status']] ?? $event['status']) ?></strong> · <?= e($event['created_at']) ?><?php if ($event['note']): ?><div class="small text-secondary"><?= e($event['note']) ?></div><?php endif; ?></li><?php endforeach; ?></ol>
        </div></div>
        <?php if (!empty($returnContext['returns'])): ?>
            <section class="card mt-4">
                <div class="card-header"><h2 class="h5 mb-0">Yêu cầu trả hàng / hoàn tiền</h2></div>
                <div class="list-group list-group-flush"><?php foreach ($returnContext['returns'] as $returnRequest): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3" href="<?= e(url('/tai-khoan/yeu-cau-tra-hang/' . (int) $returnRequest['id'])) ?>">
                        <span>Yêu cầu #<?= (int) $returnRequest['id'] ?><small class="d-block text-secondary"><?= e($returnRequest['requested_at']) ?></small></span>
                        <span class="status-badge status-badge--<?= e(['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'refunded' => 'success', 'cancelled' => 'neutral'][$returnRequest['status']] ?? 'neutral') ?>"><?= e(OrderReturnService::statuses()[$returnRequest['status']] ?? $returnRequest['status']) ?></span>
                    </a>
                <?php endforeach; ?></div>
            </section>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Giao hàng & thanh toán</h2></div><div class="card-body">
            <p><strong><?= e($order['recipient_name']) ?></strong><br><?= e($order['recipient_phone']) ?><br><?= e($order['shipping_address']) ?></p>
            <div class="d-flex justify-content-between"><span>Tạm tính</span><span><?= number_format((float) $order['subtotal'], 0, ',', '.') ?> ₫</span></div>
            <div class="d-flex justify-content-between"><span>Giảm giá</span><span>-<?= number_format((float) $order['discount_amount'], 0, ',', '.') ?> ₫</span></div>
            <div class="d-flex justify-content-between"><span>Phí vận chuyển</span><span><?= number_format((float) $order['shipping_fee'], 0, ',', '.') ?> ₫</span></div>
            <hr><div class="d-flex justify-content-between"><strong>Tổng thanh toán</strong><strong><?= number_format((float) $order['total_amount'], 0, ',', '.') ?> ₫</strong></div>
            <?php if ($order['payment']): ?>
                <?php
                $paymentMethodLabels = ['vnpay' => 'VNPay', 'bank_transfer' => 'VietQR', 'cod' => 'COD', 'online' => 'Thanh toán trực tuyến'];
                $paymentStatusLabels = ['pending' => 'chờ thanh toán', 'paid' => 'đã thanh toán', 'failed' => $order['status'] === 'delivery_failed' && $order['payment']['method'] === 'cod' ? 'không thu được tiền' : 'thanh toán thất bại', 'refunded' => 'đã hoàn tiền'];
                $paymentStatus = $order['payment_status'] === 'paid' ? 'paid' : $order['payment']['status'];
                ?>
                <?php $paymentTone = $paymentStatus === 'paid' ? 'success' : (in_array($paymentStatus, ['failed', 'refunded'], true) ? 'danger' : 'warning'); ?>
                <p class="small mt-2 mb-0">Phương thức: <?= e($paymentMethodLabels[$order['payment']['method']] ?? $order['payment']['method']) ?> · <span class="status-badge status-badge--<?= $paymentTone ?>"><?= e($paymentStatusLabels[$paymentStatus] ?? $paymentStatus) ?></span></p>
                <?php if (!empty($order['payment']['refund_required'])): ?><p class="alert alert-warning small mt-2 mb-0">Thanh toán đã được ghi nhận; cửa hàng cần hoàn tiền.</p><?php endif; ?>
            <?php endif; ?>
            <?php if ($order['customer_note']): ?><p class="small text-secondary mt-3">Ghi chú: <?= e($order['customer_note']) ?></p><?php endif; ?>
        </div></div>
        <div class="order-detail-actions" aria-label="Thao tác đơn hàng">
            <?php if ($order['status'] === 'pending' && $order['payment_status'] === 'pending' && ($order['payment']['method'] ?? '') === 'bank_transfer'): ?>
                <a class="btn btn-success order-detail-actions__button" href="<?= e(url('/tai-khoan/don-hang/' . $order['id'] . '/thanh-toan')) ?>">Mở thanh toán VietQR</a>
            <?php endif; ?>
            <?php if ($order['status'] === 'pending' && $order['payment_status'] === 'pending' && ($order['payment']['method'] ?? '') === 'vnpay'): ?>
                <form class="order-detail-actions__form" method="post" action="<?= e(url('/tai-khoan/don-hang/' . $order['id'] . '/thanh-toan/vnpay')) ?>"><?= csrf_field() ?><button class="btn btn-success order-detail-actions__button" type="submit">Thanh toán lại qua VNPay</button></form>
            <?php endif; ?>
            <?php if ($order['status'] === 'shipping'): ?>
                <form class="order-detail-actions__form" method="post" action="<?= e(url('/tai-khoan/don-hang/' . $order['id'] . '/da-nhan-hang')) ?>" data-confirm="Xác nhận bạn đã nhận được đơn hàng này?"><?= csrf_field() ?><button class="btn btn-success order-detail-actions__button" type="submit">Đã nhận hàng</button></form>
            <?php endif; ?>
            <form class="order-detail-actions__form" method="post" action="<?= e(url('/tai-khoan/don-hang/' . $order['id'] . '/mua-lai')) ?>"><?= csrf_field() ?><button class="btn btn-outline-success order-detail-actions__button" type="submit">Mua lại</button></form>
            <?php if ($order['status'] === 'shipping'): ?>
                <a class="btn btn-outline-warning order-detail-actions__button" href="<?= e(url('/lien-he')) ?>">Liên hệ về giao hàng</a>
            <?php else: ?>
                <a class="btn btn-outline-success order-detail-actions__button" href="<?= e(url('/lien-he')) ?>"><?= $order['status'] === 'delivery_failed' ? 'Liên hệ về giao thất bại' : 'Liên hệ về đơn hàng' ?></a>
            <?php endif; ?>
            <?php if (!empty($returnContext['eligible'])): ?>
                <a class="btn btn-outline-warning order-detail-actions__button" href="<?= e(url('/tai-khoan/don-hang/' . (int) $order['id'] . '/tra-hang')) ?>">Yêu cầu trả hàng / hoàn tiền</a>
            <?php endif; ?>
            <?php if ($order['status'] === 'pending'): ?>
                <div class="order-detail-actions__cancel">
                    <form class="order-detail-actions__form" method="post" action="<?= e(url('/tai-khoan/don-hang/' . $order['id'] . '/huy')) ?>" data-confirm="Bạn có chắc muốn hủy đơn hàng này?">
                        <?= csrf_field() ?>
                        <label for="cancelReason">Lý do hủy đơn</label>
                        <input class="form-control order-detail-actions__reason" id="cancelReason" name="reason" value="Khách hàng hủy đơn" maxlength="500" required>
                        <button class="btn btn-outline-danger order-detail-actions__button" type="submit">Hủy đơn</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
    </div>
    </div>
</div>
