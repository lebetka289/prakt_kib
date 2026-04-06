<x-layouts.app :title="'Журнал оценок'">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-wider font-semibold text-teal-800">Преподаватель</p>
            <h2 class="text-2xl font-black text-slate-900">Журнал оценок</h2>
            <p class="text-sm text-slate-700">Матрица по группе: фильтруйте учеников для быстрого ввода.</p>
        </div>
        <a href="{{ route('teacher.dashboard') }}" class="kiber-btn-ghost">Назад в кабинет</a>
    </div>

    <section class="kiber-card p-5">
        <form method="get" class="mb-4 grid gap-2 md:grid-cols-3">
            <div class="md:col-span-3" data-kiber-select-filter-scope>
                <label class="mb-1 block text-xs font-medium text-slate-700">Группа</label>
                <input type="search" class="kiber-filter-input mb-2 w-full" data-kiber-select-filter-input placeholder="Поиск группы или локации…" autocomplete="off">
                <select name="group_id" class="kiber-input text-sm w-full" data-kiber-select-filter-target>
                    @foreach($groups as $group)
                        <option value="{{ $group->id }}" @selected($selectedGroup && $selectedGroup->id === $group->id)>
                            {{ $group->name }} — {{ $group->location->name ?? '—' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button class="kiber-btn text-sm md:col-span-3">Открыть журнал группы</button>
        </form>

        @if($selectedGroup)
            @php($lessons = $selectedGroup->lessons->sortBy('starts_at')->values())
            <div class="kiber-inset-card p-4" data-kiber-filter-scope>
                <p class="mb-2 text-sm font-semibold text-slate-900">Журнал оценок по датам</p>
                <p class="mb-3 text-xs text-slate-700">Заполняйте оценки в строках учеников и сохраните одним нажатием.</p>
                <div class="kiber-filter-bar mb-4">
                    <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Фильтр строк: фамилия или имя ученика…" autocomplete="off">
                </div>
                <form method="post" action="{{ route('teacher.group.grades.bulk', $selectedGroup) }}">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                            <tr class="border-b border-slate-200 text-xs text-slate-600">
                                <th class="px-2 py-2 text-left">Ученик</th>
                                @foreach($lessons as $lesson)
                                    <th class="px-2 py-2 text-center">
                                        <div>{{ $lesson->starts_at->format('d.m') }}</div>
                                        <div class="mt-1 max-w-[8rem] truncate text-[10px] text-slate-500">{{ $lesson->topic }}</div>
                                    </th>
                                @endforeach
                            </tr>
                            </thead>
                            <tbody data-kiber-filter-list>
                            @foreach($selectedGroup->children as $child)
                                <tr
                                    class="border-b border-slate-100"
                                    data-kiber-filter-item
                                    data-kiber-filter-text="{{ $child->full_name }}"
                                >
                                    <td class="px-2 py-2 font-medium text-slate-900">{{ $child->full_name }}</td>
                                    @foreach($lessons as $lesson)
                                        @php($existing = $gradeMatrix[$child->id][$lesson->id] ?? null)
                                        <td class="px-2 py-2">
                                            <select name="grades[{{ $child->id }}][{{ $lesson->id }}]" class="kiber-input min-w-[4.5rem] text-xs">
                                                <option value="">—</option>
                                                @foreach([5,4,3,2] as $v)
                                                    <option value="{{ $v }}" @selected($existing && (int) $existing->value === $v)>{{ $v }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button class="kiber-btn mt-4 text-sm">Сохранить журнал оценок</button>
                </form>
            </div>

            <div class="mt-4 kiber-inset-card p-4">
                <p class="mb-2 text-sm font-semibold text-slate-900">Последние оценки</p>
                <div data-kiber-filter-scope>
                    <div class="kiber-filter-bar mb-3">
                        <input type="search" data-kiber-filter-input class="kiber-filter-input" placeholder="Ученик или тема урока…" autocomplete="off">
                    </div>
                    <div class="max-h-[20rem] space-y-2 overflow-y-auto" data-kiber-filter-list>
                        @forelse($grades->take(30) as $grade)
                            <div
                                class="rounded-lg border border-slate-200 bg-white p-3 text-sm shadow-sm"
                                data-kiber-filter-item
                                data-kiber-filter-text="{{ $grade->child->full_name ?? '' }} {{ $grade->lesson?->topic ?? '' }}"
                            >
                                <p class="font-semibold text-slate-900">{{ $grade->child->full_name ?? '—' }} — {{ $grade->value }}</p>
                                <p class="text-xs text-slate-600">
                                    {{ $grade->lesson?->topic ?? 'Без урока' }} · {{ $grade->created_at->translatedFormat('d.m.Y H:i') }}
                                </p>
                                @if($grade->comment)
                                    <p class="mt-1 text-slate-800">{{ $grade->comment }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-slate-600">Оценок пока нет.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @else
            <p class="text-slate-600">У вас нет групп для журнала оценок.</p>
        @endif
    </section>
</x-layouts.app>
