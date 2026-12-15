(() => {
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const galleryButton = target.closest('[data-image]');
        if (galleryButton) {
            const main = document.getElementById('productMainImage');
            if (main instanceof HTMLImageElement) {
                main.src = galleryButton.dataset.image || '';
                main.alt = galleryButton.dataset.alt || '';
            }
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const message = submitter?.dataset.confirm || form.dataset.confirm;
        if (!message) return;

        const bypass = submitter?.dataset.confirmBypass === '1' || form.dataset.confirmBypass === '1';
        if (bypass) {
            if (submitter) delete submitter.dataset.confirmBypass;
            delete form.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        window.AppConfirm.confirm(message).then((confirmed) => {
            if (!confirmed || !form.isConnected) return;
            if (submitter?.dataset.confirm) submitter.dataset.confirmBypass = '1';
            else form.dataset.confirmBypass = '1';
            if (submitter) form.requestSubmit(submitter);
            else form.requestSubmit();
        });
    }, true);

    const timer = document.getElementById('paymentCountdown');
    if (timer) {
        const deadline = new Date((timer.dataset.deadline || '').replace(' ', 'T')).getTime();
        if (Number.isFinite(deadline)) {
            const render = () => {
                const remaining = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                timer.textContent = `${Math.floor(remaining / 60)} phút ${remaining % 60} giây`;
                if (remaining === 0) {
                    window.clearInterval(countdown);
                    window.location.reload();
                }
            };
            const countdown = window.setInterval(render, 1000);
            render();
        }
    }

    document.querySelectorAll('.progress-bar[data-progress]').forEach((bar) => {
        const progress = Math.max(0, Math.min(100, Number(bar.dataset.progress) || 0));
        bar.style.width = `${progress}%`;
    });

    const updateEstimatedWeight = (form) => {
        const quantityInput = form.querySelector('[data-estimate-weight-grams]');
        const output = form.querySelector('[data-estimated-total-weight]');
        if (!(quantityInput instanceof HTMLInputElement) || !output) return;
        const perUnitGrams = Number(quantityInput.dataset.estimateWeightGrams);
        const quantity = Number(quantityInput.value);
        if (!Number.isFinite(perUnitGrams) || perUnitGrams <= 0 || !Number.isInteger(quantity) || quantity < 1) {
            output.textContent = '';
            return;
        }
        const totalGrams = perUnitGrams * quantity;
        output.textContent = `Tổng khoảng ${totalGrams.toLocaleString('vi-VN', { maximumFractionDigits: 2 })}g`;
    };
    document.querySelectorAll('form[data-estimated-weight-form]').forEach(updateEstimatedWeight);
    document.addEventListener('input', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || !target.matches('[data-estimate-weight-grams]')) return;
        const form = target.closest('form[data-estimated-weight-form]');
        if (form) updateEstimatedWeight(form);
    });

    const productQuantityForms = [...document.querySelectorAll('form[data-product-quantity-form]')];
    const updateProductPurchase = (form) => {
        const input = form.querySelector('[data-product-quantity]');
        const subtotal = form.querySelector('[data-product-subtotal]');
        if (!(input instanceof HTMLInputElement) || !subtotal) return;

        const quantity = Number(input.value);
        const unitPrice = Number(form.dataset.unitPriceVnd);
        const minimum = Number(input.min) || 1;
        const maximum = Number(input.max) || minimum;
        const step = Number(input.step) || 1;
        const isFlashSaleForm = form.hasAttribute('data-flash-sale-product-form');
        const isLocked = form.dataset.flashSaleLocked === '1';
        const decrease = form.querySelector('[data-product-quantity-step="-1"]');
        const increase = form.querySelector('[data-product-quantity-step="1"]');
        const validNumber = input.value !== '' && Number.isFinite(quantity);
        const validQuantity = validNumber
            && quantity >= minimum
            && quantity <= maximum
            && (!isFlashSaleForm || Number.isInteger(quantity));

        if (decrease instanceof HTMLButtonElement) decrease.disabled = isLocked || !validNumber || quantity <= minimum;
        if (increase instanceof HTMLButtonElement) increase.disabled = isLocked || !validNumber || quantity >= maximum;
        if (isFlashSaleForm) {
            const error = form.querySelector('[data-product-quantity-error]');
            if (error) {
                let message = '';
                if (!validNumber) {
                    message = 'Vui lòng nhập số lượng hợp lệ.';
                } else if (!Number.isInteger(quantity)) {
                    message = 'Số lượng Flash Sale phải là số nguyên.';
                } else if (quantity < minimum) {
                    message = `Số lượng tối thiểu là ${minimum}.`;
                } else if (quantity > maximum) {
                    const remaining = Number(input.dataset.flashRemaining);
                    const userRemaining = Number(input.dataset.flashUserRemaining);
                    const stock = Number(input.dataset.flashStock);
                    if (Number.isFinite(remaining) && quantity > remaining) {
                        message = `Flash Sale chỉ còn ${remaining.toLocaleString('vi-VN')} suất.`;
                    } else if (Number.isFinite(userRemaining) && quantity > userRemaining) {
                        message = `Bạn chỉ còn được mua ${userRemaining.toLocaleString('vi-VN')} suất Flash Sale.`;
                    } else if (Number.isFinite(stock) && quantity > stock) {
                        message = `Tồn kho hiện chỉ còn ${stock.toLocaleString('vi-VN')} sản phẩm.`;
                    } else {
                        message = `Bạn chỉ có thể chọn tối đa ${maximum.toLocaleString('vi-VN')} sản phẩm.`;
                    }
                }
                error.textContent = message;
                error.hidden = message === '';
                input.setAttribute('aria-invalid', String(message !== ''));
            }
            form.querySelectorAll('.product-detail-buy-actions button[type="submit"]').forEach((button) => {
                button.disabled = !validQuantity || isLocked;
            });
        }
        document.querySelectorAll('[data-product-submit-for]').forEach((button) => {
            if (button.dataset.productSubmitFor === form.id) button.disabled = !validQuantity || isLocked;
        });
        if (!validQuantity || !Number.isFinite(unitPrice) || unitPrice < 0) {
            subtotal.textContent = '—';
            return;
        }

        const normalizedQuantity = Math.round(quantity / step) * step;
        subtotal.textContent = `${Math.round(unitPrice * normalizedQuantity).toLocaleString('vi-VN')} ₫`;
    };
    productQuantityForms.forEach((form) => updateProductPurchase(form));

    document.addEventListener('input', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.matches('[data-product-quantity]')) return;
        const form = input.closest('form[data-product-quantity-form]');
        if (form) updateProductPurchase(form);
    });
    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || !input.matches('[data-product-quantity]')) return;
        const form = input.closest('form[data-product-quantity-form]');
        if (!form) return;

        const minimum = Number(input.min) || 1;
        const maximum = Number(input.max) || minimum;
        const quantity = Number(input.value);
        if (Number.isFinite(quantity) && !form.hasAttribute('data-flash-sale-product-form')) {
            input.value = String(Math.max(minimum, Math.min(maximum, Math.round(quantity))));
        }
        updateProductPurchase(form);
        if (form.hasAttribute('data-estimated-weight-form')) updateEstimatedWeight(form);
    });
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const button = target.closest('[data-product-quantity-step], [data-product-quantity-preset]');
        if (!(button instanceof HTMLButtonElement) || button.disabled) return;
        const form = button.closest('form[data-product-quantity-form]');
        const input = form?.querySelector('[data-product-quantity]');
        if (!(input instanceof HTMLInputElement)) return;

        const minimum = Number(input.min) || 1;
        const maximum = Number(input.max) || minimum;
        const current = Number(input.value);
        const base = Number.isFinite(current) ? Math.round(current) : minimum;
        const preset = Number(button.dataset.productQuantityPreset);
        const direction = Number(button.dataset.productQuantityStep);
        const next = Number.isFinite(preset) ? preset : base + direction * (Number(input.step) || 1);
        input.value = String(Math.max(minimum, Math.min(maximum, Math.round(next))));
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    const productTabs = document.querySelector('[data-product-tabs]');
    if (productTabs) {
        const tabList = productTabs.querySelector('[role="tablist"]');
        const tabs = [...productTabs.querySelectorAll('[data-product-tab]')];
        const panels = [...productTabs.querySelectorAll('[data-product-panel]')];
        const activateProductTab = (name, focus = false) => {
            const activeTab = tabs.find((tab) => tab.dataset.productTab === name);
            if (!activeTab) return;
            tabs.forEach((tab) => {
                const selected = tab === activeTab;
                tab.classList.toggle('is-active', selected);
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.productPanel !== name;
            });
            if (focus) activeTab.focus();
        };
        tabs.forEach((tab) => {
            tab.addEventListener('click', () => activateProductTab(tab.dataset.productTab || 'description'));
        });
        tabList?.addEventListener('keydown', (event) => {
            const currentIndex = tabs.indexOf(document.activeElement);
            if (currentIndex < 0) return;
            let nextIndex = currentIndex;
            if (event.key === 'ArrowRight') nextIndex = (currentIndex + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = tabs.length - 1;
            else return;
            event.preventDefault();
            activateProductTab(tabs[nextIndex].dataset.productTab || 'description', true);
        });
        document.querySelectorAll('[data-open-product-tab]').forEach((link) => {
            link.addEventListener('click', () => {
                activateProductTab(link.dataset.openProductTab || 'description');
            });
        });
        const activateFromHash = () => {
            if (window.location.hash === '#reviews') activateProductTab('reviews');
        };
        window.addEventListener('hashchange', activateFromHash);
        activateFromHash();
    }

    const mobileBuyBar = document.querySelector('[data-product-mobile-buy-bar]');
    const mainPurchaseBox = document.querySelector('[data-product-purchase-box]');
    if (mobileBuyBar && mainPurchaseBox) {
        const setMobileBuyBarVisibility = (visible) => {
            mobileBuyBar.classList.toggle('is-visible', visible);
            mobileBuyBar.setAttribute('aria-hidden', String(!visible));
        };
        if ('IntersectionObserver' in window) {
            const purchaseObserver = new IntersectionObserver(([entry]) => {
                setMobileBuyBarVisibility(!entry.isIntersecting);
            });
            purchaseObserver.observe(mainPurchaseBox);
        } else {
            const updateMobileBuyBar = () => {
                const bounds = mainPurchaseBox.getBoundingClientRect();
                setMobileBuyBarVisibility(bounds.bottom <= 0 || bounds.top >= window.innerHeight);
            };
            window.addEventListener('scroll', updateMobileBuyBar, { passive: true });
            window.addEventListener('resize', updateMobileBuyBar);
            updateMobileBuyBar();
        }
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (
            form.hasAttribute('data-ajax-form')
            || form.hasAttribute('data-cart-add')
            || form.hasAttribute('data-cart-update')
            || form.hasAttribute('data-wishlist-toggle')
            || form.hasAttribute('data-review-submit')
            || form.id === 'resend-verification-form'
        ) return;
        if (form.dataset.submitting === '1') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = '1';
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
            button.disabled = true;
        });
    });
})();
