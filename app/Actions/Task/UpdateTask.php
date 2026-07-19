<?php

namespace App\Actions\Task;

use App\Actions\GoogleCalendar\UpdateGoogleCalendarEvent;
use App\Models\Task;

class UpdateTask
{
    public function __construct(private UpdateGoogleCalendarEvent $updateGoogleCalendarEvent)
    {
    }

    public function execute(Task $task, array $data): Task
    {
        $task->update($data);

        if ($task->wasChanged(['title', 'due_at'])) {
            $this->updateGoogleCalendarEvent->execute($task);
        }

        return $task;
    }
}
