<?php

namespace App\Modules\Incidents\Enums;

enum FineStatus: string
{
    case Open = 'open';
    case Paid = 'paid';
    case CourtAppearanceNeeded = 'court_appearance_needed';
    case ClosedWithoutPayment = 'closed_without_payment';
}
