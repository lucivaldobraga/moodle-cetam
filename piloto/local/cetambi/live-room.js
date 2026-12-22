(() => {
    const config = JSON.parse(document.getElementById('portal-live-config').textContent);
    const status = document.getElementById('portal-live-status');
    if (typeof JitsiMeetExternalAPI !== 'function') {
        status.textContent = 'Não foi possível carregar a sala. Atualize a página para tentar novamente.';
        return;
    }
    config.options.parentNode = document.getElementById('portal-live-room');
    const api = new JitsiMeetExternalAPI(config.host, config.options);
    api.addListener('videoConferenceJoined', async () => {
        status.textContent = 'Você entrou na aula. Registrando participação…';
        try {
            const response = await fetch(config.endpoint, {
                method: 'POST',
                body: new URLSearchParams({joined: '1', sesskey: config.sesskey}),
                credentials: 'same-origin',
            });
            if (!response.ok || !(await response.json()).saved) {
                throw new Error('attendance');
            }
            status.textContent = 'Participação registrada. O professor acompanha a chamada da turma.';
        } catch (error) {
            status.textContent = 'Você entrou na sala. O registro automático falhou. Solicite a confirmação ao professor.';
        }
    });
    api.addListener('videoConferenceLeft', () => {
        status.textContent = 'Você saiu da aula.';
    });
    window.addEventListener('pagehide', () => api.dispose(), {once: true});
})();
