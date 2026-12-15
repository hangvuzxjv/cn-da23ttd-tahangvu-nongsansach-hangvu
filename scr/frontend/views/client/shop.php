<div class="catalog-page" data-catalog-page data-base-action="<?= e(url($scopeType === 'region' ? '/vung-mien/' . $scope['region']['slug'] : ($scopeType === 'category' ? '/danh-muc/' . $scope['category']['slug'] : '/san-pham'))) ?>">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <?php foreach ($breadcrumbs as $crumb): ?>
                <li class="breadcrumb-item">
                    <?php if ($crumb['url']): ?><a href="<?= e(url($crumb['url'])) ?>"><?= e($crumb['name']) ?></a><?php else: ?><?= e($crumb['name']) ?><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
    <div class="mb-4">
        <h1 class="h2"><?= e($title) ?></h1>
        <p class="text-secondary"><?= e($description) ?></p>
    </div>

    <?php $filterAction = $scopeType === 'region' ? '/vung-mien/' . $scope['region']['slug'] : ($scopeType === 'category' ? '/danh-muc/' . $scope['category']['slug'] : '/san-pham'); ?>
    <?php
    $filterHref = static function (string $name, ?string $value = null) use ($filterAction): string {
        $params = $_GET;
        if ($name === 'quick') {
            $values = is_array($params['quick'] ?? null) ? $params['quick'] : [];
            $params['quick'] = array_values(array_filter($values, static fn (mixed $item): bool => (string) $item !== (string) $value));
            if ($params['quick'] === []) {
                unset($params['quick']);
            }
        } else {
            unset($params[$name]);
        }
        unset($params['page']);
        $queryString = http_build_query($params);
        return url($filterAction) . ($queryString !== '' ? '?' . $queryString : '');
    };
    ?>
    <?php $activeQuickCount = count($quickFilters) + (int) ($query !== '') + (int) ((int) $categoryId > 0) + (int) ((int) $regionId > 0) + (int) ($minimum !== '') + (int) ($maximum !== ''); ?>
    <div class="catalog-filter-shell">
        <button class="btn btn-success catalog-mobile-filter-toggle" type="button" data-filter-open aria-expanded="false">
            <span aria-hidden="true">☷</span> Bộ lọc <span class="badge text-bg-light" data-filter-count><?= $activeQuickCount ?></span>
        </button>
        <form id="catalogFilterForm" class="card card-body catalog-filter" method="get" action="<?= e(url($filterAction)) ?>" data-catalog-filter data-product-search data-suggestions-url="<?= e(url('/san-pham/goi-y')) ?>">
            <div class="catalog-filter__heading">
                <strong>Bộ lọc sản phẩm</strong>
                <button class="btn btn-sm btn-link d-md-none" type="button" data-filter-close aria-label="Đóng bộ lọc">Đóng</button>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-lg-3 product-search">
                    <label class="form-label" for="q">Tìm theo tên</label>
                    <input class="form-control" id="q" name="q" value="<?= e($query) ?>" placeholder="Ví dụ: xoài cát" autocomplete="off" data-product-search-input aria-expanded="false" aria-controls="catalogSuggestions">
                    <div class="product-search__suggestions" id="catalogSuggestions" role="listbox" data-product-search-list hidden></div>
                    <span class="visually-hidden" data-product-search-status aria-live="polite"></span>
                </div>
                <?php if ($scopeType !== 'category'): ?>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label" for="category">Danh mục</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Tất cả</option>
                            <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <?php if ($scopeType !== 'region'): ?>
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label" for="region">Vùng miền</label>
                        <select class="form-select" id="region" name="region">
                            <option value="">Tất cả</option>
                            <?php foreach ($regions as $region): ?><option value="<?= (int) $region['id'] ?>" <?= (int) $regionId === (int) $region['id'] ? 'selected' : '' ?>><?= str_repeat('— ', max(0, (int) $region['level'] - 1)) . e($region['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="min_price">Giá</label>
                    <input class="form-control" id="min_price" name="min_price" inputmode="numeric" value="<?= e((string) $minimum) ?>" placeholder="Từ" aria-label="Giá từ">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label visually-hidden" for="max_price">Đến</label>
                    <input class="form-control" id="max_price" name="max_price" inputmode="numeric" value="<?= e((string) $maximum) ?>" placeholder="Đến" aria-label="Giá đến">
                </div>
            </div>
            <div class="catalog-price-presets" aria-label="Lọc nhanh theo giá">
                <button type="button" data-price-preset="" class="btn btn-sm btn-outline-secondary">Mọi mức giá</button>
                <button type="button" data-price-preset="under30" class="btn btn-sm btn-outline-secondary">Dưới 30k</button>
                <button type="button" data-price-preset="30to100" class="btn btn-sm btn-outline-secondary">30k–100k</button>
                <button type="button" data-price-preset="over100" class="btn btn-sm btn-outline-secondary">Trên 100k</button>
            </div>
            <div class="catalog-quick-filters" aria-label="Lọc nhanh">
                <?php
                $quickLabels = [
                    'sale' => 'Đang giảm giá',
                    'stock' => 'Còn hàng',
                    'season' => 'Theo mùa',
                    'qr' => 'Có truy xuất QR',
                    'flash' => 'Đang Flash Sale',
                ];
                foreach ($quickLabels as $key => $label):
                ?>
                    <label class="catalog-quick-filter">
                        <input type="checkbox" name="quick[]" value="<?= e($key) ?>" <?= in_array($key, $quickFilters, true) ? 'checked' : '' ?>>
                        <span><?= e($label) ?><?= $key === 'season' ? ' (' . $currentMonth . ')' : '' ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label" for="sort">Sắp xếp</label>
                    <select class="form-select" id="sort" name="sort">
                        <?php foreach (['newest' => 'Mới nhất', 'price_asc' => 'Giá tăng dần', 'price_desc' => 'Giá giảm dần', 'best_selling' => 'Bán chạy'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto ms-auto d-none d-md-block">
                    <button class="btn btn-success catalog-filter__submit--desktop" type="submit">Lọc</button>
                </div>
                <div class="col-6 d-md-none">
                    <a class="btn btn-outline-secondary w-100" href="<?= e(url($filterAction)) ?>" data-filter-clear>Xóa lọc</a>
                </div>
                <div class="col-6 d-md-none">
                    <button class="btn btn-success w-100" type="submit">Áp dụng</button>
                </div>
            </div>
        </form>
    </div>

    <?php foreach (($filterErrors ?? []) as $filterError): ?><div class="alert alert-warning"><?= e($filterError) ?></div><?php endforeach; ?>

    <div class="catalog-active-filters" data-active-filters aria-live="polite">
        <?php if ($query !== ''): ?><a href="<?= e($filterHref('q')) ?>" data-clear-filter="q">Từ khóa: <?= e($query) ?> <span aria-hidden="true">×</span></a><?php endif; ?>
        <?php if ((int) $categoryId > 0): ?><a href="<?= e($filterHref('category')) ?>" data-clear-filter="category"><?= e($categoryNames[(int) $categoryId] ?? 'Danh mục') ?> <span aria-hidden="true">×</span></a><?php endif; ?>
        <?php if ((int) $regionId > 0): ?><a href="<?= e($filterHref('region')) ?>" data-clear-filter="region"><?= e($regionNames[(int) $regionId] ?? 'Vùng miền') ?> <span aria-hidden="true">×</span></a><?php endif; ?>
        <?php if ($minimum !== ''): ?><a href="<?= e($filterHref('min_price')) ?>" data-clear-filter="min_price">Từ <?= e(number_format((float) $minimum, 0, ',', '.')) ?>đ <span aria-hidden="true">×</span></a><?php endif; ?>
        <?php if ($maximum !== ''): ?><a href="<?= e($filterHref('max_price')) ?>" data-clear-filter="max_price">Đến <?= e(number_format((float) $maximum, 0, ',', '.')) ?>đ <span aria-hidden="true">×</span></a><?php endif; ?>
        <?php foreach ($quickFilters as $quick): ?><a href="<?= e($filterHref('quick', $quick)) ?>" data-clear-quick="<?= e($quick) ?>"><?= e($quickLabels[$quick] ?? $quick) ?> <span aria-hidden="true">×</span></a><?php endforeach; ?>
        <?php if ($activeQuickCount > 0): ?><a href="<?= e(url($filterAction)) ?>" class="catalog-active-filters__clear" data-filter-clear>Xóa tất cả lọc</a><?php endif; ?>
    </div>

    <div class="catalog-toolbar">
        <p class="catalog-toolbar__count"><strong data-catalog-count><?= (int) $total ?></strong> sản phẩm</p>
        <div class="catalog-toolbar__controls">
            <label class="catalog-toolbar__per-page" for="per_page">Hiển thị
                <select id="per_page" name="per_page" form="catalogFilterForm" data-catalog-per-page>
                    <?php foreach ([12, 24, 48] as $choice): ?><option value="<?= $choice ?>" <?= $perPage === $choice ? 'selected' : '' ?>><?= $choice ?></option><?php endforeach; ?>
                </select>
            </label>
            <div class="btn-group catalog-view-toggle" role="group" aria-label="Kiểu hiển thị">
                <button class="btn btn-outline-success is-active" type="button" data-view-mode="grid" aria-pressed="true" title="Dạng lưới">▦</button>
                <button class="btn btn-outline-success" type="button" data-view-mode="list" aria-pressed="false" title="Dạng danh sách">☷</button>
            </div>
        </div>
    </div>
    <section class="catalog-results" data-catalog-results aria-live="polite" aria-busy="false">
        <?php require FRONTEND_PATH . '/views/client/shop-results.php'; ?>
    </section>

    <dialog class="catalog-dialog" data-quick-view-dialog aria-labelledby="quickViewTitle">
        <div class="catalog-dialog__header">
            <h2 id="quickViewTitle">Xem nhanh sản phẩm</h2>
            <button type="button" class="btn-close" data-dialog-close aria-label="Đóng"></button>
        </div>
        <div class="catalog-quick-view__content">
            <img src="<?= e(asset('/public/images/no-image.svg')) ?>" alt="" data-quick-image>
            <div>
                <h3 data-quick-name></h3>
                <p class="catalog-quick-view__price"><strong data-quick-price></strong> <span data-quick-unit></span></p>
                <p class="small text-secondary" data-quick-stock></p>
                <form data-cart-add="<?= e(url('/gio-hang/them')) ?>" data-login-url="<?= e(url('/login?return_to=' . rawurlencode($filterAction))) ?>" data-quick-cart>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="">
                    <div class="input-group mb-3">
                        <button class="btn btn-outline-secondary" type="button" data-quick-quantity="-1" aria-label="Giảm số lượng">−</button>
                        <input class="form-control text-center" type="number" name="quantity" min="1" value="1" aria-label="Số lượng">
                        <button class="btn btn-outline-secondary" type="button" data-quick-quantity="1" aria-label="Tăng số lượng">+</button>
                    </div>
                    <button class="btn btn-success w-100" type="submit" data-quick-add>Thêm vào giỏ</button>
                    <div class="product-card__cart-message" data-cart-message aria-live="polite"></div>
                </form>
                <a class="btn btn-link mt-2 px-0" href="#" data-quick-detail>Xem chi tiết</a>
            </div>
        </div>
    </dialog>

    <div class="catalog-compare-bar" data-compare-bar hidden>
        <div class="catalog-compare-bar__products" data-compare-thumbnails></div>
        <span data-compare-count>0/3 sản phẩm</span>
        <button class="btn btn-success" type="button" data-compare-open disabled>So sánh</button>
        <button class="btn btn-link" type="button" data-compare-clear>Xóa</button>
    </div>
    <dialog class="catalog-dialog catalog-dialog--compare" data-compare-dialog aria-labelledby="compareTitle">
        <div class="catalog-dialog__header">
            <h2 id="compareTitle">So sánh sản phẩm</h2>
            <button type="button" class="btn-close" data-dialog-close aria-label="Đóng"></button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle catalog-compare-table">
                <thead><tr><th>Tiêu chí</th><th data-compare-headings></th></tr></thead>
                <tbody data-compare-rows></tbody>
            </table>
        </div>
    </dialog>
</div>
