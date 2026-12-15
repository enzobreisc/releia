<?php

namespace App\Services\Ai\Chat;

use RuntimeException;
use Throwable;

final class ChatModelUnavailable extends RuntimeException
{
    public function __construct(public readonly ChatModelAvailability $availability, ?Throwable $previous = null)
    {
        parent::__construct("The chat model is unavailable: {$availability->value}.", previous: $previous);
    }
}
