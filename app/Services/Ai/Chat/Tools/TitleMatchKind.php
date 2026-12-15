<?php

namespace App\Services\Ai\Chat\Tools;

enum TitleMatchKind
{
    case Exact;
    case Unique;
    case Ambiguous;
    case None;
}
