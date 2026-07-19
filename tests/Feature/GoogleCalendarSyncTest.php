<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Http;

test('creating a task without a connected google account does not error and sets no event id', function () {
    $user = User::factory()->create(); // no google_refresh_token

    $response = $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'No Google Task',
        'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
    ]);

    $response->assertRedirect(route('tasks.index'));

    $task = Task::where('title', 'No Google Task')->firstOrFail();
    expect($task->google_calendar_event_id)->toBeNull();
});

test('creating a task with a connected google account creates a calendar event', function () {
    Http::fake([
        'https://www.googleapis.com/calendar/v3/calendars/primary/events' => Http::response(['id' => 'evt_123'], 200),
    ]);

    $user = User::factory()->withGoogleAccount()->create();

    $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'Google Synced Task',
        'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
    ]);

    $task = Task::where('title', 'Google Synced Task')->firstOrFail();
    expect($task->google_calendar_event_id)->toBe('evt_123');

    Http::assertSent(fn ($request) => $request->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events'
        && $request->method() === 'POST');
});

test('updating a synced task due_at updates the calendar event', function () {
    Http::fake([
        'https://www.googleapis.com/calendar/v3/calendars/primary/events/*' => Http::response([], 200),
    ]);

    $user = User::factory()->withGoogleAccount()->create();
    $task = Task::factory()->create([
        'user_id' => $user->id,
        'google_calendar_event_id' => 'evt_456',
        'due_at' => now()->addDay(),
    ]);

    $this->actingAs($user)->put(route('tasks.update', $task), [
        'title' => $task->title,
        'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
    ]);

    Http::assertSent(fn ($request) => $request->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events/evt_456'
        && $request->method() === 'PATCH');
});

test('deleting a synced task deletes the calendar event', function () {
    Http::fake([
        'https://www.googleapis.com/calendar/v3/calendars/primary/events/*' => Http::response([], 200),
    ]);

    $user = User::factory()->withGoogleAccount()->create();
    $task = Task::factory()->create([
        'user_id' => $user->id,
        'google_calendar_event_id' => 'evt_789',
    ]);

    $this->actingAs($user)->delete(route('tasks.destroy', $task));

    Http::assertSent(fn ($request) => $request->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events/evt_789'
        && $request->method() === 'DELETE');
});
