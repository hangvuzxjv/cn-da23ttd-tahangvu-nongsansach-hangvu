<?php
$farmContact = trim((string) ($batch['contact_name'] ?? ''));
$farmPhone = trim((string) ($batch['farm_phone'] ?? ''));
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Trang chủ</a></li>
        <li class="breadcrumb-item active" aria-current="page">Truy xuất nguồn gốc</li>
    </ol>
</nav>

<main class="traceability-page">
    <section class="trace-hero">
        <div class="trace-hero__content">
            <div class="trace-verification <?= $isVerified ? 'trace-verification--verified' : 'trace-verification--pending' ?>" role="status">
                <span class="trace-verification__icon" aria-hidden="true"><?= $isVerified ? '✓' : '!' ?></span>
                <div>
                    <strong><?= $isVerified ? 'Lô hàng đã xác minh' : 'Chờ kiểm định' ?></strong>
                    <ul class="trace-verification__checks">
                        <li class="<?= $hasFarm ? 'is-checked' : 'is-unchecked' ?>">
                            <span aria-hidden="true"><?= $hasFarm ? '✓' : '–' ?></span> Có nguồn gốc nông trại
                        </li>
                        <li class="<?= $isInspected ? 'is-checked' : 'is-unchecked' ?>">
                            <span aria-hidden="true"><?= $isInspected ? '✓' : '–' ?></span> Đã kiểm định
                        </li>
                        <li class="<?= $isUnexpired ? 'is-checked' : 'is-unchecked' ?>">
                            <span aria-hidden="true"><?= $isUnexpired ? '✓' : '–' ?></span> Còn hạn dùng
                        </li>
                    </ul>
                </div>
            </div>

            <?php if ($batch['status'] === 'recalled'): ?>
                <div class="trace-recall-warning" role="alert">
                    <strong>Lô hàng đã bị thu hồi.</strong>
                    <?= e($batch['recall_reason'] ?: 'Vui lòng không sử dụng sản phẩm thuộc lô này và liên hệ nhà cung cấp.') ?>
                </div>
            <?php endif; ?>

            <p class="trace-eyebrow">TRUY XUẤT NGUỒN GỐC</p>
            <h1 class="trace-hero__title"><?= e($batch['product_name']) ?></h1>
            <p class="trace-batch-code"><span>Mã lô</span><code><?= e($batch['batch_code']) ?></code></p>

            <div class="trace-expiry trace-expiry--<?= e($expiryTone) ?>">
                <div class="trace-expiry__heading">
                    <strong><?= e($expiryMessage) ?></strong>
                    <?php if ($expiresAtLabel !== null): ?>
                        <span>Hạn dùng <?= e($expiresAtLabel) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($expiresAtLabel !== null): ?>
                    <progress class="trace-expiry__progress" aria-label="Thời gian sử dụng đã qua"
                              max="100" value="<?= (int) $expiryProgress ?>"><?= (int) $expiryProgress ?>%</progress>
                <?php endif; ?>
            </div>

            <div class="trace-hero__actions">
                <a class="btn btn-success" href="<?= e(url('/san-pham/' . $batch['product_slug'])) ?>">Xem trang sản phẩm</a>
                <span class="trace-status-label">Trạng thái lô: <?= e($batchStatusLabel) ?></span>
            </div>
        </div>

        <img class="trace-hero__image" src="<?= e(asset($batch['product_image'])) ?>"<?= product_image_fallback_attributes() ?>
             alt="<?= e($batch['product_name']) ?>" loading="lazy">
    </section>

    <section class="trace-section trace-journey" aria-labelledby="trace-journey-title">
        <div class="trace-section__heading">
            <p class="trace-eyebrow">HÀNH TRÌNH NÔNG SẢN</p>
            <h2 id="trace-journey-title">Từ nông trại đến bàn ăn</h2>
        </div>
        <ol class="trace-timeline">
            <?php foreach ($timeline as $index => $step): ?>
                <li class="trace-timeline-item <?= $step['complete'] ? 'is-complete' : 'is-pending' ?>">
                    <span class="trace-timeline-item__number"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <h3><?= e($step['label']) ?></h3>
                    <p class="trace-timeline-item__date">
                        <?= $step['complete'] ? e($step['date']) : 'Chờ thực hiện' ?>
                    </p>
                    <?php if ($step['details'] !== ''): ?>
                        <p class="trace-timeline-item__details"><?= e($step['details']) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <div class="trace-details-grid <?= $hasFarm ? '' : 'trace-details-grid--single' ?>">
        <section class="trace-panel trace-farm-card__media" aria-labelledby="trace-qr-title">
            <h2 id="trace-qr-title">Mã QR truy xuất</h2>
            <img class="traceability-qr" src="<?= e($qrUrl) ?>" alt="Mã QR truy xuất <?= e($batch['batch_code']) ?>" width="220" height="220">
            <p class="trace-panel__hint">Quét mã QR để mở lại trang truy xuất của lô này.</p>
        </section>

        <?php if ($hasFarm): ?>
            <section class="trace-panel trace-farm-card" aria-labelledby="trace-farm-title">
                <div class="trace-farm-card__heading">
                    <?php if (trim((string) ($batch['farm_image'] ?? '')) !== ''): ?>
                        <img class="farm-profile-image" src="<?= e(asset($batch['farm_image'])) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <div>
                        <p class="trace-eyebrow">ĐƠN VỊ SẢN XUẤT</p>
                        <h2 id="trace-farm-title"><?= e($batch['farm_name']) ?></h2>
                    </div>
                </div>

                <?php if ($farmAddress !== ''): ?>
                    <p class="trace-farm-card__detail"><strong>Địa chỉ:</strong> <?= e($farmAddress) ?></p>
                <?php endif; ?>
                <?php if ($farmContact !== '' || $farmPhone !== ''): ?>
                    <p class="trace-farm-card__detail">
                        <strong>Liên hệ:</strong>
                        <?= $farmContact !== '' ? e($farmContact) : '' ?>
                        <?= $farmContact !== '' && $farmPhone !== '' ? ' · ' : '' ?>
                        <?= $farmPhone !== '' ? e($farmPhone) : '' ?>
                    </p>
                <?php endif; ?>
                <?php if ($hasCertification): ?>
                    <div class="trace-certification" aria-label="Chứng nhận nông trại">
                        <span class="trace-certification__badge">Chứng nhận</span>
                        <?php if ($certificationName !== ''): ?><span><?= e($certificationName) ?></span><?php endif; ?>
                        <?php if ($certificationNumber !== ''): ?><span>Mã <?= e($certificationNumber) ?></span><?php endif; ?>
                        <?php if ($certificationExpiresAtLabel !== null): ?><span>Hạn <?= e($certificationExpiresAtLabel) ?></span><?php endif; ?>
                        <?php if (trim((string) ($batch['certificate_image_url'] ?? '')) !== ''): ?>
                            <a href="<?= e(asset($batch['certificate_image_url'])) ?>" target="_blank" rel="noopener noreferrer">Xem chứng nhận</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($mapCoordinates !== null): ?>
                    <div class="trace-map"
                         data-trace-map
                         data-lat="<?= e((string) $mapCoordinates['latitude']) ?>"
                         data-lng="<?= e((string) $mapCoordinates['longitude']) ?>"
                         data-zoom="<?= (int) $mapCoordinates['zoom'] ?>"
                         data-location-label="<?= e($mapLocationLabel) ?>"
                         role="region" aria-label="Bản đồ vị trí nông trại"></div>
                <?php else: ?>
                    <p class="trace-map-unavailable">Chưa có dữ liệu vị trí để hiển thị bản đồ nông trại.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>

    <p class="trace-scan-count">Lượt tra cứu ghi nhận: <?= (int) $scanCount ?></p>
</main>

<?php if ($mapCoordinates !== null): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
    <script src="<?= e(asset('/js/traceability.js') . '?v=' . (string) filemtime(ROOT_PATH . '/js/traceability.js')) ?>" defer></script>
<?php endif; ?>
