<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Group;
use App\Models\Lesson;
use App\Models\MakeupRequest;
use App\Models\User;
use App\Support\ScheduleCalendar;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $role = $user->role;
        $scheduleItems = [];
        $kpis = [];

        if ($role === 'child' && $user->childRecord) {
            $child = $user->childRecord;
            $scheduleItems = ScheduleCalendar::itemsForChild($child);
            $kpis = [
                ['label' => 'Мой профиль', 'value' => $child->full_name],
                ['label' => 'Ближайших уроков', 'value' => (string) $child->lessons()->where('starts_at', '>=', now())->count()],
                ['label' => 'Оценок', 'value' => (string) $child->grades()->count()],
            ];
        }

        if ($role === 'parent' && $user->parentProfile) {
            $profile = $user->parentProfile;
            $childIds = $profile->children()->pluck('id');
            $scheduleItems = ScheduleCalendar::itemsForParent($profile);
            $kpis = [
                ['label' => 'Детей в кабинете', 'value' => (string) $childIds->count()],
                ['label' => 'Ближайших уроков', 'value' => (string) Lesson::whereIn('group_id', $profile->children()->pluck('group_id')->filter())->where('starts_at', '>=', now())->count()],
                ['label' => 'Заявок на отработку', 'value' => (string) MakeupRequest::whereIn('child_id', $childIds)->count()],
            ];
        }

        if ($role === 'teacher' && $user->teacherProfile) {
            $profile = $user->teacherProfile;
            $groupIds = Group::query()->where('teacher_profile_id', $profile->id)->pluck('id');
            $scheduleItems = ScheduleCalendar::itemsForTeacher($profile);
            $kpis = [
                ['label' => 'Групп', 'value' => (string) $groupIds->count()],
                ['label' => 'Учеников', 'value' => (string) Child::whereIn('group_id', $groupIds)->count()],
                ['label' => 'Уроков на неделе', 'value' => (string) Lesson::whereIn('group_id', $groupIds)->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])->count()],
            ];
        }

        if ($role === 'manager') {
            $profile = $user->managerProfile;
            $locationIds = $profile ? $profile->locations()->pluck('locations.id')->map(fn ($id) => (int) $id)->all() : [];
            $groupsQuery = Group::query();
            $childrenQuery = Child::query();
            $requestsQuery = MakeupRequest::query();
            if (! empty($locationIds)) {
                $groupsQuery->whereIn('location_id', $locationIds);
                $childrenQuery->whereHas('group', fn ($q) => $q->whereIn('location_id', $locationIds));
                $requestsQuery->whereHas('child.group', fn ($q) => $q->whereIn('location_id', $locationIds));
            }
            $scheduleItems = ScheduleCalendar::itemsForManager($profile, $locationIds);
            $kpis = [
                ['label' => 'Групп в управлении', 'value' => (string) $groupsQuery->count()],
                ['label' => 'Детей', 'value' => (string) $childrenQuery->count()],
                ['label' => 'Активных заявок', 'value' => (string) $requestsQuery->where('status', 'pending')->count()],
            ];
        }

        return view('dashboard', compact('role', 'scheduleItems', 'kpis'));
    }
}
