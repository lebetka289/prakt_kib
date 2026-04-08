<x-layouts.app :title="'Регистрация в KiberOne Portal'">
    <div class="kiber-card mx-auto max-w-xl p-6">
        <div class="mb-5">
            <p class="text-xs uppercase tracking-[0.3em] font-semibold text-teal-700">KiberOne ID</p>
            <h2 class="text-xl font-semibold text-slate-900">Регистрация нового пользователя</h2>
            <p class="mt-1 text-sm text-slate-700">Выберите роль и создайте доступ в систему.</p>
        </div>

        <form method="post" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">ФИО</label>
                <input name="name" value="{{ old('name') }}" class="kiber-input" required>
                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-800">Телефон</label>
                    <input name="phone" value="{{ old('phone') }}" class="kiber-input" placeholder="+7..." required>
                    @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-800">Роль</label>
                    <select name="role" class="kiber-input" required>
                        <option value="parent" @selected(old('role') === 'parent')>Родитель</option>
                        <option value="manager" @selected(old('role') === 'manager')>Менеджер</option>
                        <option value="teacher" @selected(old('role') === 'teacher')>Преподаватель</option>
                    </select>
                    @error('role')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-800">Пароль</label>
                    <input type="password" name="password" class="kiber-input" required>
                    @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-800">Подтверждение пароля</label>
                    <input type="password" name="password_confirmation" class="kiber-input" required>
                </div>
            </div>

            <button class="kiber-btn w-full">Создать аккаунт</button>
        </form>

        <div class="mt-5 border-t border-slate-200 pt-4 text-sm text-slate-700">
            Уже есть аккаунт?
            <a href="{{ route('login') }}" class="font-medium text-teal-700 hover:text-teal-900 hover:underline">Войти</a>
        </div>
    </div>
</x-layouts.app>
