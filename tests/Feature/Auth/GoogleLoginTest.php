<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

test('first time google login creates a new user with no password', function () {
    $socialiteUser = SocialiteUser::fake([
        'id' => 'google-123',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->andReturn($socialiteUser);

    $response = $this->get(route('auth.google.callback'));

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'ada@example.com')->firstOrFail();
    expect($user->password)->toBeNull();
    expect($user->google_id)->toBe('google-123');
});

test('google login with an email matching an existing user logs into that account', function () {
    $existing = User::factory()->create(['email' => 'ada@example.com']);

    $socialiteUser = SocialiteUser::fake([
        'id' => 'google-123',
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->andReturn($socialiteUser);

    $this->get(route('auth.google.callback'));

    $this->assertAuthenticatedAs($existing);
    expect(User::where('email', 'ada@example.com')->count())->toBe(1);
    expect($existing->fresh()->google_id)->toBe('google-123');
});
