(() => {
    'use strict';

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const field = toggle.closest('.auth-input-shell');
        const input = field?.querySelector('input[type="password"], input[type="text"]');
        if (!input) return;

        toggle.addEventListener('click', () => {
            const showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', showing ? 'true' : 'false');
            toggle.setAttribute('aria-label', showing ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            input.focus();
        });
    });

    document.querySelectorAll('[data-referral-toggle]').forEach((toggle) => {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!panel) return;

        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            panel.hidden = expanded;
            if (!expanded) panel.querySelector('input')?.focus();
        });
    });

    const form = document.querySelector('[data-register-form]');
    if (!form) return;

    const fields = Object.fromEntries(
        ['name', 'email', 'phone', 'password', 'password_confirmation', 'terms_accepted']
            .map((name) => [name, form.elements.namedItem(name)])
    );
    const strength = form.querySelector('[data-password-strength]');

    const clearServerError = (name) => {
        const wrapper = fields[name]?.closest('.auth-field, .auth-terms');
        const error = wrapper?.querySelector('[data-server-error]');
        if (error) error.hidden = true;
    };

    const setError = (name, message) => {
        const input = fields[name];
        const wrapper = input?.closest('.auth-field, .auth-terms');
        const error = wrapper?.querySelector('[data-client-error]');
        if (!input || !wrapper || !error) return;

        error.textContent = message;
        error.hidden = message === '';
        const invalid = message !== '' || Boolean(wrapper.querySelector('[data-server-error]:not([hidden])'));
        wrapper.classList.toggle('auth-field--invalid', invalid);
        input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    };

    const validate = (name) => {
        const value = typeof fields[name]?.value === 'string' ? fields[name].value.trim() : '';
        let error = '';

        if (name === 'name' && value === '') {
            error = 'Vui lòng nhập họ tên.';
        } else if (name === 'email') {
            if (value === '' || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                error = 'Vui lòng nhập email đúng định dạng.';
            } else if (!value.toLowerCase().endsWith('@gmail.com')) {
                error = 'Vui lòng sử dụng địa chỉ Gmail.';
            }
        } else if (name === 'phone' && !/^[0-9+()\-\s]{6,30}$/.test(value)) {
            error = 'Vui lòng nhập số điện thoại hợp lệ.';
        } else if (name === 'password') {
            const password = fields.password.value;
            if (password.length < 8 || !/\p{L}/u.test(password) || !/\d/.test(password)) {
                error = 'Mật khẩu cần ít nhất 8 ký tự, có chữ và số.';
            } else if (new TextEncoder().encode(password).length > 72) {
                error = 'Mật khẩu không được vượt quá 72 byte.';
            }
        } else if (name === 'password_confirmation'
            && fields.password_confirmation.value !== fields.password.value) {
            error = 'Mật khẩu nhập lại không khớp.';
        } else if (name === 'terms_accepted' && !fields.terms_accepted.checked) {
            error = 'Vui lòng đồng ý với điều khoản để tạo tài khoản.';
        }

        setError(name, error);
        return error === '';
    };

    const updateStrength = () => {
        if (!strength) return;
        const password = fields.password.value;
        const label = strength.querySelector('[data-strength-label]');
        const bars = strength.querySelectorAll('.auth-password-strength__bars i');
        const hasLetters = /\p{L}/u.test(password);
        const hasNumber = /\d/.test(password);
        const isLong = password.length >= 12;
        const hasSymbol = /[^\p{L}\d]/u.test(password);
        let level = 0;
        let text = 'Độ mạnh: Chưa nhập';

        if (password !== '') {
            const validParts = Number(password.length >= 8) + Number(hasLetters) + Number(hasNumber);
            level = validParts < 2 ? 1 : validParts === 2 ? 2 : (isLong || hasSymbol ? 3 : 2);
            text = `Độ mạnh: ${level === 1 ? 'Yếu' : level === 2 ? 'Vừa' : 'Mạnh'}`;
        }

        strength.dataset.level = String(level);
        if (label) label.textContent = text;
        bars.forEach((bar, index) => bar.classList.toggle('is-active', index < level));
    };

    const touched = new Set();
    ['name', 'email', 'phone', 'password', 'password_confirmation'].forEach((name) => {
        const input = fields[name];
        if (!input) return;
        input.addEventListener('blur', () => {
            touched.add(name);
            validate(name);
        });
        input.addEventListener('input', () => {
            clearServerError(name);
            if (touched.has(name)) validate(name);
            if (name === 'password') {
                updateStrength();
                if (touched.has('password_confirmation')) validate('password_confirmation');
            }
        });
    });
    fields.terms_accepted?.addEventListener('change', () => {
        touched.add('terms_accepted');
        clearServerError('terms_accepted');
        validate('terms_accepted');
    });

    form.addEventListener('submit', (event) => {
        const requiredFields = ['name', 'email', 'phone', 'password', 'password_confirmation'];
        const invalidFields = requiredFields.filter((name) => !validate(name));
        if (!validate('terms_accepted')) invalidFields.push('terms_accepted');
        if (invalidFields.length === 0) return;

        event.preventDefault();
        const firstInvalid = fields[invalidFields[0]];
        firstInvalid?.focus();
    });

    updateStrength();
})();
