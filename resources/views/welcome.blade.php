<x-layouts.app :title="'KiberOne — школа программирования'">
    @php
        $blockPhotos = [
            'hero' => 'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=1400&q=80',
            'school' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=1400&q=80',
            'year' => 'https://images.unsplash.com/photo-1588072432836-e10032774350?auto=format&fit=crop&w=1200&q=80',
            'camp' => 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=1200&q=80',
            'tour' => 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=1200&q=80',
            'map' => 'https://images.unsplash.com/photo-1526778548025-fa2f459cd5ce?auto=format&fit=crop&w=1200&q=80',
            'advantages' => 'https://images.unsplash.com/photo-1489710437720-ebb67ec84dd2?auto=format&fit=crop&w=1200&q=80',
            'flow' => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=1200&q=80',
            'quote' => 'https://images.unsplash.com/photo-1517976547714-720226b864c1?auto=format&fit=crop&w=1200&q=80',
        ];
        $modulePhotos = [
            'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1531746790731-6c087fecd65a?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1516641391054-9f9f175f9f65?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1545239351-1141bd82e8a6?auto=format&fit=crop&w=900&q=80',
        ];
    @endphp

    <section class="kiber-hero-main">
        <div class="grid gap-8 lg:grid-cols-2">
            <div class="kiber-hero-copy">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-800">KIBERone</p>
                <h1 class="mt-3 text-3xl font-black leading-tight text-slate-900 sm:text-5xl">
                    {{ $hero?->title ?? 'Международная IT-школа новой цифровой грамотности детей' }}
                </h1>
                <p class="mt-4 border-l-4 border-slate-900 pl-4 text-lg text-slate-900">
                    {{ $hero?->body ?? 'Мы учим не программировать - мы учим быть теми, кого ИИ не заменит.' }}
                </p>
                <a href="{{ route('register') }}" class="kiber-yellow-btn mt-7 inline-flex">
                    {{ $hero?->payload['cta_primary'] ?? 'Попробовать бесплатно' }}
                </a>
            </div>
            <div class="kiber-hero-image-wrap">
                <img src="{{ $blockPhotos['hero'] }}" alt="KIBERone дети" class="h-full w-full object-cover">
            </div>
        </div>
    </section>

    <section class="kiber-gray-section mt-6">
        <h2 class="text-3xl font-black text-slate-900">КИБЕРшкола программирования для детей в Екатеринбурге!</h2>
        <div class="mt-6 grid gap-5 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="overflow-hidden rounded-2xl border border-slate-300 bg-white p-2">
                <img src="{{ $blockPhotos['school'] }}" alt="О школе KIBERone" class="h-[360px] w-full rounded-xl object-cover">
            </div>
            <div class="flex flex-col justify-center">
                <p class="text-3xl font-bold leading-tight text-slate-800">
                    KIBERone - место, где дети и подростки получают навыки для успешного будущего и узнают всё о высоких технологиях
                </p>
                <a href="{{ route('register') }}" class="kiber-yellow-btn mt-6 inline-flex w-fit">Оставить заявку</a>
            </div>
        </div>
    </section>

    <section class="kiber-yellow-section mt-6">
        <h2 class="text-4xl font-black text-slate-900">Направления KIBERone</h2>
        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <article class="kiber-direction-card">
                <p class="kiber-direction-badge">это база</p>
                <h3 class="mt-4 text-4xl font-black text-slate-900">IT-навыки весь год</h3>
                <p class="mt-2 text-sm text-slate-700">Программирование, презентации, 3D, дизайн, нейросети, создание игр, сайтов и приложений.</p>
                <img src="{{ $blockPhotos['year'] }}" alt="IT навыки весь год" class="mt-4 h-40 w-full rounded-xl object-cover">
            </article>
            <article class="kiber-direction-card">
                <p class="kiber-direction-badge">каникулы</p>
                <h3 class="mt-4 text-4xl font-black text-slate-900">IT-каникулы</h3>
                <p class="mt-2 text-sm text-slate-700">Специальные IT-программы на лето для детей, чтобы проводить каникулы с пользой.</p>
                <img src="{{ $blockPhotos['camp'] }}" alt="IT каникулы" class="mt-4 h-40 w-full rounded-xl object-cover">
            </article>
            <article class="kiber-direction-card">
                <p class="kiber-direction-badge">путешествия</p>
                <h3 class="mt-4 text-4xl font-black text-slate-900">IT-туры</h3>
                <p class="mt-2 text-sm text-slate-700">Путешествия, образовательные активности и технологические мероприятия.</p>
                <img src="{{ $blockPhotos['tour'] }}" alt="IT туры" class="mt-4 h-40 w-full rounded-xl object-cover">
            </article>
        </div>
    </section>

    <section class="kiber-gray-section mt-6">
        <h2 class="text-4xl font-black text-slate-900">Подарите ребёнку навыки международного уровня</h2>
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <div class="grid grid-cols-2 gap-4">
                @foreach(($stats?->payload ?? []) as $item)
                    <article class="rounded-2xl bg-white p-5 text-center shadow-sm">
                        <p class="text-5xl font-black text-slate-900">{{ $item['value'] ?? '' }}</p>
                        <p class="mt-2 text-xl font-semibold text-slate-700">{{ $item['label'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
            <div class="overflow-hidden rounded-2xl border border-slate-300">
                <img src="{{ $blockPhotos['map'] }}" alt="География KIBERone" class="h-full w-full object-cover">
            </div>
        </div>
    </section>

    <section class="kiber-gray-section mt-6 overflow-hidden">
        <h2 class="text-4xl font-black text-slate-900">Модули KIBERone</h2>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach($modules->pluck('category')->filter()->unique()->take(8) as $category)
                <span class="kiber-direction-badge">{{ $category }}</span>
            @endforeach
        </div>
        <div class="kiber-roulette mt-5" data-kiber-roulette>
            @foreach($modules as $module)
                <article class="kiber-module-card" data-smart-search-item>
                    <img src="{{ $modulePhotos[$loop->index % count($modulePhotos)] }}" alt="{{ $module->title }}" class="h-40 w-full rounded-xl object-cover">
                    <h3 class="kiber-roulette-title">{{ $module->title }}</h3>
                    <p class="kiber-roulette-text">{{ $module->summary }}</p>
                    <div class="mt-4 flex items-center justify-between">
                        <a href="{{ route('register') }}" class="kiber-yellow-btn">Оставить заявку</a>
                        <span class="rounded-full border border-slate-300 px-3 py-1 text-xs text-slate-700">{{ $module->age ?? '6+' }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="kiber-turquoise-section mt-6">
        <h2 class="text-4xl font-black text-white">Преимущества Международной КИБЕРшколы</h2>
        <div class="mt-6 grid gap-5 lg:grid-cols-[0.7fr_1.3fr]">
            <div class="overflow-hidden rounded-2xl border border-white/30">
                <img src="{{ $blockPhotos['advantages'] }}" alt="Преимущества KIBERone" class="h-full w-full object-cover">
            </div>
            <div class="space-y-3">
                @foreach(($advantages?->payload ?? []) as $point)
                    <div class="rounded-2xl bg-white px-5 py-4 text-lg font-semibold text-slate-800">{{ $point }}</div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="kiber-gray-section mt-6">
        <h2 class="text-4xl font-black text-slate-900">Как резиденты осваивают IT в KIBERone?</h2>
        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <div class="rounded-2xl bg-white p-5">
                <p class="text-xl font-semibold text-slate-800">Программа построена по принципу последовательного освоения одного модуля за другим.</p>
                <img src="{{ $blockPhotos['flow'] }}" alt="Освоение IT в KIBERone" class="mt-4 h-72 w-full rounded-xl object-cover">
            </div>
            <div class="rounded-2xl bg-white p-5">
                <p class="text-xl font-semibold text-slate-800">К 14 годам ребёнок владеет базовыми и продвинутыми цифровыми навыками.</p>
                <div class="mx-auto mt-8 flex h-56 w-56 items-center justify-center rounded-full border-[18px] border-yellow-400 text-center">
                    <div>
                        <p class="text-5xl font-black text-slate-900">80%</p>
                        <p class="font-semibold text-slate-700">практики</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="kiber-yellow-section mt-6">
        <h2 class="text-4xl font-black text-slate-900">Тарифы</h2>
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
        @foreach(($tariffs?->payload ?? []) as $tariff)
            <article class="rounded-3xl border border-slate-300 bg-white p-6 shadow-md">
                <p class="text-center text-xl font-black uppercase text-slate-900">{{ $tariff['name'] ?? '' }}</p>
                <p class="mt-2 text-center text-5xl font-black text-slate-900">{{ $tariff['price'] ?? '' }} ₽</p>
                <p class="mt-3 text-center text-sm text-slate-700">{{ $tariff['description'] ?? '' }}</p>
                <ul class="mt-4 list-disc space-y-1 pl-5 text-sm text-slate-700">
                    <li>офлайн занятия 1 раз в неделю</li>
                    <li>4-5 занятий в месяц</li>
                    <li>модульное обучение</li>
                    <li>обратная связь от тьютора</li>
                    <li>приложение отслеживания прогресса</li>
                </ul>
                <a href="{{ route('register') }}" class="kiber-yellow-btn mt-5 inline-flex w-full justify-center">Попробовать бесплатно</a>
            </article>
        @endforeach
        </div>
    </section>

    <section class="kiber-gray-section mt-6">
        <h2 class="text-4xl font-black text-slate-900">5 причин изучать цифровые технологии</h2>
        <div class="mt-6 grid gap-5 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-2xl bg-yellow-300 p-4 text-lg font-semibold text-slate-900">Каждая профессия будущего связана с IT</div>
                <div class="rounded-2xl bg-yellow-300 p-4 text-lg font-semibold text-slate-900">Востребованность на рынке труда</div>
                <div class="rounded-2xl bg-yellow-300 p-4 text-lg font-semibold text-slate-900">Мир нуждается в большем количестве программистов</div>
                <div class="rounded-2xl bg-yellow-300 p-4 text-lg font-semibold text-slate-900">Новые возможности для самовыражения</div>
                <div class="rounded-2xl bg-yellow-300 p-4 text-lg font-semibold text-slate-900 sm:col-span-2">Развитие навыков работы в команде и публичных выступлений</div>
            </div>
            <div class="rounded-2xl bg-white p-5">
                <img src="{{ $blockPhotos['quote'] }}" alt="Илон Маск" class="h-72 w-full rounded-xl object-cover">
                <p class="mt-3 text-2xl font-black text-slate-900">"Я думаю, обычные люди могут выбрать необычайную жизнь!"</p>
                <p class="mt-2 text-sm font-semibold text-slate-700">Илон Маск</p>
            </div>
        </div>
    </section>

    <section class="kiber-card mt-6 p-5">
        <h2 class="text-2xl font-black text-slate-900">{{ $contacts?->title ?? 'Контакты KIBERone' }}</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 text-sm text-slate-700">
            <p><span class="font-semibold text-slate-900">Телефон:</span> {{ $contacts?->payload['phone'] ?? '+7(902) 270-00-20' }}</p>
            <p><span class="font-semibold text-slate-900">Email:</span> {{ $contacts?->payload['email'] ?? 'marketing@kiber-one.com' }}</p>
            <p><span class="font-semibold text-slate-900">Город:</span> {{ $contacts?->payload['city'] ?? 'Екатеринбург' }}</p>
            <p><span class="font-semibold text-slate-900">График:</span> {{ $contacts?->payload['hours'] ?? '10:00 - 19:00' }}</p>
        </div>
    </section>
</x-layouts.app>
