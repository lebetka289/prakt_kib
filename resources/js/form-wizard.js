function getFormSnapshot(form) {
    const data = {};
    const fields = form.querySelectorAll('input[name], select[name], textarea[name]');
    fields.forEach((field) => {
        const { name, type } = field;
        if (!name) return;
        if (type === 'radio') {
            if (field.checked) data[name] = field.value;
            return;
        }
        if (type === 'checkbox') {
            data[name] = field.checked ? field.value : '';
            return;
        }
        data[name] = field.value;
    });
    return data;
}

function restoreFormSnapshot(form, snapshot) {
    const fields = form.querySelectorAll('input[name], select[name], textarea[name]');
    fields.forEach((field) => {
        const { name, type } = field;
        if (!name || !(name in snapshot)) return;
        if (type === 'radio') {
            field.checked = String(snapshot[name]) === String(field.value);
            return;
        }
        if (type === 'checkbox') {
            field.checked = String(snapshot[name]) === String(field.value);
            return;
        }
        field.value = snapshot[name] ?? '';
    });
}

function mountWizard(root) {
    const form = root.closest('form') || root.querySelector('form');
    if (!form) return;

    const steps = [...root.querySelectorAll('[data-step]')];
    if (!steps.length) return;

    const draftKey = form.getAttribute('data-draft-key');
    const indicator = form.querySelector('[data-step-indicator]');
    let index = 0;

    const render = () => {
        steps.forEach((step, i) => {
            step.classList.toggle('hidden', i !== index);
        });
        if (indicator) {
            indicator.textContent = `Шаг ${index + 1} из ${steps.length}`;
        }
        root.querySelectorAll('[data-prev-step]').forEach((btn) => {
            btn.disabled = index === 0;
        });
        root.querySelectorAll('[data-next-step]').forEach((btn) => {
            const hide = index >= steps.length - 1;
            btn.classList.toggle('hidden', hide);
            btn.toggleAttribute('hidden', hide);
        });
        root.querySelectorAll('[data-submit-step]').forEach((btn) => {
            const hide = index < steps.length - 1;
            btn.classList.toggle('hidden', hide);
            btn.toggleAttribute('hidden', hide);
            btn.disabled = hide;
        });
    };

    const saveDraft = () => {
        if (!draftKey) return;
        localStorage.setItem(draftKey, JSON.stringify(getFormSnapshot(form)));
    };

    if (draftKey) {
        const raw = localStorage.getItem(draftKey);
        if (raw) {
            try {
                restoreFormSnapshot(form, JSON.parse(raw));
            } catch {
                // ignore broken local storage draft
            }
        }
    }

    form.addEventListener('input', saveDraft);
    form.addEventListener('change', saveDraft);
    form.addEventListener(
        'submit',
        (e) => {
            if (index < steps.length - 1) {
                e.preventDefault();
                e.stopPropagation();
                return;
            }
            if (draftKey) localStorage.removeItem(draftKey);
        },
        true
    );

    root.querySelectorAll('[data-next-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const current = steps[index];
            const fields = current.querySelectorAll('input, select, textarea');
            for (const field of fields) {
                if (!field.checkValidity()) {
                    field.reportValidity();
                    return;
                }
            }
            index = Math.min(index + 1, steps.length - 1);
            render();
        });
    });

    root.querySelectorAll('[data-prev-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            index = Math.max(index - 1, 0);
            render();
        });
    });

    root.querySelectorAll('[data-fill]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.getAttribute('data-fill');
            if (!raw) return;
            let data = {};
            try {
                data = JSON.parse(raw);
            } catch {
                return;
            }
            Object.entries(data).forEach(([name, value]) => {
                const field = form.querySelector(`[name="${name}"]`);
                if (!field) return;
                field.value = value;
            });
            saveDraft();
        });
    });

    root.querySelectorAll('[data-clear-draft]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (draftKey) localStorage.removeItem(draftKey);
            form.reset();
            index = 0;
            render();
        });
    });

    root.addEventListener('kiber-wizard-reset', () => {
        if (draftKey) {
            localStorage.removeItem(draftKey);
        }
        form.reset();
        index = 0;
        render();
    });

    render();
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-form-wizard]').forEach((wizard) => {
        mountWizard(wizard);
    });
});
