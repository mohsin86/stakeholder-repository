<?php

namespace App\Actions\Task;

use App\Models\Task;

class DeleteTask
{
    public function execute(Task $task): bool
    {
        return (bool) $task->delete();
    }
}
