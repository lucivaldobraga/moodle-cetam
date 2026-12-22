const carousel = document.querySelector('[data-home-banners]');
if (carousel) {
    const slides = [...carousel.querySelectorAll('[data-banner-slide]')];
    const controls = carousel.querySelector('[data-banner-controls]');
    const pages = controls?.querySelector('[data-banner-pages]');
    const status = controls?.querySelector('[data-banner-status]');
    const toggle = controls?.querySelector('[data-banner-toggle]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let paused = reduced.matches;
    let hovering = false;
    let timer = null;
    let current = 0;

    function stop() {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    function schedule() {
        stop();
        if (!paused && !hovering && !carousel.contains(document.activeElement) && !document.hidden && !document.documentElement.hasAttribute('data-cetam-motion')) {
            timer = setInterval(() => {
                if (!paused && !hovering && !document.hidden) {
                    show(current + 1, false);
                }
            }, 5000);
        }
    }

    function setPaused(value) {
        paused = value;
        if (toggle) {
            toggle.dataset.paused = String(paused);
            toggle.setAttribute('aria-label', paused ? 'Retomar rotação' : 'Pausar rotação');
        }
        schedule();
    }

    if (toggle) {
        toggle.addEventListener('click', () => setPaused(!paused));
    }
    carousel.addEventListener('pointerenter', event => {
        if (event.pointerType !== 'mouse') return;
        hovering = true;
        stop();
    });
    carousel.addEventListener('pointerleave', event => {
        if (event.pointerType !== 'mouse') return;
        hovering = false;
        schedule();
    });
    carousel.addEventListener('focusin', stop);
    carousel.addEventListener('focusout', () => requestAnimationFrame(schedule));
    reduced.addEventListener('change', event => setPaused(event.matches));
    document.addEventListener('visibilitychange', schedule);
    new MutationObserver(() => {
        schedule();
    }).observe(document.documentElement, {attributes: true, attributeFilter: ['data-cetam-motion']});

    const buttons = pages ? slides.map((slide, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', slide.dataset.bannerLabel || `Slide ${index + 1}`);
        button.addEventListener('click', () => {
            show(index, true);
            schedule();
        });
        pages.append(button);
        return button;
    }) : [];

    function show(index, announce = true) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            const active = position === current;
            slide.hidden = !active;
            slide.classList.toggle('is-active', active);
            if (buttons[position]) {
                buttons[position].setAttribute('aria-current', String(active));
            }
        });
        if (announce && status) {
            status.textContent = slides[current].dataset.bannerLabel || '';
        }
    }

    show(0, false);
    if (controls) {
        controls.hidden = false;
    }
    setPaused(paused);
}
