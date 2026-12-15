<?php if ($products !== []): ?>
    <?php require FRONTEND_PATH . '/views/client/product-cards.php'; ?>
<?php else: ?>
    <div class="catalog-empty">
        <div class="catalog-empty__icon" aria-hidden="true">⌕</div>
        <h2>Chưa tìm thấy sản phẩm phù hợp</h2>
        <p>Thử bỏ bớt một vài bộ lọc hoặc điều chỉnh khoảng giá.</p>
        <?php if (!empty($fallbackProducts)): ?>
            <h3>Sản phẩm nổi bật</h3>
            <?php $products = $fallbackProducts; require FRONTEND_PATH . '/views/client/product-cards.php'; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($pages > 1): ?>
    <nav class="mt-4" aria-label="Phân trang sản phẩm">
        <ul class="pagination catalog-pagination">
            <?php
            $previous = max(1, $page - 1);
            $next = min($pages, $page + 1);
            $pageWindowStart = max(1, $page - 2);
            $pageWindowEnd = min($pages, $page + 2);
            ?>
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <?php $pageParams = $_GET; $pageParams['page'] = $previous; ?>
                <a class="page-link" data-catalog-page-link href="<?= e(url($filterAction) . '?' . http_build_query($pageParams)) ?>" aria-label="Trang trước">Trước</a>
            </li>
            <?php for ($number = $pageWindowStart; $number <= $pageWindowEnd; $number++): $pageParams = $_GET; $pageParams['page'] = $number; ?>
                <li class="page-item <?= $number === $page ? 'active' : '' ?>">
                    <a class="page-link" data-catalog-page-link href="<?= e(url($filterAction) . '?' . http_build_query($pageParams)) ?>" aria-current="<?= $number === $page ? 'page' : 'false' ?>"><?= $number ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                <?php $pageParams = $_GET; $pageParams['page'] = $next; ?>
                <a class="page-link" data-catalog-page-link href="<?= e(url($filterAction) . '?' . http_build_query($pageParams)) ?>" aria-label="Trang sau">Sau</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
