<?php

namespace App\Actions\Task;

use App\Actions\GoogleCalendar\CreateGoogleCalendarEvent;
use App\Models\Task;
use App\Models\User;

class CreateTask
{
    public function __construct(private CreateGoogleCalendarEvent $createGoogleCalendarEvent)
    {
    }

    public function execute(User $user, array $data): Task
    {
        $task = $user->tasks()->create($data);

        $this->createGoogleCalendarEvent->execute($task);

        return $task;
    }
}
