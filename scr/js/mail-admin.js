(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const submit = async (url, body = null, persistOnReload = false) => {
        if (body instanceof FormData && !body.has('_token')) {
            body.set('_token', csrf);
        }
        const headers = { 'X-CSRF-Token': csrf, Accept: 'application/json' };
        if (body) headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
        const response = await fetch(url, { method: 'POST', headers, body });
        const result = await response.json();
        if (!response.ok || typeof result.success !== 'boolean' || typeof result.message !== 'string') {
            throw new Error(result.message || 'Máy chủ trả về phản hồi không hợp lệ.');
        }
        window.AppToast.show(result.message, result.success ? 'success' : 'error', {
            persistOnReload: persistOnReload && result.success
        });
        return result;
    };

    document.getElementById('mail-driver-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        try {
            const result = await submit(form.action, new URLSearchParams(new FormData(form)), true);
            if (result.success) window.location.reload();
        } catch (error) {
            window.AppToast.show(error instanceof Error ? error.message : 'Chưa thể lưu cấu hình gửi email.', 'error');
        }
    });

    document.getElementById('mail-test-button')?.addEventListener('click', async (event) => {
        try {
            await submit(event.currentTarget.dataset.url);
        } catch (error) {
            window.AppToast.show(error instanceof Error ? error.message : 'Chưa thể gửi thư kiểm tra.', 'error');
        }
    });

    document.querySelectorAll('.mail-resend-button').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await submit(button.dataset.url, null, true);
                window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                window.AppToast.show(error instanceof Error ? error.message : 'Chưa thể gửi lại email.', 'error');
            }
        });
    });
})();
