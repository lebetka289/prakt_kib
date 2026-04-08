const START_H = 8;
const END_H = 21;
const PX_PER_H = 44;
const WEEKDAYS = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
const PALETTE = [
    'border-l-emerald-500 bg-emerald-500/10 text-emerald-100',
    'border-l-sky-500 bg-sky-500/10 text-sky-100',
    'border-l-violet-500 bg-violet-500/10 text-violet-100',
    'border-l-amber-500 bg-amber-500/10 text-amber-100',
    'border-l-lime-500 bg-lime-500/10 text-lime-100',
    'border-l-teal-500 bg-teal-500/10 text-teal-100',
];

function startOfWeekMonday(d) {
    const x = new Date(d);
    const day = x.getDay();
    const diff = day === 0 ? -6 : 1 - day;
    x.setDate(x.getDate() + diff);
    x.setHours(0, 0, 0, 0);
    return x;
}

function addDays(d, n) {
    const x = new Date(d);
    x.setDate(x.getDate() + n);
    return x;
}

function parseIso(iso) {
    return new Date(iso);
}

function inRange(t, start, end) {
    return t >= start && t < end;
}

function minutesSinceStartHour(d) {
    return (d.getHours() - START_H) * 60 + d.getMinutes();
}

function fmtRuTime(d) {
    return new Intl.DateTimeFormat('ru-RU', { hour: '2-digit', minute: '2-digit' }).format(d);
}

function fmtRuDayMonth(d) {
    return new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'short' }).format(d);
}

function fmtRuWeekdayLong(d) {
    return new Intl.DateTimeFormat('ru-RU', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }).format(d);
}

function fmtDateTimeLocal(d) {
    const x = new Date(d);
    const pad = (n) => String(n).padStart(2, '0');
    return `${x.getFullYear()}-${pad(x.getMonth() + 1)}-${pad(x.getDate())}T${pad(x.getHours())}:${pad(x.getMinutes())}`;
}

function renderEventCard(item, labelWith, compact, interactive) {
    const s = parseIso(item.startsAt);
    const e = parseIso(item.endsAt);
    const cls = PALETTE[(item.colorKey || 0) % PALETTE.length];
    const time = `${fmtRuTime(s)}–${fmtRuTime(e)}`;
    const small = compact ? 'text-xs' : 'text-sm';
    let html = `<div class="rounded-lg border-l-4 px-2 py-2 shadow-sm ${cls} ${small}">`;
    html += `<p class="font-semibold leading-snug">${escapeHtml(item.subjectName)}</p>`;
    html += `<p class="mt-0.5 text-[10px] opacity-90 sm:text-xs">${time}</p>`;
    html += `<p class="mt-1 text-[10px] opacity-80 sm:text-xs">${escapeHtml(labelWith)}: ${escapeHtml(item.withName)}</p>`;
    if (item.room) {
        html += `<p class="mt-0.5 text-[10px] opacity-75">Локация: ${escapeHtml(item.room)}</p>`;
    }
    if (item.note && !compact) {
        html += `<p class="mt-1 border-t border-white/10 pt-1 text-[10px] opacity-80">${escapeHtml(item.note)}</p>`;
    }
    if (item.note) {
        html += `<p class="mt-1 text-[10px] opacity-80">ДЗ: ${escapeHtml(item.note)}</p>`;
    }
    if (item.noteDueDate) {
        html += `<p class="text-[10px] opacity-80">Сдать до: ${escapeHtml(item.noteDueDate)}</p>`;
    }
    if (interactive) {
        html += `<button type="button" data-open-lesson="${escapeHtml(item.id)}" class="mt-2 rounded-lg border border-indigo-400/35 px-2 py-1 text-[10px] font-semibold text-indigo-100 hover:border-indigo-300/70">Открыть урок</button>`;
    }
    html += '</div>';
    return html;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

export function mountScheduleCalendar(root, items, variant) {
    if (!root) return () => {};
    const labelWith = variant === 'teacher' ? 'Группа / ученики' : 'Преподаватель';
    const editable = root.getAttribute('data-editable') === '1';
    const csrfToken =
        root.getAttribute('data-csrf') ||
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        '';
    const lessonUpdateTpl = root.getAttribute('data-lesson-update-url-template') || '';
    const lessonGradeTpl = root.getAttribute('data-lesson-grade-url-template') || '';

    let weekOffset = 0;
    let mode = 'timeline';

    const state = { weekOffset, mode };

    function build() {
        const anchor = addDays(startOfWeekMonday(new Date()), state.weekOffset * 7);
        const weekEnd = addDays(anchor, 7);
        const endDay = addDays(anchor, 6);
        const weekLabel = `${new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long' }).format(anchor)} — ${new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long' }).format(endDay)}`;

        const filtered = items.filter((it) => {
            const s = parseIso(it.startsAt);
            return inRange(s, anchor, weekEnd);
        });

        const byDay = [[], [], [], [], [], [], []];
        for (const it of filtered) {
            const s = parseIso(it.startsAt);
            let idx = s.getDay() === 0 ? 6 : s.getDay() - 1;
            if (idx >= 0 && idx < 7) byDay[idx].push(it);
        }
        for (const b of byDay) {
            b.sort((a, b) => parseIso(a.startsAt) - parseIso(b.startsAt));
        }

        const map = new Map();
        for (const it of filtered) {
            const s = parseIso(it.startsAt);
            const key = s.toDateString();
            if (!map.has(key)) map.set(key, []);
            map.get(key).push(it);
        }
        const keys = [...map.keys()].sort((a, b) => new Date(a) - new Date(b));
        const listGrouped = keys.map((k) => ({ key: k, list: map.get(k) }));

        const totalHours = END_H - START_H;
        const gridHeight = totalHours * PX_PER_H;

        let body = '';
        if (filtered.length === 0) {
            body += `<p class="mt-8 rounded-xl border border-dashed border-white/20 bg-slate-950/40 py-10 text-center text-sm text-slate-400">На эту неделю занятий нет — переключите неделю.</p>`;
        } else if (state.mode === 'list') {
            body += '<ul class="mt-6 space-y-6">';
            for (const { key, list } of listGrouped) {
                body += '<li>';
                body += `<p class="mb-2 text-xs font-semibold uppercase tracking-wider text-indigo-300">${escapeHtml(fmtRuWeekdayLong(new Date(key)))}</p>`;
                body += '<ul class="space-y-2">';
                for (const it of list) {
                    body += `<li>${renderEventCard(it, labelWith, true, editable)}</li>`;
                }
                body += '</ul></li>';
            }
            body += '</ul>';
        } else if (state.mode === 'timeline') {
            body += `<div class="mt-6 overflow-x-auto"><div class="relative min-w-[640px]" style="height:${gridHeight + 28}px">`;
            body += '<div class="absolute left-0 top-6 flex h-full w-10 flex-col text-[10px] text-slate-500">';
            for (let h = START_H; h <= END_H; h++) {
                body += `<div style="height:${PX_PER_H}px" class="border-t border-white/10 pr-1 text-right">${h}:00</div>`;
            }
            body += '</div>';
            body += '<div class="ml-12 flex gap-1 pt-6">';
            for (let di = 0; di < 7; di++) {
                body += `<div class="relative flex-1 rounded-lg border border-white/10 bg-slate-950/30" style="height:${gridHeight}px">`;
                body += `<span class="absolute -top-5 left-0 right-0 text-center text-[10px] font-medium text-slate-500">${WEEKDAYS[di]}</span>`;
                for (let i = 0; i < totalHours; i++) {
                    body += `<div class="border-b border-white/5" style="height:${PX_PER_H}px"></div>`;
                }
                for (const it of byDay[di]) {
                    const s = parseIso(it.startsAt);
                    const e = parseIso(it.endsAt);
                    const startM = Math.max(0, minutesSinceStartHour(s));
                    const endM = Math.max(
                        startM + 15,
                        (e.getHours() - START_H) * 60 + e.getMinutes(),
                    );
                    const top = (startM / 60) * PX_PER_H;
                    const h = Math.max(((Math.min(endM, totalHours * 60) - startM) / 60) * PX_PER_H, 14);
                    const cls = PALETTE[(it.colorKey || 0) % PALETTE.length];
                    body += `<div class="absolute left-0.5 right-0.5 overflow-hidden rounded border-l-4 px-1 py-0.5 text-[10px] leading-tight shadow-sm ${cls}" style="top:${top}px;height:${h}px" title="${escapeHtml(it.subjectName)}" data-open-lesson="${escapeHtml(it.id)}">`;
                    body += `<p class="truncate font-semibold">${escapeHtml(it.subjectName)}</p>`;
                    body += `<p class="truncate opacity-90">${fmtRuTime(s)}–${fmtRuTime(e)}</p></div>`;
                }
                body += '</div>';
            }
            body += '</div></div></div>';
        } else {
            body += '<div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-7">';
            for (let di = 0; di < 7; di++) {
                const dayDate = addDays(anchor, di);
                body += '<div class="rounded-xl border border-white/10 bg-slate-950/40 p-3">';
                body += `<p class="mb-2 text-center text-xs font-bold text-slate-100">${WEEKDAYS[di]}</p>`;
                body += `<p class="mb-3 text-center text-[10px] text-slate-500">${escapeHtml(fmtRuDayMonth(dayDate))}</p>`;
                body += '<ul class="space-y-2">';
                if (byDay[di].length === 0) {
                    body += '<li class="text-center text-[10px] text-slate-600">—</li>';
                } else {
                    for (const it of byDay[di]) {
                        body += `<li>${renderEventCard(it, labelWith, true, editable)}</li>`;
                    }
                }
                body += '</ul></div>';
            }
            body += '</div>';
        }

        const tabs = variant === 'parent'
            ? [
                ['timeline', 'Календарь'],
                ['week', 'Неделя'],
                ['list', 'Список'],
            ]
            : [
                ['week', 'Неделя'],
                ['timeline', 'Сетка'],
                ['list', 'Список'],
            ];

        root.innerHTML = `
<div class="rounded-2xl border border-white/10 bg-slate-950/50 p-4 shadow-sm sm:p-6">
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h3 class="text-lg font-semibold text-white">Расписание</h3>
      <p class="text-sm text-slate-400">${variant === 'teacher' ? 'Все слоты на выбранную неделю' : 'По дням видно, в какой день какой урок'}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <div class="flex rounded-full border border-white/10 bg-slate-950/50 p-0.5" data-mode-tabs>
        ${tabs
            .map(
                ([k, lab]) =>
                    `<button type="button" data-mode="${k}" class="rounded-full px-3 py-1.5 text-xs font-medium transition ${state.mode === k ? 'bg-indigo-500 text-white shadow-sm' : 'text-slate-400 hover:text-white'}">${lab}</button>`,
            )
            .join('')}
      </div>
      <div class="flex items-center gap-1 rounded-full border border-white/10 px-1 py-0.5">
        <button type="button" data-week="-1" class="rounded-full px-2 py-1 text-sm text-slate-400 hover:bg-white/5 hover:text-white" aria-label="Предыдущая неделя">‹</button>
        <span class="min-w-[10rem] text-center text-xs font-medium text-slate-200 sm:text-sm">${escapeHtml(weekLabel)}</span>
        <button type="button" data-week="1" class="rounded-full px-2 py-1 text-sm text-slate-400 hover:bg-white/5 hover:text-white" aria-label="Следующая неделя">›</button>
        <button type="button" data-week-reset class="ml-1 rounded-full px-2 py-1 text-xs text-indigo-300 hover:underline">Сегодня</button>
      </div>
    </div>
  </div>
  ${body}
</div>`;

        root.innerHTML += `
<div class="fixed inset-0 z-[90] hidden items-center justify-center bg-slate-950/75 p-4" data-lesson-modal>
  <div class="w-full max-w-2xl rounded-2xl border border-white/10 bg-slate-950 p-5 shadow-2xl">
    <div class="mb-3 flex items-start justify-between gap-3">
      <div>
        <p class="text-xs uppercase tracking-wider text-indigo-300">Урок</p>
        <h4 class="text-lg font-bold text-white" data-lesson-title></h4>
      </div>
      <button type="button" class="rounded-xl border border-white/10 px-3 py-1.5 text-sm text-slate-300 hover:text-white" data-close-lesson-modal>Закрыть</button>
    </div>
    <div class="space-y-4" data-lesson-modal-body></div>
  </div>
</div>`;

        root.querySelectorAll('[data-mode-tabs] button[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                state.mode = btn.getAttribute('data-mode');
                build();
            });
        });
        root.querySelectorAll('button[data-week]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const d = Number(btn.getAttribute('data-week'));
                state.weekOffset += d;
                build();
            });
        });
        const reset = root.querySelector('[data-week-reset]');
        if (reset) {
            reset.addEventListener('click', () => {
                state.weekOffset = 0;
                build();
            });
        }

        const lessonModal = root.querySelector('[data-lesson-modal]');
        const lessonModalTitle = root.querySelector('[data-lesson-title]');
        const lessonModalBody = root.querySelector('[data-lesson-modal-body]');
        const closeLessonModal = () => {
            lessonModal?.classList.add('hidden');
            lessonModal?.classList.remove('flex');
            if (lessonModalBody) lessonModalBody.innerHTML = '';
        };
        root.querySelector('[data-close-lesson-modal]')?.addEventListener('click', closeLessonModal);
        lessonModal?.addEventListener('click', (event) => {
            if (event.target === lessonModal) closeLessonModal();
        });

        root.querySelectorAll('[data-open-lesson]').forEach((node) => {
            node.addEventListener('click', () => {
                const id = node.getAttribute('data-open-lesson');
                const lesson = items.find((x) => String(x.id) === String(id));
                if (!lesson || !lessonModal || !lessonModalBody || !lessonModalTitle) return;

                const starts = parseIso(lesson.startsAt);
                const ends = parseIso(lesson.endsAt);
                lessonModalTitle.textContent = `${lesson.subjectName} · ${fmtRuTime(starts)}–${fmtRuTime(ends)}`;
                const updateUrl = lessonUpdateTpl.replace('__LESSON__', String(lesson.id));
                const gradeUrl = lessonGradeTpl.replace('__LESSON__', String(lesson.id));
                const childrenOptions = (lesson.children || [])
                    .map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`)
                    .join('');

                let html = `
<article class="rounded-xl border border-white/10 bg-slate-900/60 p-3 text-sm text-slate-200">
  <p><span class="text-slate-400">Локация:</span> ${escapeHtml(lesson.room || '—')}</p>
  <p><span class="text-slate-400">С кем:</span> ${escapeHtml(lesson.withName || '—')}</p>
  <p class="mt-1"><span class="text-slate-400">ДЗ:</span> ${escapeHtml(lesson.note || 'не задано')}</p>
</article>`;

                if (editable && updateUrl && csrfToken) {
                    html += `
<form method="post" action="${escapeHtml(updateUrl)}" class="rounded-xl border border-indigo-500/20 bg-slate-900/60 p-3 space-y-2">
  <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
  <input type="hidden" name="_method" value="PATCH">
  <p class="text-xs font-semibold uppercase tracking-wide text-indigo-200">Редактирование урока и ДЗ</p>
  <input name="topic" class="kiber-input text-sm" value="${escapeHtml(lesson.subjectName || '')}" required>
  <div class="grid gap-2 sm:grid-cols-2">
    <input type="datetime-local" name="starts_at" class="kiber-input text-sm" value="${fmtDateTimeLocal(starts)}" required>
    <input type="datetime-local" name="ends_at" class="kiber-input text-sm" value="${fmtDateTimeLocal(ends)}">
  </div>
  <textarea name="homework_description" rows="3" class="kiber-input text-sm" placeholder="Домашнее задание">${escapeHtml(lesson.note || '')}</textarea>
  <input type="date" name="homework_due_date" class="kiber-input text-sm" value="${escapeHtml(lesson.noteDueDate || '')}">
  <button class="kiber-btn w-full text-sm">Сохранить изменения</button>
</form>`;
                }

                if (editable && gradeUrl && csrfToken && childrenOptions) {
                    html += `
<form method="post" action="${escapeHtml(gradeUrl)}" class="rounded-xl border border-violet-500/20 bg-slate-900/60 p-3 space-y-2">
  <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
  <p class="text-xs font-semibold uppercase tracking-wide text-violet-200">Оценка и примечание</p>
  <select name="child_id" class="kiber-input text-sm" required>${childrenOptions}</select>
  <div class="grid grid-cols-4 gap-2 text-xs">
    <label class="rounded-lg border border-white/10 p-2 text-center"><input type="radio" name="value" value="5" checked> 5</label>
    <label class="rounded-lg border border-white/10 p-2 text-center"><input type="radio" name="value" value="4"> 4</label>
    <label class="rounded-lg border border-white/10 p-2 text-center"><input type="radio" name="value" value="3"> 3</label>
    <label class="rounded-lg border border-white/10 p-2 text-center"><input type="radio" name="value" value="2"> 2</label>
  </div>
  <textarea name="comment" rows="2" class="kiber-input text-sm" placeholder="Примечание к оценке"></textarea>
  <button class="kiber-btn w-full text-sm">Поставить оценку</button>
</form>`;
                }

                lessonModalBody.innerHTML = html;
                lessonModal.classList.remove('hidden');
                lessonModal.classList.add('flex');
            });
        });
    }

    build();

    return () => {
        root.innerHTML = '';
    };
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-schedule-calendar]').forEach((el) => {
        const raw = el.getAttribute('data-items') || '[]';
        let items = [];
        try {
            items = JSON.parse(raw);
        } catch {
            items = [];
        }
        const variant = el.getAttribute('data-variant') || 'student';
        mountScheduleCalendar(el, items, variant);
    });
});
