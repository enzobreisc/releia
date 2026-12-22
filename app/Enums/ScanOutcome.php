<?php

namespace App\Enums;

/** What a scanned or typed ISBN turned out to be. */
enum ScanOutcome: string
{
    case Waiting = 'waiting';
    case Invalid = 'invalid';
    case Owned = 'owned';
    case Found = 'found';
    case Unknown = 'unknown';
}
