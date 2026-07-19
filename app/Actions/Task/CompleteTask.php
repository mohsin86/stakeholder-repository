<?php

namespace App\Actions\Task;

use App\Models\Task;

class CompleteTask
{
    public function execute(Task $task): Task
    {
        $task->update(['is_completed' => true]);

        return $task;
    }
}
