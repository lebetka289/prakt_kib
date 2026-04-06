<?php

namespace App\Support;

use App\Models\Child;
use App\Models\Group;
use App\Models\Lesson;
use App\Models\ManagerProfile;
use App\Models\ParentProfile;
use App\Models\TeacherProfile;
use Carbon\Carbon;

class ScheduleCalendar
{
    /**
     * @return list<array{id: string, startsAt: string, endsAt: string, subjectName: string, withName: string, room: ?string, note: ?string, noteDueDate: ?string, colorKey: int}>
     */
    public static function itemsForChild(Child $child): array
    {
        if (! $child->group_id) {
            return [];
        }

        $child->loadMissing('group.location', 'group.teacher.user');

        $lessons = Lesson::query()
            ->where('group_id', $child->group_id)
            ->with('homework')
            ->orderBy('starts_at')
            ->get();

        $teacherName = $child->group?->teacher?->user?->name ?? 'Преподаватель';
        $room = $child->group?->location?->name;

        return $lessons->values()->map(function (Lesson $lesson, int $i) use ($teacherName, $room) {
            $starts = Carbon::parse($lesson->starts_at);
            $ends = $lesson->ends_at ? Carbon::parse($lesson->ends_at) : $starts->copy()->addMinutes(90);

            return [
                'id' => (string) $lesson->id,
                'startsAt' => $starts->toIso8601String(),
                'endsAt' => $ends->toIso8601String(),
                'subjectName' => $lesson->topic,
                'withName' => $teacherName,
                'room' => $room,
                'note' => $lesson->homework?->description,
                'noteDueDate' => $lesson->homework?->due_date,
                'colorKey' => $i,
            ];
        })->all();
    }

    /**
     * @return list<array{id: string, startsAt: string, endsAt: string, subjectName: string, withName: string, room: ?string, note: ?string, noteDueDate: ?string, colorKey: int, children: list<array{id:int,name:string}>}>
     */
    public static function itemsForTeacher(TeacherProfile $profile): array
    {
        $groups = Group::query()
            ->where('teacher_profile_id', $profile->id)
            ->with(['location', 'children'])
            ->get();

        $items = [];
        $i = 0;

        foreach ($groups as $group) {
            $lessons = $group->lessons()
                ->with('homework')
                ->whereBetween('starts_at', [now()->subMonths(2), now()->addMonths(6)])
                ->orderBy('starts_at')
                ->get();
            foreach ($lessons as $lesson) {
                $starts = Carbon::parse($lesson->starts_at);
                $ends = $lesson->ends_at ? Carbon::parse($lesson->ends_at) : $starts->copy()->addMinutes(90);
                $childNames = $group->children->pluck('full_name')->take(4)->implode(', ');
                $suffix = $group->children->count() > 4 ? '…' : '';

                $items[] = [
                    'id' => (string) $lesson->id,
                    'startsAt' => $starts->toIso8601String(),
                    'endsAt' => $ends->toIso8601String(),
                    'subjectName' => $lesson->topic,
                    'withName' => trim($group->name.' · '.$childNames.$suffix),
                    'room' => $group->location?->name,
                    'note' => $lesson->homework?->description,
                    'noteDueDate' => $lesson->homework?->due_date,
                    'colorKey' => $i++,
                    'children' => $group->children
                        ->map(fn ($child) => ['id' => (int) $child->id, 'name' => $child->full_name])
                        ->values()
                        ->all(),
                ];
            }
        }

        return $items;
    }

    /**
     * @return list<array{id: string, startsAt: string, endsAt: string, subjectName: string, withName: string, room: ?string, note: ?string, noteDueDate: ?string, colorKey: int}>
     */
    public static function itemsForParent(ParentProfile $profile): array
    {
        $children = $profile->children()->with(['group.location', 'group.teacher.user'])->get();
        if ($children->isEmpty()) {
            return [];
        }

        $groupIds = $children->pluck('group_id')->filter()->unique()->values();
        if ($groupIds->isEmpty()) {
            return [];
        }

        $items = [];
        $i = 0;
        $lessons = Lesson::query()
            ->whereIn('group_id', $groupIds)
            ->with(['homework', 'group.teacher.user', 'group.location', 'group.children'])
            ->whereBetween('starts_at', [now()->subMonths(2), now()->addMonths(6)])
            ->orderBy('starts_at')
            ->get();

        foreach ($lessons as $lesson) {
            $starts = Carbon::parse($lesson->starts_at);
            $ends = $lesson->ends_at ? Carbon::parse($lesson->ends_at) : $starts->copy()->addMinutes(90);
            $names = $lesson->group?->children?->pluck('full_name')->take(3)->implode(', ') ?? '';
            $suffix = ($lesson->group?->children?->count() ?? 0) > 3 ? '…' : '';

            $items[] = [
                'id' => (string) $lesson->id,
                'startsAt' => $starts->toIso8601String(),
                'endsAt' => $ends->toIso8601String(),
                'subjectName' => $lesson->topic,
                'withName' => trim(($lesson->group?->teacher?->user?->name ?? 'Преподаватель').' · '.$names.$suffix),
                'room' => $lesson->group?->location?->name,
                'note' => $lesson->homework?->description,
                'noteDueDate' => $lesson->homework?->due_date,
                'colorKey' => $i++,
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, int>|null  $locationIds
     * @return list<array{id: string, startsAt: string, endsAt: string, subjectName: string, withName: string, room: ?string, note: ?string, noteDueDate: ?string, colorKey: int}>
     */
    public static function itemsForManager(?ManagerProfile $profile, ?array $locationIds = null): array
    {
        $resolvedLocationIds = $locationIds;
        if ($resolvedLocationIds === null) {
            $resolvedLocationIds = $profile ? $profile->locations()->pluck('locations.id')->map(fn ($id) => (int) $id)->all() : [];
        }

        $groupsQuery = Group::query()->with(['location', 'children']);
        if (! empty($resolvedLocationIds)) {
            $groupsQuery->whereIn('location_id', $resolvedLocationIds);
        }

        $groups = $groupsQuery->get();
        $items = [];
        $i = 0;

        foreach ($groups as $group) {
            $lessons = $group->lessons()
                ->with('homework')
                ->whereBetween('starts_at', [now()->subMonths(2), now()->addMonths(6)])
                ->orderBy('starts_at')
                ->get();
            foreach ($lessons as $lesson) {
                $starts = Carbon::parse($lesson->starts_at);
                $ends = $lesson->ends_at ? Carbon::parse($lesson->ends_at) : $starts->copy()->addMinutes(90);
                $childNames = $group->children->pluck('full_name')->take(4)->implode(', ');
                $suffix = $group->children->count() > 4 ? '…' : '';

                $items[] = [
                    'id' => (string) $lesson->id,
                    'startsAt' => $starts->toIso8601String(),
                    'endsAt' => $ends->toIso8601String(),
                    'subjectName' => $lesson->topic,
                    'withName' => trim($group->name.' · '.$childNames.$suffix),
                    'room' => $group->location?->name,
                    'note' => $lesson->homework?->description,
                    'noteDueDate' => $lesson->homework?->due_date,
                    'colorKey' => $i++,
                ];
            }
        }

        return $items;
    }
}
