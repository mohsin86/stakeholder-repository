<?php

use App\Models\Task;
use App\Models\User;

test('guest is redirected to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('dashboard shows only the owners tasks due today', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Task::factory()->create(['user_id' => $user->id, 'title' => 'Due Today', 'due_at' => today()->addHours(10)]);
    Task::factory()->create(['user_id' => $user->id, 'title' => 'Due Tomorrow', 'due_at' => today()->addDay()->addHours(10)]);
    Task::factory()->create(['user_id' => $other->id, 'title' => 'Someone Elses Task Today', 'due_at' => today()->addHours(11)]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('Due Today');
    $response->assertDontSee('Due Tomorrow');
    $response->assertDontSee('Someone Elses Task Today');
});
