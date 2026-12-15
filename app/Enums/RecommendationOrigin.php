<?php

namespace App\Enums;

/** Set only for the suggestions the assistant saved; the others have no origin to show. */
enum RecommendationOrigin: string
{
    case Assistant = 'assistant';
}
