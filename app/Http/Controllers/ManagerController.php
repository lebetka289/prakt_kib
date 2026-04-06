<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\ChildMonthPayment;
use App\Models\Grade;
use App\Models\Group;
use App\Models\MakeupRequest;
use App\Models\ParentProfile;
use App\Models\SchoolSetting;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Support\ScheduleCalendar;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManagerController extends Controller
{
    public function dashboard(): View
    {
        $managerProfile = auth()->user()->managerProfile;
        $locationIds = $managerProfile?->locations()->pluck('locations.id') ?? collect();

        $groupsQuery = Group::with(['location', 'teacher.user', 'children.parentProfile.user']);
        $requestsQuery = MakeupRequest::with(['child.group.location', 'location', 'child.parentProfile.user']);

        if ($locationIds->isNotEmpty()) {
            $groupsQuery->whereIn('location_id', $locationIds);
            $requestsQuery->whereHas('child.group', fn ($q) => $q->whereIn('location_id', $locationIds));
        }

        $requests = $requestsQuery->latest()->get();
        $groups = $groupsQuery->orderBy('name')->get();
        $teachers = TeacherProfile::with('user')->get();

        $children = Child::with(['parentProfile.user', 'group.location'])
            ->when($locationIds->isNotEmpty(), fn ($q) => $q->whereHas('group', fn ($gq) => $gq->whereIn('location_id', $locationIds)))
            ->orderBy('full_name')
            ->get();

        $parents = ParentProfile::with('user')
            ->whereHas('user')
            ->orderBy('id')
            ->get();

        $managerThreads = User::query()
            ->where('role', 'parent')
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        $managerChat = ChatMessage::query()
            ->where('channel', 'manager')
            ->where(function ($q) {
                $mid = auth()->id();
                $q->where('recipient_id', $mid)->orWhere('sender_id', $mid);
            })
            ->with(['sender', 'recipient'])
            ->latest()
            ->take(50)
            ->get()
            ->reverse()
            ->values();

        $gradesQuery = Grade::with(['child.group.location', 'child.parentProfile.user', 'teacherProfile.user', 'lesson']);
        if ($locationIds->isNotEmpty()) {
            $gradesQuery->whereHas('child.group', fn ($q) => $q->whereIn('location_id', $locationIds));
        }
        $grades = $gradesQuery->latest()->take(100)->get();

        $yearMonth = now()->format('Y-m');
        $settings = SchoolSetting::current();
        $paymentsQuery = ChildMonthPayment::with(['child.group', 'child.parentProfile.user'])->where('year_month', $yearMonth);
        if ($locationIds->isNotEmpty()) {
            $paymentsQuery->whereHas('child.group', fn ($q) => $q->whereIn('location_id', $locationIds));
        }
        $monthPayments = $paymentsQuery->orderByDesc('updated_at')->get();
        $scheduleItems = ScheduleCalendar::itemsForManager($managerProfile, $locationIds->map(fn ($id) => (int) $id)->all());

        return view('manager.dashboard', compact(
            'requests',
            'groups',
            'teachers',
            'children',
            'parents',
            'managerThreads',
            'managerChat',
            'locationIds',
            'grades',
            'monthPayments',
            'yearMonth',
            'settings',
            'scheduleItems'
        ));
    }

    public function reviewMakeupRequest(Request $request, MakeupRequest $makeupRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
        ]);

        $makeupRequest->update([
            'status' => $data['status'],
            'reviewed_by' => auth()->id(),
        ]);

        return back()->with('status', 'Статус заявки обновлен.');
    }

    public function assignTeacher(Request $request, Group $group)
    {
        $this->authorizeGroupForManager($group);

        $data = $request->validate([
            'teacher_profile_id' => ['nullable', 'exists:teacher_profiles,id'],
        ]);

        $group->update($data);

        return back()->with('status', 'Преподаватель назначен на группу.');
    }

    public function storeParentChat(Request $request)
    {
        $data = $request->validate([
            'parent_user_id' => ['required', 'exists:users,id'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $parent = User::findOrFail($data['parent_user_id']);
        abort_unless($parent->role === 'parent', 422);

        ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => $parent->id,
            'group_id' => null,
            'channel' => 'manager',
            'message' => $data['message'],
        ]);

        return back()->with('status', 'Сообщение отправлено родителю.');
    }

    protected function authorizeGroupForManager(Group $group): void
    {
        $managerProfile = auth()->user()->managerProfile;
        $locationIds = $managerProfile?->locations()->pluck('locations.id') ?? collect();
        if ($locationIds->isEmpty()) {
            return;
        }

        abort_unless($locationIds->contains($group->location_id), 403);
    }
}
