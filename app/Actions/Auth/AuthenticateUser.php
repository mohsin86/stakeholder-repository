<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthenticateUser
{
    /**
     * Resolve a user by username-or-email and verify their password.
     * Returns null on any mismatch (unknown identifier, wrong password,
     * or a Google-only account with no password set).
     */
    public function execute(string $identifier, string $password): ?User
    {
        $user = User::query()
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }
}
