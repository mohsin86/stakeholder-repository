<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class HandleGoogleCallback
{
    /**
     * Find-or-create a user from the Google profile payload, then store/refresh
     * the Google tokens on that user (offline access requires a refresh token).
     */
    public function execute(SocialiteUser $googleUser): User
    {
        $user = User::query()->where('google_id', $googleUser->getId())->first();

        if (! $user) {
            $user = User::query()->where('email', $googleUser->getEmail())->first();
        }

        if (! $user) {
            $name = $googleUser->getName() ?: Str::before($googleUser->getEmail(), '@');

            $user = User::create([
                'name' => $name,
                'username' => $this->generateUniqueUsername($name),
                'email' => $googleUser->getEmail(),
                'password' => null,
            ]);
        }

        $user->forceFill([
            'google_id' => $googleUser->getId(),
            'google_token' => $googleUser->token,
            'google_refresh_token' => $googleUser->refreshToken ?: $user->google_refresh_token,
            'google_token_expires_at' => isset($googleUser->expiresIn)
                ? Date::now()->addSeconds($googleUser->expiresIn)
                : $user->google_token_expires_at,
        ])->save();

        return $user;
    }

    private function generateUniqueUsername(string $seed): string
    {
        $base = Str::slug($seed) ?: 'user';
        $username = $base;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.'-'.Str::lower(Str::random(4));
        }

        return $username;
    }
}
