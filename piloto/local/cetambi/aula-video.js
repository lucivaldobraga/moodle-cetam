document.querySelectorAll('[data-cetambi-video]').forEach((panel) => {
    const activity = document.getElementById('module-' + panel.dataset.cetambiVideo);
    const joinLink = activity?.querySelector('.activityname a');
    if (!joinLink) {
        return;
    }

    const join = panel.querySelector('button');
    const leave = panel.querySelectorAll('button')[1];
    const frame = panel.querySelector('iframe');
    activity.append(panel);
    panel.hidden = false;

    function openVideo(event) {
        event.preventDefault();
        if (!frame.hasAttribute('src')) {
            frame.src = frame.dataset.src;
        }
        frame.hidden = false;
        leave.hidden = false;
        join.hidden = true;
        frame.focus();
    }

    joinLink.addEventListener('click', openVideo);
    join.addEventListener('click', openVideo);
    leave.addEventListener('click', () => {
        frame.removeAttribute('src');
        frame.hidden = true;
        leave.hidden = true;
        join.hidden = false;
        join.focus();
    });

    if (window.location.hash === '#video-aula') {
        join.focus();
    }
});
