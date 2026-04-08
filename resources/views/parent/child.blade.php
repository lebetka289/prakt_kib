<x-layouts.app :title="'Ребёнок: '.$child->full_name">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('parent.dashboard') }}" class="text-sm font-medium text-teal-700 hover:underline">← Кабинет родителя</a>
            <h2 class="mt-2 text-2xl font-semibold text-slate-900">{{ $child->full_name }}</h2>
            <p class="text-sm text-slate-700">Группа {{ $child->group->name ?? '—' }} · {{ $child->group->location->name ?? '—' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('parent.child.report', $child) }}" target="_blank" class="kiber-btn-ghost">PDF/ссылка отчета</a>
            @if($child->group?->teacher)
                <a href="{{ route('parent.child.teacher', $child) }}" class="kiber-btn text-sm">Профиль преподавателя</a>
            @endif
        </div>
    </div>

    <div class="mb-8" data-schedule-calendar data-variant="student" data-items='@json($scheduleItems)'></div>

    <section class="kiber-card mb-8 p-5">
        <h3 class="text-lg font-bold text-slate-900">Прогресс, heatmap и геймификация</h3>
        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <div class="kiber-inset-card p-4">
                <p class="text-xs uppercase tracking-wider text-teal-700">Уровень</p>
                <p class="mt-2 text-4xl font-black text-slate-900">LVL {{ $level }}</p>
                <p class="text-sm text-slate-700">Очки: {{ $achievementScore }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse($badges as $badge)
                        <span class="rounded-full border border-teal-200 bg-teal-50 px-2 py-1 text-xs font-semibold text-teal-800">{{ $badge }}</span>
                    @empty
                        <span class="text-xs text-slate-500">Бейджи появятся после первых достижений.</span>
                    @endforelse
                </div>
            </div>
            <div class="kiber-inset-card p-4 lg:col-span-2">
                <p class="text-xs uppercase tracking-wider text-teal-700">Heatmap посещаемости и оценок (28 дней)</p>
                <div class="mt-3 grid grid-cols-7 gap-2 text-center text-xs">
                    @for($i = 0; $i < 28; $i++)
                        @php
                            $d = now()->subDays(27 - $i)->format('Y-m-d');
                            $att = $attendanceHeatmap->get($d, ['present' => 0, 'absent' => 0]);
                            $grade = (float) ($gradesHeatmap->get($d, 0));
                            $intensity = min(4, $att['present'] + ($grade >= 4 ? 2 : ($grade > 0 ? 1 : 0)));
                            $classes = ['bg-slate-100', 'bg-emerald-100', 'bg-emerald-200', 'bg-emerald-300', 'bg-emerald-400'];
                        @endphp
                        <div class="rounded-md {{ $classes[$intensity] }} p-2" title="{{ $d }} · присутствие: {{ $att['present'] }} · средняя оценка: {{ $grade }}">
                            {{ now()->subDays(27 - $i)->format('d') }}
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Учёба и пропуски</h3>
            <p class="mb-2 text-sm font-medium text-teal-900">Кибероны: <span class="font-semibold">{{ $child->cyber_coins }}</span></p>
            <p class="mb-4 text-sm text-slate-700">Темы занятий и домашние задания (последние записи)</p>
            <ul class="max-h-64 space-y-2 overflow-y-auto text-sm">
                @forelse($lessons as $lesson)
                    <li class="kiber-inset-card p-3">
                        <p class="font-medium text-slate-900">{{ $lesson->topic }}</p>
                        <p class="text-xs text-slate-600">{{ $lesson->starts_at->translatedFormat('d M Y, H:i') }}</p>
                        @if($lesson->homework)<p class="mt-1 text-slate-800">ДЗ: {{ $lesson->homework->description }}</p>@endif
                    </li>
                @empty
                    <li class="text-slate-600">Пока нет уроков в расписании группы.</li>
                @endforelse
            </ul>
        </section>
        <section class="kiber-card p-5">
            <h3 class="mb-1 text-lg font-bold text-slate-900">Оплата обучения</h3>
            <p class="mb-4 text-sm text-slate-700">Тестовый режим: без банковской карты.</p>
            @php
                $paid = $payment && $payment->status === 'paid_test';
                $lessonsPurchased = $paid ? ($payment->lessons_purchased ?? $settings->lessons_per_month) : 0;
                $pct = $lessonsPurchased > 0 ? min(100, round(($completedThisMonth / $lessonsPurchased) * 100)) : 0;
            @endphp
            <div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-200">
                <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-500 transition-all duration-500" style="width: {{ $paid ? $pct : 0 }}%"></div>
            </div>
            <p class="mt-2 text-xs text-slate-600">Посещений: {{ $completedThisMonth }} / {{ $paid ? $lessonsPurchased : '—' }}</p>
            @if(!$paid)
                <form method="post" action="{{ route('parent.child.pay-test', $child) }}" class="mt-6" data-kiber-ajax>
                    @csrf
                    <button type="submit" class="kiber-btn w-full border-2 border-teal-600 bg-white text-teal-800 hover:bg-teal-50">Оплатить месяц (демо)</button>
                </form>
            @endif
        </section>
    </div>

    <div
        class="mt-8 grid gap-6 lg:grid-cols-3"
        data-kiber-realtime-root
        data-kiber-realtime-user="{{ auth()->id() }}"
        data-kiber-realtime-group="{{ (int) ($child->group_id ?? 0) }}"
    >
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Канал родителей и менеджера</h3>
            @if($child->group_id)
                <div class="mb-4 max-h-56 space-y-2 overflow-y-auto rounded-xl border border-teal-200 bg-teal-50/50 p-3 text-sm" data-kiber-parent-group-chat="{{ $child->group_id }}" data-kiber-chat-last-id="{{ (int) ($parentGroupMessages->max('id') ?? 0) }}">
                    @forelse($parentGroupMessages as $msg)
                        <div class="rounded-lg border border-teal-100 bg-white p-2 shadow-sm">
                            <p class="text-xs text-slate-600">{{ $msg->sender?->name }} · {{ $msg->created_at->translatedFormat('d.m H:i') }}</p>
                            <p class="mt-1 text-slate-900">{{ $msg->message }}</p>
                        </div>
                    @empty
                        <p class="text-slate-600" data-kiber-chat-empty>Пока нет сообщений — напишите первым.</p>
                    @endforelse
                </div>
                <form method="post" action="{{ route('parent.child.chat.parent-group', $child) }}" class="flex flex-col gap-2" data-kiber-ajax data-kiber-reset-form>
                    @csrf
                    <textarea name="message" rows="3" class="kiber-input" placeholder="Сообщение в канал группы" required></textarea>
                    <button type="submit" class="kiber-btn">Отправить в канал</button>
                </form>
            @endif
        </section>
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Чат с менеджером</h3>
            @if($managerId)
                <div class="mb-4 max-h-56 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm" data-kiber-parent-manager-chat data-kiber-chat-last-id="{{ (int) ($managerChat->max('id') ?? 0) }}">
                    @forelse($managerChat as $msg)
                        <div class="rounded-lg border border-slate-200 bg-white p-2 shadow-sm {{ $msg->sender_id === auth()->id() ? 'ring-1 ring-teal-300' : '' }}">
                            <p class="text-xs text-slate-600">{{ $msg->sender?->name }} · {{ $msg->created_at->translatedFormat('d.m H:i') }}</p>
                            <p class="mt-1 text-slate-900">{{ $msg->message }}</p>
                        </div>
                    @empty
                        <p class="text-slate-600" data-kiber-chat-empty>Напишите менеджеру первым сообщением ниже.</p>
                    @endforelse
                </div>
                <form method="post" action="{{ route('parent.child.chat.manager', $child) }}" class="flex flex-col gap-2" data-kiber-ajax data-kiber-reset-form>
                    @csrf
                    <textarea name="message" rows="3" class="kiber-input" placeholder="Текст сообщения" required></textarea>
                    <button type="submit" class="kiber-btn">Отправить</button>
                </form>
            @endif
        </section>
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Умный ассистент</h3>
            <form method="post" action="{{ route('parent.child.assistant', $child) }}" data-kiber-assistant class="space-y-2">
                @csrf
                <input type="number" name="age" min="6" max="18" value="{{ $child->birth_date ? $child->birth_date->age : '' }}" class="kiber-input" placeholder="Возраст">
                <input type="text" name="interests" class="kiber-input" placeholder="Интересы: игры, дизайн, AI..." required>
                <button class="kiber-btn w-full" type="submit">Подобрать модули</button>
            </form>
            <div class="mt-3 space-y-2 text-sm" data-kiber-assistant-results></div>
        </section>
    </div>

    <section class="mt-8 kiber-card p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-medium text-slate-900">Персональный трек ученика</h3>
            <p class="text-xs text-slate-600">Роли: тьютор ставит roadmap/челленджи, ученик отмечает выполнение, родитель наблюдает прогресс.</p>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Roadmap</h4>
                <div class="max-h-56 space-y-2 overflow-y-auto">
                    @forelse($roadmapItems as $item)
                        <div class="rounded-lg border border-slate-200 bg-white p-2 text-sm">
                            <p class="font-semibold text-slate-900">{{ $item->title }}</p>
                            <p class="text-xs text-slate-600">{{ $item->description }}</p>
                            <p class="mt-1 text-xs font-semibold text-teal-700">{{ $item->status }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Пока нет этапов.</p>
                    @endforelse
                </div>
            </article>
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Челленджи недели</h4>
                <div class="max-h-56 space-y-2 overflow-y-auto">
                    @forelse($weeklyChallenges as $challenge)
                        <div class="rounded-lg border border-slate-200 bg-white p-2 text-sm">
                            <p class="font-semibold text-slate-900">{{ $challenge->title }}</p>
                            <p class="text-xs text-slate-600">{{ $challenge->description }}</p>
                            <p class="mt-1 text-xs {{ $challenge->is_completed ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $challenge->is_completed ? 'Выполнено' : 'Назначено тьютором' }} · +{{ $challenge->points }} pts
                            </p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Пока нет челленджей.</p>
                    @endforelse
                </div>
            </article>
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Портфолио проектов</h4>
                <div class="max-h-56 space-y-2 overflow-y-auto">
                    @forelse($projects as $project)
                        <div class="rounded-lg border border-slate-200 bg-white p-2 text-sm">
                            <p class="font-semibold text-slate-900">{{ $project->title }} @if($project->is_featured)<span class="ml-2 rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] uppercase text-amber-800">best</span>@endif</p>
                            <p class="text-xs text-slate-600">{{ $project->description }}</p>
                            @if($project->project_url)<a href="{{ $project->project_url }}" target="_blank" class="text-xs font-semibold text-teal-700 hover:underline">Открыть проект</a>@endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Проектов пока нет.</p>
                    @endforelse
                </div>
            </article>
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Уведомления и отчёт</h4>
                <ul class="max-h-40 space-y-1 overflow-y-auto text-sm text-slate-700">
                    @forelse($notifications as $notice)
                        <li>• {{ $notice->title }}: {{ $notice->body }}</li>
                    @empty
                        <li>• Уведомлений пока нет.</li>
                    @endforelse
                </ul>
                <a href="{{ route('parent.child.report', $child) }}" target="_blank" class="kiber-btn mt-3">Открыть отчёт (PDF/ссылка)</a>
            </article>
        </div>
    </section>
</x-layouts.app>
