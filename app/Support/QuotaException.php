<?php

namespace App\Support;

use RuntimeException;

/** The ORYKSA account has no interactions left this week. */
class QuotaException extends RuntimeException
{
    public function __construct(public readonly string $upgradeUrl = '')
    {
        parent::__construct('ai_quota');
    }
}
