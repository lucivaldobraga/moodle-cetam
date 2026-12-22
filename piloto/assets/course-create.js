(() => {
    function injectCreateClassButton() {
        const creationUrl = new URL(M.cfg.wwwroot + '/course/edit.php');

        document.querySelectorAll('.block_myoverview a[href], .block_myoverview form[action]').forEach(action => {
            if (action.dataset.cetamCreateInjected === '1') {
                return;
            }
            const target = new URL(action.href || action.action);
            const isNewCourse = target.searchParams.has('category') ||
                action.querySelector('input[name="category"]');

            if (target.origin !== creationUrl.origin || target.pathname !== creationUrl.pathname || !isNewCourse) {
                return;
            }
            action.dataset.cetamCreateInjected = '1';

            const container = action.closest('.singlebutton') || action;
            const link = document.createElement('a');
            link.href = M.cfg.wwwroot + '/local/portal/criar-turma.php';
            link.className = 'btn btn-primary ms-2';
            link.innerHTML = '<span class="fa fa-plus" aria-hidden="true"></span><span>Criar turma</span>';
            container.after(link);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', injectCreateClassButton, {once: true});
    } else {
        injectCreateClassButton();
    }
})();
