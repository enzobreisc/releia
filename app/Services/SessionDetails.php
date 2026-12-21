<?php

namespace App\Services;

use Carbon\CarbonImmutable;

final readonly class SessionDetails
{
    public function __construct(
        public ?int $pagesRead = null,
        public ?CarbonImmutable $startedAt = null,
        public ?CarbonImmutable $endedAt = null,
    ) {}
}
