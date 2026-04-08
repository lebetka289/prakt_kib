@php
    $pm = $payment ?? null;
    $isPaid = $pm && $pm->status === 'paid_test';
    $bought = $isPaid ? ($pm->lessons_purchased ?? $settings->lessons_per_month) : 0;
    $attended = (int) ($attended ?? 0);
    $remaining = max(0, $bought - $attended);
    $filterBlob = $child->full_name . ' ' . ($child->group->name ?? '') . ' ' . ($child->group->location->name ?? '') . ' ' . ($child->group->teacher->user->name ?? '');
@endphp
<article
    class="kiber-inset-card p-4"
    data-kiber-filter-item
    data-kiber-page-item
    data-smart-search-item
    data-kiber-filter-text="{{ $filterBlob }}"
>
    <p class="text-lg font-semibold text-slate-900">{{ $child->full_name }}</p>
    <p class="text-sm text-slate-700">Группа: {{ $child->group->name ?? '—' }}</p>
    <p class="text-sm text-slate-700">Локация: {{ $child->group->location->name ?? '—' }}</p>
    <p class="text-sm text-slate-700">Преподаватель: {{ $child->group->teacher->user->name ?? 'Не назначен' }}</p>
    <p class="mt-2 text-sm font-medium text-teal-800">Кибероны: {{ $child->cyber_coins }}</p>
    <p class="mt-2 text-xs text-slate-600">
        Оплата ({{ $yearMonth }}):
        @if($isPaid)
            <span class="font-medium text-emerald-700">оплачено</span>
            · куплено занятий: <span class="font-semibold text-slate-900">{{ $bought }}</span>
            · осталось: <span class="font-semibold text-emerald-800">{{ $remaining }}</span>
        @else
            <span class="font-medium text-amber-800">не оплачено</span>
        @endif
    </p>
    @if($child->user_id)
        <p class="mt-1 text-xs text-slate-600">У ребёнка есть личный кабинет (вход по телефону и паролю).</p>
    @endif
    <a href="{{ route('parent.child.show', $child) }}" class="mt-3 inline-block text-sm font-medium text-teal-700 hover:underline">
        Открыть карточку: расписание, оплата, чаты, отчёты
    </a>
</article>
