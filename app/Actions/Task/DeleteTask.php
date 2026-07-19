<?php

namespace App\Actions\Task;

use App\Actions\GoogleCalendar\DeleteGoogleCalendarEvent;
use App\Models\Task;

class DeleteTask
{
    public function __construct(private DeleteGoogleCalendarEvent $deleteGoogleCalendarEvent)
    {
    }

    public function execute(Task $task): bool
    {
        $this->deleteGoogleCalendarEvent->execute($task);

        return (bool) $task->delete();
    }
}
