define([], function() {
 return {init: function(JitsiMeetExternalAPI) {
    const config = JSON.parse(document.getElementById('portal-live-config').textContent);
    const status = document.getElementById('portal-live-status');
    if (typeof JitsiMeetExternalAPI !== 'function') {
        status.textContent = 'Não foi possível carregar a sala. Atualize a página para tentar novamente.';
        return;
    }
    config.options.parentNode = document.getElementById('portal-live-room');
    let api;
    let joined = false;
    let tracked = false;
    let session = '';
    let pending = Promise.resolve();
    const newSession = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
    const post = (event, key) => {
        pending = pending.catch(() => {}).then(async () => {
            const actual = event === 'ping' && !tracked ? 'join' : event;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 10000);
            try {
                const response = await fetch(config.endpoint, {
                    method: 'POST', credentials: 'same-origin', keepalive: true,
                    body: new URLSearchParams({event: actual, session: key, sesskey: config.sesskey}),
                    signal: controller.signal,
                });
                if (!response.ok || !(await response.json()).saved) { throw new Error('connection'); }
                if (actual === 'join' && key === session) { tracked = true; }
            } finally { clearTimeout(timeout); }
        });
        pending.catch(() => {});
    };
    const leave = (beacon) => {
        if (!joined) { return; }
        joined = false;
        if (beacon) {
            navigator.sendBeacon(config.endpoint, new URLSearchParams({event: 'leave', session, sesskey: config.sesskey}));
        } else { post('leave', session); }
    };
    try {
        config.options.onload = () => { status.textContent = 'Sala carregada. Confirme sua entrada na videoconferência.'; };
        api = new JitsiMeetExternalAPI(config.host, config.options);
    } catch (error) {
        status.textContent = 'Não foi possível iniciar a sala. Atualize a página para tentar novamente.';
        return;
    }
    api.addListener('errorOccurred', error => {
        if (!error.isFatal) { return; }
        leave(false);
        status.textContent = 'A conexão com a chamada apresentou um erro. Tente entrar novamente.';
    });
    api.addListener('videoConferenceJoined', () => {
        if (joined) { return; }
        session = newSession(); tracked = false; joined = true;
        status.textContent = 'Você está na aula.';
        post('join', session);
    });
    api.addListener('videoConferenceLeft', () => {
        leave(false);
        status.textContent = 'Você saiu da aula.';
    });
    const heartbeat = setInterval(() => {
        if (joined && navigator.onLine) { post('ping', session); }
    }, 30000);
    window.addEventListener('offline', () => leave(false));
    window.addEventListener('pagehide', () => {
        leave(true); clearInterval(heartbeat); api.dispose();
    }, {once: true});
 }};
});
