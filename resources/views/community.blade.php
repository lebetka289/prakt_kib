<x-layouts.app :title="'KiberOne Community — сообщество родителей'">
    <section class="kiber-card overflow-hidden border-violet-200 p-0">
        <div class="grid gap-0 lg:grid-cols-2">
            <div class="p-7 sm:p-10">
                <p class="text-xs uppercase tracking-[0.35em] text-violet-600">KiberOne Community</p>
                <h1 class="mt-3 text-3xl font-black text-slate-900 sm:text-4xl">Сообщество «KiberOne Parents Hub»</h1>
                <p class="mt-4 text-sm text-slate-600 sm:text-base">
                    Единый групповой канал родителей: отдельные тематические ветки, группы по возрасту и локациям, а также
                    быстрый доступ к рекомендациям менеджера и преподавателей.
                </p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('register') }}" class="kiber-btn">Присоединиться</a>
                    <a href="{{ route('parent.dashboard') }}" class="kiber-btn-ghost">Открыть кабинет родителя</a>
                </div>
            </div>
            <div class="bg-gradient-to-br from-violet-500 to-fuchsia-500 p-7 text-white sm:p-10">
                <h2 class="text-lg font-bold">Что внутри сообщества</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="rounded-lg bg-white/15 p-3" data-smart-search-item>Темы: успеваемость, расписание, безопасность в интернете, проекты детей.</li>
                    <li class="rounded-lg bg-white/15 p-3" data-smart-search-item>Группы: Junior 6-8, Middle 9-11, Pro 12+ и локальные каналы по филиалам.</li>
                    <li class="rounded-lg bg-white/15 p-3" data-smart-search-item>Формат общения: объявления менеджера, вопросы-ответы и peer-to-peer поддержка родителей.</li>
                </ul>
            </div>
        </div>
    </section>

    @auth
        @if(in_array(auth()->user()->role, ['parent', 'manager'], true) && $groups->isNotEmpty())
            <section class="kiber-card kiber-glass-card mt-6 p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-xl font-black text-slate-900">Групповой канал с менеджером</h2>
                    <span class="kiber-pill">Живой чат по группам</span>
                </div>
                <div class="grid gap-4">
                    @foreach($groups as $group)
                        @php
                            $groupMessages = $messagesByGroup->get($group->id, collect());
                            $participants = $participantsByGroup->get($group->id, collect());
                        @endphp
                        <article class="kiber-inset-card kiber-chat-shell flex min-h-[44rem] flex-col p-5">
                            <div class="mb-3 flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900">{{ $group->name }}</h3>
                                    <p class="text-xs text-slate-600">{{ $group->location->name ?? '—' }}</p>
                                </div>
                                <span class="kiber-animated-badge rounded-full border border-teal-300 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800">
                                    Участников: {{ $participants->count() }}
                                </span>
                            </div>

                            <div class="grid flex-1 gap-4 lg:grid-cols-[2.2fr_1fr]">
                                <div class="rounded-xl border border-slate-200 bg-white/90 p-3">
                                    <div class="max-h-[34rem] space-y-2 overflow-y-auto pr-1">
                                        @forelse($groupMessages as $message)
                                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-sm">
                                                <p class="text-xs text-slate-500">{{ $message->sender?->name }} · {{ $message->created_at->translatedFormat('d.m H:i') }}</p>
                                                <p class="mt-1 text-slate-900">{{ $message->message }}</p>
                                            </div>
                                        @empty
                                            <p class="text-sm text-slate-500">Пока нет сообщений в канале.</p>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white/90 p-3">
                                    <p class="mb-2 text-sm font-semibold text-slate-900">Участники канала</p>
                                    <div class="max-h-[34rem] space-y-2 overflow-y-auto pr-1">
                                        @foreach($participants as $participant)
                                            <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs">
                                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-teal-500/90 font-bold text-white">
                                                    {{ strtoupper(mb_substr($participant->name, 0, 1)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-900">{{ $participant->name }}</p>
                                                    <p class="truncate text-slate-500">{{ $participant->phone }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <form method="post" action="{{ route('community.group.message.store', $group) }}" class="mt-3 flex flex-col gap-2">
                                @csrf
                                <textarea name="message" rows="3" class="kiber-input text-sm" placeholder="Напишите сообщение в групповой канал..." required></textarea>
                                <button class="kiber-btn w-fit">Отправить</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endauth

    <section class="mt-6 grid gap-4 xl:grid-cols-3" data-kiber-paginate-scope data-kiber-page-size="6">
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Тема: Расписание и переносы</h3>
            <p class="mt-2 text-sm text-slate-600">Оперативные уведомления о заменах, переносах и дополнительных занятиях.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Тема: Прогресс и оценки</h3>
            <p class="mt-2 text-sm text-slate-600">Разбор динамики обучения, мини-отчёты и рекомендации по домашней поддержке.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Тема: Цифровая безопасность</h3>
            <p class="mt-2 text-sm text-slate-600">Памятки по кибергигиене, приватности и безопасному общению в сети.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Группа: Junior Start 6-8</h3>
            <p class="mt-2 text-sm text-slate-600">Канал для родителей младших групп с фокусом на мягкую адаптацию ребёнка.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Группа: Code Base 9-11</h3>
            <p class="mt-2 text-sm text-slate-600">Обсуждение проектов, мотивации и самостоятельной работы дома.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Группа: Pro Team 12+</h3>
            <p class="mt-2 text-sm text-slate-600">Подготовка к соревнованиям, портфолио и профориентация.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Локальная группа: Центр</h3>
            <p class="mt-2 text-sm text-slate-600">Вопросы по филиалу, расписанию на площадке и совместным мероприятиям.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Локальная группа: Север</h3>
            <p class="mt-2 text-sm text-slate-600">Анонсы, обратная связь и связь с менеджером филиала.</p>
        </article>
        <article class="kiber-card p-5" data-kiber-page-item data-smart-search-item>
            <h3 class="text-base font-bold text-slate-900">Локальная группа: Онлайн поток</h3>
            <p class="mt-2 text-sm text-slate-600">Рекомендации по домашним рабочим местам и онлайн-коммуникации.</p>
        </article>
        <div class="mt-2 xl:col-span-3" data-kiber-pagination></div>
    </section>
</x-layouts.app>
