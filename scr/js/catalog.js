(() => {
    const page = document.querySelector('[data-catalog-page]');
    const form = page?.querySelector('[data-catalog-filter]');
    const results = page?.querySelector('[data-catalog-results]');
    if (!page || !(form instanceof HTMLFormElement) || !results) return;

    document.documentElement.classList.add('js');
    const count = page.querySelector('[data-catalog-count]');
    const chips = page.querySelector('[data-active-filters]');
    const filterCount = page.querySelector('[data-filter-count]');
    const filterToggle = page.querySelector('[data-filter-open]');
    const quickViewDialog = page.querySelector('[data-quick-view-dialog]');
    const compareDialog = page.querySelector('[data-compare-dialog]');
    const compareBar = page.querySelector('[data-compare-bar]');
    const compareStorageKey = 'catalogCompareProducts';
    const currencyFormat = new Intl.NumberFormat('vi-VN');
    let activeRequest = null;
    let loadingTimer = 0;
    let currentPage = Number(new URL(window.location.href).searchParams.get('page') || 1);
    let compareProducts = readCompareProducts();

    function readCompareProducts() {
        try {
            const parsed = JSON.parse(sessionStorage.getItem(compareStorageKey) || '[]');
            return Array.isArray(parsed) ? parsed.filter((item) => item && Number(item.id) > 0).slice(0, 3) : [];
        } catch (error) {
            console.warn('Không thể đọc danh sách so sánh từ phiên hiện tại.', error);
            return [];
        }
    }

    function persistCompareProducts() {
        try {
            sessionStorage.setItem(compareStorageKey, JSON.stringify(compareProducts));
        } catch (error) {
            console.warn('Không thể lưu danh sách so sánh trong phiên hiện tại.', error);
        }
    }

    function getFormData() {
        const data = new FormData(form);
        const params = new URLSearchParams();
        for (const [key, value] of data.entries()) {
            const cleanValue = String(value).trim();
            if (cleanValue !== '') params.append(key, cleanValue);
        }
        params.set('page', String(Math.max(1, currentPage)));
        return params;
    }

    function createRequestUrl(params) {
        const url = new URL(form.action, window.location.href);
        url.search = params.toString();
        return url;
    }

    function showSkeleton() {
        results.setAttribute('aria-busy', 'true');
        results.innerHTML = `<div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3 catalog-skeleton" aria-hidden="true">${Array.from({ length: 10 }, () => '<div class="col"><div class="catalog-skeleton__card"><span></span><i></i><i></i><b></b></div></div>').join('')}</div>`;
    }

    function formatPriceInput(input) {
        const digits = input.value.replace(/[^\d]/g, '');
        input.value = digits ? currencyFormat.format(Number(digits)) : '';
    }

    function getPriceValue(input) {
        return Number((input?.value || '').replace(/[^\d]/g, '')) || 0;
    }

    function toast(message, type = 'info') {
        if (window.AppToast?.show) window.AppToast.show(message, type);
    }

    function updateUrl(params, push) {
        const url = createRequestUrl(params);
        if (push) window.history.pushState({ catalog: true }, '', `${url.pathname}${url.search}`);
        return url;
    }

    function updateFilterCount() {
        const active = [
            form.elements.namedItem('q')?.value.trim(),
            form.querySelector('select[name="category"]')?.value,
            form.querySelector('select[name="region"]')?.value,
            form.elements.namedItem('min_price')?.value,
            form.elements.namedItem('max_price')?.value,
            ...Array.from(form.querySelectorAll('input[name="quick[]"]:checked'))
        ].filter(Boolean).length;
        if (filterCount) filterCount.textContent = String(active);
        if (filterToggle) filterToggle.setAttribute('aria-expanded', document.body.classList.contains('catalog-filter-open') ? 'true' : 'false');
    }

    function updateChips() {
        if (!chips) return;
        chips.replaceChildren();
        const addChip = (label, clearName) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.clearFilter = clearName;
            button.append(document.createTextNode(label + ' '));
            const close = document.createElement('span');
            close.setAttribute('aria-hidden', 'true');
            close.textContent = '×';
            button.append(close);
            chips.append(button);
        };
        const addQuickChip = (checkbox) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.clearQuick = checkbox.value;
            button.append(document.createTextNode(`${checkbox.nextElementSibling?.textContent || checkbox.value} `));
            const close = document.createElement('span');
            close.setAttribute('aria-hidden', 'true');
            close.textContent = '×';
            button.append(close);
            chips.append(button);
        };

        const query = form.elements.namedItem('q');
        if (query?.value.trim()) addChip(`Từ khóa: ${query.value.trim()}`, 'q');
        for (const name of ['category', 'region']) {
            const select = form.querySelector(`select[name="${name}"]`);
            if (select?.value) {
                const option = select.selectedOptions[0];
                addChip(option?.textContent.trim() || name, name);
            }
        }
        const min = form.elements.namedItem('min_price');
        const max = form.elements.namedItem('max_price');
        if (min?.value.trim()) addChip(`Từ ${currencyFormat.format(getPriceValue(min))}đ`, 'min_price');
        if (max?.value.trim()) addChip(`Đến ${currencyFormat.format(getPriceValue(max))}đ`, 'max_price');
        form.querySelectorAll('input[name="quick[]"]:checked').forEach(addQuickChip);
        if (chips.childElementCount > 0) {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'catalog-active-filters__clear';
            clear.dataset.filterClear = '';
            clear.textContent = 'Xóa tất cả lọc';
            chips.append(clear);
        }
        updateFilterCount();
    }

    function syncFormFromUrl() {
        const params = new URL(window.location.href).searchParams;
        for (const name of ['q', 'category', 'region', 'min_price', 'max_price', 'sort', 'per_page']) {
            const field = form.elements.namedItem(name);
            if (field && params.has(name)) field.value = params.get(name);
            else if (field && !['category', 'region'].some((scopeName) => {
                const fieldForScope = form.querySelector(`input[type="hidden"][name="${scopeName}"]`);
                return field === fieldForScope;
            })) {
                if (name === 'sort') field.value = 'newest';
                else if (name === 'per_page') field.value = '12';
                else if (!field.matches('input[type="hidden"]')) field.value = '';
            }
        }
        const quick = new Set(params.getAll('quick[]'));
        form.querySelectorAll('input[name="quick[]"]').forEach((checkbox) => { checkbox.checked = quick.has(checkbox.value); });
        currentPage = Math.max(1, Number(params.get('page') || 1));
        updateChips();
    }

    async function loadProducts({ push = true, pageNumber = 1 } = {}) {
        if (getPriceValue(form.elements.namedItem('min_price')) > 0
            && getPriceValue(form.elements.namedItem('max_price')) > 0
            && getPriceValue(form.elements.namedItem('min_price')) > getPriceValue(form.elements.namedItem('max_price'))) {
            toast('Giá từ phải nhỏ hơn hoặc bằng giá đến.', 'error');
            return;
        }
        currentPage = Math.max(1, pageNumber);
        const params = getFormData();
        const url = updateUrl(params, push);
        if (activeRequest) activeRequest.abort();
        activeRequest = new AbortController();
        const request = activeRequest;
        window.clearTimeout(loadingTimer);
        loadingTimer = window.setTimeout(showSkeleton, 120);
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: request.signal
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('Không thể tải danh sách sản phẩm lúc này.');
            }
            if (request !== activeRequest) return;
            if (!response.ok || !result.success || typeof result.data?.html !== 'string') {
                throw new Error(result.message || 'Không thể cập nhật danh sách sản phẩm.');
            }
            results.innerHTML = result.data.html;
            results.setAttribute('aria-busy', 'false');
            if (count) count.textContent = String(result.data.total || 0);
            currentPage = Number(result.data.page || 1);
            updateChips();
            applyViewMode();
            syncCompareCheckboxes();
        } catch (error) {
            if (error.name === 'AbortError') return;
            results.setAttribute('aria-busy', 'false');
            toast(error instanceof Error ? error.message : 'Không thể tải sản phẩm.', 'error');
        } finally {
            window.clearTimeout(loadingTimer);
            if (request === activeRequest) activeRequest = null;
        }
    }

    function clearFilters() {
        for (const name of ['q', 'category', 'region', 'min_price', 'max_price']) {
            const control = form.elements.namedItem(name);
            if (control instanceof HTMLInputElement && control.type === 'hidden') continue;
            if (control) control.value = '';
        }
        form.querySelectorAll('input[name="quick[]"]').forEach((checkbox) => { checkbox.checked = false; });
        const sort = form.elements.namedItem('sort');
        const perPage = form.elements.namedItem('per_page');
        if (sort) sort.value = 'newest';
        if (perPage) perPage.value = '12';
        currentPage = 1;
        loadProducts();
    }

    function closeFilterPanel() {
        document.body.classList.remove('catalog-filter-open');
        updateFilterCount();
    }

    function openQuickView(card) {
        if (!(quickViewDialog instanceof HTMLDialogElement)) return;
        const setText = (selector, value) => {
            const node = quickViewDialog.querySelector(selector);
            if (node) node.textContent = value;
        };
        const image = quickViewDialog.querySelector('[data-quick-image]');
        const idInput = quickViewDialog.querySelector('input[name="product_id"]');
        const quantityInput = quickViewDialog.querySelector('input[name="quantity"]');
        const cartForm = quickViewDialog.querySelector('[data-quick-cart]');
        const addButton = quickViewDialog.querySelector('[data-quick-add]');
        const name = card.dataset.productName || '';
        const imageUrl = card.dataset.productImage || '';
        const price = Number(card.dataset.productPrice || 0);
        const stock = Number(card.dataset.productStock || 0);
        const flashRemaining = card.dataset.productFlashRemaining === ''
            ? stock
            : Number(card.dataset.productFlashRemaining || 0);
        const maxQuantity = card.dataset.productFlash === '1' ? Math.min(stock, flashRemaining) : stock;
        if (image instanceof HTMLImageElement) {
            image.src = imageUrl;
            image.alt = name;
        }
        if (idInput) idInput.value = card.dataset.productId || '';
        if (quantityInput) {
            quantityInput.value = '1';
            quantityInput.max = String(Math.max(1, maxQuantity));
        }
        if (cartForm) cartForm.dataset.productId = card.dataset.productId || '';
        setText('[data-quick-name]', name);
        setText('[data-quick-price]', `${currencyFormat.format(price)} ₫`);
        setText('[data-quick-unit]', `/ ${card.dataset.productUnit || ''}`);
        setText('[data-quick-stock]', maxQuantity > 0 ? `Còn ${maxQuantity} sản phẩm${card.dataset.productFlash === '1' ? ' · Giá Flash Sale' : ''}` : 'Sản phẩm hiện đã hết hàng hoặc hết suất Flash Sale.');
        const detailLink = quickViewDialog.querySelector('[data-quick-detail]');
        if (detailLink) detailLink.href = card.dataset.productUrl || '#';
        if (addButton instanceof HTMLButtonElement) addButton.disabled = maxQuantity < 1;
        if (maxQuantity < 1 && quantityInput) quantityInput.disabled = true;
        else if (quantityInput) quantityInput.disabled = false;
        quickViewDialog.showModal();
    }

    function cardData(card) {
        const data = card.dataset;
        const stock = Number(data.productStock || 0);
        const flashRemaining = data.productFlashRemaining === '' ? stock : Number(data.productFlashRemaining || 0);
        return {
            id: Number(data.productId),
            name: data.productName || '',
            url: data.productUrl || '',
            image: data.productImage || '',
            price: Number(data.productPrice || 0),
            unit: data.productUnit || '',
            origin: data.productOrigin || '',
            region: data.productRegion || '',
            expiry: data.productExpiry || '',
            qr: data.productQr === '1',
            rating: Number(data.productRating || 0),
            reviews: Number(data.productReviews || 0),
            stock: data.productFlash === '1' ? Math.min(stock, flashRemaining) : stock
        };
    }

    function syncCompareCheckboxes() {
        const ids = new Set(compareProducts.map((item) => Number(item.id)));
        results.querySelectorAll('[data-compare-item]').forEach((card) => {
            const checkbox = card.querySelector('[data-compare-toggle]');
            if (checkbox) checkbox.checked = ids.has(Number(card.dataset.productId));
        });
        renderCompareBar();
    }

    function renderCompareBar() {
        if (!(compareBar instanceof HTMLElement)) return;
        const thumbs = compareBar.querySelector('[data-compare-thumbnails]');
        const total = compareBar.querySelector('[data-compare-count]');
        const open = compareBar.querySelector('[data-compare-open]');
        compareBar.hidden = compareProducts.length === 0;
        if (total) total.textContent = `${compareProducts.length}/3 sản phẩm`;
        if (open instanceof HTMLButtonElement) open.disabled = compareProducts.length < 2;
        if (!thumbs) return;
        thumbs.replaceChildren();
        compareProducts.forEach((product) => {
            const image = document.createElement('img');
            image.src = product.image;
            image.alt = product.name;
            image.title = product.name;
            image.loading = 'lazy';
            thumbs.append(image);
        });
    }

    function openCompare() {
        if (!(compareDialog instanceof HTMLDialogElement) || compareProducts.length < 2) return;
        const headings = compareDialog.querySelector('[data-compare-headings]');
        const rows = compareDialog.querySelector('[data-compare-rows]');
        if (!headings || !rows) return;
        headings.replaceChildren();
        rows.replaceChildren();
        compareProducts.forEach((product) => {
            const heading = document.createElement('th');
            const link = document.createElement('a');
            link.href = product.url;
            link.textContent = product.name;
            heading.append(link);
            headings.append(heading);
        });
        const addRow = (label, valueFor, isHtml = false) => {
            const row = document.createElement('tr');
            const heading = document.createElement('th');
            heading.scope = 'row';
            heading.textContent = label;
            row.append(heading);
            compareProducts.forEach((product) => {
                const cell = document.createElement('td');
                const value = valueFor(product);
                if (isHtml) cell.append(value);
                else cell.textContent = value;
                row.append(cell);
            });
            rows.append(row);
        };
        addRow('Giá', (product) => `${currencyFormat.format(product.price)} ₫`);
        addRow('Đơn vị', (product) => product.unit);
        addRow('Xuất xứ', (product) => product.origin || 'Chưa cập nhật');
        addRow('Vùng miền', (product) => product.region || 'Chưa cập nhật');
        addRow('Hạn dùng gần nhất', (product) => product.expiry || 'Chưa có dữ liệu');
        addRow('Truy xuất QR', (product) => product.qr ? 'Có' : 'Không');
        addRow('Đánh giá', (product) => product.reviews ? `★ ${product.rating.toFixed(1)} (${product.reviews})` : 'Chưa có đánh giá');
        addRow('Thêm vào giỏ', (product) => {
            const formEl = document.createElement('form');
            formEl.dataset.cartAdd = new URL('/gio-hang/them', window.location.href).toString();
            formEl.dataset.loginUrl = new URL(`/login?return_to=${encodeURIComponent(product.url)}`, window.location.href).toString();
            formEl.className = 'catalog-compare__cart';
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = token;
            const id = document.createElement('input');
            id.type = 'hidden';
            id.name = 'product_id';
            id.value = String(product.id);
            const quantity = document.createElement('input');
            quantity.type = 'hidden';
            quantity.name = 'quantity';
            quantity.value = '1';
            const button = document.createElement('button');
            button.type = 'submit';
            button.className = 'btn btn-sm btn-success';
            button.textContent = product.stock > 0 ? 'Thêm giỏ' : 'Hết hàng';
            button.disabled = product.stock < 1;
            formEl.append(tokenInput, id, quantity, button);
            return formEl;
        }, true);
        compareDialog.showModal();
    }

    function savedViewMode() {
        try {
            return localStorage.getItem('catalogViewMode') || 'grid';
        } catch (error) {
            console.warn('Không thể đọc tùy chọn kiểu hiển thị.', error);
            return 'grid';
        }
    }

    function applyViewMode(mode = savedViewMode()) {
        const grid = results.querySelector('[data-catalog-grid]');
        if (!grid) return;
        grid.classList.toggle('catalog-view--list', mode === 'list');
        page.querySelectorAll('[data-view-mode]').forEach((button) => {
            const active = button.dataset.viewMode === mode;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        closeFilterPanel();
        loadProducts({ pageNumber: 1 });
    });

    form.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        if (['category', 'region', 'sort', 'per_page'].includes(target.getAttribute('name') || '')
            || target.matches('input[name="quick[]"]')) {
            currentPage = 1;
            loadProducts({ pageNumber: 1 });
        }
    });
    page.querySelector('[data-catalog-per-page]')?.addEventListener('change', () => {
        currentPage = 1;
        loadProducts({ pageNumber: 1 });
    });

    form.querySelectorAll('input[name="min_price"], input[name="max_price"]').forEach((input) => {
        input.addEventListener('blur', () => formatPriceInput(input));
        input.addEventListener('change', () => {
            formatPriceInput(input);
            currentPage = 1;
            loadProducts({ pageNumber: 1 });
        });
    });

    page.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const preset = target.closest('[data-price-preset]');
        if (preset) {
            const min = form.elements.namedItem('min_price');
            const max = form.elements.namedItem('max_price');
            const values = {
                '': ['', ''],
                under30: ['', '30000'],
                '30to100': ['30000', '100000'],
                over100: ['100000', '']
            }[preset.dataset.pricePreset || ''];
            if (min && max && values) {
                min.value = values[0] ? currencyFormat.format(Number(values[0])) : '';
                max.value = values[1] ? currencyFormat.format(Number(values[1])) : '';
                currentPage = 1;
                loadProducts({ pageNumber: 1 });
            }
            return;
        }
        if (target.closest('[data-filter-open]')) {
            document.body.classList.add('catalog-filter-open');
            updateFilterCount();
            return;
        }
        if (target.closest('[data-filter-close]') || target.closest('[data-filter-apply]')) {
            if (target.closest('[data-filter-apply]')) loadProducts({ pageNumber: 1 });
            closeFilterPanel();
            return;
        }
        if (target.closest('[data-filter-clear]')) {
            event.preventDefault();
            clearFilters();
            closeFilterPanel();
            return;
        }
        const clearName = target.closest('[data-clear-filter]')?.dataset.clearFilter;
        if (clearName) {
            const control = form.elements.namedItem(clearName);
            if (control && !control.matches?.('input[type="hidden"]')) control.value = '';
            currentPage = 1;
            loadProducts({ pageNumber: 1 });
            return;
        }
        const clearQuick = target.closest('[data-clear-quick]')?.dataset.clearQuick;
        if (clearQuick) {
            const checkbox = form.querySelector(`input[name="quick[]"][value="${CSS.escape(clearQuick)}"]`);
            if (checkbox) checkbox.checked = false;
            currentPage = 1;
            loadProducts({ pageNumber: 1 });
            return;
        }
        const pageLink = target.closest('[data-catalog-page-link]');
        if (pageLink instanceof HTMLAnchorElement) {
            event.preventDefault();
            const targetUrl = new URL(pageLink.href);
            loadProducts({ pageNumber: Number(targetUrl.searchParams.get('page') || 1) });
            window.scrollTo({ top: page.offsetTop, behavior: 'smooth' });
            return;
        }
        const viewButton = target.closest('[data-view-mode]');
        if (viewButton instanceof HTMLButtonElement) {
            try {
                localStorage.setItem('catalogViewMode', viewButton.dataset.viewMode || 'grid');
            } catch (error) {
                console.warn('Không thể lưu tùy chọn kiểu hiển thị.', error);
            }
            applyViewMode(viewButton.dataset.viewMode);
            return;
        }
        const quickViewButton = target.closest('[data-quick-view]');
        if (quickViewButton) {
            const card = quickViewButton.closest('[data-compare-item]');
            if (card) openQuickView(card);
            return;
        }
        if (target.closest('[data-dialog-close]')) {
            target.closest('dialog')?.close();
            return;
        }
        if (target === quickViewDialog || target === compareDialog) {
            target.close();
            return;
        }
        if (target.closest('[data-quick-quantity]')) {
            const button = target.closest('[data-quick-quantity]');
                const input = quickViewDialog?.querySelector('input[name="quantity"]');
                if (input) {
                    const max = Number(input.max || 1);
                    input.value = String(Math.max(1, Math.min(max, Number(input.value || 1) + Number(button.dataset.quickQuantity || 0))));
                }
            return;
        }
        if (target.closest('[data-compare-open]')) {
            openCompare();
            return;
        }
        if (target.closest('[data-compare-clear]')) {
            compareProducts = [];
            persistCompareProducts();
            syncCompareCheckboxes();
        }
    });

    results.addEventListener('change', (event) => {
        const checkbox = event.target;
        if (!(checkbox instanceof HTMLInputElement) || !checkbox.matches('[data-compare-toggle]')) return;
        const card = checkbox.closest('[data-compare-item]');
        if (!card) return;
        const id = Number(card.dataset.productId);
        if (checkbox.checked) {
            if (compareProducts.length >= 3) {
                checkbox.checked = false;
                toast('Bạn chỉ có thể so sánh tối đa 3 sản phẩm.', 'warning');
                return;
            }
            if (!compareProducts.some((item) => Number(item.id) === id)) compareProducts.push(cardData(card));
        } else {
            compareProducts = compareProducts.filter((item) => Number(item.id) !== id);
        }
        persistCompareProducts();
        renderCompareBar();
    });

    page.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            dialog.close();
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const openDialog = page.querySelector('dialog[open]');
        if (!openDialog) return;
        event.preventDefault();
        openDialog.close();
    }, true);

    window.addEventListener('popstate', () => {
        syncFormFromUrl();
        loadProducts({ push: false, pageNumber: currentPage });
    });

    document.addEventListener('pointerdown', (event) => {
        if (document.body.classList.contains('catalog-filter-open')
            && event.target instanceof Element
            && !form.contains(event.target)
            && !filterToggle?.contains(event.target)) {
            closeFilterPanel();
        }
    });

    syncCompareCheckboxes();
    applyViewMode();
    updateChips();
})();
