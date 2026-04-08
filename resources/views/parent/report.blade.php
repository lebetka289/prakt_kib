<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Отчёт: {{ $child->full_name }}</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 24px; color: #0f172a; }
        .card { border: 1px solid #cbd5e1; border-radius: 12px; padding: 14px; margin-bottom: 12px; }
        .muted { color: #64748b; font-size: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="margin-bottom: 16px;">
    <button onclick="window.print()">Сохранить как PDF</button>
</div>
<h1>Родительский отчёт: {{ $child->full_name }}</h1>
<p class="muted">Ссылка отчёта: {{ $reportLink }}</p>

<div class="card">
    <h3>Ключевые метрики</h3>
    <p>Средний балл: <strong>{{ $avgGrade }}</strong></p>
    <p>Посещаемость: <strong>{{ $attendanceRate }}%</strong></p>
    <p>Количество проектов: <strong>{{ $projectsCount }}</strong></p>
    <p>Кибероны: <strong>{{ $child->cyber_coins }}</strong></p>
</div>

<div class="card">
    <h3>Последние оценки</h3>
    @foreach($child->grades->take(15) as $grade)
        <p>{{ $grade->created_at->format('d.m.Y') }} — {{ $grade->value }}</p>
    @endforeach
</div>

<div class="card">
    <h3>Последние проекты</h3>
    @foreach($child->projects->take(10) as $project)
        <p>{{ $project->title }} @if($project->project_url) — {{ $project->project_url }} @endif</p>
    @endforeach
</div>
</body>
</html>
