<?php

use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\User;

test('guest is redirected to login', function () {
    $this->get(route('tasks.index'))->assertRedirect(route('login'));
});

test('create and edit forms render', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('tasks.create'))->assertOk();
    $this->actingAs($user)->get(route('tasks.edit', $task))->assertOk();
});

test('user only sees their own tasks', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    Task::factory()->create(['user_id' => $owner->id, 'title' => 'My Task']);
    Task::factory()->create(['user_id' => $other->id, 'title' => 'Someone Elses Task']);

    $response = $this->actingAs($owner)->get(route('tasks.index'));

    $response->assertOk();
    $response->assertSee('My Task');
    $response->assertDontSee('Someone Elses Task');
});

test('user can create a task without a linked stakeholder', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'Follow up call',
        'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'remind_before_minutes' => 60,
    ]);

    $response->assertRedirect(route('tasks.index'));
    $this->assertDatabaseHas('tasks', [
        'title' => 'Follow up call',
        'user_id' => $user->id,
        'stakeholder_id' => null,
    ]);
});

test('user can create a task linked to a stakeholder', function () {
    $user = User::factory()->create();
    $stakeholder = Stakeholder::factory()->create();

    $response = $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'Send proposal',
        'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'stakeholder_id' => $stakeholder->id,
    ]);

    $response->assertRedirect(route('tasks.index'));
    $this->assertDatabaseHas('tasks', [
        'title' => 'Send proposal',
        'stakeholder_id' => $stakeholder->id,
    ]);
});

test('creating a task requires title and due_at', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tasks.store'), [
        'title' => '',
        'due_at' => '',
    ])->assertSessionHasErrors(['title', 'due_at']);
});

test('user can update their own task', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id, 'title' => 'Old Title']);

    $response = $this->actingAs($user)->put(route('tasks.update', $task), [
        'title' => 'New Title',
        'due_at' => $task->due_at->format('Y-m-d\TH:i'),
    ]);

    $response->assertRedirect(route('tasks.index'));
    expect($task->fresh()->title)->toBe('New Title');
});

test('user cannot update another users task', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($intruder)->put(route('tasks.update', $task), [
        'title' => 'Hijacked',
        'due_at' => $task->due_at->format('Y-m-d\TH:i'),
    ])->assertForbidden();

    expect($task->fresh()->title)->not->toBe('Hijacked');
});

test('user can delete their own task', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->delete(route('tasks.destroy', $task))
        ->assertRedirect(route('tasks.index'));

    $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
});

test('user cannot delete another users task', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($intruder)->delete(route('tasks.destroy', $task))->assertForbidden();

    $this->assertDatabaseHas('tasks', ['id' => $task->id]);
});

test('user can mark their own task complete', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id, 'is_completed' => false]);

    $this->actingAs($user)->patch(route('tasks.complete', $task))
        ->assertRedirect();

    expect($task->fresh()->is_completed)->toBeTrue();
});

test('user cannot complete another users task', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $owner->id, 'is_completed' => false]);

    $this->actingAs($intruder)->patch(route('tasks.complete', $task))->assertForbidden();

    expect($task->fresh()->is_completed)->toBeFalse();
});

test('tasks index respects a whitelisted per_page', function () {
    $user = User::factory()->create();
    Task::factory()->count(12)->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('tasks.index', ['per_page' => 10]));

    $response->assertOk();
    $response->assertViewHas('tasks', fn ($tasks) => $tasks->perPage() === 10 && $tasks->count() === 10);
});

test('tasks index ignores a non-whitelisted per_page and falls back to 15', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('tasks.index', ['per_page' => 999]));

    $response->assertOk();
    $response->assertViewHas('tasks', fn ($tasks) => $tasks->perPage() === 15);
});

test('user can revert their own completed task back to incomplete', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $user->id, 'is_completed' => true]);

    $this->actingAs($user)->patch(route('tasks.incomplete', $task))
        ->assertRedirect();

    expect($task->fresh()->is_completed)->toBeFalse();
});

test('user cannot revert another users completed task', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $task = Task::factory()->create(['user_id' => $owner->id, 'is_completed' => true]);

    $this->actingAs($intruder)->patch(route('tasks.incomplete', $task))->assertForbidden();

    expect($task->fresh()->is_completed)->toBeTrue();
});
