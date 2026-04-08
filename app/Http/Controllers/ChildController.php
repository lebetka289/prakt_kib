<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildNotification;
use App\Models\StudentProject;
use App\Models\WeeklyChallenge;
use App\Support\ScheduleCalendar;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChildController extends Controller
{
    protected function child(): Child
    {
        $child = auth()->user()->childRecord;
        abort_if(! $child, 403, 'Ученик не привязан к аккаунту.');

        return $child->loadMissing(['group.location', 'group.teacher.user']);
    }

    public function dashboard(): View
    {
        $child = $this->child();
        $scheduleItems = ScheduleCalendar::itemsForChild($child);
        $grades = $child->grades()->with(['teacherProfile.user', 'lesson'])->latest()->take(30)->get();
        $lessons = $child->group_id
            ? $child->lessons()->with('homework')->orderByDesc('starts_at')->take(15)->get()
            : collect();

        $attendances = $child->attendances()->with('lesson')->orderByDesc('id')->take(20)->get();
        $roadmapItems = $child->roadmapItems()->orderBy('sort_order')->get();
        $challenges = $child->weeklyChallenges()->orderByDesc('week_start')->take(10)->get();
        $projects = $child->projects()->latest()->take(10)->get();

        return view('child.dashboard', compact('child', 'scheduleItems', 'grades', 'lessons', 'attendances', 'roadmapItems', 'challenges', 'projects'));
    }

    public function storeProject(Request $request)
    {
        $child = $this->child();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'project_url' => ['nullable', 'url', 'max:255'],
        ]);

        StudentProject::query()->create([
            'child_id' => $child->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'project_url' => $data['project_url'] ?? null,
            'is_featured' => false,
            'status' => 'draft',
        ]);

        return back()->with('status', 'Проект отправлен. Тьютор проверит и опубликует.');
    }

    public function completeChallenge(WeeklyChallenge $challenge)
    {
        $child = $this->child();
        abort_unless((int) $challenge->child_id === (int) $child->id, 403);

        $challenge->update([
            'is_completed' => true,
            'completed_at' => now(),
        ]);

        ChildNotification::query()->create([
            'child_id' => $child->id,
            'title' => 'Челлендж отмечен учеником',
            'body' => "Выполнено: {$challenge->title}",
            'channel' => 'cabinet',
        ]);

        return back()->with('status', 'Челлендж отмечен как выполненный.');
    }
}
