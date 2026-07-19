<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SetOrUpdatePassword
{
    /**
     * Set a password for a Google-only user, or change an existing one.
     * If the user already has a password, the current one must be supplied
     * and must match; if they have none yet, it's set directly.
     */
    public function execute(User $user, string $newPassword, ?string $currentPassword = null): void
    {
        if ($user->password !== null) {
            if ($currentPassword === null || ! Hash::check($currentPassword, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => __('The provided password does not match your current password.'),
                ]);
            }
        }

        $user->update(['password' => Hash::make($newPassword)]);
    }
}
