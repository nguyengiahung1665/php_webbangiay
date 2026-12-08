document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach((form, index) => {
        const fields = [...form.querySelectorAll('input, select, textarea')].filter(field =>
            field.name && !['hidden', 'submit'].includes(field.type));
        const feedback = new Map();
        fields.forEach(field => {
            const hint = form.querySelector(`[data-error-for="${CSS.escape(field.name)}"]`);
            if (!hint) return;
            hint.id ||= `validation-${index}-${field.name}`;
            hint.setAttribute('aria-live', 'polite');
            const descriptions = (field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
            if (!descriptions.includes(hint.id)) field.setAttribute('aria-describedby', [...descriptions, hint.id].join(' '));
            feedback.set(field, hint);
        });

        const validate = field => {
            if (field.disabled) return true;
            let message = '';
            if (field.required && !field.value.trim()) message = field.dataset.requiredMessage || 'Vui lòng nhập thông tin này.';
            if (!message && field.type === 'email' && field.validity.typeMismatch) message = field.dataset.emailMessage || 'Email không hợp lệ.';
            if (!message && field.name === 'new_password_confirmation' && field.value !== form.elements.new_password?.value) message = 'Xác nhận mật khẩu không khớp.';
            if (!message && field.name === 'password_confirmation' && field.value !== form.elements.password?.value) message = 'Xác nhận mật khẩu không khớp.';
            field.classList.toggle('is-invalid', Boolean(message));
            field.setAttribute('aria-invalid', String(Boolean(message)));
            const hint = feedback.get(field);
            if (hint) {
                hint.textContent = message;
                hint.hidden = !message;
            }
            return !message;
        };
        form.addEventListener('submit', event => {
            const invalid = fields.filter(field => !validate(field));
            if (!invalid.length) return;
            event.preventDefault();
            invalid[0].focus();
        });
        fields.forEach(field => {
            field.addEventListener('input', () => validate(field));
            field.addEventListener('change', () => validate(field));
        });
    });

    document.querySelectorAll('form[data-submit-lock]').forEach(form => {
        let submitter;
        let originalLabel;
        form.addEventListener('submit', event => {
            if (form.getAttribute('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }
            if (event.defaultPrevented) return;
            submitter = event.submitter || form.querySelector('[type="submit"]');
            if (!submitter) return;
            originalLabel = [...submitter.childNodes];
            form.setAttribute('aria-busy', 'true');
            submitter.textContent = form.dataset.submitLock;
            // An empty disabled control can be omitted from native submission.
            if (!submitter.name) submitter.disabled = true;
        });
        window.addEventListener('pageshow', () => {
            if (!submitter) return;
            submitter.replaceChildren(...originalLabel);
            submitter.disabled = false;
            form.removeAttribute('aria-busy');
            submitter = undefined;
        });
    });
});
