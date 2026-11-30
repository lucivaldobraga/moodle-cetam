document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('cetam-class-form');
    const status = document.getElementById('cetam-class-status');
    const suggest = form?.querySelector('[name="suggest"]');
    if (!form || !status || !suggest) {
        return;
    }

    form.addEventListener('submit', async event => {
        if (suggest.disabled) {
            event.preventDefault();
            return;
        }
        if (event.submitter !== suggest) {
            return;
        }
        event.preventDefault();
        const data = new FormData(form);
        data.set('suggest', suggest.value);
        suggest.disabled = true;
        status.setAttribute('aria-busy', 'true');
        status.className = 'mb-0';
        status.textContent = 'Gerando material e questões…';

        const outline = form.elements.namedItem('outline');
        const questions = form.elements.namedItem('questions');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {'X-Cetam-Class': 'suggest'},
                body: data,
                redirect: 'error',
            });
            const result = await response.json();
            if (response.ok && result.success) {
                if (outline.value !== data.get('outline') || questions.value !== data.get('questions')) {
                    status.textContent = 'Você editou o rascunho enquanto a IA trabalhava. Suas edições foram mantidas.';
                    return;
                }
                outline.value = result.outline;
                questions.value = result.questions;
            }
            status.textContent = result.message;
            status.classList.toggle('text-danger', !result.success);
        } catch {
            status.textContent = 'Não foi possível receber as sugestões. Confira a conexão e tente novamente.';
            status.classList.add('text-danger');
        } finally {
            suggest.disabled = false;
            status.removeAttribute('aria-busy');
        }
    });
});
