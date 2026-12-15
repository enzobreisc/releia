<?php

namespace App\Services\PriceLookup;

enum PriceStatus: string
{
    case Found = 'found';
    case NoListing = 'no_listing';
    case Unavailable = 'unavailable';
}
