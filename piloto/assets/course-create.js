document.addEventListener('DOMContentLoaded', () => {
    const creationUrl = new URL(M.cfg.wwwroot + '/course/edit.php');

    document.querySelectorAll('.block_myoverview a[href], .block_myoverview form[action]').forEach(action => {
        const target = new URL(action.href || action.action);
        const isNewCourse = target.searchParams.has('category') ||
            action.querySelector('input[name="category"]');

        if (target.origin !== creationUrl.origin || target.pathname !== creationUrl.pathname || !isNewCourse) {
            return;
        }

        const container = action.closest('.singlebutton') || action;
        const link = document.createElement('a');
        link.href = M.cfg.wwwroot + '/local/cetambi/criar-turma.php';
        link.className = 'btn btn-outline-primary';
        link.textContent = 'Criar turma';
        container.after(link);
    });
});
