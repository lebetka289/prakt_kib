const TOAST_VARIANT = {
    success: 'kiber-toast--success',
    error: 'kiber-toast--error',
};

function ensureHost() {
    let host = document.getElementById('kiber-toast-host');
    if (!host) {
        host = document.createElement('div');
        host.id = 'kiber-toast-host';
        host.className = 'kiber-toast-host';
        host.setAttribute('aria-live', 'polite');
        document.body.appendChild(host);
    }
    return host;
}

export function showKiberToast(message, variant = 'success') {
    const host = ensureHost();
    const el = document.createElement('div');
    const v = variant === 'error' ? 'error' : 'success';
    el.className = `kiber-toast ${TOAST_VARIANT[v]}`;
    el.textContent = message;
    host.appendChild(el);
    requestAnimationFrame(() => el.classList.add('kiber-toast--visible'));
    window.setTimeout(() => {
        el.classList.remove('kiber-toast--visible');
        window.setTimeout(() => el.remove(), 280);
    }, 4200);
}

window.__kiberToast = showKiberToast;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function firstValidationMessage(data) {
    if (!data || typeof data !== 'object') {
        return 'Не удалось выполнить запрос.';
    }
    if (typeof data.message === 'string' && data.message) {
        return data.message;
    }
    const errs = data.errors;
    if (errs && typeof errs === 'object') {
        for (const key of Object.keys(errs)) {
            const row = errs[key];
            if (Array.isArray(row) && row[0]) {
                return row[0];
            }
        }
    }
    return 'Проверьте данные и попробуйте снова.';
}

function dispatchWizardReset(form) {
    const wizardRoot = form.querySelector('[data-form-wizard]');
    if (wizardRoot) {
        wizardRoot.dispatchEvent(new CustomEvent('kiber-wizard-reset', { bubbles: true }));
    }
}

function handleChildListInsert(html) {
    const list = document.querySelector('[data-kiber-parent-children-list]');
    if (!list || !html) {
        return;
    }
    const empty = list.querySelector('[data-kiber-empty-children]');
    if (empty) {
        empty.remove();
    }
    list.insertAdjacentHTML('afterbegin', html);
}

function handleMakeupStatusUpdate(requestId, status) {
    if (!requestId || !status) {
        return;
    }
    const el = document.querySelector(`[data-makeup-request-status="${requestId}"]`);
    if (el) {
        el.textContent = status;
    }
}

function handleChildRowRemove(removedId) {
    if (!removedId) {
        return;
    }
    const row = document.querySelector(`[data-manager-child-select="${removedId}"]`);
    if (row) {
        row.remove();
    }
    const tpl = document.getElementById(`manager-child-detail-${removedId}`);
    if (tpl) {
        tpl.remove();
    }
}

function appendChatMessage(listSelector, msg) {
    if (!listSelector || !msg) {
        return;
    }
    const list = document.querySelector(listSelector);
    if (!list) {
        return;
    }
    const empty = list.querySelector('[data-kiber-chat-empty]');
    if (empty) {
        empty.remove();
    }
    const wrap = document.createElement('div');
    wrap.className = 'rounded-lg border border-slate-200 bg-white p-2 shadow-sm';
    wrap.innerHTML = `
        <p class="text-xs text-slate-600">${escapeHtml(msg.sender_name ?? '—')} · ${escapeHtml(msg.created_at ?? '')}</p>
        <p class="mt-1 text-slate-900">${escapeHtml(msg.body ?? '')}</p>
    `;
    list.appendChild(wrap);
    list.scrollTop = list.scrollHeight;
}

function escapeHtml(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function mountManagerChildPicker() {
    const root = document.querySelector('[data-manager-children-root]');
    if (!root) {
        return;
    }
    const panel = root.querySelector('[data-manager-child-panel]');
    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-manager-child-select]');
        if (!btn || !panel) {
            return;
        }
        const id = btn.getAttribute('data-manager-child-select');
        document.querySelectorAll('[data-manager-child-select].is-selected').forEach((el) => el.classList.remove('is-selected'));
        btn.classList.add('is-selected');
        const tpl = document.getElementById(`manager-child-detail-${id}`);
        if (!tpl) {
            return;
        }
        panel.innerHTML = '';
        panel.appendChild(tpl.content.cloneNode(true));
    });
}

let kiberAjaxSubmitBound = false;

export function mountKiberAjaxForms() {
    if (kiberAjaxSubmitBound) {
        return;
    }
    kiberAjaxSubmitBound = true;

    document.addEventListener(
        'submit',
        async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-kiber-ajax')) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();

            const submitter = event.submitter;
            // FormData must be built BEFORE disabling buttons: disabled controls are omitted from submission.
            let formBody = new FormData(form);
            if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                try {
                    formBody = new FormData(form, submitter);
                } catch {
                    formBody = new FormData(form);
                }
                if (submitter.name) {
                    formBody.set(submitter.name, submitter.value);
                }
            }

            const extraSubmitButtons = [...form.querySelectorAll('button[type="submit"], button:not([type])')];
            const buttons = [...new Set([submitter, ...extraSubmitButtons].filter(Boolean))];
            buttons.forEach((b) => {
                b.disabled = true;
            });

            try {
                const res = await fetch(form.action, {
                    method: form.method.toUpperCase() === 'POST' ? 'POST' : form.method,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Kiber-Ajax': '1',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: formBody,
                });

                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    showKiberToast(firstValidationMessage(data), 'error');
                    return;
                }

                if (!data.ok) {
                    showKiberToast(data.message || 'Ошибка.', 'error');
                    return;
                }

                if (typeof data.message === 'string' && data.message) {
                    showKiberToast(data.message, 'success');
                }

                if (data.reload) {
                    window.setTimeout(() => window.location.reload(), 400);
                    return;
                }

                if (typeof data.html === 'string') {
                    handleChildListInsert(data.html);
                }

                if (data.makeup_request_id && data.new_status) {
                    handleMakeupStatusUpdate(String(data.makeup_request_id), String(data.new_status));
                }

                if (data.removed_id) {
                    handleChildRowRemove(String(data.removed_id));
                    const panel = document.querySelector('[data-manager-child-panel]');
                    if (panel) {
                        panel.innerHTML = '<p class="text-sm text-slate-500">Выберите ребёнка в списке слева.</p>';
                    }
                }

                if (data.chat_message && data.chat_list_selector) {
                    appendChatMessage(data.chat_list_selector, data.chat_message);
                }

                if (form.hasAttribute('data-kiber-reset-form')) {
                    form.reset();
                }

                if (form.hasAttribute('data-kiber-reset-wizard')) {
                    dispatchWizardReset(form);
                }
            } catch {
                showKiberToast('Сеть недоступна. Попробуйте позже.', 'error');
            } finally {
                buttons.forEach((b) => {
                    b.disabled = false;
                });
            }
        },
        true
    );
}

/**
 * Кнопки «Подтвердить / На рассмотрении / Отклонить» не должны быть type=submit при AJAX:
 * заполняем скрытое поле status и вызываем requestSubmit(), чтобы оно всегда попало в FormData.
 */
function mountMakeupReviewButtons() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-kiber-makeup-status]');
        if (!btn) {
            return;
        }
        const form = btn.closest('form[data-kiber-makeup-review]');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const field = form.querySelector('[data-makeup-status-field]');
        if (!(field instanceof HTMLInputElement)) {
            return;
        }
        const v = btn.getAttribute('data-kiber-makeup-status');
        if (!v) {
            return;
        }
        e.preventDefault();
        field.value = v;
        form.requestSubmit();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    mountKiberAjaxForms();
    mountManagerChildPicker();
    mountMakeupReviewButtons();
});
