window.cetamVideo = {
    initNotes(userId) {
        const video = document.querySelector('[data-cetam-video]');
        const notes = document.querySelector('.cetam-video-notes');
        if (!video || !notes || !Number(userId)) return;
        const editor = notes.querySelector('[contenteditable]');
        const status = notes.querySelector('[data-note-status]');
        const key = ['moodle-video-notes', userId, video.dataset.cmid].join(':');
        const allowed = new Set(['B', 'STRONG', 'I', 'EM', 'UL', 'OL', 'LI', 'P', 'DIV', 'BR']);

        function clean(source, destination) {
            for (const node of source.childNodes) {
                if (node.nodeType === Node.TEXT_NODE) {
                    destination.append(document.createTextNode(node.textContent));
                } else if (node.nodeType === Node.ELEMENT_NODE && allowed.has(node.tagName)) {
                    const element = document.createElement(node.tagName);
                    clean(node, element);
                    destination.append(element);
                } else if (node.nodeType === Node.ELEMENT_NODE) {
                    clean(node, destination);
                }
            }
        }

        function save() {
            const copy = document.createElement('div');
            clean(editor, copy);
            try {
                localStorage.setItem(key, copy.innerHTML);
                status.textContent = 'Anotações salvas.';
            } catch {
                status.textContent = 'Não foi possível salvar neste navegador.';
            }
        }

        try {
            const template = document.createElement('template');
            template.innerHTML = localStorage.getItem(key) || '';
            clean(template.content, editor);
        } catch {
            status.textContent = 'Não foi possível recuperar as anotações neste navegador.';
        }
        editor.addEventListener('input', save);
        editor.addEventListener('paste', event => {
            event.preventDefault();
            document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        });
        editor.addEventListener('drop', event => event.preventDefault());
        notes.querySelectorAll('[data-note-command]').forEach(button => {
            button.addEventListener('mousedown', event => event.preventDefault());
            button.addEventListener('click', () => {
                editor.focus();
                document.execCommand(button.dataset.noteCommand);
                save();
            });
        });
        notes.hidden = false;
    },

    init(Ajax) {
        const root = document.querySelector('[data-cetam-video]');
        if (!root || root.dataset.initialized) {
            return;
        }
        root.dataset.initialized = '1';
        const play = root.querySelector('[data-video-play]');
        const rate = root.querySelector('[data-video-rate]');
        const mute = root.querySelector('[data-video-mute]');
        const fullscreen = root.querySelector('[data-video-fullscreen]');
        const status = root.querySelector('[data-video-status]');
        const bar = root.querySelector('#progress-bar');
        const required = Number(root.dataset.required);
        let saved = Number(root.dataset.saved);
        let covered = 0;
        let lastPosition = 0;
        let lastTick = performance.now();
        let lastState = -1;
        let lastRate = 1;
        let resumed = false;
        let saving = false;
        let saveFailed = false;
        let retryAt = 0;
        let tracking = true;
        let player;
        let timer;
        let ended = false;

        const updateRates = () => {
            const rates = player.getAvailablePlaybackRates();
            rate.replaceChildren(...rates.map(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value + '×';
                option.selected = value === player.getPlaybackRate();
                return option;
            }));
            rate.disabled = rates.length < 2;
        };
        const showStatus = percent => {
            bar.style.width = percent + '%';
            bar.setAttribute('aria-valuenow', percent);
            if (saveFailed) {
                status.textContent = 'Falha ao salvar o progresso. Confira sua conexão. Tentando novamente…';
            } else if (!tracking) {
                status.textContent = 'Prévia de professor: a conclusão é registrada no acesso de aluno.';
            } else if (required > 0 && saved >= required) {
                status.textContent = 'Meta de visualização atingida e salva no Moodle (' + required + '%).';
            } else {
                status.textContent = percent + '% assistido' + (required > 0 ? ' · Meta de ' + required + '%' : '');
            }
        };
        const save = async percent => {
            if (!required || !tracking || saving || performance.now() < retryAt) {
                return;
            }
            let next = Math.floor(saved / 10) * 10 + 10;
            if (required > saved && required < next) {
                next = required;
            }
            if (next > 100 || percent < next) {
                return;
            }
            saving = true;
            try {
                const result = await Ajax.call([{
                    methodname: 'mod_youtubewpt_trackprogress',
                    args: {cmid: Number(root.dataset.cmid), cuepoint: next}
                }])[0];
                if (result.status === 'notenrolled') {
                    tracking = false;
                } else if (result.status === 'ok') {
                    saved = next;
                    saveFailed = false;
                    parent.postMessage({type:'portal-video-progress',cmid:Number(root.dataset.cmid)},location.origin);
                } else {
                    throw new Error('Progress not saved');
                }
            } catch {
                saveFailed = true;
                retryAt = performance.now() + 5000;
            } finally {
                saving = false;
                showStatus(percent);
            }
        };
        const tick = () => {
            const now = performance.now();
            const position = player.getCurrentTime();
            const duration = player.getDuration();
            const state = player.getPlayerState();
            if (!duration || !Number.isFinite(position)) {
                lastTick = now;
                lastState = state;
                return;
            }
            // A completed watch stays at 100% while playback can start anywhere.
            if (saved >= 100 || covered >= duration) {
                lastPosition = position;
                lastTick = now;
                lastState = state;
                showStatus(100);
                if (saved < 100 && required > 0) save(100);
                return;
            }
            if (!resumed) {
                resumed = true;
                covered = duration * Math.min(saved, 100) / 100;
                lastPosition = covered;
                if (covered > 0 && covered < duration) {
                    player.seekTo(covered, true);
                    lastTick = now;
                    lastState = -1;
                    return;
                }
            }
            const elapsed = Math.min((now - lastTick) / 1000, 2);
            const delta = position - lastPosition;
            // Only accept continuous playback at the selected rate. A seek cannot add progress.
            if (position > covered + Math.max(.8, elapsed * lastRate + .5)) {
                player.seekTo(covered, true);
                lastPosition = covered;
                lastState = -1;
            } else {
                if (lastState === YT.PlayerState.PLAYING && delta >= 0) {
                    covered = Math.max(covered, Math.min(position, lastPosition + elapsed * lastRate + .25));
                }
                lastPosition = position;
                lastState = state;
            }
            lastTick = now;
            lastRate = player.getPlaybackRate();
            // YouTube can finish a fraction of a second before its reported duration.
            // Count that final fraction only after continuous playback reached the end.
            if (ended && duration - covered <= Math.max(1, lastRate * .5)) covered = duration;
            const percent = Math.min(100, Math.floor(covered * 100 / duration));
            showStatus(percent);
            save(percent);
        };
        const initialize = () => {
            player = new YT.Player('youtubewpt-player', {
                videoId: root.dataset.videoid,
                width: '100%',
                height: '100%',
                playerVars: {
                    controls: 1, disablekb: 0, autoplay: 0, playsinline: 1,
                    rel: 0, origin: window.location.origin
                },
                events: {
                    onReady() {
                        // Preserve captions and keyboard accessibility.
                        play.disabled = false;
                        mute.disabled = false;
                        updateRates();
                        timer = setInterval(tick, 250);
                        showStatus(saved);
                    },

                    onStateChange(event) {
                        const isplaying = event.data === YT.PlayerState.PLAYING;
                        play.textContent = isplaying ? 'Pausar' : (event.data === YT.PlayerState.ENDED ? 'Rever vídeo' : 'Reproduzir');
                        play.setAttribute('aria-pressed',String(isplaying));
                        ended = event.data === YT.PlayerState.ENDED;
                        if (event.data === YT.PlayerState.PLAYING) {
                            updateRates();
                        }
                        if (event.data === YT.PlayerState.ENDED) {
                            tick();
                        }
                    },
                    onPlaybackRateChange(event) {
                        rate.value = String(event.data);
                    },
                    onError(event) {
                        clearInterval(timer);
                        play.disabled = true;
                        status.textContent = 'Não foi possível reproduzir o vídeo (código ' + event.data + '). Avise o responsável pelo curso.';
                    }
                }
            });
        };
        play.addEventListener('click', () => {
            const state = player.getPlayerState();
            if (state === YT.PlayerState.PLAYING) {
                player.pauseVideo();
            } else {
                if (state === YT.PlayerState.ENDED) player.seekTo(0, true);
                player.playVideo();
            }
        });
        rate.addEventListener('change', () => {
            tick();
            player.setPlaybackRate(Number(rate.value));
        });
        mute.addEventListener('click', () => {
            if (player.isMuted()) {
                player.unMute();
                mute.textContent = 'Silenciar';
            } else {
                player.mute();
                mute.textContent = 'Ativar som';
            }
        });
        fullscreen.hidden = !document.fullscreenEnabled;
        fullscreen.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement === root) {
                    await document.exitFullscreen();
                } else {
                    await root.requestFullscreen();
                }
            } catch {
                status.textContent = 'A tela cheia está indisponível neste navegador.';
            }
        });
        document.addEventListener('fullscreenchange', () => {
            fullscreen.textContent = document.fullscreenElement === root ? 'Sair da tela cheia' : 'Tela cheia';
        });
        window.addEventListener('pagehide', () => clearInterval(timer), {once: true});
        if (window.YT && YT.Player) {
            initialize();
        } else {
            const previous = window.onYouTubeIframeAPIReady;
            window.onYouTubeIframeAPIReady = () => {
                if (typeof previous === 'function') {
                    previous();
                }
                initialize();
            };
            if (!document.querySelector('script[src="https://www.youtube.com/iframe_api"]')) {
                const script = document.createElement('script');
                script.src = 'https://www.youtube.com/iframe_api';
                script.onerror = () => {
                    status.textContent = 'Não foi possível carregar o YouTube. Confira sua conexão.';
                };
                document.head.append(script);
            }
        }
    }
};
