<?php

namespace App\Services\Meet;

use App\Models\Appointment;

interface MeetLinkProvider
{
    /**
     * @return array{link: string, event_id: ?string}|null
     */
    public function createFor(Appointment $appointment): ?array;
}
