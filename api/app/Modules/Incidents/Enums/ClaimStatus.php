<?php

namespace App\Modules\Incidents\Enums;

enum ClaimStatus: string
{
    case Open = 'open';
    case Claimed = 'claimed';
    case GotPaid = 'got_paid';
    case Refused = 'refused';
}
