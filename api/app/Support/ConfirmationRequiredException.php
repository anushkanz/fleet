<?php

namespace App\Support;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ConfirmationRequiredException extends ConflictHttpException
{
    /** @param  list<string>  $warnings */
    public function __construct(public readonly array $warnings)
    {
        parent::__construct('Confirm these warnings to assign.');
    }
}
