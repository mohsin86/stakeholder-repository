<?php

namespace App\Actions\GoogleCalendar;

use App\Models\Task;
use Illuminate\Support\Facades\Http;

class DeleteGoogleCalendarEvent
{
    public function __construct(private RefreshGoogleAccessToken $refreshGoogleAccessToken)
    {
    }

    /**
     * Remove the Calendar event tied to this task. No-ops if there's no
     * event, or the owner never connected a Google account.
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

        Http::withToken($accessToken)->delete(
            "https://www.googleapis.com/calendar/v3/calendars/primary/events/{$task->google_calendar_event_id}",
        );
    }
}
