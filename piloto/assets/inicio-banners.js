const carousel = document.querySelector('[data-home-banners]');
if (carousel) {
    const slides = [...carousel.querySelectorAll('[data-banner-slide]')];
    const controls = carousel.querySelector('[data-banner-controls]');
    const pages = controls.querySelector('[data-banner-pages]');
    const status = controls.querySelector('[data-banner-status]');
    const toggle = controls.querySelector('[data-banner-toggle]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let paused = reducedMotion.matches || document.documentElement.hasAttribute('data-cetam-motion');
    let hovering = false;
    let timer;
    let current = 0;

    function schedule() {
        clearTimeout(timer);
        if (!paused && !hovering && !document.hidden) {
            timer = setTimeout(() => {
                show(current + 1, false);
                schedule();
            }, 7000);
        }
    }

    function setPaused(value) {
        paused = value;
        toggle.dataset.paused = String(paused);
        toggle.setAttribute('aria-label', paused ? 'Retomar rotação' : 'Pausar rotação');
        schedule();
    }

    toggle.addEventListener('click', () => setPaused(!paused));
    carousel.addEventListener('focusin', event => {
        if (event.target !== toggle) setPaused(true);
    });
    carousel.addEventListener('pointerenter', event => {
        if (event.pointerType !== 'mouse') return;
        hovering = true;
        schedule();
    });
    carousel.addEventListener('pointerleave', event => {
        if (event.pointerType !== 'mouse') return;
        hovering = false;
        schedule();
    });
    document.addEventListener('visibilitychange', schedule);
    reducedMotion.addEventListener('change', event => {
        if (event.matches) setPaused(true);
    });
    new MutationObserver(() => {
        if (document.documentElement.hasAttribute('data-cetam-motion')) setPaused(true);
    }).observe(document.documentElement, {attributes: true, attributeFilter: ['data-cetam-motion']});

    const buttons = slides.map((slide, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', slide.dataset.bannerLabel);
        button.addEventListener('click', () => show(index));
        pages.append(button);
        return button;
    });

    function show(index, announce = true) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            slide.hidden = position !== current;
            buttons[position].setAttribute('aria-current', String(position === current));
        });
        if (announce) status.textContent = slides[current].dataset.bannerLabel;
    }

    show(0, false);
    controls.hidden = false;
    setPaused(paused);
}
