<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\ChildNotification;
use App\Models\CyberCoinTransaction;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Lesson;
use App\Models\Report;
use App\Models\StudentRoadmapItem;
use App\Models\WeeklyChallenge;
use App\Support\ScheduleCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function gradesPage(Request $request): View
    {
        $teacherProfile = auth()->user()->teacherProfile;
        $groups = Group::query()
            ->with(['children', 'lessons' => fn ($q) => $q->orderByDesc('starts_at')->take(30), 'location'])
            ->where('teacher_profile_id', $teacherProfile?->id)
            ->orderBy('name')
            ->get();

        $selectedGroupId = (int) $request->integer('group_id');
        $selectedGroup = $groups->firstWhere('id', $selectedGroupId) ?? $groups->first();

        $grades = collect();
        $lessonIds = collect();
        $gradeMatrix = [];
        if ($selectedGroup) {
            $childIds = $selectedGroup->children->pluck('id');
            $lessonIds = $selectedGroup->lessons->pluck('id');
            $grades = Grade::query()
                ->with(['child', 'lesson'])
                ->whereIn('child_id', $childIds)
                ->where('teacher_profile_id', $teacherProfile?->id)
                ->whereIn('lesson_id', $lessonIds)
                ->latest()
                ->get();

            foreach ($grades as $grade) {
                $gradeMatrix[(int) $grade->child_id][(int) $grade->lesson_id] = $grade;
            }
        }

        return view('teacher.grades', compact('groups', 'selectedGroup', 'grades', 'gradeMatrix'));
    }

    public function dashboard(): View
    {
        $teacherProfile = auth()->user()->teacherProfile;
        $groups = Group::query()
            ->with([
                'children',
                'location',
                'lessons' => fn ($q) => $q->with('homework')->orderByDesc('starts_at')->take(12),
            ])
            ->withCount(['children', 'lessons'])
            ->where('teacher_profile_id', $teacherProfile?->id)
            ->get();

        $scheduleItems = $teacherProfile
            ? ScheduleCalendar::itemsForTeacher($teacherProfile)
            : [];

        $lessonRate = 1500;
        $completedLessonsThisMonth = Lesson::query()
            ->whereIn('group_id', $groups->pluck('id'))
            ->where('is_conducted', true)
            ->whereMonth('conducted_at', now()->month)
            ->whereYear('conducted_at', now()->year)
            ->count();
        $totalEarningsThisMonth = $completedLessonsThisMonth * $lessonRate;
        $pendingLessons = Lesson::query()
            ->whereIn('group_id', $groups->pluck('id'))
            ->where('starts_at', '<=', now())
            ->where('is_conducted', false)
            ->count();

        return view('teacher.dashboard', compact(
            'groups',
            'scheduleItems',
            'lessonRate',
            'completedLessonsThisMonth',
            'totalEarningsThisMonth',
            'pendingLessons'
        ));
    }

    public function setLessonConducted(Request $request, Lesson $lesson)
    {
        $group = $lesson->group;
        abort_if(! $group, 404);
        $this->authorizeGroupForTeacher($group);

        $data = $request->validate([
            'is_conducted' => ['required', 'boolean'],
        ]);

        $isConducted = (bool) $data['is_conducted'];
        $lesson->update([
            'is_conducted' => $isConducted,
            'conducted_at' => $isConducted ? now() : null,
        ]);

        return back()->with('status', $isConducted ? 'Урок отмечен как проведенный.' : 'Отметка о проведении снята.');
    }

    public function markAttendance(Request $request, Child $child)
    {
        $this->authorizeChildForTeacher($child);

        $data = $request->validate([
            'lesson_id' => ['required', 'exists:lessons,id'],
            'is_present' => ['required', 'boolean'],
        ]);

        $lesson = Lesson::findOrFail($data['lesson_id']);
        abort_unless((int) $lesson->group_id === (int) $child->group_id, 403);

        Attendance::updateOrCreate(
            ['child_id' => $child->id, 'lesson_id' => $data['lesson_id']],
            ['is_present' => $data['is_present'], 'status' => $data['is_present'] ? 'present' : 'absent']
        );

        return back()->with('status', 'Посещаемость сохранена.');
    }

    public function bulkLessonAttendance(Request $request, Group $group, Lesson $lesson)
    {
        $this->authorizeGroupForTeacher($group);
        abort_unless((int) $lesson->group_id === (int) $group->id, 404);

        $data = $request->validate([
            'present' => ['required', 'array'],
            'present.*' => ['in:0,1'],
        ]);

        foreach ($group->children as $c) {
            $key = (string) $c->id;
            $isPresent = (string) ($data['present'][$key] ?? '0') === '1';
            Attendance::updateOrCreate(
                ['child_id' => $c->id, 'lesson_id' => $lesson->id],
                ['is_present' => $isPresent, 'status' => $isPresent ? 'present' : 'absent']
            );
        }

        return back()->with('status', 'Посещаемость за выбранное занятие сохранена.');
    }

    public function storeGrade(Request $request, Child $child)
    {
        $this->authorizeChildForTeacher($child);
        $tp = auth()->user()->teacherProfile;
        abort_if(! $tp, 403);

        $data = $request->validate([
            'lesson_id' => ['nullable', 'exists:lessons,id'],
            'value' => ['required', 'integer', 'min:2', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        if (! empty($data['lesson_id'])) {
            $lesson = Lesson::findOrFail($data['lesson_id']);
            abort_unless((int) $lesson->group_id === (int) $child->group_id, 403);
        }

        Grade::create([
            'child_id' => $child->id,
            'teacher_profile_id' => $tp->id,
            'lesson_id' => $data['lesson_id'] ?? null,
            'value' => $data['value'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('status', 'Оценка сохранена.');
    }

    public function storeGroupGrade(Request $request, Group $group)
    {
        $this->authorizeGroupForTeacher($group);
        $tp = auth()->user()->teacherProfile;
        abort_if(! $tp, 403);

        $data = $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'lesson_id' => ['nullable', 'exists:lessons,id'],
            'value' => ['required', 'integer', 'min:2', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $child = Child::findOrFail($data['child_id']);
        abort_unless((int) $child->group_id === (int) $group->id, 403);

        if (! empty($data['lesson_id'])) {
            $lesson = Lesson::findOrFail($data['lesson_id']);
            abort_unless((int) $lesson->group_id === (int) $group->id, 403);
        }

        Grade::create([
            'child_id' => $child->id,
            'teacher_profile_id' => $tp->id,
            'lesson_id' => $data['lesson_id'] ?? null,
            'value' => $data['value'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('status', 'Оценка сохранена в журнале группы.');
    }

    public function storeBulkGroupGrades(Request $request, Group $group)
    {
        $this->authorizeGroupForTeacher($group);
        $tp = auth()->user()->teacherProfile;
        abort_if(! $tp, 403);

        $data = $request->validate([
            'grades' => ['required', 'array'],
            'grades.*.*' => ['nullable', 'integer', 'min:2', 'max:5'],
        ]);

        $childIds = $group->children()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $lessonIds = $group->lessons()->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($data['grades'] as $childId => $lessonValues) {
            $childId = (int) $childId;
            if (! in_array($childId, $childIds, true) || ! is_array($lessonValues)) {
                continue;
            }
            foreach ($lessonValues as $lessonId => $value) {
                $lessonId = (int) $lessonId;
                if (! in_array($lessonId, $lessonIds, true) || $value === null || $value === '') {
                    continue;
                }
                Grade::updateOrCreate(
                    [
                        'child_id' => $childId,
                        'teacher_profile_id' => $tp->id,
                        'lesson_id' => $lessonId,
                    ],
                    [
                        'value' => (int) $value,
                    ]
                );
            }
        }

        return back()->with('status', 'Оценки за уроки сохранены.');
    }

    public function updateLessonFromCalendar(Request $request, Lesson $lesson)
    {
        $group = $lesson->group;
        abort_if(! $group, 404);
        $this->authorizeGroupForTeacher($group);

        $data = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'homework_description' => ['nullable', 'string', 'max:2000'],
            'homework_due_date' => ['nullable', 'date'],
        ]);

        $lesson->update([
            'topic' => $data['topic'],
            'starts_at' => Carbon::parse($data['starts_at']),
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at']) : Carbon::parse($data['starts_at'])->copy()->addMinutes(90),
        ]);

        $homeworkDescription = trim((string) ($data['homework_description'] ?? ''));
        if ($homeworkDescription !== '') {
            $lesson->homework()->updateOrCreate(
                ['lesson_id' => $lesson->id],
                [
                    'description' => $homeworkDescription,
                    'due_date' => $data['homework_due_date'] ?? null,
                ]
            );
        }

        return back()->with('status', 'Урок обновлен через календарь.');
    }

    public function quickGradeFromCalendar(Request $request, Lesson $lesson)
    {
        $group = $lesson->group;
        abort_if(! $group, 404);
        $this->authorizeGroupForTeacher($group);
        $tp = auth()->user()->teacherProfile;
        abort_if(! $tp, 403);

        $data = $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'value' => ['required', 'integer', 'min:2', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $child = Child::findOrFail($data['child_id']);
        abort_unless((int) $child->group_id === (int) $lesson->group_id, 403);

        Grade::create([
            'child_id' => $child->id,
            'teacher_profile_id' => $tp->id,
            'lesson_id' => $lesson->id,
            'value' => $data['value'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('status', 'Оценка сохранена из календаря.');
    }

    public function assignHomework(Request $request, Group $group)
    {
        $this->authorizeGroupForTeacher($group);

        $data = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $starts = Carbon::parse($data['starts_at']);
        $ends = $starts->copy()->addMinutes(90);

        $lesson = Lesson::create([
            'group_id' => $group->id,
            'topic' => $data['topic'],
            'starts_at' => $starts,
            'ends_at' => $ends,
        ]);

        $lesson->homework()->create([
            'description' => $data['description'],
        ]);

        return back()->with('status', 'Домашнее задание назначено.');
    }

    public function storeGroupAttendance(Request $request, Group $group)
    {
        $this->authorizeGroupForTeacher($group);

        $data = $request->validate([
            'lesson_id' => ['required', 'exists:lessons,id'],
            'present' => ['required', 'array'],
            'present.*' => ['in:0,1'],
        ]);

        $lesson = Lesson::findOrFail($data['lesson_id']);
        abort_unless((int) $lesson->group_id === (int) $group->id, 403);

        foreach ($group->children as $c) {
            $isPresent = (string) ($data['present'][$c->id] ?? '0') === '1';
            Attendance::updateOrCreate(
                ['child_id' => $c->id, 'lesson_id' => $lesson->id],
                ['is_present' => $isPresent, 'status' => $isPresent ? 'present' : 'absent']
            );
        }

        return back()->with('status', 'Посещаемость группы сохранена.');
    }

    public function addCyberCoins(Request $request, Child $child)
    {
        $this->authorizeChildForTeacher($child);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'between:1,100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $child->increment('cyber_coins', $data['amount']);
        CyberCoinTransaction::create([
            'child_id' => $child->id,
            'amount' => $data['amount'],
            'reason' => $data['reason'] ?? null,
            'teacher_profile_id' => auth()->user()->teacherProfile?->id,
        ]);

        return back()->with('status', 'Кибероны начислены.');
    }

    public function sendReport(Request $request, Child $child)
    {
        $this->authorizeChildForTeacher($child);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        Report::create([
            'child_id' => $child->id,
            'teacher_profile_id' => auth()->user()->teacherProfile?->id,
            'content' => $data['content'],
        ]);

        if ($child->group_id) {
            ChatMessage::create([
                'sender_id' => auth()->id(),
                'recipient_id' => null,
                'group_id' => $child->group_id,
                'channel' => 'group',
                'message' => 'Отчёт ('.$child->full_name.'): '.$data['content'],
            ]);
        }

        return back()->with('status', 'Отчет отправлен родителю и продублирован в групповой канал.');
    }

    public function postGroupChannel(Request $request, Group $group)
    {
        $this->authorizeGroupForTeacher($group);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => null,
            'group_id' => $group->id,
            'channel' => 'group',
            'message' => $data['message'],
        ]);

        return back()->with('status', 'Сообщение опубликовано в групповом канале.');
    }

    public function storeChildRoadmap(Request $request, Child $child)
    {
        $this->authorizeChildForTeacher($child);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:planned,in_progress,done'],
        ]);

        $nextOrder = (int) $child->roadmapItems()->max('sort_order') + 1;
        StudentRoadmapItem::query()->create([
            'child_id' => $child->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'sort_order' => $nextOrder,
        ]);

        return back()->with('status', 'Этап roadmap добавлен тьютором.');
    }

    public function storeChildChallenge(Request $request, Child $child)
    {
        $this->authorizeChildForTeacher($child);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'points' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $challenge = WeeklyChallenge::query()->create([
            'child_id' => $child->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'week_start' => now()->startOfWeek(),
            'points' => (int) ($data['points'] ?? 20),
            'reward_badge' => 'Week Champion',
        ]);

        ChildNotification::query()->create([
            'child_id' => $child->id,
            'title' => 'Новый недельный челлендж',
            'body' => $challenge->title,
            'channel' => 'cabinet',
        ]);

        return back()->with('status', 'Челлендж назначен тьютором.');
    }

    protected function authorizeGroupForTeacher(Group $group): void
    {
        $tid = auth()->user()->teacherProfile?->id;
        abort_unless($tid && (int) $group->teacher_profile_id === (int) $tid, 403);
    }

    protected function authorizeChildForTeacher(Child $child): void
    {
        $tid = auth()->user()->teacherProfile?->id;
        abort_unless($tid && $child->group && (int) $child->group->teacher_profile_id === (int) $tid, 403);
    }
}
