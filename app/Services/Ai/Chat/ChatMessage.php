<?php

namespace App\Services\Ai\Chat;

final readonly class ChatMessage
{
    /** @param list<ToolCall> $toolCalls */
    public function __construct(
        public ChatRole $role,
        public string $content = '',
        public array $toolCalls = [],
        public ?string $toolName = null,
    ) {}

    public static function system(string $content): self
    {
        return new self(ChatRole::System, $content);
    }

    public static function user(string $content): self
    {
        return new self(ChatRole::User, $content);
    }

    /** @param list<ToolCall> $toolCalls */
    public static function assistant(string $content, array $toolCalls = []): self
    {
        return new self(ChatRole::Assistant, $content, $toolCalls);
    }

    public static function toolResult(string $toolName, string $content): self
    {
        return new self(ChatRole::Tool, $content, toolName: $toolName);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $message = [
            'role' => $this->role->value,
            'content' => $this->content,
        ];

        if ($this->toolCalls !== []) {
            $message['tool_calls'] = array_map($this->toolCallArray(...), $this->toolCalls);
        }

        if ($this->role === ChatRole::Tool) {
            $message['tool_name'] = $this->toolName;
        }

        return $message;
    }

    /** @return array<string, mixed> */
    private function toolCallArray(ToolCall $call): array
    {
        return [
            'function' => [
                'name' => $call->name,
                'arguments' => (object) $call->arguments,
            ],
        ];
    }
}
