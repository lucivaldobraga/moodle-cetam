(() => {
    function slugifyShortname(value) {
        return value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-zA-Z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .toUpperCase()
            .slice(0, 32);
    }

    function expandFieldset(fieldset) {
        if (!fieldset) return;
        fieldset.classList.remove('collapsed');
        const toggle = fieldset.querySelector('a.fheader, a[data-bs-toggle="collapse"], a[data-toggle="collapse"]');
        const body = fieldset.querySelector('.fcontainer');
        if (toggle && toggle.getAttribute('aria-expanded') === 'false') {
            toggle.click();
        } else if (body && !body.classList.contains('show')) {
            body.classList.add('show');
        }
    }

    function syncEndDateTime(root, startField, endField, addMinutes) {
        if (!startField || !endField) return;
        const getVal = (prefix, part) => parseInt(root.querySelector(`select[name="${prefix}[${part}]"]`)?.value || '0', 10);
        const setVal = (prefix, part, val) => {
            const sel = root.querySelector(`select[name="${prefix}[${part}]"]`);
            if (sel) {
                sel.value = String(val);
            }
        };
        const year = getVal(startField, 'year');
        const month = getVal(startField, 'month');
        const day = getVal(startField, 'day');
        const hour = getVal(startField, 'hour');
        const minute = getVal(startField, 'minute');
        if (!year || !month || !day) return;
        const dt = new Date(year, month - 1, day, hour, minute + addMinutes);
        setVal(endField, 'year', dt.getFullYear());
        setVal(endField, 'month', dt.getMonth() + 1);
        setVal(endField, 'day', dt.getDate());
        setVal(endField, 'hour', dt.getHours());
        setVal(endField, 'minute', dt.getMinutes());
    }

    function initDurationPresets(root) {
        const presets = [
            ['30 min', 30, 60],
            ['1 hora', 60, 60],
            ['1h30', 90, 60],
            ['2 horas', 120, 60],
        ];
        root.querySelectorAll('.cetam-duration-presets[data-duration-target]').forEach(container => {
            if (container.dataset.ready === '1') return;
            container.dataset.ready = '1';
            const target = container.dataset.durationTarget;
            const startField = container.dataset.startField || '';
            const endField = container.dataset.endField || '';
            const numberInput = root.querySelector(`input[name="${target}[number]"]`);
            const unitSelect = root.querySelector(`select[name="${target}[timeunit]"]`);
            if (!numberInput || !unitSelect) return;

            const label = document.createElement('span');
            label.className = 'small text-body-secondary me-1';
            label.textContent = 'Atalhos:';
            container.append(label);

            const chips = presets.map(([text, minutes, unit]) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn cetam-duration-chip';
                btn.textContent = text;
                btn.addEventListener('click', () => {
                    numberInput.value = String(minutes);
                    unitSelect.value = String(unit);
                    numberInput.dispatchEvent(new Event('change', {bubbles: true}));
                    unitSelect.dispatchEvent(new Event('change', {bubbles: true}));
                    syncEndDateTime(root, startField, endField, minutes);
                    chips.forEach(item => item.classList.toggle('is-selected', item === btn));
                });
                container.append(btn);
                return btn;
            });
        });
    }

    function initWorkflow() {
        const workspace = document.querySelector('.portal-workspace');
        if (!workspace || workspace.dataset.cetamWorkflowReady === '1') {
            return;
        }
        workspace.dataset.cetamWorkflowReady = '1';

        initDurationPresets(workspace);

        const form = document.getElementById('cetam-class-form');
        if (!form) {
            return;
        }

        const live = form.querySelector('[name="addlive"][type="checkbox"]');
        const syncLive = (expandNow = false) => {
            const visible = !!live?.checked;
            const section = document.getElementById('id_classlive');
            const tab = workspace.querySelector('[data-step-target="id_classlive"]');
            if (section) {
                section.hidden = !visible;
                if (visible && expandNow) expandFieldset(section);
            }
            if (tab) tab.hidden = !visible;
        };
        live?.addEventListener('change', () => syncLive(true));
        syncLive(false);
        const complete = form.querySelector('[name="generatecomplete"][type="checkbox"]');
        const syncGeneration = () => {
            const submit = form.querySelector('[name="submitbutton"]');
            if (submit) submit.value = complete?.checked ? 'Criar sala e gerar materiais' : 'Criar turma';
        };
        complete?.addEventListener('change', syncGeneration);
        syncGeneration();

        // 1. Preenchimento automático do código (shortname) a partir do nome da turma.
        const fullname = form.querySelector('input[name="fullname"]');
        const shortname = form.querySelector('input[name="shortname"]');
        if (fullname && shortname) {
            let manuallyEdited = shortname.value.trim() !== '';
            shortname.addEventListener('input', () => {
                manuallyEdited = shortname.value.trim() !== '';
            });
            fullname.addEventListener('input', () => {
                if (!manuallyEdited) {
                    shortname.value = slugifyShortname(fullname.value);
                }
            });
        }

        // 2. Prévia dinâmica das seções criadas por cada modelo.
        const modelSelect = form.querySelector('select[name="model"]');
        const modelPreview = document.getElementById('cetam-model-preview');
        if (modelSelect && modelPreview && workspace.dataset.cetamModels) {
            try {
                const models = JSON.parse(workspace.dataset.cetamModels);
                const renderPreview = () => {
                    const current = models[modelSelect.value];
                    if (!current) {
                        modelPreview.innerHTML = '';
                        return;
                    }
                    modelPreview.innerHTML = '';
                    const heading = document.createElement('span');
                    heading.className = 'cetam-model-preview-label';
                    heading.textContent = 'Seções criadas automaticamente:';
                    modelPreview.append(heading);
                    current.sections.forEach(section => {
                        const pill = document.createElement('span');
                        pill.className = 'cetam-model-pill';
                        pill.textContent = section;
                        modelPreview.append(pill);
                    });
                };
                modelSelect.addEventListener('change', renderPreview);
                renderPreview();
            } catch {
                // Ignore invalid metadata JSON.
            }
        }

        // 3. Navegação rápida por etapas (expande automaticamente a seção clicada + scrollspy ativo).
        const stepLinks = [...workspace.querySelectorAll('.portal-section-link[data-step-target]')];
        const setActiveStep = targetId => {
            stepLinks.forEach(item => item.classList.toggle('is-active', item.dataset.stepTarget === targetId));
        };
        stepLinks.forEach(link => {
            link.addEventListener('click', event => {
                const targetId = link.dataset.stepTarget;
                const fieldset = document.getElementById(targetId);
                if (!fieldset) return;
                event.preventDefault();
                expandFieldset(fieldset);
                setActiveStep(targetId);
                fieldset.scrollIntoView({behavior: 'smooth', block: 'start'});
            });
        });
        if ('IntersectionObserver' in window && stepLinks.length) {
            const observer = new IntersectionObserver(entries => {
                const visible = entries
                    .filter(e => e.isIntersecting && !e.target.hidden)
                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                if (visible[0]?.target?.id) {
                    setActiveStep(visible[0].target.id);
                }
            }, {rootMargin: '-120px 0px -55% 0px', threshold: 0.05});
            stepLinks.forEach(link => {
                const el = document.getElementById(link.dataset.stepTarget);
                if (el) observer.observe(el);
            });
        }

        // 4. Botão auxiliar para inserir exemplo de questão.
        const questions = form.elements.namedItem('questions');
        const insertBtn = form.querySelector('[data-insert-question="1"]');
        if (questions && insertBtn) {
            insertBtn.addEventListener('click', () => {
                const sample = 'Qual é a principal ideia do tema estudado? | Resposta correta aqui | Alternativa incorreta aqui';
                const current = questions.value.trim();
                questions.value = current ? `${current}\n${sample}` : sample;
                questions.focus();
            });
        }

        // 5. Geração assíncrona com IA.
        const status = document.getElementById('cetam-class-status');
        const suggest = form.querySelector('[name="suggest"]');
        if (!status || !suggest) {
            return;
        }

        form.addEventListener('submit', async event => {
            if (suggest.disabled) {
                event.preventDefault();
                return;
            }
            if (event.submitter !== suggest) {
                return;
            }
            event.preventDefault();
            const data = new FormData(form);
            data.set('suggest', suggest.value);
            suggest.disabled = true;
            status.setAttribute('aria-busy', 'true');
            status.className = 'mb-0';
            status.textContent = 'Gerando material inicial e questões com IA…';

            const outline = form.elements.namedItem('outline');
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {'X-Cetam-Class': 'suggest'},
                    body: data,
                    redirect: 'error',
                });
                const result = await response.json();
                if (response.ok && result.success) {
                    if (outline.value !== data.get('outline') || questions.value !== data.get('questions')) {
                        status.textContent = 'Você editou o rascunho enquanto a IA trabalhava. Suas edições foram mantidas.';
                        return;
                    }
                    outline.value = result.outline;
                    questions.value = result.questions;
                    const reviewFieldset = document.getElementById('id_classreview');
                    expandFieldset(reviewFieldset);
                    reviewFieldset?.scrollIntoView({behavior: 'smooth', block: 'start'});
                }
                status.textContent = result.message;
                status.classList.toggle('text-danger', !result.success);
            } catch {
                status.textContent = 'Não foi possível receber as sugestões. Confira a conexão e tente novamente.';
                status.classList.add('text-danger');
            } finally {
                suggest.disabled = false;
                status.removeAttribute('aria-busy');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWorkflow, {once: true});
    } else {
        initWorkflow();
    }
})();
