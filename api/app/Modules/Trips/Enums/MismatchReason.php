<?php

namespace App\Modules\Trips\Enums;

enum MismatchReason: string
{
    case MissingPage = 'missing_page';
    case ReplacedMeter = 'replaced_meter';
    case Other = 'other';
}
