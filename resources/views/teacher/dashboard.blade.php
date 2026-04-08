<x-layouts.app :title="'Кабинет преподавателя'">
    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        <article class="kiber-card p-4">
            <p class="text-xs uppercase tracking-wider font-semibold text-teal-800">Группы</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $groups->count() }}</p>
        </article>
        <article class="kiber-card p-4">
            <p class="text-xs uppercase tracking-wider font-semibold text-emerald-800">Учеников</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $groups->sum('children_count') }}</p>
        </article>
        <article class="kiber-card p-4">
            <p class="text-xs uppercase tracking-wider font-semibold text-cyan-800">Уроков в программе</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $groups->sum('lessons_count') }}</p>
        </article>
    </div>

    <div class="mb-6 grid gap-3 lg:grid-cols-3">
        <article class="kiber-card p-4">
            <p class="text-xs uppercase tracking-wider font-semibold text-emerald-800">Ставка за урок</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ number_format($lessonRate, 0, ',', ' ') }} ₽</p>
        </article>
        <article class="kiber-card p-4">
            <p class="text-xs uppercase tracking-wider font-semibold text-teal-800">Проведено (месяц)</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $completedLessonsThisMonth }}</p>
        </article>
        <article class="kiber-card p-4">
            <p class="text-xs uppercase tracking-wider font-semibold text-cyan-800">Заработок (месяц)</p>
            <p class="mt-2 text-2xl font-black text-emerald-800">{{ number_format($totalEarningsThisMonth, 0, ',', ' ') }} ₽</p>
            <p class="mt-1 text-xs text-slate-600">Не отмечено проведенными: {{ $pendingLessons }}</p>
        </article>
    </div>

    <div
        class="mb-8"
        data-schedule-calendar
        data-variant="teacher"
        data-editable="1"
        data-csrf="{{ csrf_token() }}"
        data-lesson-update-url-template="{{ route('teacher.calendar.lesson.update', '__LESSON__') }}"
        data-lesson-grade-url-template="{{ route('teacher.calendar.lesson.grade', '__LESSON__') }}"
        data-items='@json($scheduleItems)'
    ></div>

    <div data-kiber-filter-scope class="space-y-5">
        <div class="kiber-filter-bar">
            <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Фильтр групп: название, локация…" autocomplete="off">
        </div>
        <div class="space-y-5" data-kiber-filter-list>
        @forelse($groups as $group)
            <section
                class="kiber-card p-5"
                data-kiber-filter-item
                data-kiber-filter-text="{{ $group->name }} {{ $group->location->name }}"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h3 class="text-lg font-semibold text-slate-900">{{ $group->name }} <span class="text-sm text-slate-600">({{ $group->location->name }})</span></h3>
                    <p class="text-xs text-slate-600">Учеников: {{ $group->children_count }} · Занятий в программе: {{ $group->lessons_count }}</p>
                </div>

                <div class="mt-4 grid gap-4 xl:grid-cols-3">
                    <article class="kiber-inset-card p-4 xl:col-span-2">
                        <p class="mb-2 text-sm font-semibold text-slate-900">Журнал оценок и посещаемости</p>
                        <form method="post" action="{{ route('teacher.group.grades.store', $group) }}" class="grid gap-2 md:grid-cols-4">
                            @csrf
                            <div class="md:col-span-2" data-kiber-select-filter-scope>
                                <input type="search" class="kiber-filter-input mb-1 w-full" data-kiber-select-filter-input placeholder="Поиск урока…" autocomplete="off">
                                <select name="lesson_id" class="kiber-input text-sm w-full" data-kiber-select-filter-target>
                                    <option value="">Урок (опционально)</option>
                                    @foreach($group->lessons as $lesson)
                                        <option value="{{ $lesson->id }}">{{ $lesson->topic }} — {{ $lesson->starts_at->format('d.m H:i') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2" data-kiber-select-filter-scope>
                                <input type="search" class="kiber-filter-input mb-1 w-full" data-kiber-select-filter-input placeholder="Поиск ученика…" autocomplete="off">
                                <select name="child_id" class="kiber-input text-sm w-full" required data-kiber-select-filter-target>
                                    <option value="">Выберите ученика</option>
                                    @foreach($group->children as $child)
                                        <option value="{{ $child->id }}">{{ $child->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <select name="value" class="kiber-input text-sm">
                                @foreach([5,4,3,2] as $v)
                                    <option value="{{ $v }}">{{ $v }}</option>
                                @endforeach
                            </select>
                            <input name="comment" class="kiber-input text-sm md:col-span-2" placeholder="Примечание к оценке">
                            <button class="kiber-btn text-sm md:col-span-1">Сохранить оценку</button>
                        </form>

                        <form method="post" action="{{ route('teacher.group.attendance.store', $group) }}" class="mt-4 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            @csrf
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-800">Быстрая посещаемость</p>
                            <div data-kiber-select-filter-scope>
                                <input type="search" class="kiber-filter-input mb-1 w-full" data-kiber-select-filter-input placeholder="Выбор урока…" autocomplete="off">
                                <select name="lesson_id" class="kiber-input text-sm w-full" required data-kiber-select-filter-target>
                                    <option value="">Выберите урок</option>
                                    @foreach($group->lessons as $lesson)
                                        <option value="{{ $lesson->id }}">{{ $lesson->topic }} — {{ $lesson->starts_at->translatedFormat('d.m.Y H:i') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div data-kiber-filter-scope class="mt-2">
                                <div class="kiber-filter-bar mb-2 py-1.5">
                                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Фильтр списка учеников…" autocomplete="off">
                                </div>
                                <div class="grid gap-2 sm:grid-cols-2" data-kiber-filter-list>
                                    @foreach($group->children as $c)
                                        <label
                                            class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800"
                                            data-kiber-filter-item
                                            data-kiber-filter-text="{{ $c->full_name }}"
                                        >
                                            <span>{{ $c->full_name }}</span>
                                            <span class="inline-flex items-center gap-2">
                                                <input type="hidden" name="present[{{ $c->id }}]" value="0">
                                                <input type="checkbox" name="present[{{ $c->id }}]" value="1" class="rounded border-slate-400 text-teal-600 focus:ring-teal-500">
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <button type="submit" class="kiber-btn mt-3 text-xs">Сохранить посещаемость</button>
                        </form>
                    </article>

                    <article class="kiber-inset-card p-4">
                        <p class="mb-2 text-sm font-semibold text-slate-900">Программа и задания</p>
                        <form method="post" action="{{ route('teacher.homework.store', $group) }}" class="space-y-2">
                            @csrf
                            <input name="topic" placeholder="Тема занятия" class="kiber-input text-sm" required>
                            <input name="starts_at" type="datetime-local" class="kiber-input text-sm" required>
                            <input name="description" placeholder="Домашнее задание" class="kiber-input text-sm" required>
                            <button class="kiber-btn w-full text-sm">Добавить урок в программу</button>
                        </form>
                        <div data-kiber-filter-scope class="mt-3">
                            <div class="kiber-filter-bar mb-2 py-1.5">
                                <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Фильтр уроков программы…" autocomplete="off">
                            </div>
                            <div class="max-h-56 space-y-2 overflow-y-auto" data-kiber-filter-list>
                                @forelse($group->lessons as $lesson)
                                    <div
                                        class="rounded-lg border border-slate-200 bg-white p-2 text-xs text-slate-800 shadow-sm"
                                        data-kiber-filter-item
                                        data-kiber-filter-text="{{ $lesson->topic }} {{ $lesson->homework?->description ?? '' }}"
                                    >
                                        <p class="font-semibold text-slate-900">{{ $lesson->topic }}</p>
                                        <p class="text-slate-600">{{ $lesson->starts_at->translatedFormat('d.m.Y H:i') }}</p>
                                        <p class="mt-1 text-slate-700">ДЗ: {{ $lesson->homework?->description ?? 'не задано' }}</p>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-600">Уроков пока нет.</p>
                                @endforelse
                            </div>
                        </div>
                    </article>
                </div>

                <div class="mt-4 kiber-inset-card p-4">
                    <p class="mb-2 text-sm font-semibold text-slate-900">Журнал проведённых уроков (для расчёта заработка)</p>
                    <div data-kiber-filter-scope>
                        <div class="kiber-filter-bar mb-2 py-1.5">
                            <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Тема или дата урока…" autocomplete="off">
                        </div>
                        <div class="max-h-56 space-y-2 overflow-y-auto" data-kiber-filter-list>
                            @forelse($group->lessons as $lesson)
                                <form
                                    method="post"
                                    action="{{ route('teacher.lesson.conducted', $lesson) }}"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white p-2 text-sm text-slate-800 shadow-sm"
                                    data-kiber-filter-item
                                    data-kiber-filter-text="{{ $lesson->topic }} {{ $lesson->starts_at->translatedFormat('d.m.Y H:i') }}"
                                >
                                    @csrf
                                    @method('patch')
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $lesson->topic }}</p>
                                        <p class="text-xs text-slate-600">{{ $lesson->starts_at->translatedFormat('d.m.Y H:i') }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="hidden" name="is_conducted" value="0">
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-800">
                                            <input type="checkbox" name="is_conducted" value="1" @checked($lesson->is_conducted) class="rounded border-slate-400 text-teal-600 focus:ring-teal-500">
                                            Проведён
                                        </label>
                                        <button class="kiber-btn-ghost px-3 py-1 text-xs">Сохранить</button>
                                    </div>
                                </form>
                            @empty
                                <p class="text-xs text-slate-600">Нет уроков для отметки.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <form method="post" action="{{ route('teacher.group-channel.store', $group) }}" class="mt-4 kiber-inset-card p-4">
                    @csrf
                    <p class="mb-2 text-sm font-medium text-slate-800">Канал группы: анонсы и отчёты</p>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <textarea name="message" rows="2" class="kiber-input w-full text-sm" placeholder="Сообщение для родителей группы" required></textarea>
                        <button type="submit" class="kiber-btn text-sm shrink-0">Опубликовать</button>
                    </div>
                </form>

                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <form method="post" action="{{ route('teacher.child.roadmap.store', '__CHILD__') }}" class="kiber-inset-card p-4" onsubmit="this.action=this.action.replace('__CHILD__', this.querySelector('[name=child_id]').value)">
                        @csrf
                        <p class="mb-2 text-sm font-medium text-slate-800">Roadmap ученика (добавляет тьютор)</p>
                        <div data-kiber-select-filter-scope>
                            <input type="search" class="kiber-filter-input mb-1 w-full" data-kiber-select-filter-input placeholder="Поиск ученика…" autocomplete="off">
                            <select name="child_id" class="kiber-input text-sm w-full" required data-kiber-select-filter-target>
                                <option value="">Выберите ученика</option>
                                @foreach($group->children as $child)
                                    <option value="{{ $child->id }}">{{ $child->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input name="title" class="kiber-input mt-2 text-sm" placeholder="Этап / навык" required>
                        <input name="description" class="kiber-input mt-2 text-sm" placeholder="Описание">
                        <select name="status" class="kiber-input mt-2 text-sm">
                            <option value="planned">planned</option>
                            <option value="in_progress">in_progress</option>
                            <option value="done">done</option>
                        </select>
                        <button class="kiber-btn mt-2 text-sm w-full">Добавить в roadmap</button>
                    </form>
                    <form method="post" action="{{ route('teacher.child.challenge.store', '__CHILD__') }}" class="kiber-inset-card p-4" onsubmit="this.action=this.action.replace('__CHILD__', this.querySelector('[name=child_id]').value)">
                        @csrf
                        <p class="mb-2 text-sm font-medium text-slate-800">Челлендж недели (ставит только тьютор)</p>
                        <div data-kiber-select-filter-scope>
                            <input type="search" class="kiber-filter-input mb-1 w-full" data-kiber-select-filter-input placeholder="Поиск ученика…" autocomplete="off">
                            <select name="child_id" class="kiber-input text-sm w-full" required data-kiber-select-filter-target>
                                <option value="">Выберите ученика</option>
                                @foreach($group->children as $child)
                                    <option value="{{ $child->id }}">{{ $child->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input name="title" class="kiber-input mt-2 text-sm" placeholder="Название челленджа" required>
                        <input name="description" class="kiber-input mt-2 text-sm" placeholder="Описание">
                        <input name="points" type="number" min="1" max="500" value="20" class="kiber-input mt-2 text-sm">
                        <button class="kiber-btn mt-2 text-sm w-full">Назначить челлендж</button>
                    </form>
                </div>
            </section>
        @empty
            <p class="text-slate-600">У вас пока нет назначенных групп.</p>
        @endforelse
        </div>
    </div>
</x-layouts.app>
