<?php

namespace App\Actions\Notification;

use App\Models\Task;
use App\Notifications\TaskDueNotification;
use App\Notifications\TaskReminderNotification;
use Illuminate\Support\Carbon;

class DispatchDueTaskNotifications
{
    /**
     * Send reminder/due emails for incomplete tasks that have crossed their
     * threshold since the last run, and stamp the corresponding *_sent_at
     * column so neither email is ever sent twice.
     */
    public function execute(): void
    {
        $now = Carbon::now();

        Task::query()
            ->where('is_completed', false)
            ->whereNull('reminder_sent_at')
            ->whereNotNull('remind_before_minutes')
            ->get()
            ->filter(fn (Task $task) => $now->gte($task->due_at->copy()->subMinutes($task->remind_before_minutes)))
            ->each(function (Task $task) use ($now) {
                $task->user->notify(new TaskReminderNotification($task));
                $task->forceFill(['reminder_sent_at' => $now])->save();
            });

        Task::query()
            ->where('is_completed', false)
            ->whereNull('due_notification_sent_at')
            ->where('due_at', '<=', $now)
            ->get()
            ->each(function (Task $task) use ($now) {
                $task->user->notify(new TaskDueNotification($task));
                $task->forceFill(['due_notification_sent_at' => $now])->save();
            });
    }
}
