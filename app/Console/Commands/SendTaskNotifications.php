<?php

namespace App\Console\Commands;

use App\Actions\Notification\DispatchDueTaskNotifications;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-task-notifications')]
#[Description('Send reminder/due emails for tasks that have crossed their notification threshold')]
class SendTaskNotifications extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(DispatchDueTaskNotifications $dispatchDueTaskNotifications): void
    {
        $dispatchDueTaskNotifications->execute();
    }
}
