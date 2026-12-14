<?php

namespace App\Services\Meet;

use App\Models\Appointment;

class ManualMeetLinkProvider implements MeetLinkProvider
{
    /**
     * @return array{link: string, event_id: ?string}|null
     */
    public function createFor(Appointment $appointment): ?array
    {
        return null;
    }
}
