<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reminder: '.$this->task->title)
            ->line('This is a reminder that the following task is coming due:')
            ->line($this->task->title)
            ->line('Due: '.$this->task->due_at->format('M j, Y g:i A'))
            ->when($this->task->description, fn ($mail) => $mail->line($this->task->description))
            ->when($this->task->resource_url, fn ($mail) => $mail->action('View Resource', $this->task->resource_url));
    }
}
