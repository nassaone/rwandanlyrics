<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

/** Editors, admins and super admins. Their comments get the Verified badge and they can reply and pin. */
class Staff
{
    public static function is(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $allowed = [];
        foreach (['Editor', 'Admin', 'SuperAdmin'] as $case) {
            if (defined(Role::class.'::'.$case)) {
                $allowed[] = constant(Role::class.'::'.$case);
            }
        }
        $role = $user->role ?? null;
        if ($role instanceof Role) {
            return in_array($role, $allowed, true);
        }

        return in_array(strtolower((string) $role), ['editor', 'admin', 'superadmin', 'super_admin'], true);
    }
}
