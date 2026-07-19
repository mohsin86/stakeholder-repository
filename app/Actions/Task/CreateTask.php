<?php

namespace App\Actions\Task;

use App\Models\Task;
use App\Models\User;

class CreateTask
{
    public function execute(User $user, array $data): Task
    {
        return $user->tasks()->create($data);
    }
}
