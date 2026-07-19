<?php

namespace App\Actions\GoogleCalendar;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class RefreshGoogleAccessToken
{
    /**
     * Return a valid access token for the user's Google account, refreshing
     * it first if expired. Returns null if the user never connected Google
     * (no refresh token) — callers must skip Calendar sync cleanly in that case.
     */
    public function execute(User $user): ?string
    {
        if (! $user->google_refresh_token) {
            return null;
        }

        if ($user->google_token && $user->google_token_expires_at?->isFuture()) {
            return $user->google_token;
        }

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $user->google_refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if ($response->failed()) {
            return null;
        }

        $user->forceFill([
            'google_token' => $response->json('access_token'),
            'google_token_expires_at' => now()->addSeconds($response->json('expires_in', 3600)),
        ])->save();

        return $user->google_token;
    }
}
