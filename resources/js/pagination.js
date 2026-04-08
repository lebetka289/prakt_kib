function mountPagination() {
    document.querySelectorAll('[data-kiber-paginate-scope]').forEach((scope) => {
        const items = Array.from(scope.querySelectorAll('[data-kiber-page-item]'));
        const controlsHost = scope.querySelector('[data-kiber-pagination]');
        const pageSize = Number(scope.getAttribute('data-kiber-page-size') || '6');

        if (!controlsHost || items.length <= pageSize) {
            return;
        }

        let page = 1;
        const totalPages = Math.ceil(items.length / pageSize);

        const render = () => {
            const start = (page - 1) * pageSize;
            const end = start + pageSize;
            items.forEach((item, idx) => {
                item.classList.toggle('hidden', idx < start || idx >= end);
            });

            controlsHost.innerHTML = `
                <div class="kiber-pagination">
                    <button type="button" class="kiber-btn-ghost" data-kiber-page-prev ${page === 1 ? 'disabled' : ''}>Назад</button>
                    <span class="text-sm text-slate-600">Страница ${page} из ${totalPages}</span>
                    <button type="button" class="kiber-btn-ghost" data-kiber-page-next ${page === totalPages ? 'disabled' : ''}>Вперёд</button>
                </div>
            `;

            const prev = controlsHost.querySelector('[data-kiber-page-prev]');
            const next = controlsHost.querySelector('[data-kiber-page-next]');
            prev?.addEventListener('click', () => {
                page = Math.max(1, page - 1);
                render();
            });
            next?.addEventListener('click', () => {
                page = Math.min(totalPages, page + 1);
                render();
            });
        };

        render();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountPagination);
} else {
    mountPagination();
}
