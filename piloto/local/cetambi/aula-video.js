document.querySelectorAll('[data-cetambi-video]').forEach((panel) => {
    const cmid = panel.dataset.cetambiVideo;
    const activity = document.getElementById('module-' + cmid);
    const joinLinks = activity
        ? [...activity.querySelectorAll('.activityname a, .aalink, a[href*="#video-aula"], a[href*="/mod/url/"]')]
        : [];

    const join = panel.querySelector('[data-video-join="1"]') || panel.querySelector('button');
    const leave = panel.querySelector('[data-video-leave="1"]') || panel.querySelectorAll('button')[1];
    const frame = panel.querySelector('iframe');
    if (!join || !leave || !frame) {
        return;
    }

    if (activity) {
        activity.append(panel);
    }
    panel.hidden = false;

    function openVideo(event) {
        if (event) {
            event.preventDefault();
        }
        if (!frame.hasAttribute('src')) {
            frame.src = frame.dataset.src;
        }
        frame.hidden = false;
        leave.hidden = false;
        join.hidden = true;
        panel.scrollIntoView({behavior: 'smooth', block: 'center'});
        frame.focus();
    }

    joinLinks.forEach(link => link.addEventListener('click', openVideo));
    join.addEventListener('click', openVideo);
    leave.addEventListener('click', () => {
        frame.removeAttribute('src');
        frame.hidden = true;
        leave.hidden = true;
        join.hidden = false;
        join.focus();
    });

    const legacyTarget = window.location.hash === '#video-aula'
        && panel === document.querySelector('[data-cetambi-video]');
    if (legacyTarget || window.location.hash === '#video-aula-' + cmid) {
        openVideo();
    }
});
