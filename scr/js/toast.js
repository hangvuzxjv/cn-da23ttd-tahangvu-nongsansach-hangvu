(() => {
    const icons = {
        success: '✓',
        error: '×',
        warning: '!',
        info: 'i'
    };
    const labels = {
        success: 'Thành công',
        error: 'Lỗi',
        warning: 'Cảnh báo',
        info: 'Thông tin'
    };
    const queue = [];
    const active = new Set();
    let toastRoot;
    let confirmActive = false;
    const confirmQueue = [];
    const seenMessages = new Set();
    const seenTexts = new Set();

    function getToastRoot() {
        if (toastRoot) return toastRoot;
        toastRoot = document.createElement('div');
        toastRoot.className = 'app-toast-stack';
        toastRoot.setAttribute('role', 'region');
        toastRoot.setAttribute('aria-label', 'Thông báo');
        toastRoot.setAttribute('aria-live', 'polite');
        toastRoot.setAttribute('aria-relevant', 'additions text');
        document.body.appendChild(toastRoot);
        return toastRoot;
    }

    function normalizeMessage(message) {
        return String(message || '').trim().replace(/\s+/g, ' ');
    }

    function dismissToast(toast) {
        if (!active.has(toast)) return;
        active.delete(toast);
        toast.classList.add('is-leaving');
        window.setTimeout(() => {
            toast.remove();
            renderQueuedToast();
        }, 180);
    }

    function renderQueuedToast() {
        while (active.size < 3 && queue.length) {
            const item = queue.shift();
            const toast = document.createElement('section');
            toast.className = `app-toast app-toast--${item.type}`;
            toast.setAttribute('role', item.type === 'error' ? 'alert' : 'status');
            toast.setAttribute('aria-label', labels[item.type]);

            const icon = document.createElement('span');
            icon.className = 'app-toast__icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = icons[item.type];

            const content = document.createElement('div');
            content.className = 'app-toast__content';
            const message = document.createElement('p');
            message.className = 'app-toast__message';
            message.textContent = item.message;
            content.appendChild(message);

            if (item.actionLabel && item.actionUrl) {
                let actionUrl;
                try {
                    const candidate = new URL(item.actionUrl, window.location.href);
                    if (candidate.origin === window.location.origin) actionUrl = candidate.href;
                } catch (error) {
                    actionUrl = null;
                }
                if (actionUrl) {
                    const action = document.createElement('a');
                    action.className = 'app-toast__action';
                    action.href = actionUrl;
                    action.textContent = item.actionLabel;
                    content.appendChild(action);
                }
            }

            const close = document.createElement('button');
            close.className = 'app-toast__close';
            close.type = 'button';
            close.setAttribute('aria-label', 'Đóng thông báo');
            close.textContent = '×';
            close.addEventListener('click', () => dismissToast(toast));

            const progress = document.createElement('span');
            progress.className = 'app-toast__progress';
            progress.setAttribute('aria-hidden', 'true');
            progress.style.animationDuration = `${item.duration}ms`;

            toast.append(icon, content, close, progress);
            getToastRoot().appendChild(toast);
            active.add(toast);
            window.requestAnimationFrame(() => toast.classList.add('is-visible'));
            toast._dismissTimer = window.setTimeout(() => dismissToast(toast), item.duration);
        }
    }

    function show(message, type = 'info', options = {}) {
        const normalized = normalizeMessage(message);
        if (!normalized) return;
        const safeType = Object.prototype.hasOwnProperty.call(icons, type) ? type : 'info';
        const duration = Number.isFinite(options.duration)
            ? Math.max(1500, Math.min(10000, options.duration))
            : 3600;
        if (options.persistOnReload) {
            try {
                window.sessionStorage.setItem('app-toast-next', JSON.stringify({
                    message: normalized,
                    type: safeType,
                    actionLabel: typeof options.actionLabel === 'string' ? options.actionLabel : '',
                    actionUrl: typeof options.actionUrl === 'string' ? options.actionUrl : ''
                }));
            } catch (error) {
                console.warn('Không thể lưu thông báo để hiển thị sau khi tải lại trang.', error);
            }
        }
        queue.push({
            message: normalized,
            type: safeType,
            duration,
            actionLabel: typeof options.actionLabel === 'string' ? options.actionLabel : '',
            actionUrl: typeof options.actionUrl === 'string' ? options.actionUrl : ''
        });
        renderQueuedToast();
    }

    function finishConfirm(dialog, resolve, confirmed) {
        if (!dialog.isConnected) return;
        document.removeEventListener('keydown', dialog._keyHandler);
        dialog.remove();
        confirmActive = false;
        resolve(confirmed);
        const next = confirmQueue.shift();
        if (next) renderConfirm(next);
    }

    function renderConfirm(request) {
        confirmActive = true;
        const backdrop = document.createElement('div');
        backdrop.className = 'app-confirm-backdrop';
        const dialog = document.createElement('section');
        dialog.className = 'app-confirm';
        dialog.setAttribute('role', 'alertdialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-labelledby', 'appConfirmTitle');
        dialog.setAttribute('aria-describedby', 'appConfirmMessage');

        const heading = document.createElement('h2');
        heading.className = 'app-confirm__title';
        heading.id = 'appConfirmTitle';
        heading.textContent = request.title || 'Xác nhận thao tác';
        const message = document.createElement('p');
        message.className = 'app-confirm__message';
        message.id = 'appConfirmMessage';
        message.textContent = request.message;

        const actions = document.createElement('div');
        actions.className = 'app-confirm__actions';
        const cancel = document.createElement('button');
        cancel.className = 'app-confirm__cancel';
        cancel.type = 'button';
        cancel.textContent = request.cancelLabel || 'Quay lại';
        const confirm = document.createElement('button');
        confirm.className = 'app-confirm__submit';
        confirm.type = 'button';
        confirm.textContent = request.confirmLabel || 'Xác nhận';
        actions.append(cancel, confirm);
        dialog.append(heading, message, actions);
        backdrop.appendChild(dialog);
        document.body.appendChild(backdrop);
        document.body.classList.add('app-confirm-open');

        const close = (result) => {
            const hasNext = confirmQueue.length > 0;
            document.body.classList.remove('app-confirm-open');
            finishConfirm(backdrop, request.resolve, result);
            if (!hasNext) request.previousFocus?.focus?.();
        };
        cancel.addEventListener('click', () => close(false));
        confirm.addEventListener('click', () => close(true));
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) close(false);
        });
        backdrop._keyHandler = (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close(false);
            } else if (event.key === 'Tab') {
                event.preventDefault();
                (event.shiftKey ? confirm : cancel).focus();
            }
        };
        document.addEventListener('keydown', backdrop._keyHandler);
        window.requestAnimationFrame(() => cancel.focus());
    }

    function confirmAction(message, options = {}) {
        return new Promise((resolve) => {
            const request = {
                message: normalizeMessage(message) || 'Bạn có chắc muốn tiếp tục?',
                title: options.title,
                confirmLabel: options.confirmLabel,
                cancelLabel: options.cancelLabel,
                previousFocus: document.activeElement,
                resolve
            };
            if (confirmActive) confirmQueue.push(request);
            else renderConfirm(request);
        });
    }

    window.AppToast = { show };
    window.AppConfirm = { confirm: confirmAction };

    try {
        const savedToast = window.sessionStorage.getItem('app-toast-next');
        if (savedToast) {
            window.sessionStorage.removeItem('app-toast-next');
            const pendingToast = JSON.parse(savedToast);
            if (pendingToast && typeof pendingToast.message === 'string'
                && typeof pendingToast.type === 'string') {
                const normalizedMessage = normalizeMessage(pendingToast.message);
                seenMessages.add(`${pendingToast.type}:${normalizedMessage}`);
                seenTexts.add(normalizedMessage);
                show(pendingToast.message, pendingToast.type, pendingToast);
            }
        }
    } catch (error) {
        console.warn('Không thể khôi phục thông báo sau khi tải lại trang.', error);
    }

    document.querySelectorAll('[data-app-flash-toast]').forEach((marker) => {
        const message = normalizeMessage(marker.textContent);
        const type = marker.dataset.toastType || 'info';
        const normalized = `${type}:${message}`;
        if (message && !seenMessages.has(normalized)) {
            seenMessages.add(normalized);
            seenTexts.add(message);
            show(message, type, {
                actionLabel: marker.dataset.toastActionLabel,
                actionUrl: marker.dataset.toastActionUrl
            });
        }
        marker.remove();
    });

    document.querySelectorAll('.alert.alert-success, .alert.alert-danger').forEach((notice) => {
        if (notice.hidden || notice.classList.contains('d-none')) return;
        const message = normalizeMessage(notice.textContent);
        const type = notice.classList.contains('alert-success') ? 'success' : 'error';
        const normalized = `${type}:${message}`;
        if (message && !seenMessages.has(normalized)) {
            seenMessages.add(normalized);
            seenTexts.add(message);
            show(message, type);
        }
        notice.remove();
    });

    document.querySelectorAll('.alert.alert-warning, .alert.alert-info').forEach((notice) => {
        if (notice.hidden || notice.classList.contains('d-none')) return;
        const message = normalizeMessage(notice.textContent);
        if (message && seenTexts.has(message)) notice.remove();
    });
})();
