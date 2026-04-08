<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithKiberAjax;
use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\ChildMonthPayment;
use App\Models\ChildNotification;
use App\Models\Location;
use App\Models\MakeupRequest;
use App\Models\SchoolSetting;
use App\Models\Group;
use App\Models\SchoolModule;
use App\Models\StudentProject;
use App\Models\StudentRoadmapItem;
use App\Models\User;
use App\Models\WeeklyChallenge;
use App\Support\ScheduleCalendar;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ParentController extends Controller
{
    use RespondsWithKiberAjax;

    public function dashboard(): View
    {
        $profile = auth()->user()->parentProfile;
        $children = Child::with(['group.location', 'group.teacher.user'])
            ->where('parent_profile_id', $profile?->id)
            ->get();
        $requests = MakeupRequest::with(['child', 'location'])
            ->whereIn('child_id', $children->pluck('id'))
            ->latest()
            ->take(10)
            ->get();
        $locations = Location::orderBy('name')->get();
        $groups = Group::with('location')->orderBy('name')->get();
        $settings = SchoolSetting::current();
        $yearMonth = now()->format('Y-m');
        $paymentsByChild = ChildMonthPayment::query()
            ->whereIn('child_id', $children->pluck('id'))
            ->where('year_month', $yearMonth)
            ->get()
            ->keyBy('child_id');
        $attendedByChild = Attendance::query()
            ->whereIn('child_id', $children->pluck('id'))
            ->where('is_present', true)
            ->whereHas('lesson', function ($q) {
                $q->whereYear('starts_at', now()->year)->whereMonth('starts_at', now()->month);
            })
            ->selectRaw('child_id, count(*) as total')
            ->groupBy('child_id')
            ->pluck('total', 'child_id');
        $scheduleItems = $profile ? ScheduleCalendar::itemsForParent($profile) : [];

        $parentChatGroupIds = $children->pluck('group_id')->filter()->unique()->values();
        $parentGroupChatByGroup = collect();
        $parentChatGroups = collect();
        if ($parentChatGroupIds->isNotEmpty()) {
            $parentGroupChatByGroup = ChatMessage::query()
                ->where('channel', 'parent_group')
                ->whereIn('group_id', $parentChatGroupIds)
                ->with('sender')
                ->orderBy('created_at')
                ->get()
                ->groupBy(fn (ChatMessage $m) => (int) $m->group_id);
            $parentChatGroups = Group::with('location')->whereIn('id', $parentChatGroupIds)->orderBy('name')->get();
        }

        return view('parent.dashboard', compact(
            'children',
            'requests',
            'locations',
            'groups',
            'settings',
            'yearMonth',
            'paymentsByChild',
            'attendedByChild',
            'scheduleItems',
            'parentGroupChatByGroup',
            'parentChatGroups'
        ));
    }

    public function storeChild(Request $request)
    {
        $profile = auth()->user()->parentProfile;
        abort_if(! $profile, 403);

        $request->merge([
            'child_phone' => $request->filled('child_phone') ? trim((string) $request->input('child_phone')) : null,
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'group_id' => ['required', 'exists:groups,id'],
            'child_phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'child_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (! empty($data['child_phone']) && empty($data['child_password'])) {
            if ($this->wantsKiberAjax($request)) {
                return response()->json([
                    'message' => 'Задайте пароль для входа ребёнка.',
                    'errors' => ['child_password' => ['Задайте пароль для входа ребёнка.']],
                ], 422);
            }

            return back()->withErrors(['child_password' => 'Задайте пароль для входа ребёнка.'])->withInput();
        }

        $child = DB::transaction(function () use ($data, $profile) {
            $model = Child::create([
                'full_name' => $data['full_name'],
                'birth_date' => $data['birth_date'] ?? null,
                'parent_profile_id' => $profile->id,
                'group_id' => $data['group_id'],
            ]);

            if (! empty($data['child_phone']) && ! empty($data['child_password'])) {
                $user = User::create([
                    'name' => $data['full_name'],
                    'phone' => $data['child_phone'],
                    'role' => 'child',
                    'password' => Hash::make($data['child_password']),
                ]);
                $model->update(['user_id' => $user->id]);
            }

            return $model->load(['group.location', 'group.teacher.user']);
        });

        $message = 'Ребёнок добавлен.'.(! empty($data['child_phone']) ? ' Создан личный кабинет ученика.' : '');

        if ($this->wantsKiberAjax($request)) {
            $yearMonth = now()->format('Y-m');
            $html = view('parent.partials.child-summary-card', [
                'child' => $child,
                'yearMonth' => $yearMonth,
                'settings' => SchoolSetting::current(),
                'payment' => null,
                'attended' => 0,
            ])->render();

            return $this->kiberSuccess($request, $message, ['html' => $html]);
        }

        return back()->with('status', $message);
    }

    public function childShow(Child $child): View
    {
        $this->authorize('view', $child);

        $child->load([
            'group.location',
            'group.teacher.user',
            'reports' => fn ($q) => $q->with('teacherProfile.user')->latest()->take(15),
            'grades' => fn ($q) => $q->with(['teacherProfile.user', 'lesson'])->latest()->take(20),
        ]);

        $scheduleItems = ScheduleCalendar::itemsForChild($child);

        $lessons = $child->group_id
            ? $child->lessons()->with('homework')->orderByDesc('starts_at')->take(20)->get()
            : collect();

        $missed = $child->attendances()
            ->where('is_present', false)
            ->with('lesson')
            ->orderByDesc('id')
            ->take(20)
            ->get();

        $settings = SchoolSetting::current();
        $yearMonth = now()->format('Y-m');
        $payment = ChildMonthPayment::query()
            ->where('child_id', $child->id)
            ->where('year_month', $yearMonth)
            ->first();

        $completedThisMonth = $child->attendances()
            ->where('is_present', true)
            ->whereHas('lesson', function ($q) {
                $q->whereYear('starts_at', now()->year)
                    ->whereMonth('starts_at', now()->month);
            })
            ->count();

        $groupMessages = collect();
        $parentGroupMessages = collect();
        if ($child->group_id) {
            $groupMessages = ChatMessage::query()
                ->where('channel', 'group')
                ->where('group_id', $child->group_id)
                ->with('sender')
                ->latest()
                ->take(40)
                ->get()
                ->reverse()
                ->values();

            $parentGroupMessages = ChatMessage::query()
                ->where('channel', 'parent_group')
                ->where('group_id', $child->group_id)
                ->with('sender')
                ->orderBy('created_at')
                ->take(80)
                ->get();
        }

        $managerId = User::query()->where('role', 'manager')->orderBy('id')->value('id');
        $managerChat = collect();
        if ($managerId) {
            $uid = auth()->id();
            $managerChat = ChatMessage::query()
                ->where('channel', 'manager')
                ->where(function ($q) use ($uid, $managerId) {
                    $q->where(function ($q2) use ($uid, $managerId) {
                        $q2->where('sender_id', $uid)->where('recipient_id', $managerId);
                    })->orWhere(function ($q2) use ($uid, $managerId) {
                        $q2->where('sender_id', $managerId)->where('recipient_id', $uid);
                    });
                })
                ->orderBy('created_at')
                ->take(80)
                ->get();
        }

        $projects = $child->projects()->latest()->take(20)->get();
        $roadmapItems = $child->roadmapItems()->orderBy('sort_order')->orderBy('id')->get();
        $weeklyChallenges = $child->weeklyChallenges()->orderByDesc('week_start')->orderByDesc('id')->take(20)->get();
        $notifications = $child->notifications()->latest()->take(20)->get();

        $attendanceHeatmap = $child->attendances()
            ->whereHas('lesson')
            ->with('lesson:id,starts_at')
            ->get()
            ->groupBy(fn ($a) => optional($a->lesson?->starts_at)->format('Y-m-d'))
            ->map(fn ($rows) => [
                'present' => (int) $rows->where('is_present', true)->count(),
                'absent' => (int) $rows->where('is_present', false)->count(),
            ]);

        $gradesHeatmap = $child->grades()
            ->select(['value', 'created_at'])
            ->get()
            ->groupBy(fn ($g) => $g->created_at->format('Y-m-d'))
            ->map(fn ($rows) => round($rows->avg('value'), 2));

        $completedChallenges = (int) $weeklyChallenges->where('is_completed', true)->count();
        $achievementScore = (int) $child->cyber_coins + ($completedChallenges * 20) + ((int) round($child->grades()->avg('value') * 12));
        $level = max(1, intdiv($achievementScore, 100) + 1);
        $badges = collect([
            $completedChallenges >= 1 ? 'Challenge Starter' : null,
            $completedChallenges >= 5 ? 'Challenge Pro' : null,
            $child->cyber_coins >= 50 ? 'Cyber Coin Hero' : null,
            $child->grades()->avg('value') >= 4.5 ? 'Grade Master' : null,
        ])->filter()->values();

        return view('parent.child', compact(
            'child',
            'scheduleItems',
            'lessons',
            'missed',
            'settings',
            'payment',
            'completedThisMonth',
            'yearMonth',
            'groupMessages',
            'parentGroupMessages',
            'managerChat',
            'managerId',
            'projects',
            'roadmapItems',
            'weeklyChallenges',
            'notifications',
            'attendanceHeatmap',
            'gradesHeatmap',
            'level',
            'achievementScore',
            'badges'
        ));
    }

    public function chatStream(Request $request, Child $child)
    {
        $this->authorize('view', $child);
        $afterId = (int) $request->integer('after_id', 0);

        $managerId = User::query()->where('role', 'manager')->orderBy('id')->value('id');
        $managerMessages = collect();
        if ($managerId) {
            $uid = auth()->id();
            $managerMessages = ChatMessage::query()
                ->where('channel', 'manager')
                ->where(function ($q) use ($uid, $managerId) {
                    $q->where(function ($q2) use ($uid, $managerId) {
                        $q2->where('sender_id', $uid)->where('recipient_id', $managerId);
                    })->orWhere(function ($q2) use ($uid, $managerId) {
                        $q2->where('sender_id', $managerId)->where('recipient_id', $uid);
                    });
                })
                ->where('id', '>', $afterId)
                ->with('sender')
                ->orderBy('id')
                ->get();
        }

        $groupMessages = collect();
        if ($child->group_id) {
            $groupMessages = ChatMessage::query()
                ->where('channel', 'parent_group')
                ->where('group_id', $child->group_id)
                ->where('id', '>', $afterId)
                ->with('sender')
                ->orderBy('id')
                ->get();
        }

        $all = $managerMessages
            ->concat($groupMessages)
            ->sortBy('id')
            ->values()
            ->map(fn ($msg) => [
                'id' => $msg->id,
                'channel' => $msg->channel,
                'sender_name' => $msg->sender?->name,
                'body' => $msg->message,
                'created_at' => $msg->created_at->translatedFormat('d.m H:i'),
            ]);

        return response()->json([
            'ok' => true,
            'messages' => $all,
            'last_id' => (int) ($all->last()['id'] ?? $afterId),
        ]);
    }

    public function storeParentGroupChat(Request $request, Child $child)
    {
        $this->authorize('view', $child);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        abort_unless($child->group_id, 422, 'У ребёнка не выбрана группа.');

        $msg = ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => null,
            'group_id' => $child->group_id,
            'channel' => 'parent_group',
            'message' => $data['message'],
        ]);

        $msg->load('sender');

        return $this->kiberSuccess($request, 'Сообщение отправлено в канал родителей группы.', [
            'chat_message' => [
                'sender_name' => $msg->sender?->name,
                'body' => $msg->message,
                'created_at' => $msg->created_at->translatedFormat('d.m H:i'),
            ],
            'chat_list_selector' => '[data-kiber-parent-group-chat="'.(int) $child->group_id.'"]',
        ]);
    }

    public function storeParentGroupChatForGroup(Request $request, Group $group)
    {
        $profile = auth()->user()->parentProfile;
        abort_if(! $profile, 403);
        $inGroup = Child::query()
            ->where('parent_profile_id', $profile->id)
            ->where('group_id', $group->id)
            ->exists();
        abort_unless($inGroup, 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $msg = ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => null,
            'group_id' => $group->id,
            'channel' => 'parent_group',
            'message' => $data['message'],
        ]);

        $msg->load('sender');

        return $this->kiberSuccess($request, 'Сообщение отправлено в канал группы.', [
            'chat_message' => [
                'sender_name' => $msg->sender?->name,
                'body' => $msg->message,
                'created_at' => $msg->created_at->translatedFormat('d.m H:i'),
            ],
            'chat_list_selector' => '[data-kiber-parent-group-chat="'.(int) $group->id.'"]',
        ]);
    }

    public function teacherProfile(Child $child): View
    {
        $this->authorize('view', $child);
        $child->load('group.teacher.user', 'group.location');

        $teacher = $child->group?->teacher;

        abort_if(! $teacher, 404);

        return view('parent.teacher-profile', compact('child', 'teacher'));
    }

    public function storeMakeupRequest(Request $request)
    {
        $data = $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'requested_for' => ['required', 'date'],
            'parent_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $child = Child::findOrFail($data['child_id']);
        $this->authorize('view', $child);

        MakeupRequest::create($data);

        return $this->kiberSuccess($request, 'Заявка на отработку отправлена.');
    }

    public function storeManagerChat(Request $request, Child $child)
    {
        $this->authorize('view', $child);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $managerId = User::query()->where('role', 'manager')->orderBy('id')->value('id');
        abort_if(! $managerId, 422, 'Менеджер не найден в системе.');

        $msg = ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => $managerId,
            'group_id' => null,
            'channel' => 'manager',
            'message' => $data['message'],
        ]);

        $msg->load('sender');

        return $this->kiberSuccess($request, 'Сообщение отправлено менеджеру.', [
            'chat_message' => [
                'sender_name' => $msg->sender?->name,
                'body' => $msg->message,
                'created_at' => $msg->created_at->translatedFormat('d.m H:i'),
            ],
            'chat_list_selector' => '[data-kiber-parent-manager-chat]',
        ]);
    }

    public function testPayMonth(Request $request, Child $child)
    {
        $this->authorize('view', $child);

        $settings = SchoolSetting::current();
        $yearMonth = now()->format('Y-m');

        ChildMonthPayment::query()->updateOrCreate(
            [
                'child_id' => $child->id,
                'year_month' => $yearMonth,
            ],
            [
                'amount_rub' => $settings->monthly_price_rub,
                'lessons_purchased' => $settings->lessons_per_month,
                'status' => 'paid_test',
                'paid_at' => now(),
            ]
        );

        return $this->kiberSuccess($request, 'Месяц отмечен как оплаченный (тестовый режим).', [
            'reload' => true,
        ]);
    }

    public function assistantSuggest(Request $request, Child $child)
    {
        $this->authorize('view', $child);
        $data = $request->validate([
            'age' => ['nullable', 'integer', 'min:6', 'max:18'],
            'interests' => ['required', 'string', 'max:255'],
        ]);

        $terms = mb_strtolower($data['interests']);
        $modules = SchoolModule::query()
            ->when(str_contains($terms, 'игр') || str_contains($terms, 'game'), fn ($q) => $q->orWhere('category', 'gamedev'))
            ->when(str_contains($terms, 'дизайн') || str_contains($terms, '3d'), fn ($q) => $q->orWhere('category', 'design'))
            ->when(str_contains($terms, 'ai') || str_contains($terms, 'нейро'), fn ($q) => $q->orWhere('category', 'ai'))
            ->when(str_contains($terms, 'веб') || str_contains($terms, 'site'), fn ($q) => $q->orWhere('category', 'web'))
            ->orderBy('sort_order')
            ->limit(5)
            ->get(['title', 'summary', 'age']);

        if ($modules->isEmpty()) {
            $modules = SchoolModule::query()->orderBy('sort_order')->limit(5)->get(['title', 'summary', 'age']);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Подобрал рекомендации.',
            'recommendations' => $modules,
        ]);
    }

    public function storeProject(Request $request, Child $child)
    {
        $this->authorize('view', $child);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'project_url' => ['nullable', 'url', 'max:255'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        StudentProject::query()->create([
            'child_id' => $child->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'project_url' => $data['project_url'] ?? null,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'status' => 'published',
        ]);

        return back()->with('status', 'Проект добавлен в портфолио.');
    }

    public function storeRoadmap(Request $request, Child $child)
    {
        $this->authorize('view', $child);
        abort(403, 'Roadmap заполняет тьютор в кабинете преподавателя.');
    }

    public function storeChallenge(Request $request, Child $child)
    {
        $this->authorize('view', $child);
        abort(403, 'Челленджи назначает только тьютор.');
    }

    public function completeChallenge(Request $request, WeeklyChallenge $challenge)
    {
        $child = $challenge->child;
        $this->authorize('view', $child);
        $challenge->update([
            'is_completed' => true,
            'completed_at' => now(),
        ]);

        ChildNotification::query()->create([
            'child_id' => $child->id,
            'title' => 'Челлендж завершён',
            'body' => "Завершено: {$challenge->title}. +{$challenge->points} очков.",
            'channel' => 'cabinet',
        ]);

        $this->notifyTelegram("{$child->full_name} завершил челлендж: {$challenge->title}");

        return back()->with('status', 'Челлендж отмечен как выполненный.');
    }

    public function report(Child $child): View
    {
        $this->authorize('view', $child);
        $child->load(['grades', 'attendances.lesson', 'projects']);
        $avgGrade = round((float) $child->grades->avg('value'), 2);
        $attendanceRate = $child->attendances->count() > 0
            ? round(($child->attendances->where('is_present', true)->count() / $child->attendances->count()) * 100, 1)
            : 0;

        return view('parent.report', [
            'child' => $child,
            'avgGrade' => $avgGrade,
            'attendanceRate' => $attendanceRate,
            'projectsCount' => $child->projects->count(),
            'reportLink' => route('parent.child.report', $child),
        ]);
    }

    private function notifyTelegram(string $text): void
    {
        $botToken = (string) env('TELEGRAM_BOT_TOKEN', '');
        $chatId = (string) env('TELEGRAM_CHAT_ID', '');
        if ($botToken === '' || $chatId === '') {
            return;
        }
        Http::asForm()->timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $text,
        ]);
    }
}
