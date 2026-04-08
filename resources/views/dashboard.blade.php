<x-layouts.app :title="'Сводка'">
    <section class="kiber-card overflow-hidden p-0">
        <div class="kiber-grid-bg border-b border-slate-100 bg-gradient-to-br from-teal-50 via-white to-cyan-50 p-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-teal-700">KiberOne Experience</p>
                    <h2 class="mt-2 text-3xl font-black text-slate-900">Главная панель управления</h2>
                    <p class="mt-1 max-w-2xl text-sm text-slate-700">Динамическая сводка по учебному процессу, расписанию, оплате и коммуникации.</p>
                </div>
                <a href="{{ route($role . '.dashboard') }}" class="kiber-btn text-sm">Открыть кабинет {{ $role }}</a>
            </div>
        </div>
        <div class="grid gap-3 border-t border-slate-100 bg-white p-6 md:grid-cols-3">
            @foreach($kpis as $item)
                <article class="rounded-2xl border border-slate-200 bg-slate-50 p-4 shadow-sm">
                    <p class="text-xs uppercase tracking-wider text-slate-600">{{ $item['label'] }}</p>
                    <p class="mt-2 text-3xl font-black text-slate-900">{{ $item['value'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="kiber-card mt-6 p-5">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-slate-900">Календарь уроков на неделю</h3>
            <span class="text-xs text-slate-600">Роль: {{ $role }}</span>
        </div>
        <div
            data-schedule-calendar
            data-variant="{{ $role === 'child' ? 'student' : ($role === 'parent' ? 'parent' : 'teacher') }}"
            @if($role === 'teacher')
                data-editable="1"
                data-csrf="{{ csrf_token() }}"
                data-lesson-update-url-template="{{ route('teacher.calendar.lesson.update', '__LESSON__') }}"
                data-lesson-grade-url-template="{{ route('teacher.calendar.lesson.grade', '__LESSON__') }}"
            @endif
            data-items='@json($scheduleItems)'
        >
            @php
                $now = \Illuminate\Support\Carbon::now();
                $weekStart = $now->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
                $weekEnd = $weekStart->copy()->addDays(7);
                $fallbackItems = collect($scheduleItems ?? [])
                    ->filter(function ($it) use ($weekStart, $weekEnd) {
                        if (empty($it['startsAt'])) {
                            return false;
                        }
                        $start = \Illuminate\Support\Carbon::parse($it['startsAt']);
                        return $start->gte($weekStart) && $start->lt($weekEnd);
                    })
                    ->sortBy('startsAt')
                    ->values();
            @endphp
            <div class="rounded-2xl border border-teal-200 bg-white p-4">
                <p class="text-sm font-semibold text-slate-900">Календарь загружается...</p>
                <p class="mb-3 text-xs text-slate-600">Показываем недельную модель уроков с цветными темами.</p>
                @php
                    $byDay = $fallbackItems->groupBy(fn ($it) => \Illuminate\Support\Carbon::parse($it['startsAt'])->dayOfWeekIso);
                    $dayNames = [1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс'];
                    $palette = ['bg-emerald-100 border-emerald-300', 'bg-sky-100 border-sky-300', 'bg-violet-100 border-violet-300', 'bg-amber-100 border-amber-300', 'bg-lime-100 border-lime-300', 'bg-teal-100 border-teal-300'];
                @endphp
                <div class="grid gap-2 md:grid-cols-7">
                    @for($d = 1; $d <= 7; $d++)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-2">
                            <p class="mb-2 text-center text-xs font-bold text-slate-800">{{ $dayNames[$d] }}</p>
                            <div class="space-y-2">
                                @forelse(($byDay[$d] ?? collect()) as $idx => $it)
                                    @php($s = \Illuminate\Support\Carbon::parse($it['startsAt']))
                                    @php($e = !empty($it['endsAt']) ? \Illuminate\Support\Carbon::parse($it['endsAt']) : $s->copy()->addMinutes(90))
                                    @php($cls = $palette[$idx % count($palette)])
                                    <div class="rounded-lg border p-2 text-xs {{ $cls }}">
                                        <p class="font-semibold text-slate-900">{{ $it['subjectName'] ?? 'Урок' }}</p>
                                        <p class="text-slate-700">{{ $s->format('H:i') }} - {{ $e->format('H:i') }}</p>
                                        <p class="text-slate-600">{{ $it['withName'] ?? '' }}</p>
                                    </div>
                                @empty
                                    <p class="text-center text-[11px] text-slate-500">—</p>
                                @endforelse
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </section>

    <section class="kiber-card mt-6 p-5">
        <h3 class="text-lg font-semibold text-slate-900">Быстрые действия</h3>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-800 shadow-sm transition hover:border-teal-400 hover:bg-teal-50/50">
                Обновить сводку
            </a>
            <a href="{{ route($role . '.dashboard') }}" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-800 shadow-sm transition hover:border-teal-400 hover:bg-teal-50/50">
                Перейти в кабинет
            </a>
            <a href="{{ route('login') }}" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-800 shadow-sm transition hover:border-teal-400 hover:bg-teal-50/50">
                Страница входа
            </a>
            <form method="post" action="{{ route('logout') }}" class="contents">
                @csrf
                <button class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-left text-sm font-semibold text-rose-800 transition hover:border-rose-400 hover:bg-rose-100/80">
                    Выйти из профиля
                </button>
            </form>
        </div>
    </section>
</x-layouts.app>
