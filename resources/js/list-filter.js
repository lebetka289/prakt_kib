function normalize(s) {
    return String(s || '')
        .toLowerCase()
        .replace(/\s+/g, ' ')
        .trim();
}

function mountFilterScopes() {
    document.querySelectorAll('[data-kiber-filter-scope]').forEach((scope) => {
        const input = scope.querySelector('[data-kiber-filter-input]');
        if (!input) {
            return;
        }
        const listEl = scope.querySelector('[data-kiber-filter-list]') ?? scope;
        const items = listEl.querySelectorAll(':scope > [data-kiber-filter-item]');
        const onInput = () => {
            const q = normalize(input.value);
            items.forEach((item) => {
                const hay = normalize(
                    item.getAttribute('data-kiber-filter-text') ?? item.textContent ?? ''
                );
                const show = q.length === 0 || hay.includes(q);
                item.classList.toggle('hidden', !show);
            });
        };
        input.addEventListener('input', onInput);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                input.value = '';
                onInput();
                input.blur();
            }
        });
    });
}

function mountSelectFilters() {
    document.querySelectorAll('[data-kiber-select-filter-scope]').forEach((scope) => {
        const input = scope.querySelector('[data-kiber-select-filter-input]');
        const select = scope.querySelector('select[data-kiber-select-filter-target]');
        if (!input || !select) {
            return;
        }
        const options = Array.from(select.options);
        const sync = () => {
            const q = normalize(input.value);
            let firstVisible = -1;
            options.forEach((opt, idx) => {
                if (opt.value === '') {
                    opt.hidden = false;
                    return;
                }
                const t = normalize(opt.textContent ?? '');
                const show = q.length === 0 || t.includes(q);
                opt.hidden = !show;
                if (show && firstVisible === -1) {
                    firstVisible = idx;
                }
            });
            if (q.length > 0 && select.selectedOptions[0]?.hidden) {
                select.selectedIndex = firstVisible > -1 ? firstVisible : 0;
            }
        };
        input.addEventListener('input', sync);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                input.value = '';
                options.forEach((opt) => {
                    opt.hidden = false;
                });
                input.blur();
            }
        });
    });
}

function initListFilters() {
    mountFilterScopes();
    mountSelectFilters();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initListFilters);
} else {
    initListFilters();
}
