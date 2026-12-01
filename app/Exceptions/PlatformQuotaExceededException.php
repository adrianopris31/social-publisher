<?php

namespace App\Exceptions;

use Carbon\CarbonInterface;
use Exception;

/**
 * The app's daily quota on the platform is used up, so the publication waits until the quota resets.
 */
class PlatformQuotaExceededException extends Exception
{
    public function __construct(public CarbonInterface $retryAt, string $message)
    {
        parent::__construct($message);
    }
}
