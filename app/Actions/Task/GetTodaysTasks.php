<?php

namespace App\Actions\Task;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class GetTodaysTasks
{
    public function execute(User $user): Collection
    {
        return $user->tasks()
            ->whereDate('due_at', today())
            ->orderBy('due_at')
            ->get();
    }
}
