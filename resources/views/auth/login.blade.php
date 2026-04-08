<x-layouts.app :title="'Вход в KiberOne Portal'">
    <div class="kiber-card mx-auto max-w-md p-6">
        <div class="mb-5">
            <p class="text-xs uppercase tracking-[0.3em] font-semibold text-teal-700">KiberOne ID</p>
            <h2 class="text-xl font-semibold text-slate-900">Вход по номеру телефона</h2>
            <p class="mt-1 text-sm text-slate-700">Используйте данные учётной записи родителя, менеджера или преподавателя.</p>
        </div>
        <form method="post" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">Телефон</label>
                <input name="phone" value="{{ old('phone') }}" class="kiber-input" placeholder="+7..." required>
                @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">Пароль</label>
                <input type="password" name="password" class="kiber-input" required>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-800">
                <input type="checkbox" name="remember" class="rounded border-slate-400 text-teal-600 focus:ring-teal-500"> Запомнить меня
            </label>
            <button class="kiber-btn w-full">Войти</button>
        </form>
        <div class="mt-5 border-t border-slate-200 pt-4 text-sm text-slate-700">
            Нет аккаунта?
            <a href="{{ route('register') }}" class="font-medium text-teal-700 hover:text-teal-900 hover:underline">Зарегистрироваться</a>
        </div>
    </div>
</x-layouts.app>
