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

    <div
        class="mt-6"
        data-schedule-calendar
        data-variant="{{ $role === 'child' ? 'student' : 'teacher' }}"
        @if($role === 'teacher')
            data-editable="1"
            data-csrf="{{ csrf_token() }}"
            data-lesson-update-url-template="{{ route('teacher.calendar.lesson.update', '__LESSON__') }}"
            data-lesson-grade-url-template="{{ route('teacher.calendar.lesson.grade', '__LESSON__') }}"
        @endif
        data-items='@json($scheduleItems)'
    ></div>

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
