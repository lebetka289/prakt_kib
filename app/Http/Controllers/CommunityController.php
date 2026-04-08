<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Child;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $groups = collect();
        $messagesByGroup = collect();
        $participantsByGroup = collect();

        if ($user) {
            $groups = $this->resolveCommunityGroups($user);

            if ($groups->isNotEmpty()) {
                $messagesByGroup = ChatMessage::query()
                    ->where('channel', 'parent_group')
                    ->whereIn('group_id', $groups->pluck('id'))
                    ->with('sender')
                    ->orderBy('created_at')
                    ->get()
                    ->groupBy('group_id');

                $participantsByGroup = $groups->mapWithKeys(function (Group $group) {
                    $parents = $group->children
                        ->pluck('parentProfile.user')
                        ->filter()
                        ->unique('id')
                        ->values();
                    $managers = $group->location?->managers
                        ?->pluck('user')
                        ->filter()
                        ->unique('id')
                        ->values() ?? collect();
                    $participants = $parents->concat($managers)->unique('id')->values();

                    return [$group->id => $participants];
                });
            }
        }

        return view('community', compact('groups', 'messagesByGroup', 'participantsByGroup'));
    }

    public function storeGroupMessage(Request $request, Group $group): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 403);
        abort_unless($this->canWriteToGroup($user, $group), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        ChatMessage::query()->create([
            'sender_id' => $user->id,
            'recipient_id' => null,
            'group_id' => $group->id,
            'channel' => 'parent_group',
            'message' => $data['message'],
        ]);

        return back()->with('status', 'Сообщение отправлено в групповой канал.');
    }

    private function resolveCommunityGroups(User $user): Collection
    {
        if ($user->role === 'parent') {
            $profile = $user->parentProfile;
            if (! $profile) {
                return collect();
            }

            $groupIds = Child::query()
                ->where('parent_profile_id', $profile->id)
                ->whereNotNull('group_id')
                ->pluck('group_id')
                ->unique();

            return Group::with(['location.managers.user', 'children.parentProfile.user'])
                ->whereIn('id', $groupIds)
                ->orderBy('name')
                ->get();
        }

        if ($user->role === 'manager') {
            $locationIds = $user->managerProfile?->locations()->pluck('locations.id') ?? collect();
            return Group::with(['location.managers.user', 'children.parentProfile.user'])
                ->when($locationIds->isNotEmpty(), fn ($q) => $q->whereIn('location_id', $locationIds))
                ->orderBy('name')
                ->get();
        }

        return collect();
    }

    private function canWriteToGroup(User $user, Group $group): bool
    {
        if ($user->role === 'parent') {
            $profile = $user->parentProfile;
            return $profile
                ? Child::query()->where('parent_profile_id', $profile->id)->where('group_id', $group->id)->exists()
                : false;
        }

        if ($user->role === 'manager') {
            return (bool) $user->managerProfile?->locations()->where('locations.id', $group->location_id)->exists();
        }

        return false;
    }
}
