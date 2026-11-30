document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-cetam-banners]').forEach(carousel => {
        const slides = [...carousel.querySelectorAll('.cetam-banner-slide')];
        if (slides.length < 2) {
            return;
        }
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let paused = motion.matches;
        let index = 0;
        let timer;
        const controls = document.createElement('div');
        controls.className = 'cetam-banner-controls';
        const button = (label, action) => {
            const control = document.createElement('button');
            control.type = 'button';
            control.className = 'btn btn-outline-primary btn-sm';
            control.textContent = label;
            control.addEventListener('click', action);
            return control;
        };
        const status = document.createElement('span');
        status.className = 'small px-2';
        const show = next => {
            index = (next + slides.length) % slides.length;
            slides.forEach((slide, position) => {
                slide.hidden = position !== index;
            });
            status.textContent = `${index + 1} de ${slides.length}`;
        };
        const schedule = () => {
            clearInterval(timer);
            if (!paused && !document.hidden && !document.documentElement.hasAttribute('data-cetam-motion')) {
                timer = setInterval(() => {
                    if (!carousel.matches(':hover, :focus-within')) {
                        show(index + 1);
                    }
                }, 7000);
            }
        };
        const step = offset => {
            show(index + offset);
            schedule();
        };
        const toggle = button('', () => {
            paused = !paused;
            updateToggle();
        });
        const updateToggle = () => {
            toggle.textContent = paused ? 'Reproduzir' : 'Pausar';
            schedule();
        };
        const observeMotion = new MutationObserver(() => {
            if (document.documentElement.hasAttribute('data-cetam-motion')) paused = true;
            toggle.disabled = document.documentElement.hasAttribute('data-cetam-motion');
            updateToggle();
        });
        observeMotion.observe(document.documentElement, {attributes: true, attributeFilter: ['data-cetam-motion']});
        if (document.documentElement.hasAttribute('data-cetam-motion')) {
            paused = true;
            toggle.disabled = true;
        }
        motion.addEventListener('change', event => {
            paused = event.matches;
            updateToggle();
        });
        controls.append(button('Anterior', () => step(-1)), status, button('Próximo', () => step(1)), toggle);
        carousel.append(controls);
        document.addEventListener('visibilitychange', schedule);
        show(0);
        updateToggle();
    });
});
