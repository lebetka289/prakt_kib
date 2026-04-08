function appendMessageToList(selector, message) {
    const list = document.querySelector(selector);
    if (!list) return;
    const empty = list.querySelector('[data-kiber-chat-empty]');
    if (empty) empty.remove();
    const wrap = document.createElement('div');
    wrap.className = 'rounded-lg border border-slate-200 bg-white p-2 shadow-sm';
    wrap.innerHTML = `<p class="text-xs text-slate-600">${message.sender_name ?? '—'} · ${message.created_at ?? ''}</p><p class="mt-1 text-slate-900">${message.body ?? ''}</p>`;
    list.appendChild(wrap);
    list.scrollTop = list.scrollHeight;
}

function mountParentChatRealtime() {
    const root = document.querySelector('[data-kiber-realtime-root]');
    if (!root) return;
    const currentUserId = Number(root.getAttribute('data-kiber-realtime-user') || 0);
    const groupId = Number(root.getAttribute('data-kiber-realtime-group') || 0);
    const managerList = document.querySelector('[data-kiber-parent-manager-chat]');
    const groupList = document.querySelector('[data-kiber-parent-group-chat]');
    let lastId = Math.max(
        Number(managerList?.getAttribute('data-kiber-chat-last-id') || 0),
        Number(groupList?.getAttribute('data-kiber-chat-last-id') || 0)
    );
    const seen = new Set();

    const onMessage = (msg) => {
        const id = Number(msg?.id || 0);
        if (!id || seen.has(id) || id <= lastId) {
            return;
        }
        seen.add(id);
        if (msg.channel === 'manager') {
            if (Number(msg.sender_id) !== currentUserId) {
                appendMessageToList('[data-kiber-parent-manager-chat]', msg);
            }
        }
        if (msg.channel === 'parent_group') {
            appendMessageToList('[data-kiber-parent-group-chat]', msg);
        }
        lastId = Math.max(lastId, id);
    };

    if (window.Echo && currentUserId > 0) {
        window.Echo.channel(`chat.user.${currentUserId}`).listen('.chat.message', onMessage);
    }
    if (window.Echo && groupId > 0) {
        window.Echo.channel(`chat.group.${groupId}`).listen('.chat.message', onMessage);
    }
}

function mountParentAssistant() {
    document.querySelectorAll('form[data-kiber-assistant]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const results = document.querySelector('[data-kiber-assistant-results]');
            if (!results) return;
            const body = new FormData(form);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token },
                body,
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data?.ok) return;
            const rows = data.recommendations ?? [];
            results.innerHTML = rows
                .map((r) => `<div class="kiber-inset-card p-2"><p class="font-semibold text-slate-900">${r.title ?? ''}</p><p class="text-xs text-slate-600">${r.summary ?? ''}</p></div>`)
                .join('');
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        mountParentChatRealtime();
        mountParentAssistant();
    });
} else {
    mountParentChatRealtime();
    mountParentAssistant();
}
