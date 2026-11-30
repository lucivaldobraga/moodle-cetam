(() => {
    const root = document.documentElement;
    const key = 'cetam-accessibility-v1';
    const defaults = {text: 'normal', contrast: false, motion: false, spacing: false, links: false, focus: false};
    const flags = ['contrast', 'motion', 'spacing', 'links', 'focus'];
    let settings = {...defaults};
    try {
        const saved = JSON.parse(localStorage.getItem(key));
        if (['normal', 'large', 'largest'].includes(saved?.text)) settings.text = saved.text;
        for (const flag of flags) settings[flag] = saved?.[flag] === true;
    } catch {
        // Preferences remain usable if browser storage is unavailable.
    }

    function apply() {
        root.dataset.cetamText = settings.text;
        for (const flag of flags) root.toggleAttribute('data-cetam-' + flag, settings[flag]);
    }
    function save() {
        apply();
        try { localStorage.setItem(key, JSON.stringify(settings)); } catch { /* Storage may be unavailable. */ }
    }
    apply();

    document.addEventListener('DOMContentLoaded', () => {
        const panel = document.getElementById('cetam-a11y-panel');
        if (!panel) return;
        const text = panel.querySelector('#cetam-a11y-text');
        const controls = flags.map(flag => panel.querySelector('#cetam-a11y-' + flag));
        const status = panel.querySelector('[role="status"]');
        const summary = panel.querySelector('summary');
        const libras = panel.querySelector('#cetam-a11y-libras');
        let loading = false;

        function reflect() {
            text.value = settings.text;
            controls.forEach((control, index) => { control.checked = settings[flags[index]]; });
        }
        function setLibras(enabled) {
            root.toggleAttribute('data-cetam-libras', enabled);
            libras.textContent = enabled ? 'Desativar VLibras' : 'Ativar VLibras';
        }
        reflect();
        panel.addEventListener('change', () => {
            settings.text = text.value;
            controls.forEach((control, index) => { settings[flags[index]] = control.checked; });
            save();
            status.textContent = 'Preferência atualizada.';
        });
        panel.querySelector('#cetam-a11y-reset').addEventListener('click', () => {
            settings = {...defaults};
            save();
            reflect();
            setLibras(false);
            status.textContent = 'Preferências restauradas.';
        });
        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && panel.open) {
                panel.open = false;
                summary.focus();
            }
        });
        panel.querySelector('#cetam-a11y-skip').addEventListener('click', (event) => {
            const content = document.getElementById('maincontent') || document.querySelector('main, [role="main"]');
            if (!content) return;
            event.preventDefault();
            panel.open = false;
            if (!content.hasAttribute('tabindex')) content.tabIndex = -1;
            content.focus({preventScroll: true});
            content.scrollIntoView({block: 'start'});
        });

        const widget = () => document.getElementById('vlibras-access-wrapper');
        const ready = () => Boolean(widget()?.shadowRoot?.querySelector('#vlibras-button'));
        libras.addEventListener('click', () => {
            if (root.hasAttribute('data-cetam-libras')) {
                setLibras(false);
                status.textContent = 'VLibras desativado.';
                return;
            }
            setLibras(true);
            if (ready()) {
                status.textContent = 'VLibras ativado. Use o ícone de Libras na lateral da tela.';
                return;
            }
            status.textContent = 'Carregando VLibras…';
            if (loading) return;
            loading = true;

            const script = document.createElement('script');
            script.src = 'https://vlibras.gov.br/app/vlibras-plugin.js';
            const deadline = Date.now() + 15000;
            const check = setInterval(() => {
                if (ready()) finish(true);
                else if (Date.now() >= deadline) finish(false);
            }, 100);
            function finish(loaded) {
                clearInterval(check);
                script.onerror = null;
                loading = false;
                if (!loaded) script.remove();
                if (!root.hasAttribute('data-cetam-libras')) return;
                setLibras(loaded);
                status.textContent = loaded
                    ? 'VLibras ativado. Use o ícone de Libras na lateral da tela.'
                    : 'Não foi possível carregar o VLibras. Tente novamente.';
            }
            script.onerror = () => finish(false);
            document.head.append(script);
        });
    }, {once: true});
})();
