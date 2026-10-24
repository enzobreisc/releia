<?php

namespace App\Enums;

/** Store a shopping list price was looked up in. */
enum PriceSource: string
{
    case Amazon = 'amazon';
    case EstanteVirtual = 'estante_virtual';

    public function label(): string
    {
        return match ($this) {
            self::Amazon => 'Amazon',
            self::EstanteVirtual => 'Estante Virtual',
        };
    }
}
