<?php

namespace App\Services\Ai\Chat;

enum AgentOutcome: string
{
    case Answered = 'answered';
    case NoAnswer = 'no_answer';
    case TimedOut = 'timed_out';
    case RequestFailed = 'request_failed';
    case ModelUnavailable = 'model_unavailable';
}
