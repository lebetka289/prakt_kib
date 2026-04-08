<x-layouts.app :title="'Профиль пользователя'">
    <section class="kiber-card mx-auto max-w-3xl p-6">
        <h1 class="text-2xl font-black text-slate-900">Редактирование профиля</h1>
        <p class="mt-1 text-sm text-slate-600">Измените имя, телефон и фото профиля.</p>

        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
            @csrf
            <div class="flex items-center gap-4">
                @if($user->avatar_path)
                    <img src="{{ route('profile.avatar', $user) }}" alt="avatar" class="h-20 w-20 rounded-full object-cover">
                @else
                    <div class="flex h-20 w-20 items-center justify-center rounded-full bg-slate-200 text-xl font-black text-slate-600">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-800">Новая фотография</label>
                    <input type="file" name="avatar" accept="image/*" class="kiber-input">
                    @error('avatar')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">Имя</label>
                <input name="name" value="{{ old('name', $user->name) }}" class="kiber-input" required>
                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-800">Телефон</label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" class="kiber-input" required>
                @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-2">
                <button class="kiber-btn">Сохранить</button>
                <a href="{{ route('dashboard') }}" class="kiber-btn-ghost">Отмена</a>
            </div>
        </form>
    </section>
</x-layouts.app>
