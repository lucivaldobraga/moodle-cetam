(() => {
    function initSignup() {
        const form = document.getElementById('cetam-signup-form');
        if (!form || form.dataset.cetamSignupReady === '1') {
            return;
        }
        form.dataset.cetamSignupReady = '1';
        const birthdate=form.querySelector('input[name="birthdate"]');if(birthdate){birthdate.type='date';}

        const cpfInput = form.querySelector('input[data-cpf-mask="1"]');
        if (cpfInput) {
            const formatCpf = raw => {
                const digits = raw.replace(/\D/g, '').slice(0, 11);
                if (digits.length <= 3) return digits;
                if (digits.length <= 6) return `${digits.slice(0, 3)}.${digits.slice(3)}`;
                if (digits.length <= 9) return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6)}`;
                return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6, 9)}-${digits.slice(9)}`;
            };
            cpfInput.value = formatCpf(cpfInput.value);
            cpfInput.addEventListener('input', () => {
                const formatted = formatCpf(cpfInput.value);
                if (cpfInput.value !== formatted) {
                    cpfInput.value = formatted;
                }
            });
        }

        form.querySelectorAll('input[data-password-field="1"]').forEach(input => {
            const wrap = document.createElement('div');
            wrap.className = 'cetam-password-toggle-wrap';
            input.parentNode.insertBefore(wrap, input);
            wrap.append(input);

            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'btn cetam-password-toggle';
            toggle.setAttribute('aria-label', 'Mostrar senha');
            toggle.innerHTML = '<span class="fa fa-eye" aria-hidden="true"></span>';
            toggle.addEventListener('click', () => {
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                toggle.setAttribute('aria-label', showing ? 'Mostrar senha' : 'Ocultar senha');
                toggle.innerHTML = showing
                    ? '<span class="fa fa-eye" aria-hidden="true"></span>'
                    : '<span class="fa fa-eye-slash" aria-hidden="true"></span>';
            });
            wrap.append(toggle);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSignup, {once: true});
    } else {
        initSignup();
    }
})();
