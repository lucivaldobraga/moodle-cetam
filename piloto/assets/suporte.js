document.addEventListener('DOMContentLoaded', () => {
    const protocol = document.getElementById('cetam-ticket-protocol');
    const button = document.getElementById('cetam-ticket-copy');
    const result = document.getElementById('cetam-ticket-copy-result');

    if (!protocol || !button || !result || !navigator.clipboard) {
        return;
    }

    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(protocol.textContent.trim());
            result.textContent = 'Protocolo copiado.';
        } catch {
            result.textContent = 'Selecione e copie o protocolo acima.';
        }
    });
});
