<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithKiberAjax;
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
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ManagerController extends Controller
{
    use RespondsWithKiberAjax;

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

        $parentGroupChatByGroup = collect();
        if ($groups->isNotEmpty()) {
            $parentGroupChatByGroup = ChatMessage::query()
                ->where('channel', 'parent_group')
                ->whereIn('group_id', $groups->pluck('id'))
                ->with('sender')
                ->orderBy('created_at')
                ->get()
                ->groupBy('group_id');
        }

        return view('manager.dashboard', compact(
            'requests',
            'groups',
            'teachers',
            'children',
            'parents',
            'managerThreads',
            'managerChat',
            'parentGroupChatByGroup',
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

        return $this->kiberSuccess($request, 'Статус заявки обновлен.', [
            'makeup_request_id' => $makeupRequest->id,
            'new_status' => $data['status'],
        ]);
    }

    public function assignTeacher(Request $request, Group $group)
    {
        $this->authorizeGroupForManager($group);

        $data = $request->validate([
            'teacher_profile_id' => ['nullable', 'exists:teacher_profiles,id'],
        ]);

        $group->update($data);

        return $this->kiberSuccess($request, 'Преподаватель назначен на группу.');
    }

    public function updateTeacherWorkDays(Request $request, TeacherProfile $teacherProfile)
    {
        $data = $request->validate([
            'work_days' => ['nullable', 'array'],
            'work_days.*' => ['integer', 'between:1,7'],
        ]);

        $days = collect($data['work_days'] ?? [])
            ->map(fn ($d) => (int) $d)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $teacherProfile->update([
            'work_days' => $days,
        ]);

        return $this->kiberSuccess($request, 'Рабочие дни преподавателя сохранены.');
    }

    public function storeParentChat(Request $request)
    {
        $data = $request->validate([
            'parent_user_id' => ['required', 'exists:users,id'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $parent = User::findOrFail($data['parent_user_id']);
        abort_unless($parent->role === 'parent', 422);

        $msg = ChatMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => $parent->id,
            'group_id' => null,
            'channel' => 'manager',
            'message' => $data['message'],
        ]);

        $msg->load('sender');

        return $this->kiberSuccess($request, 'Сообщение отправлено родителю.', [
            'chat_message' => [
                'sender_name' => $msg->sender?->name,
                'body' => $msg->message,
                'created_at' => $msg->created_at->translatedFormat('d.m H:i'),
            ],
            'chat_list_selector' => '[data-kiber-manager-direct-chat]',
        ]);
    }

    public function storeParentGroupChat(Request $request, Group $group)
    {
        $this->authorizeGroupForManager($group);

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

        return $this->kiberSuccess($request, 'Сообщение отправлено в групповой канал для родителей.', [
            'chat_message' => [
                'sender_name' => $msg->sender?->name,
                'body' => $msg->message,
                'created_at' => $msg->created_at->translatedFormat('d.m H:i'),
            ],
            'chat_list_selector' => '[data-kiber-manager-parent-group-chat="'.$group->id.'"]',
        ]);
    }

    public function destroyChild(Request $request, Child $child)
    {
        $this->authorize('delete', $child);
        $this->authorizeChildForManager($child);

        $id = $child->id;

        DB::transaction(function () use ($child) {
            if ($child->user_id) {
                User::query()
                    ->where('id', $child->user_id)
                    ->where('role', 'child')
                    ->delete();
            }
            $child->delete();
        });

        return $this->kiberSuccess($request, 'Ребёнок удалён из системы.', ['removed_id' => $id]);
    }

    protected function authorizeChildForManager(Child $child): void
    {
        $managerProfile = auth()->user()->managerProfile;
        $locationIds = $managerProfile?->locations()->pluck('locations.id') ?? collect();
        if ($locationIds->isEmpty()) {
            return;
        }

        $locationId = $child->group?->location_id;
        abort_unless($locationId && $locationIds->contains($locationId), 403);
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
