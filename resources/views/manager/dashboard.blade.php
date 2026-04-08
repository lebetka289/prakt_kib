<x-layouts.app :title="'Кабинет менеджера'">
    <h2 class="mb-2 text-xl font-semibold text-slate-900">Панель менеджера</h2>
    @if(isset($locationIds) && $locationIds->isNotEmpty())
        <p class="mb-6 text-sm text-slate-700">Показаны данные по закреплённым локациям ({{ $locationIds->count() }}).</p>
    @else
        <p class="mb-6 text-sm text-slate-700">Локации не закреплены — отображаются все группы и заявки.</p>
    @endif

    <div
        class="mb-6"
        data-schedule-calendar
        data-variant="teacher"
        data-items='@json($scheduleItems)'
    ></div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="kiber-card p-5 xl:col-span-2">
            <h3 class="mb-4 text-lg font-medium text-slate-900">Заявки на отработку</h3>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Ребёнок, локация, родитель, дата…" autocomplete="off">
                </div>
                <div class="space-y-3" data-kiber-filter-list>
                    @forelse($requests as $request)
                        <form
                            method="post"
                            action="{{ route('manager.makeup.review', $request) }}"
                            class="kiber-inset-card p-4"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $request->child->full_name }} {{ $request->location->name }} {{ $request->requested_for }} {{ $request->child->parentProfile?->user?->name ?? '' }}"
                            data-kiber-ajax
                            data-kiber-makeup-review
                        >
                            @csrf
                            @method('patch')
                            <input type="hidden" name="status" value="" data-makeup-status-field>
                            <p class="font-medium text-slate-900">{{ $request->child->full_name }}</p>
                            <p class="text-sm text-slate-700">{{ $request->location->name }} | {{ $request->requested_for }}</p>
                            <p class="text-xs text-slate-600">Родитель: {{ $request->child->parentProfile?->user?->name ?? '—' }}</p>
                            <p class="mt-2 text-xs font-semibold uppercase text-teal-800">Статус: <span data-makeup-request-status="{{ $request->id }}">{{ $request->status }}</span></p>
                            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                                <button type="button" data-kiber-makeup-status="approved" class="rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-900 hover:border-emerald-500">
                                    Подтвердить
                                </button>
                                <button type="button" data-kiber-makeup-status="pending" class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900 hover:border-amber-500">
                                    На рассмотрении
                                </button>
                                <button type="button" data-kiber-makeup-status="rejected" class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-900 hover:border-rose-500">
                                    Отклонить
                                </button>
                            </div>
                        </form>
                    @empty
                        <p class="text-slate-600">Нет заявок.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-4 text-lg font-medium text-slate-900">Чат с родителями</h3>
            <div class="mb-3 max-h-48 space-y-2 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs" data-kiber-manager-direct-chat>
                @forelse($managerChat as $msg)
                    <div class="rounded border border-slate-200 bg-white p-2 shadow-sm">
                        <span class="text-slate-600">{{ $msg->sender?->name }} → {{ $msg->recipient?->name }}</span>
                        <p class="mt-1 text-slate-900">{{ $msg->message }}</p>
                    </div>
                @empty
                    <p class="text-slate-600" data-kiber-chat-empty>Сообщений пока нет.</p>
                @endforelse
            </div>
            <form method="post" action="{{ route('manager.chat.parent') }}" class="space-y-2" data-draft-key="manager-chat-draft" data-kiber-ajax data-kiber-reset-wizard>
                @csrf
                <div class="mb-1 flex items-center justify-between">
                    <span class="text-xs text-slate-600" data-step-indicator></span>
                    <button type="button" class="text-xs text-slate-600 underline hover:text-slate-900" data-clear-draft>Очистить</button>
                </div>
                <div data-form-wizard>
                    <div class="space-y-2" data-step>
                        <label class="text-xs font-medium text-slate-700">Родитель</label>
                        <div data-kiber-select-filter-scope>
                            <input type="search" class="kiber-filter-input mb-1 w-full" data-kiber-select-filter-input placeholder="Поиск по имени или телефону…" autocomplete="off">
                            <select name="parent_user_id" class="kiber-input text-sm w-full" required data-kiber-select-filter-target>
                                <option value="">Выберите</option>
                                @foreach($managerThreads as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->phone }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="space-y-2 hidden" data-step>
                        <textarea name="message" rows="3" class="kiber-input text-sm" placeholder="Ответ родителю" required></textarea>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <button type="button" class="kiber-btn-ghost" data-prev-step>Назад</button>
                        <button type="button" class="kiber-btn" data-next-step>Далее</button>
                        <button type="submit" class="kiber-btn hidden" data-submit-step>Отправить</button>
                    </div>
                </div>
            </form>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="kiber-card p-5">
            <h3 class="mb-4 text-lg font-medium text-slate-900">Назначение преподавателей</h3>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Группа или локация…" autocomplete="off">
                </div>
                <div class="space-y-3" data-kiber-filter-list>
                    @forelse($groups as $group)
                        <form
                            method="post"
                            action="{{ route('manager.group.assign-teacher', $group) }}"
                            class="kiber-inset-card p-4"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $group->name }} {{ $group->location->name }}"
                            data-kiber-ajax
                        >
                            @csrf
                            @method('patch')
                            <p class="font-medium text-slate-900">{{ $group->name }}</p>
                            <p class="text-sm text-slate-700">{{ $group->location->name }}</p>
                            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-stretch">
                                <div class="flex-1" data-kiber-select-filter-scope>
                                    <input type="search" class="kiber-filter-input mb-1 w-full text-xs" data-kiber-select-filter-input placeholder="Поиск преподавателя…" autocomplete="off">
                                    <select name="teacher_profile_id" class="kiber-input w-full text-sm" data-kiber-select-filter-target>
                                        <option value="">Не назначен</option>
                                        @foreach($teachers as $teacher)
                                            <option value="{{ $teacher->id }}" @selected($group->teacher_profile_id === $teacher->id)>
                                                {{ $teacher->user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button class="kiber-btn px-3 py-1 text-sm shrink-0">Ок</button>
                            </div>
                        </form>
                    @empty
                        <p class="text-slate-600">Групп пока нет.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-2 text-lg font-medium text-slate-900">Дети и родители</h3>
            <p class="mb-3 text-sm text-slate-700">Выберите ученика слева — справа откроются реквизиты и безопасное удаление карточки (с учётом закреплённых локаций).</p>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Ребёнок, группа, родитель, телефон…" autocomplete="off">
                </div>
                <div data-manager-children-root class="grid gap-4 lg:grid-cols-2">
                    <div class="max-h-96 space-y-2 overflow-y-auto text-sm" data-kiber-filter-list>
                        @forelse($children as $c)
                            @php
                                $filterBlob = $c->full_name.' '.($c->group->name ?? '').' '.($c->group->location->name ?? '').' '.($c->parentProfile?->user?->name ?? '').' '.($c->parentProfile?->user?->phone ?? '');
                            @endphp
                            <button
                                type="button"
                                class="kiber-inset-card w-full cursor-pointer p-3 text-left transition hover:border-teal-300"
                                data-kiber-filter-item
                                data-kiber-filter-text="{{ $filterBlob }}"
                                data-manager-child-select="{{ $c->id }}"
                            >
                                <p class="font-medium text-slate-900">{{ $c->full_name }}</p>
                                <p class="text-xs text-slate-600">{{ $c->group->name ?? '—' }} · {{ $c->group->location->name ?? '—' }}</p>
                                <p class="text-xs font-medium text-teal-800">Родитель: {{ $c->parentProfile?->user?->name ?? '—' }}</p>
                            </button>
                        @empty
                            <p class="text-slate-600">Нет записей.</p>
                        @endforelse
                    </div>
                    <div data-manager-child-panel class="kiber-inset-card min-h-[12rem] p-4 text-sm text-slate-700">
                        <p class="text-slate-500">Выберите ребёнка в списке слева.</p>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <section class="kiber-card mt-6 p-5">
        <h3 class="mb-2 text-lg font-medium text-slate-900">График работы преподавателей</h3>
        <p class="mb-4 text-sm text-slate-700">Менеджер задает рабочие дни тьютора для удобного планирования расписания.</p>
        <div data-kiber-filter-scope>
            <div class="kiber-filter-bar mb-3">
                <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Поиск преподавателя…" autocomplete="off">
            </div>
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" data-kiber-filter-list>
                @foreach($teachers as $teacher)
                    @php($workDays = collect($teacher->work_days ?? [1,2,3,4,5])->map(fn ($d) => (int) $d)->all())
                    <form
                        method="post"
                        action="{{ route('manager.teacher.work-days', $teacher) }}"
                        class="kiber-inset-card p-4"
                        data-kiber-ajax
                        data-kiber-filter-item
                        data-kiber-filter-text="{{ $teacher->user->name }}"
                    >
                        @csrf
                        @method('patch')
                        <p class="font-semibold text-slate-900">{{ $teacher->user->name }}</p>
                        <p class="mb-3 text-xs text-slate-600">Дни работы</p>
                        <div class="grid grid-cols-4 gap-2 text-xs">
                            @foreach([1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс'] as $dayKey => $dayLabel)
                                <label class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1">
                                    <input type="checkbox" name="work_days[]" value="{{ $dayKey }}" @checked(in_array($dayKey, $workDays, true))>
                                    <span>{{ $dayLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button class="kiber-btn mt-3 w-full text-sm">Сохранить дни</button>
                    </form>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kiber-card mt-6 p-5">
        <h3 class="mb-2 text-lg font-medium text-slate-900">Групповой канал с родителями</h3>
        <p class="mb-4 text-sm text-slate-700">Общая лента группы: сообщения менеджера видят все родители учеников этой группы; сообщения любого родителя видят менеджер и остальные родители группы. Тот же канал доступен родителям в карточке ребёнка и в кабинете родителя.</p>
        @if($groups->isEmpty())
            <p class="text-sm text-slate-600">Групп пока нет.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($groups as $group)
                    @php
                        $pgMessages = $parentGroupChatByGroup->get($group->id, collect());
                    @endphp
                    <div class="flex flex-col rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <h4 class="font-semibold text-slate-900">{{ $group->name }}</h4>
                        <p class="text-xs text-slate-600">{{ $group->location->name ?? '—' }}</p>
                        <div class="mt-3 max-h-52 flex-1 space-y-2 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-2 text-xs" data-kiber-manager-parent-group-chat="{{ $group->id }}">
                            @forelse($pgMessages as $m)
                                <div class="rounded border border-slate-200 bg-white p-2 shadow-sm">
                                    <p class="text-xs text-slate-600">{{ $m->sender?->name }} · {{ $m->created_at->translatedFormat('d.m H:i') }}</p>
                                    <p class="mt-1 text-slate-900">{{ $m->message }}</p>
                                </div>
                            @empty
                                <p class="text-slate-500" data-kiber-chat-empty>Пока нет сообщений.</p>
                            @endforelse
                        </div>
                        <form method="post" action="{{ route('manager.group.parent-chat.store', $group) }}" class="mt-3 flex flex-col gap-2" data-kiber-ajax data-kiber-reset-form>
                            @csrf
                            <textarea name="message" rows="2" class="kiber-input text-sm" placeholder="Сообщение родителям группы…" required></textarea>
                            <button type="submit" class="kiber-btn text-sm">Отправить в канал</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @foreach($children as $c)
        <template id="manager-child-detail-{{ $c->id }}">
            <div class="space-y-3">
                <div>
                    <p class="text-lg font-semibold text-slate-900">{{ $c->full_name }}</p>
                    <p class="text-sm text-slate-700">Группа: {{ $c->group->name ?? '—' }}</p>
                    <p class="text-sm text-slate-700">Локация: {{ $c->group->location->name ?? '—' }}</p>
                    <p class="mt-2 text-sm font-medium text-teal-900">Родитель: {{ $c->parentProfile?->user?->name ?? '—' }}</p>
                    <p class="text-sm text-slate-700">Телефон: <span class="font-mono">{{ $c->parentProfile?->user?->phone ?? '—' }}</span></p>
                    @if($c->user_id)
                        <p class="mt-2 text-xs text-emerald-800">У ученика есть вход в личный кабинет.</p>
                    @endif
                </div>
                <form method="post" action="{{ route('manager.child.destroy', $c) }}" data-kiber-ajax class="border-t border-slate-200 pt-3">
                    @csrf
                    @method('delete')
                    <p class="mb-2 text-xs text-rose-800">Удаление навсегда убирает карточку, связанные заявки и данные ученика. Аккаунт ребёнка (если был) также удаляется.</p>
                    <button type="submit" class="w-full rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-900 hover:border-rose-500">
                        Удалить ребёнка
                    </button>
                </form>
            </div>
        </template>
    @endforeach

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Оценки учеников</h3>
            <p class="mb-3 text-xs text-slate-700">Последние отметки преподавателей.</p>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Ученик, урок, преподаватель…" autocomplete="off">
                </div>
                <div class="max-h-96 space-y-2 overflow-y-auto text-sm" data-kiber-filter-list>
                    @forelse($grades as $g)
                        <div
                            class="kiber-inset-card p-3"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $g->child->full_name ?? '' }} {{ $g->lesson->topic ?? '' }} {{ $g->teacherProfile?->user?->name ?? '' }} {{ $g->value }}"
                        >
                            <p class="font-semibold text-slate-900">{{ $g->child->full_name ?? '—' }} — {{ $g->value }}</p>
                            <p class="text-xs text-slate-600">
                                {{ $g->teacherProfile?->user?->name ?? 'Преподаватель' }}
                                @if($g->lesson) · {{ $g->lesson->topic }} @endif
                                · {{ $g->created_at->translatedFormat('d.m.Y H:i') }}
                            </p>
                            <p class="text-xs text-slate-700">Родитель: {{ $g->child->parentProfile?->user?->name ?? '—' }} · {{ $g->child->parentProfile?->user?->phone ?? '' }}</p>
                            @if($g->comment)<p class="mt-1 text-slate-800">{{ $g->comment }}</p>@endif
                        </div>
                    @empty
                        <p class="text-slate-600">Оценок пока нет.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Оплата за {{ $yearMonth ?? '' }}</h3>
            <p class="mb-3 text-xs text-slate-700">Статус абонемента и купленные занятия (тестовый режим).</p>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Ребёнок, группа, статус, телефон…" autocomplete="off">
                </div>
                <div class="max-h-96 space-y-2 overflow-y-auto text-sm" data-kiber-filter-list>
                    @forelse($monthPayments as $pay)
                        <div
                            class="kiber-inset-card p-3"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $pay->child->full_name ?? '' }} {{ $pay->child->group->name ?? '' }} {{ $pay->status }} {{ $pay->child->parentProfile?->user?->phone ?? '' }}"
                        >
                            <p class="font-medium text-slate-900">{{ $pay->child->full_name ?? '—' }}</p>
                            <p class="text-xs text-slate-600">{{ $pay->child->group->name ?? '—' }}</p>
                            <p class="text-xs text-slate-800">Статус: <span class="font-semibold text-teal-800">{{ $pay->status }}</span>
                                @if($pay->status === 'paid_test')
                                    · куплено занятий: <span class="font-semibold text-slate-900">{{ $pay->lessons_purchased ?? $settings->lessons_per_month ?? '—' }}</span>
                                @endif
                            </p>
                            <p class="text-xs text-slate-700">Родитель: {{ $pay->child->parentProfile?->user?->phone ?? '—' }}</p>
                        </div>
                    @empty
                        <p class="text-slate-600">Платежей за этот месяц нет.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
