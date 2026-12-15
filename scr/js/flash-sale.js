(() => {
    const roots = [...document.querySelectorAll('[data-flash-sale-root]')];

    roots.forEach((root) => {
        let serverEpoch = Date.parse(root.dataset.serverTime || '');
        let synchronizedAt = performance.now();
        let reloading = false;
        const progressUrl = root.dataset.progressUrl;
        const hasActiveCampaign = () => root.dataset.hasActive === '1';
        const lockMobileLoginLinks = (label) => {
            root.ownerDocument.querySelectorAll('[data-product-flash-sale-mobile-login]').forEach((link) => {
                link.removeAttribute('href');
                link.setAttribute('aria-disabled', 'true');
                link.textContent = label;
            });
        };
        const lockProductForm = (form, reason, mobileLabel) => {
            form.dataset.flashSaleLocked = '1';
            const quantity = form.querySelector('[data-product-quantity]');
            const error = form.querySelector('[data-product-quantity-error]');
            const availability = form.querySelector('[data-flash-sale-availability]');
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }
            if (availability) {
                availability.textContent = reason;
                availability.hidden = false;
            }
            if (quantity) quantity.dispatchEvent(new Event('input', { bubbles: true }));
            form.querySelectorAll(
                '[data-product-quantity], [data-product-quantity-step], [data-product-quantity-preset], button[type="submit"]'
            ).forEach((control) => { control.disabled = true; });
            const item = form.closest('[data-flash-item]');
            const status = item?.querySelector('[data-product-flash-status]');
            if (status) {
                status.textContent = mobileLabel === 'Hết suất' ? 'Hết suất' : 'Đã kết thúc';
                status.hidden = false;
            }
            root.ownerDocument.querySelectorAll('[data-product-submit-for]').forEach((button) => {
                if (button.dataset.productSubmitFor === form.id) {
                    button.disabled = true;
                    button.textContent = mobileLabel;
                }
            });
            lockMobileLoginLinks(mobileLabel);
        };

        const slots = [...root.querySelectorAll('[data-campaign-slot]')];
        const endedFilter = root.querySelector('[data-campaign-filter="ended"]');
        const campaigns = [...root.querySelectorAll('[data-flash-campaign]')];
        if (slots.length || endedFilter) {
            const endedCampaigns = campaigns.filter((campaign) => campaign.dataset.campaignState === 'ended');
            const moreControls = root.querySelector('[data-flash-ended-more-controls]');
            const moreButton = root.querySelector('[data-flash-ended-more]');
            const selectedBar = root.querySelector('[data-flash-selected-bar]');
            const selectedName = root.querySelector('[data-selected-campaign-name]');
            const selectedLabel = root.querySelector('[data-selected-countdown-label]');
            const selectedCountdown = root.querySelector('[data-selected-countdown]');
            const reminderButton = root.querySelector('[data-flash-reminder]');
            const reminderStatus = root.querySelector('[data-flash-reminder-status]');
            const reminderStorageKey = 'hangvu.flash-sale-reminders';
            const reminderTimers = new Map();
            let reminders = [];
            let endedVisibleLimit = 10;
            let currentMode = root.dataset.defaultFilter === 'ended' ? 'ended' : 'schedule';
            let selectedCampaignId = Number(root.dataset.defaultCampaignId) || 0;
            const setReminderMessage = (message) => {
                if (reminderStatus) reminderStatus.textContent = message;
            };
            const saveReminders = () => {
                try {
                    window.localStorage.setItem(reminderStorageKey, JSON.stringify(reminders));
                    return true;
                } catch (error) {
                    setReminderMessage('Không thể lưu lời nhắc trên thiết bị này.');
                    return false;
                }
            };
            try {
                const storedReminders = JSON.parse(window.localStorage.getItem(reminderStorageKey) || '[]');
                if (!Array.isArray(storedReminders)) throw new TypeError('Invalid Flash Sale reminder data.');
                const now = Date.now();
                reminders = storedReminders.filter((reminder) => (
                    reminder
                    && Number.isInteger(Number(reminder.campaignId))
                    && typeof reminder.name === 'string'
                    && Number.isFinite(Date.parse(reminder.startsAt))
                    && Number.isFinite(Date.parse(reminder.endsAt))
                    && Date.parse(reminder.endsAt) > now
                ));
            } catch (error) {
                setReminderMessage('Không thể đọc lời nhắc đã lưu trên thiết bị này.');
            }
            const syncReminderButton = () => {
                if (!reminderButton) return;
                const reminderIsSet = reminders.some(
                    (reminder) => Number(reminder.campaignId) === Number(reminderButton.dataset.campaignId)
                );
                reminderButton.textContent = reminderIsSet ? 'Đã nhắc' : 'Nhắc tôi';
                reminderButton.setAttribute('aria-pressed', String(reminderIsSet));
            };
            const removeReminder = (campaignId) => {
                reminders = reminders.filter((reminder) => Number(reminder.campaignId) !== campaignId);
                const timer = reminderTimers.get(campaignId);
                if (timer) window.clearTimeout(timer);
                reminderTimers.delete(campaignId);
                saveReminders();
                syncReminderButton();
            };
            const notifyReminder = (reminder) => {
                const now = Date.now();
                if (now >= Date.parse(reminder.endsAt)) {
                    removeReminder(Number(reminder.campaignId));
                    return;
                }
                if ('Notification' in window && window.Notification.permission === 'granted') {
                    try {
                        new window.Notification('Flash Sale bắt đầu', { body: reminder.name });
                    } catch (error) {
                        setReminderMessage('Không thể hiện thông báo. Hãy mở lại trang để xem chương trình.');
                    }
                }
                setReminderMessage(`Flash Sale "${reminder.name}" đã bắt đầu.`);
                removeReminder(Number(reminder.campaignId));
            };
            const scheduleReminder = (reminder) => {
                const campaignId = Number(reminder.campaignId);
                const delay = Date.parse(reminder.startsAt) - Date.now();
                if (delay <= 0) {
                    notifyReminder(reminder);
                    return;
                }
                const timer = window.setTimeout(() => {
                    if (Date.parse(reminder.startsAt) > Date.now()) {
                        scheduleReminder(reminder);
                    } else {
                        notifyReminder(reminder);
                    }
                }, Math.min(delay, 2147480000));
                reminderTimers.set(campaignId, timer);
            };
            const updateSelectedCampaign = (slot) => {
                const showSchedule = currentMode === 'schedule' && Boolean(slot);
                if (selectedBar) selectedBar.hidden = !showSchedule;
                slots.forEach((candidate) => {
                    const selected = showSchedule && Number(candidate.dataset.campaignId) === selectedCampaignId;
                    candidate.classList.toggle('is-selected', selected);
                    candidate.setAttribute('aria-selected', String(selected));
                });
                if (!showSchedule) {
                    if (reminderButton) reminderButton.hidden = true;
                    return;
                }
                const isActive = slot.dataset.campaignState === 'active';
                if (selectedName) selectedName.textContent = slot.dataset.campaignName || '';
                if (selectedLabel) selectedLabel.textContent = isActive ? 'Kết thúc trong' : 'Bắt đầu sau';
                if (selectedCountdown) {
                    selectedCountdown.dataset.countdownTarget = isActive
                        ? slot.dataset.endsAt
                        : slot.dataset.startsAt;
                    selectedCountdown.setAttribute(
                        'aria-label',
                        isActive ? 'Thời gian đến khi kết thúc' : 'Thời gian đến khi bắt đầu'
                    );
                }
                if (reminderButton) {
                    reminderButton.hidden = isActive;
                    reminderButton.dataset.campaignId = slot.dataset.campaignId;
                    reminderButton.dataset.campaignName = slot.dataset.campaignName;
                    reminderButton.dataset.startsAt = slot.dataset.startsAt;
                    reminderButton.dataset.endsAt = slot.dataset.endsAt;
                    syncReminderButton();
                }
            };
            const applyCampaignSelection = () => {
                let visibleCampaigns = 0;
                let endedIndex = 0;
                campaigns.forEach((campaign) => {
                    let visible = false;
                    if (currentMode === 'ended' && campaign.dataset.campaignState === 'ended') {
                        visible = endedIndex < endedVisibleLimit;
                        endedIndex += 1;
                    } else if (currentMode === 'schedule') {
                        visible = Number(campaign.dataset.campaignId) === selectedCampaignId;
                    }
                    campaign.hidden = !visible;
                    if (visible) visibleCampaigns += 1;
                });
                const selectedSlot = slots.find(
                    (slot) => Number(slot.dataset.campaignId) === selectedCampaignId
                );
                if (currentMode === 'schedule' && !selectedSlot) {
                    currentMode = 'ended';
                    return applyCampaignSelection();
                }
                const endedSelected = currentMode === 'ended';
                if (endedFilter) {
                    endedFilter.classList.toggle('active', endedSelected);
                    endedFilter.setAttribute('aria-pressed', String(endedSelected));
                }
                const emptyState = root.querySelector('[data-flash-filter-empty]');
                if (emptyState) emptyState.hidden = visibleCampaigns > 0;
                if (moreControls) {
                    moreControls.hidden = !endedSelected || endedCampaigns.length <= endedVisibleLimit;
                }
                updateSelectedCampaign(selectedSlot);
            };
            slots.forEach((slot) => {
                slot.addEventListener('click', () => {
                    selectedCampaignId = Number(slot.dataset.campaignId);
                    currentMode = 'schedule';
                    applyCampaignSelection();
                });
            });
            endedFilter?.addEventListener('click', () => {
                currentMode = 'ended';
                applyCampaignSelection();
            });
            moreButton?.addEventListener('click', () => {
                endedVisibleLimit += 10;
                applyCampaignSelection();
            });
            reminderButton?.addEventListener('click', async () => {
                const campaignId = Number(reminderButton.dataset.campaignId);
                const existing = reminders.some((reminder) => Number(reminder.campaignId) === campaignId);
                if (existing) {
                    removeReminder(campaignId);
                    setReminderMessage('Đã hủy lời nhắc.');
                    return;
                }
                const reminder = {
                    campaignId,
                    name: reminderButton.dataset.campaignName || 'Flash Sale',
                    startsAt: reminderButton.dataset.startsAt || '',
                    endsAt: reminderButton.dataset.endsAt || '',
                };
                if (!Number.isFinite(Date.parse(reminder.startsAt)) || !Number.isFinite(Date.parse(reminder.endsAt))) {
                    setReminderMessage('Không thể đặt lời nhắc cho khung giờ này.');
                    return;
                }
                reminders.push(reminder);
                if (!saveReminders()) {
                    reminders = reminders.filter((entry) => Number(entry.campaignId) !== campaignId);
                    return;
                }
                syncReminderButton();
                setReminderMessage('Đã đặt lời nhắc trên thiết bị này.');
                scheduleReminder(reminder);
                if ('Notification' in window && window.Notification.permission === 'default') {
                    try {
                        await window.Notification.requestPermission();
                    } catch (error) {
                        setReminderMessage('Lời nhắc đã lưu, nhưng trình duyệt không cấp quyền thông báo.');
                    }
                }
            });
            reminders.forEach(scheduleReminder);
            applyCampaignSelection();
        }

        const sortSelect = root.querySelector('[data-flash-sort]');
        let currentSort = sortSelect?.value || 'discount';
        const sortCampaigns = (sortBy) => {
            root.querySelectorAll('[data-flash-grid]').forEach((grid) => {
                const cards = [...grid.querySelectorAll('[data-flash-item]')];
                cards.sort((left, right) => {
                    const soldOutOrder = Number(left.dataset.sortSoldOut) - Number(right.dataset.sortSoldOut);
                    if (soldOutOrder !== 0) return soldOutOrder;
                    const leftValue = Number(left.dataset[`sort${sortBy[0].toUpperCase()}${sortBy.slice(1)}`]);
                    const rightValue = Number(right.dataset[`sort${sortBy[0].toUpperCase()}${sortBy.slice(1)}`]);
                    return sortBy === 'discount' ? rightValue - leftValue : leftValue - rightValue;
                });
                cards.forEach((card) => grid.append(card));
            });
        };
        if (sortSelect) {
            sortCampaigns(currentSort);
            sortSelect.addEventListener('change', () => {
                currentSort = sortSelect.value;
                sortCampaigns(currentSort);
            });
        }

        const syncQuantityButtons = (input) => {
            const controls = input.closest('[data-flash-quantity-controls]');
            if (!controls) return;
            const minimum = Number(input.min) || 1;
            const maximum = Math.max(minimum, Number(input.max) || Number(input.dataset.maxBuy) || minimum);
            const value = Number(input.value);
            const quantity = Number.isFinite(value) ? value : minimum;
            const decrease = controls.querySelector('[data-flash-quantity-step="-1"]');
            const increase = controls.querySelector('[data-flash-quantity-step="1"]');
            if (decrease) decrease.disabled = quantity <= minimum;
            if (increase) increase.disabled = quantity >= maximum;
        };
        root.querySelectorAll('[data-flash-quantity-controls] input[name="quantity"]').forEach((input) => {
            syncQuantityButtons(input);
            input.addEventListener('input', () => syncQuantityButtons(input));
            input.addEventListener('change', () => syncQuantityButtons(input));
        });
        root.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) return;
            const button = target.closest('[data-flash-quantity-step]');
            if (!(button instanceof HTMLButtonElement) || button.disabled) return;
            const controls = button.closest('[data-flash-quantity-controls]');
            const input = controls?.querySelector('input[name="quantity"][data-max-buy]');
            if (!input) return;
            const minimum = Number(input.min) || 1;
            const maximum = Math.max(minimum, Number(input.max) || Number(input.dataset.maxBuy) || minimum);
            const current = Number(input.value);
            const quantity = Number.isFinite(current) ? Math.max(minimum, Math.min(maximum, current)) : minimum;
            const step = Number(button.dataset.flashQuantityStep);
            input.value = String(Math.max(minimum, Math.min(maximum, quantity + step)));
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            syncQuantityButtons(input);
        });

        const carousel = root.querySelector('[data-flash-carousel]');
        const carouselControls = root.querySelector('[data-flash-carousel-controls]');
        if (carousel && carouselControls) {
            const previous = carouselControls.querySelector('[data-flash-carousel-prev]');
            const next = carouselControls.querySelector('[data-flash-carousel-next]');
            const updateCarouselControls = () => {
                const canScroll = carousel.scrollWidth > carousel.clientWidth + 1;
                carouselControls.hidden = !canScroll;
                carousel.classList.toggle('is-centered', !canScroll);
                if (!canScroll) return;
                const maxScroll = carousel.scrollWidth - carousel.clientWidth;
                if (previous) previous.disabled = carousel.scrollLeft <= 1;
                if (next) next.disabled = carousel.scrollLeft >= maxScroll - 1;
            };
            const scrollCarousel = (direction) => {
                const firstItem = carousel.querySelector('[data-flash-carousel-item]');
                if (!firstItem) return;
                const gap = Number.parseFloat(getComputedStyle(carousel).columnGap) || 0;
                carousel.scrollBy({
                    left: direction * (firstItem.getBoundingClientRect().width + gap),
                    behavior: 'smooth'
                });
            };

            previous?.addEventListener('click', () => scrollCarousel(-1));
            next?.addEventListener('click', () => scrollCarousel(1));
            carousel.addEventListener('scroll', updateCarouselControls, { passive: true });
            window.addEventListener('resize', updateCarouselControls);
            updateCarouselControls();
        }

        const estimatedServerNow = () => serverEpoch + (performance.now() - synchronizedAt);
        const lockActions = (reason = 'Chương trình đã kết thúc; đang cập nhật…', mobileLabel = 'Đã kết thúc') => {
            root.querySelectorAll('form[data-flash-sale-product-form]').forEach((form) => {
                lockProductForm(form, reason, mobileLabel);
            });
            lockMobileLoginLinks(mobileLabel);
            root.querySelectorAll('[data-flash-action]').forEach((action) => {
                if (action.closest('form[data-flash-sale-product-form]')) return;
                action.replaceChildren();
                const button = document.createElement('button');
                button.type = 'button';
                button.disabled = true;
                button.className = 'btn btn-secondary w-100';
                button.textContent = reason;
                action.append(button);
            });
        };
        const updateCountdowns = () => {
            const now = estimatedServerNow();
            const counters = [
                ...root.querySelectorAll('[data-countdown-target]'),
                ...root.ownerDocument.querySelectorAll('.flash-sale-banner [data-countdown-target]')
            ];
            counters.forEach((counter) => {
                const target = Date.parse(counter.dataset.countdownTarget || '');
                const seconds = Math.max(0, Math.ceil((target - now) / 1000));
                const days = Math.floor(seconds / 86400);
                const hours = Math.floor((seconds % 86400) / 3600);
                const minutes = Math.floor((seconds % 3600) / 60);
                const remainingSeconds = seconds % 60;
                const clock = [hours, minutes, remainingSeconds].map((value) => String(value).padStart(2, '0')).join(':');
                const hoursDisplay = counter.querySelector('[data-countdown-hours]');
                const minutesDisplay = counter.querySelector('[data-countdown-minutes]');
                const secondsDisplay = counter.querySelector('[data-countdown-seconds]');
                if (hoursDisplay && minutesDisplay && secondsDisplay) {
                    const daysDisplay = counter.querySelector('[data-countdown-days]');
                    if (daysDisplay) {
                        daysDisplay.hidden = days === 0;
                        daysDisplay.textContent = days > 0 ? `${days} ngày` : '';
                    }
                    hoursDisplay.textContent = String(hours).padStart(2, '0');
                    minutesDisplay.textContent = String(minutes).padStart(2, '0');
                    secondsDisplay.textContent = String(remainingSeconds).padStart(2, '0');
                    counter.classList.toggle('flash-sale-countdown--urgent', seconds > 0 && seconds < 3600);
                } else {
                    counter.textContent = days > 0 ? `${days} ngày ${clock}` : clock;
                }
                if (seconds === 0 && !reloading) {
                    reloading = true;
                    lockActions('Flash Sale đã hết giờ.', 'Đã kết thúc');
                    window.setTimeout(() => window.location.reload(), root.dataset.productFlashSale === '1' ? 1500 : 800);
                }
            });
        };
        const updateProgress = (items) => {
            items.forEach((item) => {
                const card = root.querySelector(`[data-flash-item="${Number(item.item_id)}"]`);
                if (!card) return;
                const quota = Number(item.quota);
                const sold = Number(item.sold_quantity);
                const remaining = Math.max(0, quota - sold);
                const percent = quota > 0 ? Math.min(100, Math.round(sold * 100 / quota)) : 0;
                const soldRatio = quota > 0 ? sold / quota : 0;
                card.dataset.sold = String(sold);
                card.dataset.sortRemaining = String(remaining);
                const soldCount = card.querySelector('[data-sold-count]');
                if (soldCount) soldCount.textContent = sold.toLocaleString('vi-VN');
                const remainingCount = card.querySelector('[data-remaining]');
                if (remainingCount) remainingCount.textContent = remaining.toLocaleString('vi-VN');
                const progress = card.querySelector('[role="progressbar"]');
                if (progress) progress.setAttribute('aria-valuenow', String(percent));
                const bar = card.querySelector('[data-sold-progress]');
                const flashSaleCard = card.querySelector('.product-card--flash-sale');
                const productStatus = card.querySelector('[data-product-flash-status]');
                if (productStatus) {
                    const statusKey = remaining === 0 ? 'sold-out' : (soldRatio > .8 ? 'low' : '');
                    productStatus.dataset.status = statusKey;
                    productStatus.textContent = statusKey === 'sold-out' ? 'Hết suất' : (statusKey === 'low' ? '🔥 Sắp hết' : '');
                    productStatus.hidden = statusKey === '';
                }
                if (bar) {
                    bar.style.width = `${percent}%`;
                    if (flashSaleCard || productStatus) {
                        bar.dataset.progress = String(percent);
                        bar.classList.remove('flash-sale-progress--green', 'flash-sale-progress--orange', 'flash-sale-progress--red');
                        bar.classList.add(soldRatio > .8 ? 'flash-sale-progress--red' : (soldRatio >= .5 ? 'flash-sale-progress--orange' : 'flash-sale-progress--green'));
                    }
                }
                if (flashSaleCard) {
                    const soldOut = remaining === 0;
                    card.dataset.sortSoldOut = soldOut ? '1' : '0';
                    flashSaleCard.classList.toggle('product-card--flash-sale-sold-out', soldOut);
                    const status = card.querySelector('[data-flash-sale-status]');
                    if (status) {
                        const statusKey = soldOut ? 'sold-out'
                            : (sold === 0 ? 'new' : (soldRatio > .8 ? 'low' : ''));
                        status.dataset.status = statusKey;
                        status.textContent = statusKey === 'sold-out' ? 'Đã hết suất'
                            : (statusKey === 'new' ? 'Mới mở bán' : (statusKey === 'low' ? '🔥 Sắp hết' : ''));
                        status.hidden = statusKey === '';
                    }
                }
                if (remaining === 0) {
                    const productForm = card.querySelector('form[data-flash-sale-product-form]');
                    if (productForm) lockProductForm(productForm, 'Flash Sale đã hết suất.', 'Hết suất');
                    else lockMobileLoginLinks('Hết suất');
                    const action = card.querySelector('[data-flash-action]');
                    if (action && !productForm) {
                        action.replaceChildren();
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.disabled = true;
                        button.className = 'btn btn-secondary w-100';
                        button.textContent = 'Đã hết suất';
                        action.append(button);
                    }
                    return;
                }
                const action = card.querySelector('[data-flash-action]');
                if (action?.querySelector('button:disabled')?.textContent === 'Đã hết suất') {
                    window.location.reload();
                    return;
                }
                card.querySelectorAll('input[name="quantity"][data-max-buy]').forEach((input) => {
                    input.max = String(Math.min(Number(input.dataset.maxBuy), remaining));
                    input.dataset.flashRemaining = String(remaining);
                    const isProductForm = Boolean(input.closest('form[data-flash-sale-product-form]'));
                    if (Number(input.value) > Number(input.max) && !isProductForm) input.value = input.max;
                    if (isProductForm) input.dispatchEvent(new Event('input', { bubbles: true }));
                    syncQuantityButtons(input);
                });
            });
            sortCampaigns(currentSort);
        };
        const poll = async () => {
            if (!progressUrl || !hasActiveCampaign() || document.visibilityState !== 'visible') return;
            const message = root.querySelector('[data-flash-poll-message]');
            try {
                const response = await fetch(progressUrl, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Không thể cập nhật số suất Flash Sale.');
                const data = result.data;
                serverEpoch = Date.parse(data.server_time);
                synchronizedAt = performance.now();
                updateProgress(data.items || []);
                if (!data.has_active_campaign && hasActiveCampaign()) {
                    if (root.dataset.productFlashSale === '1') {
                        lockActions('Flash Sale đã kết thúc.', 'Đã kết thúc');
                        window.setTimeout(() => window.location.reload(), 1500);
                    } else {
                        window.location.reload();
                    }
                    return;
                }
                if (message) message.textContent = '';
            } catch (error) {
                if (message) message.textContent = error.message || 'Không thể cập nhật số suất. Vui lòng tải lại trang.';
            }
        };

        root.querySelectorAll('[data-sold-progress]').forEach((bar) => {
            const progress = Number(bar.dataset.progress);
            const boundedProgress = Number.isFinite(progress) ? Math.min(100, Math.max(0, progress)) : 0;
            bar.style.width = `${boundedProgress}%`;
        });
        updateCountdowns();
        window.setInterval(updateCountdowns, 1000);
        if (hasActiveCampaign()) {
            window.setInterval(poll, 20000);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') poll();
            });
        }
    });
})();
