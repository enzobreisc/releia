<?php

namespace App\Services\Ai\Chat;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final readonly class OllamaChatModel implements ChatModel
{
    private const CHAT_PATH = '/api/chat';

    private const SHOW_PATH = '/api/show';

    private const CONNECT_TIMEOUT_SECONDS = 1;

    private const CURL_TIMEOUT = 28;

    /** cURL reports a connect timeout as "Connection timed out", so this only matches a timeout after connecting. */
    private const AFTER_CONNECT_TIMEOUT = 'Operation timed out';

    private const PROBE_TIMEOUT_SECONDS = 2;

    private const KEEP_ALIVE = '10m';

    private const CONTEXT_TOKENS = 4096;

    private const ANSWER_TOKENS = 500;

    private const TEMPERATURE = 0;

    private const MAX_TOOL_CALLS = 8;

    public function __construct(
        private string $url,
        private string $model,
        private int $timeoutSeconds,
    ) {}

    public function reply(array $messages, array $tools = []): ChatReply
    {
        try {
            $response = $this->client($this->timeoutSeconds)->post(self::CHAT_PATH, $this->payload($messages, $tools));
        } catch (ConnectionException $exception) {
            throw $this->failureOf($exception);
        }

        $this->ensureAnswered($response);

        return $this->replyFrom($response->json('message'));
    }

    /** Ollama answers 404 for a model that was never pulled, and refuses connections when it is not running. */
    public function availability(): ChatModelAvailability
    {
        try {
            $response = $this->client(self::PROBE_TIMEOUT_SECONDS)->post(self::SHOW_PATH, ['model' => $this->model]);
        } catch (ConnectionException $exception) {
            return $this->isTimeout($exception) ? ChatModelAvailability::Ready : ChatModelAvailability::ServerUnreachable;
        }

        if ($response->successful()) {
            return ChatModelAvailability::Ready;
        }

        return $response->notFound() ? ChatModelAvailability::ModelMissing : ChatModelAvailability::ServerUnreachable;
    }

    /**
     * @param  list<ChatMessage>  $messages
     * @param  list<ToolDefinition>  $tools
     * @return array<string, mixed>
     */
    private function payload(array $messages, array $tools): array
    {
        $payload = [
            'model' => $this->model,
            'messages' => array_map(fn (ChatMessage $message): array => $message->toArray(), $messages),
            'stream' => false,
            'think' => false,
            'keep_alive' => self::KEEP_ALIVE,
            'options' => [
                'temperature' => self::TEMPERATURE,
                'num_ctx' => self::CONTEXT_TOKENS,
                'num_predict' => self::ANSWER_TOKENS,
            ],
        ];

        if ($tools !== []) {
            $payload['tools'] = array_map(fn (ToolDefinition $tool): array => $tool->toArray(), $tools);
        }

        return $payload;
    }

    /** A connection that was accepted and then ran out of time, unlike one that was refused. */
    private function failureOf(ConnectionException $exception): ChatModelUnavailable|ChatModelTimedOut
    {
        return $this->isTimeout($exception)
            ? new ChatModelTimedOut('The chat model did not answer in time.', previous: $exception)
            : new ChatModelUnavailable(ChatModelAvailability::ServerUnreachable, $exception);
    }

    private function isTimeout(ConnectionException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'cURL error '.self::CURL_TIMEOUT.':') && str_contains($message, self::AFTER_CONNECT_TIMEOUT);
    }

    private function ensureAnswered(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        throw new ChatModelUnavailable($response->notFound()
            ? ChatModelAvailability::ModelMissing
            : ChatModelAvailability::ServerUnreachable);
    }

    /**
     * Model output is untrusted: anything that does not have the expected shape is dropped.
     */
    private function replyFrom(mixed $message): ChatReply
    {
        if (! is_array($message)) {
            return new ChatReply('');
        }

        return new ChatReply(
            content: $this->contentFrom($message['content'] ?? null),
            toolCalls: $this->toolCallsFrom($message['tool_calls'] ?? null),
        );
    }

    private function contentFrom(mixed $content): string
    {
        return is_string($content) ? trim($content) : '';
    }

    /** @return list<ToolCall> */
    private function toolCallsFrom(mixed $toolCalls): array
    {
        if (! is_array($toolCalls)) {
            return [];
        }

        $calls = [];

        foreach ($toolCalls as $toolCall) {
            $call = $this->toolCallFrom($toolCall);

            if ($call !== null) {
                $calls[] = $call;
            }
        }

        return array_slice($calls, 0, self::MAX_TOOL_CALLS);
    }

    private function toolCallFrom(mixed $toolCall): ?ToolCall
    {
        if (! is_array($toolCall) || ! is_array($toolCall['function'] ?? null)) {
            return null;
        }

        $function = $toolCall['function'];
        $name = is_string($function['name'] ?? null) ? trim($function['name']) : '';

        if ($name === '') {
            return null;
        }

        return new ToolCall($name, $this->argumentsFrom($function['arguments'] ?? null));
    }

    /** @return array<string, mixed> */
    private function argumentsFrom(mixed $arguments): array
    {
        if (is_string($arguments)) {
            $arguments = json_decode($arguments, true);
        }

        if (! is_array($arguments) || array_is_list($arguments)) {
            return [];
        }

        return $arguments;
    }

    private function client(int $timeoutSeconds): PendingRequest
    {
        return Http::baseUrl($this->url)
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
            ->timeout($timeoutSeconds);
    }
}
