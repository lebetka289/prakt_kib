<x-layouts.app :title="'Ребёнок: '.$child->full_name">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('parent.dashboard') }}" class="text-sm font-medium text-teal-700 hover:underline">← Кабинет родителя</a>
            <h2 class="mt-2 text-2xl font-semibold text-slate-900">{{ $child->full_name }}</h2>
            <p class="text-sm text-slate-700">Группа {{ $child->group->name ?? '—' }} · {{ $child->group->location->name ?? '—' }}</p>
        </div>
        @if($child->group?->teacher)
            <a href="{{ route('parent.child.teacher', $child) }}" class="kiber-btn text-sm">Профиль преподавателя</a>
        @endif
    </div>

    <div
        class="mb-8"
        data-schedule-calendar
        data-variant="student"
        data-items='@json($scheduleItems)'
    ></div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Учёба и пропуски</h3>
            <p class="mb-2 text-sm font-medium text-teal-900">Кибероны: <span class="font-semibold">{{ $child->cyber_coins }}</span></p>
            <p class="mb-4 text-sm text-slate-700">Темы занятий и домашние задания (последние записи)</p>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Тема урока или ДЗ…" autocomplete="off">
                </div>
                <ul class="max-h-64 space-y-2 overflow-y-auto text-sm" data-kiber-filter-list>
                    @forelse($lessons as $lesson)
                        <li
                            class="kiber-inset-card p-3"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $lesson->topic }} {{ $lesson->homework?->description ?? '' }}"
                        >
                            <p class="font-medium text-slate-900">{{ $lesson->topic }}</p>
                            <p class="text-xs text-slate-600">{{ $lesson->starts_at->translatedFormat('d M Y, H:i') }}</p>
                            @if($lesson->homework)
                                <p class="mt-1 text-slate-800">ДЗ: {{ $lesson->homework->description }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-600">Пока нет уроков в расписании группы.</li>
                    @endforelse
                </ul>
            </div>
            <h4 class="mb-2 mt-6 text-sm font-semibold text-rose-800">Пропущенные занятия</h4>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-2">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Тема или дата…" autocomplete="off">
                </div>
                <ul class="space-y-1 text-sm text-slate-800" data-kiber-filter-list>
                    @forelse($missed as $att)
                        <li
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $att->lesson?->topic ?? '' }} {{ $att->lesson?->starts_at?->translatedFormat('d.m.Y H:i') ?? '' }}"
                        >
                            {{ $att->lesson?->topic ?? 'Урок' }}
                            <span class="text-xs text-slate-600">— {{ $att->lesson?->starts_at?->translatedFormat('d.m.Y H:i') }}</span>
                        </li>
                    @empty
                        <li class="text-slate-600">Пропусков не зафиксировано.</li>
                    @endforelse
                </ul>
            </div>
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-1 text-lg font-bold text-slate-900">Оплата обучения</h3>
            <p class="mb-4 text-sm text-slate-700">Тестовый режим: без банковской карты. После оплаты открывается квота занятий на месяц.</p>
            @php
                $paid = $payment && $payment->status === 'paid_test';
                $lessonsPurchased = $paid ? ($payment->lessons_purchased ?? $settings->lessons_per_month) : 0;
                $pct = $lessonsPurchased > 0 ? min(100, round(($completedThisMonth / $lessonsPurchased) * 100)) : 0;
                $ymLabel = \Carbon\Carbon::createFromFormat('Y-m', $yearMonth)->translatedFormat('F Y');
            @endphp
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Период</p>
                    <p class="mt-1 font-semibold capitalize text-slate-900">{{ $ymLabel }}</p>
                </div>
                <div class="rounded-2xl border border-teal-200 bg-teal-50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-teal-900">Абонемент</p>
                    <p class="mt-1 text-2xl font-bold text-teal-900">{{ number_format($settings->monthly_price_rub, 0, ',', ' ') }} ₽</p>
                    <p class="text-xs text-slate-700">Стандарт пакета: {{ $settings->lessons_per_month }} занятий</p>
                    @if($paid && $lessonsPurchased)
                        <p class="mt-2 text-sm font-semibold text-slate-900">Куплено занятий: {{ $lessonsPurchased }}</p>
                    @endif
                </div>
            </div>
            <div class="mt-6">
                <div class="flex justify-between text-sm text-slate-800">
                    <span>Отмечено посещений (месяц)</span>
                    <span class="font-semibold text-slate-900">{{ $completedThisMonth }} / {{ $paid ? $lessonsPurchased : '—' }}</span>
                </div>
                <div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-500 transition-all duration-500" style="width: {{ $paid ? $pct : 0 }}%"></div>
                </div>
                @if(!$paid)
                    <p class="mt-2 text-xs font-medium text-amber-800">Оплатите месяц, чтобы закрепить квоту уроков (демо).</p>
                @else
                    <p class="mt-2 text-xs font-medium text-emerald-800">
                        Оплачено
                        @if($payment->paid_at)
                            {{ $payment->paid_at->translatedFormat('d.m.Y H:i') }} (тест)
                        @endif
                        . Куплено уроков в абонементе: {{ $lessonsPurchased }}.
                    </p>
                @endif
            </div>
            @if(!$paid)
                <form method="post" action="{{ route('parent.child.pay-test', $child) }}" class="mt-6" data-kiber-ajax>
                    @csrf
                    <button type="submit" class="kiber-btn w-full border-2 border-teal-600 bg-white text-teal-800 hover:bg-teal-50">
                        Оплатить месяц (демо)
                    </button>
                </form>
            @endif
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Групповой канал</h3>
            <p class="mb-3 text-sm text-slate-700">Сообщения преподавателя и отчёты для группы.</p>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Автор или текст…" autocomplete="off">
                </div>
                <div class="mb-4 max-h-56 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm" data-kiber-filter-list>
                    @forelse($groupMessages as $msg)
                        <div
                            class="rounded-lg border border-slate-200 bg-white p-2 shadow-sm"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $msg->sender?->name ?? '' }} {{ $msg->message }}"
                        >
                            <p class="text-xs text-slate-600">{{ $msg->sender?->name }} · {{ $msg->created_at->translatedFormat('d.m H:i') }}</p>
                            <p class="mt-1 text-slate-900">{{ $msg->message }}</p>
                        </div>
                    @empty
                        <p class="text-slate-600">Сообщений пока нет.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Канал родителей и менеджера</h3>
            <p class="mb-3 text-sm text-slate-700">Сообщения менеджера и всех родителей этой группы в одной ленте: вы видите ответы менеджера и других родителей, ваши сообщения видят они.</p>
            @if($child->group_id)
                <div class="mb-4 max-h-56 space-y-2 overflow-y-auto rounded-xl border border-teal-200 bg-teal-50/50 p-3 text-sm" data-kiber-parent-group-chat="{{ $child->group_id }}">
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
            @else
                <p class="text-sm text-amber-800">Группа не назначена — канал недоступен.</p>
            @endif
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Чат с менеджером</h3>
            @if($managerId)
                <div data-kiber-filter-scope>
                    <div class="kiber-filter-bar mb-3">
                        <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Сообщение или автор…" autocomplete="off">
                    </div>
                    <div class="mb-4 max-h-56 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm" data-kiber-filter-list data-kiber-parent-manager-chat>
                        @forelse($managerChat as $msg)
                            <div
                                class="rounded-lg border border-slate-200 bg-white p-2 shadow-sm {{ $msg->sender_id === auth()->id() ? 'ring-1 ring-teal-300' : '' }}"
                                data-kiber-filter-item
                                data-kiber-filter-text="{{ $msg->sender?->name ?? '' }} {{ $msg->message }}"
                            >
                                <p class="text-xs text-slate-600">{{ $msg->sender?->name }} · {{ $msg->created_at->translatedFormat('d.m H:i') }}</p>
                                <p class="mt-1 text-slate-900">{{ $msg->message }}</p>
                            </div>
                        @empty
                            <p class="text-slate-600" data-kiber-chat-empty>Напишите менеджеру первым сообщением ниже.</p>
                        @endforelse
                    </div>
                </div>
                <form method="post" action="{{ route('parent.child.chat.manager', $child) }}" class="flex flex-col gap-2" data-kiber-ajax data-kiber-reset-form>
                    @csrf
                    <textarea name="message" rows="3" class="kiber-input" placeholder="Текст сообщения" required></textarea>
                    <button type="submit" class="kiber-btn">Отправить</button>
                </form>
            @else
                <p class="text-sm font-medium text-amber-800">Менеджер в системе не заведён — чат недоступен.</p>
            @endif
        </section>
    </div>

    <section class="kiber-card mt-8 p-5">
        <h3 class="mb-3 text-lg font-medium text-slate-900">Оценки</h3>
        <div data-kiber-filter-scope>
            <div class="kiber-filter-bar mb-3">
                <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Оценка, урок, преподаватель…" autocomplete="off">
            </div>
            <ul class="space-y-2 text-sm" data-kiber-filter-list>
                @forelse($child->grades as $g)
                    <li
                        class="kiber-inset-card p-3"
                        data-kiber-filter-item
                        data-kiber-filter-text="{{ $g->value }} {{ $g->lesson->topic ?? '' }} {{ $g->teacherProfile?->user?->name ?? '' }} {{ $g->comment ?? '' }}"
                    >
                        <p class="font-semibold text-teal-900">{{ $g->value }}</p>
                        <p class="text-xs text-slate-600">{{ $g->teacherProfile?->user?->name ?? 'Преподаватель' }}
                            @if($g->lesson) · {{ $g->lesson->topic }} @endif
                            · {{ $g->created_at->translatedFormat('d.m.Y') }}</p>
                        @if($g->comment)<p class="mt-1 text-slate-800">{{ $g->comment }}</p>@endif
                    </li>
                @empty
                    <li class="text-slate-600">Оценок пока нет.</li>
                @endforelse
            </ul>
        </div>
    </section>

    <section class="kiber-card mt-8 p-5">
        <h3 class="mb-3 text-lg font-medium text-slate-900">Отчёты преподавателя</h3>
        <div data-kiber-filter-scope>
            <div class="kiber-filter-bar mb-3">
                <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Преподаватель или текст отчёта…" autocomplete="off">
            </div>
            <ul class="space-y-2 text-sm" data-kiber-filter-list>
                @forelse($child->reports as $report)
                    <li
                        class="kiber-inset-card p-3"
                        data-kiber-filter-item
                        data-kiber-filter-text="{{ $report->teacherProfile?->user?->name ?? '' }} {{ $report->content }}"
                    >
                        <p class="text-xs text-slate-600">{{ $report->teacherProfile?->user?->name ?? 'Преподаватель' }} · {{ $report->created_at->translatedFormat('d.m.Y H:i') }}</p>
                        <p class="mt-1 text-slate-900">{{ $report->content }}</p>
                    </li>
                @empty
                    <li class="text-slate-600">Отчётов пока нет.</li>
                @endforelse
            </ul>
        </div>
    </section>
</x-layouts.app>
