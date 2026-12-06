<?php

namespace App\Enums;

/**
 * Dismissed suggestions are kept so they never come back; expired ones, pushed out of the pending
 * list, so they come back one at a time.
 */
enum RecommendationStatus: string
{
    case New = 'new';
    case WantToRead = 'want_to_read';
    case Dismissed = 'dismissed';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::New => __('Nova'),
            self::WantToRead => __('Quero ler'),
            self::Dismissed => __('Sem interesse'),
            self::Expired => __('Expirada'),
        };
    }
}
