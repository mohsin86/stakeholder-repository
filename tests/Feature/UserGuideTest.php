<?php

use App\Models\User;

test('guest is redirected to login', function () {
    $this->get(route('user-guide'))->assertRedirect(route('login'));
});

test('authenticated user can view the user guide', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('user-guide'));

    $response->assertOk();
    $response->assertSee('Stakeholder Information Repository');
    $response->assertSee('Field reference', escape: false);
});
