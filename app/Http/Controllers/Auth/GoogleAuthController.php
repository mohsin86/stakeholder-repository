<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\HandleGoogleCallback;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['https://www.googleapis.com/auth/calendar.events'])
            ->with(['access_type' => 'offline', 'prompt' => 'consent'])
            ->redirect();
    }

    public function callback(HandleGoogleCallback $handleGoogleCallback): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();

        $user = $handleGoogleCallback->execute($googleUser);

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
