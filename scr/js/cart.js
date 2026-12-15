(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    async function submit(form, endpoint) {
        const body = new URLSearchParams(new FormData(form));
        if (!body.has('_token')) body.set('_token', csrf);
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json' },
            body,
            credentials: 'same-origin'
        });
        const result = await readResponse(response);
        if (response.status === 401 && form.dataset.loginUrl) {
            window.location.assign(form.dataset.loginUrl);
            return null;
        }
        if (!response.ok || !result.success) throw new Error(result.message || 'Không thể cập nhật giỏ hàng.');
        return result;
    }

    async function readResponse(response) {
        const contentType = response.headers.get('content-type') || '';
        const body = await response.text();
        let result;
        try {
            result = JSON.parse(body);
        } catch (error) {
            console.error('Phản hồi AJAX không phải JSON.', {
                status: response.status,
                statusText: response.statusText,
                contentType,
                body: body.slice(0, 2000),
                error
            });
            throw new Error('Máy chủ trả về phản hồi không hợp lệ. Vui lòng tải lại trang và thử lại.');
        }
        if (
            !result
            || typeof result !== 'object'
            || typeof result.success !== 'boolean'
            || typeof result.message !== 'string'
            || !result.data
            || typeof result.data !== 'object'
        ) {
            console.error('Phản hồi AJAX không đúng định dạng.', {
                status: response.status,
                statusText: response.statusText,
                contentType,
                body: body.slice(0, 2000),
                result
            });
            throw new Error('Máy chủ trả về dữ liệu không hợp lệ. Vui lòng thử lại.');
        }
        return result;
    }

    function updateMiniCart(data) {
        document.querySelectorAll('#miniCartCount').forEach((node) => { node.textContent = data.cart_count; });
        document.querySelectorAll('[data-mini-cart-count]').forEach((node) => { node.textContent = data.cart_count; });
        document.querySelectorAll('#miniCartTotal').forEach((node) => { node.textContent = data.formatted_subtotal; });
        document.querySelectorAll('.client-cart-link, .client-cart-quick-link').forEach((node) => pulse(node, 'is-cart-shaking', 550));
        document.querySelectorAll('#miniCartCount, [data-mini-cart-count]').forEach((node) => pulse(node, 'is-bouncing', 500));
    }

    function pulse(node, className, duration) {
        window.clearTimeout(node._cartPulseTimer);
        node.classList.remove(className);
        void node.offsetWidth;
        node.classList.add(className);
        node._cartPulseTimer = window.setTimeout(() => node.classList.remove(className), duration);
    }

    function findProductImage(form) {
        return form.closest('.product-card')?.querySelector('.catalog-card-image img')
            || form.closest('[data-quick-view-dialog]')?.querySelector('[data-quick-image]')
            || document.getElementById('productMainImage')
            || null;
    }

    function getCartFlightTarget() {
        const targets = Array.from(document.querySelectorAll('.client-cart-link .client-nav-icon, .client-cart-quick-link .client-nav-icon'));
        const target = targets.find((node) => node.getClientRects().length > 0) || targets[0];
        if (!target) return null;
        const rect = target.getBoundingClientRect();
        const isVisible = target.getClientRects().length > 0
            && rect.right > 0 && rect.left < window.innerWidth
            && rect.bottom > 0 && rect.top < window.innerHeight;
        if (isVisible) return { element: target, cleanup: () => {} };

        const proxy = document.createElement('span');
        proxy.className = 'app-cart-fly-target';
        proxy.setAttribute('aria-hidden', 'true');
        proxy.appendChild(target.cloneNode(true));
        const actualCount = target.closest('a')?.querySelector('#miniCartCount, [data-mini-cart-count]');
        if (actualCount) {
            const count = actualCount.cloneNode(true);
            count.removeAttribute('id');
            count.removeAttribute('data-mini-cart-count');
            proxy.appendChild(count);
        }
        document.body.appendChild(proxy);
        proxy.classList.add('is-cart-shaking');
        return { element: proxy, cleanup: () => proxy.remove() };
    }

    function flyProductImage(form) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const image = findProductImage(form);
        if (!(image instanceof HTMLImageElement) || typeof image.animate !== 'function') return;

        const start = image.getBoundingClientRect();
        const destination = getCartFlightTarget();
        if (!destination) return;
        const end = destination.element.getBoundingClientRect();
        const startX = start.left + start.width / 2;
        const startY = start.top + start.height / 2;
        const endX = end.left + end.width / 2;
        const endY = end.top + end.height / 2;
        const offsetX = endX - startX;
        const offsetY = endY - startY;
        const arc = Math.min(150, Math.max(55, Math.abs(offsetX) * .18));
        const ghost = document.createElement('img');
        ghost.className = 'app-cart-fly-image';
        ghost.src = image.currentSrc || image.src;
        ghost.alt = '';
        ghost.setAttribute('aria-hidden', 'true');
        ghost.style.left = `${start.left}px`;
        ghost.style.top = `${start.top}px`;
        ghost.style.width = `${start.width}px`;
        ghost.style.height = `${start.height}px`;
        ghost.style.borderRadius = getComputedStyle(image).borderRadius;
        document.body.appendChild(ghost);
        try {
            const animation = ghost.animate([
                { transform: 'translate(0, 0) scale(1)', opacity: 1 },
                { transform: `translate(${offsetX * .52}px, ${offsetY * .52 - arc}px) scale(.72) rotate(7deg)`, opacity: .9, offset: .55 },
                { transform: `translate(${offsetX}px, ${offsetY}px) scale(.12) rotate(18deg)`, opacity: .12 }
            ], { duration: 680, easing: 'cubic-bezier(.22,.72,.28,1)' });
            animation.onfinish = () => {
                ghost.remove();
                destination.cleanup();
            };
            animation.oncancel = () => {
                ghost.remove();
                destination.cleanup();
            };
        } catch (error) {
            ghost.remove();
            destination.cleanup();
            console.warn('Không thể chạy hiệu ứng bay ảnh sản phẩm.', error);
        }
    }

    document.addEventListener('submit', async (event) => {
            const form = event.target instanceof Element ? event.target.closest('form[data-cart-add]') : null;
            if (!(form instanceof HTMLFormElement)) return;
            event.preventDefault();
            if (form.dataset.cartSubmitting === '1') return;
            form.dataset.cartSubmitting = '1';
            const message = form.querySelector('[data-cart-message]');
            const buyNow = event.submitter instanceof HTMLButtonElement && event.submitter.hasAttribute('data-buy-now');
            const submitControls = Array.from(form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]'));
            const controlStates = submitControls.map((control) => ({ control, disabled: control.disabled }));
            const button = event.submitter instanceof HTMLElement
                ? event.submitter
                : submitControls[0] || null;
            const buttonHtml = button instanceof HTMLButtonElement ? button.innerHTML : null;
            const buttonValue = button instanceof HTMLInputElement ? button.value : null;
            const buttonLabel = button?.getAttribute('aria-label');
            submitControls.forEach((control) => { control.disabled = true; });
            button?.classList.add('is-cart-loading');
            button?.setAttribute('aria-busy', 'true');
            try {
                if (buyNow && !form.dataset.checkoutUrl) {
                    throw new Error('Không thể mở trang thanh toán. Vui lòng thử lại.');
                }
                const result = await submit(form, form.dataset.cartAdd);
                if (!result) return;
                updateMiniCart(result.data);
                flyProductImage(form);
                if (buyNow) {
                    window.AppToast.show('Đã thêm vào giỏ hàng', 'success', {
                        persistOnReload: true,
                        actionLabel: 'Xem giỏ',
                        actionUrl: `${(document.querySelector('meta[name="app-base-url"]')?.content || '/').replace(/\/?$/, '/')}gio-hang`
                    });
                    window.location.assign(form.dataset.checkoutUrl);
                    return;
                }
                if (message) {
                    message.hidden = true;
                    message.textContent = '';
                }
                if (button instanceof HTMLButtonElement) {
                    button.classList.remove('is-cart-loading');
                    button.classList.add('is-cart-added');
                    button.innerHTML = '<span aria-hidden="true">✓</span>';
                    button.setAttribute('aria-label', 'Đã thêm vào giỏ hàng');
                }
                window.AppToast.show('Đã thêm vào giỏ hàng', 'success', {
                    actionLabel: 'Xem giỏ',
                    actionUrl: `${(document.querySelector('meta[name="app-base-url"]')?.content || '/').replace(/\/?$/, '/')}gio-hang`
                });
                await new Promise((resolve) => window.setTimeout(resolve, 1000));
            } catch (error) {
                window.AppToast.show(error instanceof Error ? error.message : 'Không thể cập nhật giỏ hàng.', 'error');
            } finally {
                if (button instanceof HTMLButtonElement && buttonHtml !== null) button.innerHTML = buttonHtml;
                if (button instanceof HTMLInputElement && buttonValue !== null) button.value = buttonValue;
                if (button) {
                    button.classList.remove('is-cart-loading', 'is-cart-added');
                    if (buttonLabel === null) button.removeAttribute('aria-label');
                    else button.setAttribute('aria-label', buttonLabel);
                    button.removeAttribute('aria-busy');
                }
                controlStates.forEach(({ control, disabled }) => {
                    if (control.isConnected) control.disabled = disabled;
                });
                delete form.dataset.cartSubmitting;
            }
    });

    document.querySelectorAll('form[data-cart-update]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const result = await submit(form, form.dataset.cartUpdate);
                if (!result) return;
                updateMiniCart(result.data);
                window.location.reload();
            } catch (error) {
                window.AppToast.show(error instanceof Error ? error.message : 'Không thể cập nhật giỏ hàng.', 'error');
            }
        });
    });

    const addressSelect = document.getElementById('checkoutAddress');
    const newAddress = document.getElementById('newCheckoutAddress');
    const regionSelect = document.getElementById('checkoutRegion');
    const voucherForm = document.getElementById('voucherPreviewForm');
    const quoteTarget = document.getElementById('checkoutQuote');
    const quoteMessage = document.getElementById('voucherPreviewMessage');
    const updateCodAvailability = (available, message) => {
        const codMethod = document.getElementById('paycod');
        const notice = document.getElementById('codRiskNotice');
        const orderForm = document.getElementById('placeOrderForm');
        const placeButton = document.getElementById('placeOrderButton');
        if (codMethod) codMethod.disabled = !available;
        if (notice) {
            notice.hidden = available;
            notice.textContent = available ? '' : message;
        }
        if (!available && codMethod?.checked && orderForm) {
            const alternative = orderForm.querySelector('input[name="payment_method"]:not(:disabled)');
            if (alternative) alternative.checked = true;
        }
        if (placeButton && orderForm) {
            const hasPaymentMethod = Boolean(orderForm.querySelector('input[name="payment_method"]:checked:not(:disabled)'));
            placeButton.disabled = placeButton.dataset.cartValid !== '1' || !hasPaymentMethod;
        }
    };
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const button = target.closest('[data-use-wallet-voucher]');
        if (!button || !(voucherForm instanceof HTMLFormElement)) return;
        const code = button.getAttribute('data-use-wallet-voucher') || '';
        const codeInput = document.getElementById('voucherCode');
        if (!(codeInput instanceof HTMLInputElement)) return;
        codeInput.value = code;
        voucherForm.requestSubmit();
    });
    const toggleAddress = () => {
        if (!newAddress) return;
        newAddress.hidden = Boolean(addressSelect?.value);
        newAddress.querySelectorAll('input, select').forEach((field) => {
            field.disabled = newAddress.hidden;
        });
    };
    addressSelect?.addEventListener('change', toggleAddress);
    toggleAddress();

    async function preview(notify = false) {
        if (!voucherForm || !quoteTarget) return;
        const data = new URLSearchParams(new FormData(voucherForm));
        const selectedRegion = newAddress?.hidden
            ? addressSelect?.selectedOptions[0]?.dataset.region || ''
            : regionSelect?.value || '';
        if (!selectedRegion) return;
        data.set('region_id', selectedRegion);
        if (orderForm) {
            ['address_id', 'phone', 'address_line', 'ward'].forEach((name) => {
                const field = orderForm.elements.namedItem(name);
                if (field && 'value' in field) data.set(name, field.value);
            });
        }
        const token = csrf;
        data.set('_token', token);
        try {
            const response = await fetch(voucherForm.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json' },
                body: data,
                credentials: 'same-origin'
            });
            const result = await readResponse(response);
            if (typeof result.data.cod_available === 'boolean') {
                updateCodAvailability(result.data.cod_available, result.data.cod_message || '');
            }
            if (!response.ok || !result.success) throw new Error(result.message || 'Không thể tính tổng tiền.');
            const quote = result.data;
            quoteTarget.querySelector('[data-subtotal]').textContent = quote.formatted_subtotal;
            quoteTarget.querySelector('[data-discount]').textContent = quote.formatted_discount;
            quoteTarget.querySelector('[data-shipping]').textContent = quote.formatted_shipping;
            quoteTarget.querySelector('[data-total]').textContent = quote.formatted_total;
            const flashSaleMessages = quoteTarget.querySelector('[data-flash-sale-messages]');
            const saleMessages = quote.flash_sale_messages || [];
            if (flashSaleMessages) {
                flashSaleMessages.className = saleMessages.length
                    ? 'alert alert-warning py-2'
                    : 'small text-warning-emphasis';
                flashSaleMessages.textContent = saleMessages.join(' ');
            }
            if (quoteMessage) {
                quoteMessage.hidden = true;
                quoteMessage.textContent = '';
            }
            if (notify) window.AppToast.show('Đã tính lại tạm tính, giảm giá và phí vận chuyển.', 'success');
        } catch (error) {
            if (notify) {
                window.AppToast.show(error instanceof Error ? error.message : 'Không thể tính tổng tiền.', 'error');
                if (quoteMessage) {
                    quoteMessage.hidden = true;
                    quoteMessage.textContent = '';
                }
            } else if (quoteMessage) {
                quoteMessage.hidden = false;
                quoteMessage.className = 'small text-danger';
                quoteMessage.textContent = error instanceof Error ? error.message : 'Không thể tính tổng tiền.';
            }
        }
    }
    voucherForm?.addEventListener('submit', (event) => { event.preventDefault(); preview(true); });
    addressSelect?.addEventListener('change', preview);
    regionSelect?.addEventListener('change', preview);
    const orderForm = document.getElementById('placeOrderForm');
    let codPreviewTimer = 0;
    ['phone', 'address_line', 'ward'].forEach((name) => {
        const field = orderForm?.elements.namedItem(name);
        field?.addEventListener('input', () => {
            window.clearTimeout(codPreviewTimer);
            codPreviewTimer = window.setTimeout(preview, 350);
        });
    });
})();
