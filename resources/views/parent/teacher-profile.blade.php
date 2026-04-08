<x-layouts.app :title="'Преподаватель'">
    <a href="{{ route('parent.child.show', $child) }}" class="text-sm font-medium text-teal-700 hover:underline">← К карточке ребёнка</a>
    <div class="kiber-card mt-4 max-w-xl p-6">
        <h2 class="text-xl font-semibold text-slate-900">{{ $teacher->user->name }}</h2>
        <p class="mt-2 text-sm text-slate-700">Специализация: {{ $teacher->specialization ?? '—' }}</p>
        <p class="mt-4 text-sm text-slate-800">Группа ученика: <span class="font-semibold text-slate-900">{{ $child->group->name ?? '—' }}</span></p>
        <p class="text-sm text-slate-800">Локация: {{ $child->group->location->name ?? '—' }}</p>
    </div>
</x-layouts.app>
