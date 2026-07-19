<?php

namespace App\Actions\GoogleCalendar;

use App\Models\Task;
use Illuminate\Support\Facades\Http;

class CreateGoogleCalendarEvent
{
    public function __construct(private RefreshGoogleAccessToken $refreshGoogleAccessToken)
    {
    }

    /**
     * Create a Calendar event on the task owner's primary calendar. No-ops
     * (no error) if the owner never connected a Google account.
     */
    public function execute(Task $task): void
    {
        $accessToken = $this->refreshGoogleAccessToken->execute($task->user);

        if (! $accessToken) {
            return;
        }

        $response = Http::withToken($accessToken)
            ->post('https://www.googleapis.com/calendar/v3/calendars/primary/events', $this->eventPayload($task));

        if ($response->successful()) {
            $task->forceFill(['google_calendar_event_id' => $response->json('id')])->save();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(Task $task): array
    {
        return [
            'summary' => $task->title,
            'description' => $task->description,
            'start' => ['dateTime' => $task->due_at->toRfc3339String()],
            'end' => ['dateTime' => $task->due_at->copy()->addMinutes(30)->toRfc3339String()],
        ];
    }
}
