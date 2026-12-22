(() => {
    function formatCpf(raw) {
        const digits = raw.replace(/\D/g, '').slice(0, 11);
        if (digits.length <= 3) return digits;
        if (digits.length <= 6) return `${digits.slice(0, 3)}.${digits.slice(3)}`;
        if (digits.length <= 9) return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6)}`;
        return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6, 9)}-${digits.slice(9)}`;
    }

    function initSupport() {
        // 1. Copiar protocolo na tela de confirmação.
        const protocol = document.getElementById('portal-ticket-protocol');
        const copyBtn = document.getElementById('portal-ticket-copy');
        const copyResult = document.getElementById('portal-ticket-copy-result');
        if (protocol && copyBtn && copyResult && navigator.clipboard && copyBtn.dataset.ready !== '1') {
            copyBtn.dataset.ready = '1';
            copyBtn.hidden = false;
            copyBtn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(protocol.textContent.trim());
                    copyResult.textContent = 'Protocolo copiado para a área de transferência.';
                } catch {
                    copyResult.textContent = 'Selecione e copie o protocolo acima.';
                }
            });
        }

        // 2. Formulário de suporte: máscara de CPF + subtópico dinâmico.
        const form = document.getElementById('portal-support-form');
        if (!form || form.dataset.ready === '1') {
            return;
        }
        form.dataset.ready = '1';

        const cpfInput = form.querySelector('input[data-cpf-mask="1"]');
        if (cpfInput) {
            cpfInput.value = formatCpf(cpfInput.value);
            cpfInput.addEventListener('input', () => {
                const formatted = formatCpf(cpfInput.value);
                if (cpfInput.value !== formatted) {
                    cpfInput.value = formatted;
                }
            });
        }

        const catSelect = form.querySelector('select[data-support-category="1"]');
        const subSelect = form.querySelector('select[data-support-subtopic="1"]');
        const subRow = document.getElementById('fitem_id_subtopic') || subSelect?.closest('.fitem');

        if (catSelect && subSelect && form.dataset.supportCategories) {
            let categories = {};
            try {
                categories = JSON.parse(form.dataset.supportCategories);
            } catch {
                return;
            }

            const syncSubtopics = preserveCurrent => {
                const selectedCat = catSelect.value;
                const previousSub = preserveCurrent ? subSelect.value : '';
                const group = categories[selectedCat];

                subSelect.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = group
                    ? `Selecione uma opção de ${group.label}`
                    : 'Selecione primeiro o assunto';
                subSelect.append(placeholder);

                if (!group) {
                    subSelect.disabled = true;
                    if (subRow) subRow.classList.add('is-subtopic-hidden');
                    return;
                }

                Object.entries(group.subtopics).forEach(([code, label]) => {
                    const option = document.createElement('option');
                    option.value = code;
                    option.textContent = label;
                    if (code === previousSub) {
                        option.selected = true;
                    }
                    subSelect.append(option);
                });

                subSelect.disabled = false;
                if (subRow) subRow.classList.remove('is-subtopic-hidden');
            };

            catSelect.addEventListener('change', () => syncSubtopics(false));
            const params = new URLSearchParams(window.location.search);
            const urlCat = params.get('categoria');
            const urlSub = params.get('subtopico');
            if (urlCat && categories[urlCat] && !catSelect.value) {
                catSelect.value = urlCat;
            }
            syncSubtopics(true);
            if (urlSub && catSelect.value && categories[catSelect.value]?.subtopics?.[urlSub]) {
                subSelect.value = urlSub;
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSupport, {once: true});
    } else {
        initSupport();
    }
})();
