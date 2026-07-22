<?php

namespace App\Actions\Task;

use App\Models\Task;

class MarkTaskIncomplete
{
    /**
     * Reverts a task marked complete by mistake. Doesn't touch
     * reminder_sent_at/due_notification_sent_at — reopening a task shouldn't
     * retroactively re-fire notifications that already went out while it was
     * overdue, only resume future ones (the notification query already
     * excludes completed tasks, so this alone is enough to make them eligible
     * again).
     */
    public function execute(Task $task): Task
    {
        $task->update(['is_completed' => false]);

        return $task;
    }
}
