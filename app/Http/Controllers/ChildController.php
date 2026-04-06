<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Support\ScheduleCalendar;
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

        return view('child.dashboard', compact('child', 'scheduleItems', 'grades', 'lessons', 'attendances'));
    }
}
