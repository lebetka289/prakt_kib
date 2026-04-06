<x-layouts.app :title="'KiberOne — школа программирования'">
    <section class="kiber-card overflow-hidden border-teal-200 p-0">
        <div class="grid gap-0 lg:grid-cols-2">
            <div class="p-7 sm:p-10">
                <p class="text-xs uppercase tracking-[0.35em] text-teal-600">KiberOne School</p>
                <h1 class="mt-3 text-3xl font-black text-slate-900 sm:text-4xl">Уверенный путь в IT для детей</h1>
                <p class="mt-4 max-w-2xl text-sm text-slate-600 sm:text-base">
                    Обучаем программированию и инженерному мышлению через реальные проекты. Личный кабинет объединяет расписание,
                    домашние задания, оценки, оплату и коммуникацию с преподавателем.
                </p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('register') }}" class="kiber-btn">Оставить заявку</a>
                    <a href="{{ route('login') }}" class="kiber-btn-ghost">Войти в кабинет</a>
                </div>
                <div class="mt-8 grid gap-3 sm:grid-cols-3">
                    <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-2xl font-black text-slate-900">12+</p>
                        <p class="text-xs text-slate-500">форматов программ</p>
                    </article>
                    <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-2xl font-black text-slate-900">5 800 ₽</p>
                        <p class="text-xs text-slate-500">единая цена в месяц</p>
                    </article>
                    <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-2xl font-black text-slate-900">8</p>
                        <p class="text-xs text-slate-500">уроков в базовом пакете</p>
                    </article>
                </div>
            </div>
            <div class="bg-gradient-to-br from-teal-500 to-cyan-500 p-7 text-white sm:p-10">
                <p class="text-xs uppercase tracking-[0.3em] text-white/80">Что внутри платформы</p>
                <ul class="mt-5 space-y-3 text-sm">
                    <li class="rounded-lg bg-white/15 p-3">Интерактивный календарь занятий и домашних заданий</li>
                    <li class="rounded-lg bg-white/15 p-3">Журнал оценок по урокам и динамика прогресса</li>
                    <li class="rounded-lg bg-white/15 p-3">Статус оплаты и остаток оплаченных занятий</li>
                    <li class="rounded-lg bg-white/15 p-3">Чаты преподавателя, родителя и менеджера</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="mt-6">
        <h2 class="text-xl font-black text-slate-900">Предметы и направления</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <article class="kiber-card p-5">
                <h3 class="text-lg font-bold text-slate-900">Программирование</h3>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li>Python и алгоритмы</li>
                    <li>GameDev и Scratch</li>
                    <li>Веб-разработка (HTML/CSS/JS)</li>
                </ul>
            </article>
            <article class="kiber-card p-5">
                <h3 class="text-lg font-bold text-slate-900">Технологии</h3>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li>Робототехника и Arduino</li>
                    <li>3D-моделирование и дизайн</li>
                    <li>Командная разработка</li>
                </ul>
            </article>
            <article class="kiber-card p-5">
                <h3 class="text-lg font-bold text-slate-900">Результат</h3>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li>Портфолио из проектов</li>
                    <li>Навыки публичной защиты</li>
                    <li>Пошаговый рост в личном кабинете</li>
                </ul>
            </article>
        </div>
    </section>

    <section class="mt-6 grid gap-4 lg:grid-cols-4">
        <article class="kiber-card p-5 lg:col-span-2">
            <h2 class="text-lg font-black text-slate-900">Форматы обучения</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">МКA будни</p>
                    Небольшие группы, 2 раза в неделю.
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">МКA выходные</p>
                    Удобный график для занятых семей.
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">Пробный шаг</p>
                    Стартовое знакомство с программой.
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">Отработка</p>
                    Перенос и компенсация пропусков.
                </div>
            </div>
        </article>
        <article class="kiber-card p-5 lg:col-span-2">
            <h2 class="text-lg font-black text-slate-900">Стоимость и контроль оплаты</h2>
            <p class="mt-3 text-3xl font-black text-teal-600">5 800 ₽ / месяц</p>
            <p class="mt-2 text-sm text-slate-600">В кабинете родителя автоматически отображается статус платежа и остаток оплаченных уроков.</p>
            <div class="mt-4 rounded-xl border border-teal-200 bg-teal-50 p-3 text-sm text-teal-800">
                Личный кабинет показывает: куплено занятий, посещено в текущем месяце и сколько уроков осталось по абонементу.
            </div>
        </article>
    </section>

    <section class="kiber-card mt-6 p-5">
        <h2 class="text-lg font-black text-slate-900">Как начинается обучение</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <p class="text-xs uppercase tracking-wider text-teal-600">Шаг 1</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">Оставляете заявку</p>
                <p class="mt-1 text-xs text-slate-500">Подбираем формат и группу.</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <p class="text-xs uppercase tracking-wider text-teal-600">Шаг 2</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">Пробное занятие</p>
                <p class="mt-1 text-xs text-slate-500">Оценка интересов и уровня.</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <p class="text-xs uppercase tracking-wider text-teal-600">Шаг 3</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">Старт программы</p>
                <p class="mt-1 text-xs text-slate-500">Доступ к расписанию и ДЗ.</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <p class="text-xs uppercase tracking-wider text-teal-600">Шаг 4</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">Рост прогресса</p>
                <p class="mt-1 text-xs text-slate-500">Оценки, отчеты, аналитика.</p>
            </article>
        </div>
    </section>
</x-layouts.app>
