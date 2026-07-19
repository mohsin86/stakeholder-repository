<?php

namespace App\Actions\GoogleCalendar;

use App\Models\Task;
use Illuminate\Support\Facades\Http;

class UpdateGoogleCalendarEvent
{
    public function __construct(private RefreshGoogleAccessToken $refreshGoogleAccessToken)
    {
    }

    /**
     * Keep the existing Calendar event in sync with the task. No-ops if there's
     * no event yet, or the owner never connected a Google account.
     */
    public function execute(Task $task): void
    {
        if (! $task->google_calendar_event_id) {
            return;
        }

        $accessToken = $this->refreshGoogleAccessToken->execute($task->user);

        if (! $accessToken) {
            return;
        }

        Http::withToken($accessToken)->patch(
            "https://www.googleapis.com/calendar/v3/calendars/primary/events/{$task->google_calendar_event_id}",
            [
                'summary' => $task->title,
                'description' => $task->description,
                'start' => ['dateTime' => $task->due_at->toRfc3339String()],
                'end' => ['dateTime' => $task->due_at->copy()->addMinutes(30)->toRfc3339String()],
            ],
        );
    }
}
