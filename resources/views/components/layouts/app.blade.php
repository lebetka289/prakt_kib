<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'KiberOne Portal' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-slate-900 antialiased" data-page-role="{{ auth()->check() ? auth()->user()->role : 'guest' }}">
<div class="kiber-doodle kiber-doodle-a"></div>
<div class="kiber-doodle kiber-doodle-b"></div>
<div class="kiber-doodle kiber-doodle-c"></div>
<div id="kiber-toast-host" class="kiber-toast-host" aria-live="polite"></div>
@if(session('status'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.__kiberToast) {
            window.__kiberToast(@json(session('status')), 'success');
        }
    });
</script>
@endif
@auth
    @php($role = auth()->user()->role)
    <div class="kiber-shell flex">
        <div class="kiber-mobile-backdrop" data-mobile-nav-close></div>
        <aside class="kiber-sidebar">
            <a href="{{ route('home') }}" class="mb-6 rounded-xl border border-white/15 bg-white/5 p-3 block">
                <div class="flex items-center gap-3">
                    @if(auth()->user()->avatar_path)
                        <img src="{{ route('profile.avatar', auth()->user()) }}" alt="avatar" class="h-10 w-10 rounded-full object-cover">
                    @else
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20 text-sm font-bold text-white">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-white/70">{{ $role }}</p>
                    </div>
                </div>
            </a>
            <a href="{{ route('home') }}" class="mb-6 block">
                <p class="text-xs uppercase tracking-[0.35em] text-teal-100">Школа программирования</p>
                <p class="mt-1 text-xl font-bold text-white">KiberOne</p>
            </a>

            <nav class="space-y-1">
                <a href="{{ route('dashboard') }}"
                   class="kiber-nav-link {{ request()->routeIs('dashboard') ? 'kiber-nav-link-active' : '' }}">
                    <span class="kiber-nav-icon">D</span>
                    Сводка
                </a>

                @if($role === 'parent')
                    <a href="{{ route('parent.dashboard') }}"
                       class="kiber-nav-link {{ request()->routeIs('parent.*') ? 'kiber-nav-link-active' : '' }}">
                        <span class="kiber-nav-icon">P</span>
                        Кабинет родителя
                    </a>
                @endif

                @if($role === 'child')
                    <a href="{{ route('child.dashboard') }}"
                       class="kiber-nav-link {{ request()->routeIs('child.*') ? 'kiber-nav-link-active' : '' }}">
                        <span class="kiber-nav-icon">C</span>
                        Кабинет ученика
                    </a>
                @endif

                @if($role === 'manager')
                    <a href="{{ route('manager.dashboard') }}"
                       class="kiber-nav-link {{ request()->routeIs('manager.*') ? 'kiber-nav-link-active' : '' }}">
                        <span class="kiber-nav-icon">M</span>
                        Кабинет менеджера
                    </a>
                @endif

                @if($role === 'teacher')
                    <a href="{{ route('teacher.dashboard') }}"
                       class="kiber-nav-link {{ request()->routeIs('teacher.dashboard') ? 'kiber-nav-link-active' : '' }}">
                        <span class="kiber-nav-icon">T</span>
                        Кабинет преподавателя
                    </a>
                    <a href="{{ route('teacher.grades.page') }}"
                       class="kiber-nav-link {{ request()->routeIs('teacher.grades.*') ? 'kiber-nav-link-active' : '' }}">
                        <span class="kiber-nav-icon">G</span>
                        Журнал оценок
                    </a>
                @endif
                <a href="{{ route('community') }}"
                   class="kiber-nav-link {{ request()->routeIs('community') ? 'kiber-nav-link-active' : '' }}">
                    <span class="kiber-nav-icon">S</span>
                    Сообщество родителей
                </a>
                <a href="{{ route('profile.edit') }}"
                   class="kiber-nav-link {{ request()->routeIs('profile.*') ? 'kiber-nav-link-active' : '' }}">
                    <span class="kiber-nav-icon">U</span>
                    Мой профиль
                </a>
            </nav>

            <div class="mt-8 rounded-xl border border-white/20 bg-white/15 p-4 text-xs leading-relaxed text-white drop-shadow-sm">
                Быстрый доступ к расписанию, заявкам и учебным действиям в одном интерфейсе.
            </div>
        </aside>

        <div class="relative flex min-w-0 flex-1 flex-col">
            <div class="pointer-events-none absolute inset-0 kiber-grid-bg kiber-grid-fade opacity-60 lg:rounded-tl-[2.5rem]"></div>

            <header class="relative border-b border-teal-200/70 bg-[#dff9f8]/88 px-4 py-4 backdrop-blur sm:px-6">
                <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <button type="button" class="kiber-burger lg:hidden" data-mobile-nav-toggle aria-label="Открыть меню" aria-expanded="false" aria-controls="mobile-drawer-menu">
                            <span></span>
                            <span></span>
                            <span></span>
                        </button>
                        <div>
                            <p class="text-xs uppercase tracking-[0.35em] text-teal-600 lg:hidden">KiberOne</p>
                            <p class="text-sm text-[#0b3f54]">{{ auth()->user()->name }}</p>
                            <p class="mt-1 inline-flex items-center gap-2">
                                <span class="kiber-pill">{{ $role }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="kiber-smart-search" data-kiber-smart-search-scope>
                        <input type="search" class="kiber-filter-input" placeholder="Умный поиск по порталу..." data-kiber-smart-search-input autocomplete="off">
                        <div class="kiber-smart-search-results hidden" data-kiber-smart-search-results></div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('home') }}" class="kiber-btn-ghost">На главную</a>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="kiber-btn-ghost border-rose-300 text-rose-700 hover:border-rose-500">
                                Выйти
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <div class="relative border-b border-teal-200/70 bg-[#ebfffe]/80 px-4 py-3 sm:px-6">
                <div class="mx-auto flex max-w-7xl flex-wrap gap-2 text-xs text-[#0b3f54]">
                    <span class="rounded-full border border-teal-200 bg-teal-50 px-3 py-1">Умный поиск по смыслу</span>
                    <span class="rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1">Сообщество + групповые каналы</span>
                    <span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1">Профиль с фото</span>
                </div>
            </div>

            <aside class="kiber-mobile-drawer lg:hidden" id="mobile-drawer-menu" data-mobile-nav-drawer>
                <div class="flex items-center justify-between border-b border-white/10 pb-4">
                    <div>
                        <p class="text-xs uppercase tracking-[0.35em] text-teal-100">Навигация</p>
                        <p class="mt-1 text-lg font-semibold text-white">KiberOne Portal</p>
                    </div>
                    <button type="button" class="kiber-btn-ghost border-white/40 bg-white/20 px-3 py-2 text-white" data-mobile-nav-close>Закрыть</button>
                </div>
                <nav class="mt-4 space-y-2 text-sm">
                    <a href="{{ route('dashboard') }}"
                       class="kiber-nav-link {{ request()->routeIs('dashboard') ? 'kiber-nav-link-active' : '' }}">
                        Сводка
                    </a>
                    @if($role === 'parent')
                        <a href="{{ route('parent.dashboard') }}"
                           class="kiber-nav-link {{ request()->routeIs('parent.*') ? 'kiber-nav-link-active' : '' }}">
                            Кабинет родителя
                        </a>
                    @endif
                    @if($role === 'child')
                        <a href="{{ route('child.dashboard') }}"
                           class="kiber-nav-link {{ request()->routeIs('child.*') ? 'kiber-nav-link-active' : '' }}">
                            Кабинет ученика
                        </a>
                    @endif
                    @if($role === 'manager')
                        <a href="{{ route('manager.dashboard') }}"
                           class="kiber-nav-link {{ request()->routeIs('manager.*') ? 'kiber-nav-link-active' : '' }}">
                            Кабинет менеджера
                        </a>
                    @endif
                    @if($role === 'teacher')
                        <a href="{{ route('teacher.dashboard') }}"
                           class="kiber-nav-link {{ request()->routeIs('teacher.dashboard') ? 'kiber-nav-link-active' : '' }}">
                            Кабинет преподавателя
                        </a>
                        <a href="{{ route('teacher.grades.page') }}"
                           class="kiber-nav-link {{ request()->routeIs('teacher.grades.*') ? 'kiber-nav-link-active' : '' }}">
                            Журнал оценок
                        </a>
                    @endif
                    <a href="{{ route('community') }}"
                       class="kiber-nav-link {{ request()->routeIs('community') ? 'kiber-nav-link-active' : '' }}">
                        Сообщество родителей
                    </a>
                    <a href="{{ route('profile.edit') }}"
                       class="kiber-nav-link {{ request()->routeIs('profile.*') ? 'kiber-nav-link-active' : '' }}">
                        Профиль
                    </a>
                </nav>
            </aside>

            <main class="relative mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
@else
    <div class="kiber-shell kiber-grid-bg relative">

        <div class="relative mx-auto max-w-7xl p-6">
            <header class="mb-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('home') }}" class="group inline-flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-teal-500 to-cyan-500 text-lg font-black text-white shadow-lg shadow-cyan-700/30">
                        K1
                    </span>
                    <span>
                        <span class="block text-xs uppercase tracking-[0.35em] text-teal-600">KiberOne</span>
                        <span class="block text-lg font-bold text-slate-800">Portal</span>
                    </span>
                </a>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('home') }}" class="kiber-btn-ghost">Главная</a>
                    <a href="{{ route('community') }}" class="kiber-btn-ghost">Сообщество</a>
                    <a href="{{ route('login') }}" class="kiber-btn-ghost">Вход</a>
                    <a href="{{ route('register') }}" class="kiber-btn text-sm">Регистрация</a>
                </div>
            </header>

            <div class="mb-6 kiber-smart-search" data-kiber-smart-search-scope>
                <input type="search" class="kiber-filter-input" placeholder="Умный поиск по сайту: курсы, группы, темы..." data-kiber-smart-search-input autocomplete="off">
                <div class="kiber-smart-search-results hidden" data-kiber-smart-search-results></div>
            </div>

            {{ $slot }}
        </div>
    </div>
@endauth
</body>
</html>
