<?php

namespace App\Enums;

enum ProposalStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Discarded = 'discarded';
}
