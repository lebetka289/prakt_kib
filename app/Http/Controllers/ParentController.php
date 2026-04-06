<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\ChildMonthPayment;
use App\Models\Location;
use App\Models\MakeupRequest;
use App\Models\SchoolSetting;
use App\Models\Group;
use App\Models\User;
use App\Support\ScheduleCalendar;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ParentController extends Controller
{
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

        return view('parent.dashboard', compact(
            'children',
            'requests',
            'locations',
            'groups',
            'settings',
            'yearMonth',
            'paymentsByChild',
            'attendedByChild',
            'scheduleItems'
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
            return back()->withErrors(['child_password' => 'Задайте пароль для входа ребёнка.'])->withInput();
        }

        DB::transaction(function () use ($data, $profile) {
            $child = Child::create([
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
                $child->update(['user_id' => $user->id]);
            }
        });

        return back()->with('status', 'Ребёнок добавлен.' . (! empty($data['child_phone']) ? ' Создан личный кабинет ученика.' : ''));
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
            'managerChat',
            'managerId'
        ));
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

        return back()->with('status', 'Заявка на отработку отправлена.');
    }

    public function storeManagerChat(Request $request, Child $child)
    {
        $this->authorize('view', $child);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $managerId = User::query()->where('role', 'manager')->orderBy('id')->value('id');
        abort_if(! $managerId, 422, 'Менеджер не найден в системе.');

        ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => $managerId,
            'group_id' => null,
            'channel' => 'manager',
            'message' => $data['message'],
        ]);

        return back()->with('status', 'Сообщение отправлено менеджеру.');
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

        return back()->with('status', 'Месяц отмечен как оплаченный (тестовый режим).');
    }
}
