<?php

namespace App\Enums;

enum ProposalResponse: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Expired = 'expired';

    public function label(?string $locale = null): string
    {
        return __('booking.proposal_responses.'.$this->value, [], $locale);
    }
}
