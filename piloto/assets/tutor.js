document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('cetam-tutor-form');
    if (!form) {
        return;
    }
    const question = form.elements.duvida;
    const button = form.querySelector('button[type="submit"]');
    const result = document.getElementById('cetam-tutor-result');
    const counter = document.createElement('span');
    counter.className = 'text-body-secondary small';
    counter.id = 'cetam-tutor-count';
    question.setAttribute('aria-describedby', counter.id);
    const updateCounter = () => {
        counter.textContent = `${question.value.length} / ${question.maxLength}`;
    };
    updateCounter();
    question.addEventListener('input', updateCounter);
    button.parentElement.prepend(counter);

    const showActions = () => {
        const actions = result.querySelector('[data-tutor-actions]');
        if (actions) {
            actions.hidden = false;
            actions.querySelector('[data-tutor-copy]').hidden = !navigator.clipboard;
        }
    };
    showActions();
    result.addEventListener('click', async (event) => {
        if (event.target.matches('[data-tutor-clear]')) {
            result.replaceChildren();
            question.focus();
        } else if (event.target.matches('[data-tutor-copy]')) {
            try {
                await navigator.clipboard.writeText(result.querySelector('.cetam-tutor-answer-text').innerText);
                event.target.textContent = 'Resposta copiada';
            } catch {
                event.target.textContent = 'Falha ao copiar';
            }
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) {
            return;
        }
        const data = new FormData(form);
        data.set('fragmento', '1');
        button.disabled = true;
        question.readOnly = true;
        result.className = 'cetam-tutor-loading';
        result.textContent = 'Analisando sua pergunta e preparando a resposta…';
        try {
            const response = await fetch(form.action, {method: 'POST', body: data, credentials: 'same-origin'});
            if (!response.ok || response.headers.get('X-CETAM-Tutor') !== 'result') {
                throw new Error('Resposta inesperada do Moodle');
            }
            result.innerHTML = await response.text();
            showActions();
        } catch {
            result.textContent = 'Não foi possível receber a resposta. Confira sua conexão e se ainda está conectado ao Moodle.';
        } finally {
            result.className = '';
            button.disabled = false;
            question.readOnly = false;
        }
    });
});
