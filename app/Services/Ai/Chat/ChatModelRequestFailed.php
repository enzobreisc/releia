<?php

namespace App\Services\Ai\Chat;

use RuntimeException;

/** Ollama answered, so it is running and the model is installed, but it failed this request: a prompt over the context size, or a tool call it could not parse. */
final class ChatModelRequestFailed extends RuntimeException
{
    public function __construct(public readonly int $status, string $reason)
    {
        parent::__construct("The chat model failed the request (HTTP {$status}): {$reason}");
    }
}
