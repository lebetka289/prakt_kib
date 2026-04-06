<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;

class ChildPolicy
{
    public function view(User $user, Child $child): bool
    {
        if ($user->role === 'child' && $child->user_id && (int) $child->user_id === (int) $user->id) {
            return true;
        }

        if ($user->role !== 'parent') {
            return false;
        }

        $profile = $user->parentProfile;

        return $profile !== null && (int) $child->parent_profile_id === (int) $profile->id;
    }

    public function delete(User $user, Child $child): bool
    {
        return $user->role === 'manager';
    }
}
