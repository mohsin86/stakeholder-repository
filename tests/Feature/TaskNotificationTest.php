<?php

use App\Actions\Notification\DispatchDueTaskNotifications;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskDueNotification;
use App\Notifications\TaskReminderNotification;
use Illuminate\Support\Facades\Notification;

test('reminder is not sent before its threshold is crossed', function () {
    Notification::fake();

    $user = User::factory()->create();
    $task = Task::factory()->create([
        'user_id' => $user->id,
        'due_at' => now()->addHours(3),
        'remind_before_minutes' => 60,
    ]);

    app(DispatchDueTaskNotifications::class)->execute();

    Notification::assertNothingSent();
    expect($task->fresh()->reminder_sent_at)->toBeNull();
});

test('reminder is sent exactly once after its threshold is crossed', function () {
    Notification::fake();

    $user = User::factory()->create();
    $task = Task::factory()->create([
        'user_id' => $user->id,
        'due_at' => now()->addMinutes(30),
        'remind_before_minutes' => 60,
    ]);

    app(DispatchDueTaskNotifications::class)->execute();

    Notification::assertSentTo($user, TaskReminderNotification::class);
    expect($task->fresh()->reminder_sent_at)->not->toBeNull();

    // Running it again must not send a second one.
    app(DispatchDueTaskNotifications::class)->execute();

    Notification::assertSentToTimes($user, TaskReminderNotification::class, 1);
});

test('due notification is sent exactly once at due_at, never twice', function () {
    Notification::fake();

    $user = User::factory()->create();
    $task = Task::factory()->create([
        'user_id' => $user->id,
        'due_at' => now()->subMinute(),
    ]);

    app(DispatchDueTaskNotifications::class)->execute();

    Notification::assertSentTo($user, TaskDueNotification::class);
    expect($task->fresh()->due_notification_sent_at)->not->toBeNull();

    app(DispatchDueTaskNotifications::class)->execute();

    Notification::assertSentToTimes($user, TaskDueNotification::class, 1);
});

test('completed tasks are skipped by both notifications', function () {
    Notification::fake();

    $user = User::factory()->create();
    Task::factory()->create([
        'user_id' => $user->id,
        'due_at' => now()->subMinute(),
        'remind_before_minutes' => 60,
        'is_completed' => true,
    ]);

    app(DispatchDueTaskNotifications::class)->execute();

    Notification::assertNothingSent();
});
