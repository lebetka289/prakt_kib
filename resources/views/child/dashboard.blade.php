<x-layouts.app :title="'Кабинет ученика'">
    <h2 class="mb-2 text-xl font-semibold text-slate-900">Здравствуйте, {{ $child->full_name }}</h2>
    <p class="mb-6 text-sm text-slate-700">
        Группа {{ $child->group->name ?? '—' }} · {{ $child->group->location->name ?? '—' }}
        @if($child->group?->teacher?->user)
            · Преподаватель: {{ $child->group->teacher->user->name }}
        @endif
    </p>

    <div
        class="mb-8"
        data-schedule-calendar
        data-variant="student"
        data-items='@json($scheduleItems)'
    ></div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Ближайшие уроки и домашние задания</h3>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Тема урока или ДЗ…" autocomplete="off">
                </div>
                <ul class="max-h-72 space-y-2 overflow-y-auto text-sm" data-kiber-filter-list>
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
                        <li class="text-slate-600">Уроков пока нет.</li>
                    @endforelse
                </ul>
            </div>
        </section>

        <section class="kiber-card p-5">
            <h3 class="mb-3 text-lg font-medium text-slate-900">Оценки</h3>
            <div data-kiber-filter-scope>
                <div class="kiber-filter-bar mb-3">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Предмет, урок, преподаватель…" autocomplete="off">
                </div>
                <ul class="max-h-72 space-y-2 overflow-y-auto text-sm" data-kiber-filter-list>
                    @forelse($grades as $g)
                        <li
                            class="kiber-inset-card p-3"
                            data-kiber-filter-item
                            data-kiber-filter-text="{{ $g->value }} {{ $g->lesson->topic ?? '' }} {{ $g->teacherProfile?->user?->name ?? '' }}"
                        >
                            <p class="font-semibold text-teal-900">Оценка: {{ $g->value }}</p>
                            <p class="text-xs text-slate-600">
                                {{ $g->teacherProfile?->user?->name ?? 'Преподаватель' }}
                                @if($g->lesson)
                                    · {{ $g->lesson->topic }} ({{ $g->lesson->starts_at->format('d.m H:i') }})
                                @endif
                                · {{ $g->created_at->translatedFormat('d.m.Y') }}
                            </p>
                            @if($g->comment)
                                <p class="mt-1 text-slate-800">{{ $g->comment }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-600">Оценок пока нет.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>

    <section class="kiber-card mt-6 p-5">
        <h3 class="mb-3 text-lg font-medium text-slate-900">Посещаемость (последние отметки)</h3>
        <div data-kiber-filter-scope>
            <div class="kiber-filter-bar mb-3">
                <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Тема урока или дата…" autocomplete="off">
            </div>
            <ul class="space-y-1 text-sm" data-kiber-filter-list>
                @forelse($attendances as $att)
                    <li
                        class="flex flex-wrap gap-2 border-b border-slate-100 py-2 text-slate-800"
                        data-kiber-filter-item
                        data-kiber-filter-text="{{ $att->lesson?->topic ?? '' }} {{ $att->lesson?->starts_at?->translatedFormat('d.m.Y H:i') ?? '' }}"
                    >
                        <span class="font-medium">{{ $att->lesson?->topic ?? 'Урок' }}</span>
                        <span class="text-xs text-slate-600">{{ $att->lesson?->starts_at?->translatedFormat('d.m.Y H:i') }}</span>
                        <span class="{{ $att->is_present ? 'font-medium text-emerald-800' : 'font-medium text-rose-800' }}">
                            {{ $att->is_present ? 'был(а)' : 'не был(а)' }}
                        </span>
                    </li>
                @empty
                    <li class="text-slate-600">Записей пока нет.</li>
                @endforelse
            </ul>
        </div>
    </section>

    <section class="mt-6 kiber-card p-5">
        <h3 class="mb-3 text-lg font-medium text-slate-900">Мой трек: roadmap, челленджи, портфолио</h3>
        <div class="grid gap-4 lg:grid-cols-3">
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Roadmap от тьютора</h4>
                <div class="max-h-56 space-y-2 overflow-y-auto text-sm">
                    @forelse($roadmapItems as $item)
                        <div class="rounded-lg border border-slate-200 bg-white p-2">
                            <p class="font-semibold text-slate-900">{{ $item->title }}</p>
                            <p class="text-xs text-slate-600">{{ $item->description }}</p>
                            <p class="mt-1 text-xs font-semibold text-teal-700">{{ $item->status }}</p>
                        </div>
                    @empty
                        <p class="text-slate-500">Roadmap пока пуст.</p>
                    @endforelse
                </div>
            </article>
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Челленджи недели</h4>
                <div class="max-h-56 space-y-2 overflow-y-auto text-sm">
                    @forelse($challenges as $challenge)
                        <div class="rounded-lg border border-slate-200 bg-white p-2">
                            <p class="font-semibold text-slate-900">{{ $challenge->title }}</p>
                            <p class="text-xs text-slate-600">{{ $challenge->description }}</p>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <p class="text-xs {{ $challenge->is_completed ? 'text-emerald-700' : 'text-amber-700' }}">{{ $challenge->is_completed ? 'Выполнено' : 'Назначено' }}</p>
                                @if(!$challenge->is_completed)
                                    <form method="post" action="{{ route('child.challenge.complete', $challenge) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="kiber-btn text-xs px-3 py-1.5">Готово</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-500">Челленджей пока нет.</p>
                    @endforelse
                </div>
            </article>
            <article class="kiber-inset-card p-4">
                <h4 class="mb-2 text-sm font-semibold text-slate-900">Мини-портфолио</h4>
                <div class="max-h-40 space-y-2 overflow-y-auto text-sm">
                    @forelse($projects as $project)
                        <div class="rounded-lg border border-slate-200 bg-white p-2">
                            <p class="font-semibold text-slate-900">{{ $project->title }}</p>
                            <p class="text-xs text-slate-600">{{ $project->description }}</p>
                        </div>
                    @empty
                        <p class="text-slate-500">Пока без проектов.</p>
                    @endforelse
                </div>
                <form method="post" action="{{ route('child.project.store') }}" class="mt-3 grid gap-2">
                    @csrf
                    <input name="title" class="kiber-input text-sm" placeholder="Название проекта" required>
                    <input name="project_url" class="kiber-input text-sm" placeholder="Ссылка (опционально)">
                    <textarea name="description" class="kiber-input text-sm" placeholder="Краткое описание"></textarea>
                    <button class="kiber-btn text-sm">Отправить проект тьютору</button>
                </form>
            </article>
        </div>
    </section>
</x-layouts.app>
