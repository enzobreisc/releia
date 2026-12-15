<?php

namespace App\Services\Ai\Chat;

enum ChatModelAvailability: string
{
    case Ready = 'ready';
    case ServerUnreachable = 'server_unreachable';
    case ModelMissing = 'model_missing';
}
