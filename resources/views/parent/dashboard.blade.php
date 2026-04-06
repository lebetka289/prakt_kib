<x-layouts.app :title="'Кабинет родителя'">
    <h2 class="mb-4 text-xl font-semibold text-slate-900">Личный кабинет родителя</h2>

    <div
        class="mb-6"
        data-schedule-calendar
        data-variant="teacher"
        data-items='@json($scheduleItems)'
    ></div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="kiber-card p-5 lg:col-span-2">
            <h3 class="mb-4 text-lg font-medium text-slate-900">Дети и учебный процесс</h3>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-4">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Фильтр: имя ребёнка, группа, локация…" autocomplete="off">
                </div>
                <div class="space-y-4" data-kiber-filter-list data-kiber-parent-children-list>
                    @forelse($children as $child)
                        @include('parent.partials.child-summary-card', [
                            'child' => $child,
                            'yearMonth' => $yearMonth,
                            'settings' => $settings,
                            'payment' => $paymentsByChild[$child->id] ?? null,
                            'attended' => (int) ($attendedByChild[$child->id] ?? 0),
                        ])
                    @empty
                        <p class="text-slate-600" data-kiber-empty-children>Дети пока не добавлены.</p>
                    @endforelse
                </div>
            </div>

            <div class="mt-8 rounded-xl border border-teal-200 bg-teal-50/80 p-4">
                <h4 class="mb-2 text-base font-semibold text-slate-900">Добавить ребёнка</h4>
                <p class="mb-4 text-xs text-slate-700">Можно завести нескольких детей под одним аккаунтом родителя. Шаги: группа и данные → кабинет ученика (по желанию) → подтверждение. Кнопка «Добавить ребёнка» доступна только на последнем шаге.</p>
                <form method="post" action="{{ route('parent.child.store') }}" class="grid gap-3 md:grid-cols-2" data-draft-key="parent-child-onboarding-draft" data-kiber-ajax data-kiber-reset-wizard>
                    @csrf
                    <div class="md:col-span-2 mb-1 flex items-center justify-between">
                        <span class="text-xs text-slate-600" data-step-indicator></span>
                        <button type="button" class="text-xs text-slate-600 underline hover:text-slate-900" data-clear-draft>Очистить черновик</button>
                    </div>
                    <div class="md:col-span-2 space-y-3" data-form-wizard>
                        <div data-step>
                            <div class="grid gap-2 sm:grid-cols-3">
                                <button type="button" data-fill='{"birth_date":"","group_id":""}' class="rounded-lg border border-slate-200 bg-white p-3 text-left text-xs text-slate-700 shadow-sm hover:border-teal-400">
                                    <span class="mb-1 block font-semibold text-slate-900">Junior Start</span>
                                    Возраст 6-8, мягкий старт, визуальные задачи.
                                </button>
                                <button type="button" data-fill='{"birth_date":"","group_id":""}' class="rounded-lg border border-slate-200 bg-white p-3 text-left text-xs text-slate-700 shadow-sm hover:border-teal-400">
                                    <span class="mb-1 block font-semibold text-slate-900">Code Base</span>
                                    Возраст 9-11, логика, Python и игровые проекты.
                                </button>
                                <button type="button" data-fill='{"birth_date":"","group_id":""}' class="rounded-lg border border-slate-200 bg-white p-3 text-left text-xs text-slate-700 shadow-sm hover:border-teal-400">
                                    <span class="mb-1 block font-semibold text-slate-900">Pro Team</span>
                                    Возраст 12+, продвинутые кейсы и командная работа.
                                </button>
                            </div>
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <label class="text-xs font-medium text-slate-700">ФИО</label>
                                    <input name="full_name" value="{{ old('full_name') }}" class="kiber-input w-full" required>
                                    @error('full_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-xs font-medium text-slate-700">Дата рождения</label>
                                    <input name="birth_date" type="date" value="{{ old('birth_date') }}" class="kiber-input w-full">
                                </div>
                                <div class="md:col-span-2" data-kiber-select-filter-scope>
                                    <label class="text-xs font-medium text-slate-700">Группа</label>
                                    <input type="search" class="kiber-filter-input mb-2 w-full" data-kiber-select-filter-input placeholder="Поиск по группе или локации…" autocomplete="off">
                                    <select name="group_id" class="kiber-input w-full" required data-kiber-select-filter-target>
                                        <option value="">Выберите группу</option>
                                        @foreach($groups as $g)
                                            <option value="{{ $g->id }}" @selected((string) old('group_id') === (string) $g->id)>
                                                {{ $g->name }} — {{ $g->location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('group_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>

                        <div data-step class="hidden">
                            <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                                <p class="mb-2 text-xs text-slate-700">Кабинет ученика (опционально): если указать телефон и пароль, ребёнок увидит расписание, домашки и прогресс самостоятельно.</p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <label class="text-xs font-medium text-slate-700">Телефон ученика</label>
                                        <input name="child_phone" value="{{ old('child_phone') }}" class="kiber-input w-full" placeholder="+7999…">
                                        @error('child_phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-700">Пароль</label>
                                        <input name="child_password" type="password" class="kiber-input w-full" autocomplete="new-password">
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-slate-700">Повтор пароля</label>
                                        <input name="child_password_confirmation" type="password" class="kiber-input w-full" autocomplete="new-password">
                                        @error('child_password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div data-step class="hidden">
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs text-slate-800">Проверьте данные и отправьте. После сохранения откроется карточка ребёнка с расписанием, оплатой и чатом с менеджером.</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <button type="button" class="kiber-btn-ghost" data-prev-step>Назад</button>
                            <button type="button" class="kiber-btn" data-next-step>Далее</button>
                            <button type="submit" class="kiber-btn hidden" data-submit-step>Добавить ребёнка</button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
        <section class="kiber-card p-5">
            <h3 class="mb-4 text-lg font-medium text-slate-900">Заявка на отработку</h3>
            <form method="post" action="{{ route('parent.makeup.store') }}" class="space-y-3" data-draft-key="parent-makeup-draft" data-kiber-ajax data-kiber-reset-wizard>
                @csrf
                <div class="mb-1 flex items-center justify-between">
                    <span class="text-xs text-slate-600" data-step-indicator></span>
                    <button type="button" class="text-xs text-slate-600 underline hover:text-slate-900" data-clear-draft>Очистить</button>
                </div>
                <div data-form-wizard>
                    <div class="space-y-3" data-step>
                        @if($children->count() > 3)
                            <div data-kiber-select-filter-scope>
                                <label class="text-xs font-medium text-slate-700">Ребёнок — поиск</label>
                                <input type="search" class="kiber-filter-input mb-2 w-full" data-kiber-select-filter-input placeholder="Имя ребёнка…" autocomplete="off">
                                <select name="child_id" class="kiber-input" required data-kiber-select-filter-target>
                                    @foreach($children as $child)
                                        <option value="{{ $child->id }}">{{ $child->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <select name="child_id" class="kiber-input" required>
                                @foreach($children as $child)
                                    <option value="{{ $child->id }}">{{ $child->full_name }}</option>
                                @endforeach
                            </select>
                        @endif
                        <div data-kiber-select-filter-scope>
                            <label class="text-xs font-medium text-slate-700">Локация — поиск</label>
                            <input type="search" class="kiber-filter-input mb-2 w-full" data-kiber-select-filter-input placeholder="Название площадки…" autocomplete="off">
                            <select name="location_id" class="kiber-input" required data-kiber-select-filter-target>
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="space-y-3 hidden" data-step>
                        <input type="datetime-local" name="requested_for" class="kiber-input" required>
                        <textarea name="parent_comment" placeholder="Комментарий" class="kiber-input"></textarea>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2">
                        <button type="button" class="kiber-btn-ghost" data-prev-step>Назад</button>
                        <button type="button" class="kiber-btn" data-next-step>Далее</button>
                        <button class="kiber-btn hidden" data-submit-step>Отправить</button>
                    </div>
                </div>
            </form>
        </section>
    </div>

    @if($parentChatGroups->isNotEmpty())
        <section class="kiber-card mt-6 p-5">
            <h3 class="mb-2 text-lg font-medium text-slate-900">Групповой канал с менеджером</h3>
            <p class="mb-4 text-sm text-slate-700">
                Для каждой группы ваших детей — общая переписка: вы видите сообщения менеджера и других родителей группы; то, что пишете вы, видят менеджер и родители этой же группы.
            </p>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($parentChatGroups as $pgroup)
                    @php
                        $pgFeed = $parentGroupChatByGroup->get($pgroup->id, collect());
                    @endphp
                    <div class="flex flex-col rounded-xl border border-teal-200 bg-teal-50/40 p-4">
                        <h4 class="font-semibold text-slate-900">{{ $pgroup->name }}</h4>
                        <p class="text-xs text-slate-600">{{ $pgroup->location->name ?? '—' }}</p>
                        <div class="mt-3 max-h-52 flex-1 space-y-2 overflow-y-auto rounded-lg border border-teal-100 bg-white p-2 text-xs" data-kiber-parent-group-chat="{{ $pgroup->id }}">
                            @forelse($pgFeed as $m)
                                <div class="rounded border border-slate-200 bg-slate-50/80 p-2 shadow-sm">
                                    <p class="text-xs text-slate-600">{{ $m->sender?->name }} · {{ $m->created_at->translatedFormat('d.m H:i') }}</p>
                                    <p class="mt-1 text-slate-900">{{ $m->message }}</p>
                                </div>
                            @empty
                                <p class="text-slate-500" data-kiber-chat-empty>Пока нет сообщений.</p>
                            @endforelse
                        </div>
                        <form method="post" action="{{ route('parent.group.parent-chat.store', $pgroup) }}" class="mt-3 flex flex-col gap-2" data-kiber-ajax data-kiber-reset-form>
                            @csrf
                            <textarea name="message" rows="2" class="kiber-input text-sm" placeholder="Написать в канал группы…" required></textarea>
                            <button type="submit" class="kiber-btn text-sm">Отправить</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="kiber-card mt-6 p-5">
        <h3 class="mb-3 text-lg font-medium text-slate-900">Статусы заявок</h3>
        <div data-kiber-filter-scope>
            <div class="kiber-filter-bar mb-3">
                <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Фильтр заявок: ребёнок, локация, статус…" autocomplete="off">
            </div>
            <div class="space-y-2" data-kiber-filter-list>
                @forelse($requests as $request)
                    <div
                        class="kiber-inset-card p-3 text-sm text-slate-800"
                        data-kiber-filter-item
                        data-kiber-filter-text="{{ $request->child->full_name }} {{ $request->location->name }} {{ $request->status }}"
                    >
                        {{ $request->child->full_name }} — {{ $request->location->name }} —
                        <span class="font-semibold uppercase text-teal-800">{{ $request->status }}</span>
                    </div>
                @empty
                    <p class="text-slate-600">Заявок пока нет.</p>
                @endforelse
            </div>
        </div>
    </section>
</x-layouts.app>
