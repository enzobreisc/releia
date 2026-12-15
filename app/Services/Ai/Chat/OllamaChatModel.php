<?php

namespace App\Services\Ai\Chat;

use Closure;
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

    private const TEMPERATURE = 0;

    /** Ollama answers 500 when it cannot parse the tool call the model wrote; at temperature 0 the same text would come back. */
    private const RETRY_TEMPERATURE = 0.3;

    /** The retry shares the request's time limit; with less than this left it would only time out. */
    private const MIN_RETRY_SECONDS = 5;

    private const MAX_TOOL_CALLS = 8;

    public function __construct(
        private string $url,
        private string $model,
        private int $timeoutSeconds,
        private ChatModelLimits $limits,
    ) {}

    public function reply(array $messages, array $tools = [], ?Closure $onText = null): ChatReply
    {
        $deadline = microtime(true) + $this->timeoutSeconds;

        try {
            $response = $this->send($messages, $tools, self::TEMPERATURE, $this->timeoutSeconds, $onText);
            $streamed = OllamaStreamedReply::from($response->body());

            if ($this->failedToGenerate($response, $streamed) && $this->secondsLeftUntil($deadline) >= self::MIN_RETRY_SECONDS) {
                $response = $this->send($messages, $tools, self::RETRY_TEMPERATURE, $this->secondsLeftUntil($deadline), $onText);
                $streamed = OllamaStreamedReply::from($response->body());
            }
        } catch (ConnectionException $exception) {
            throw $this->failureOf($exception);
        }

        $this->ensureAnswered($response, $streamed);

        return $this->replyFrom($streamed);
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
     * @param  (Closure(string): void)|null  $onText
     */
    private function send(array $messages, array $tools, float|int $temperature, int $timeoutSeconds, ?Closure $onText): Response
    {
        $client = $this->client($timeoutSeconds);

        if ($onText !== null) {
            $client->sink(StreamedTextFilter::sink($onText));
        }

        return $client->post(self::CHAT_PATH, $this->payload($messages, $tools, $temperature));
    }

    /**
     * @param  list<ChatMessage>  $messages
     * @param  list<ToolDefinition>  $tools
     * @return array<string, mixed>
     */
    private function payload(array $messages, array $tools, float|int $temperature): array
    {
        $payload = [
            'model' => $this->model,
            'messages' => array_map(fn (ChatMessage $message): array => $message->toArray(), $messages),
            'stream' => true,
            'think' => false,
            'keep_alive' => self::KEEP_ALIVE,
            'options' => [
                'temperature' => $temperature,
                'num_ctx' => $this->limits->contextTokens,
                'num_predict' => $this->limits->answerTokens,
            ],
        ];

        if ($tools !== []) {
            $payload['tools'] = array_map(fn (ToolDefinition $tool): array => $tool->toArray(), $tools);
        }

        return $payload;
    }

    private function secondsLeftUntil(float $deadline): int
    {
        return max(0, (int) floor($deadline - microtime(true)));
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

    private function failedToGenerate(Response $response, OllamaStreamedReply $streamed): bool
    {
        return $response->serverError() || ($response->successful() && $streamed->error !== null);
    }

    private function ensureAnswered(Response $response, OllamaStreamedReply $streamed): void
    {
        if ($response->successful() && $streamed->error === null) {
            return;
        }

        if ($response->notFound()) {
            throw new ChatModelUnavailable(ChatModelAvailability::ModelMissing);
        }

        throw new ChatModelRequestFailed($response->status(), $streamed->error ?? 'no reason given');
    }

    /**
     * Model output is untrusted: anything that does not have the expected shape is dropped.
     */
    private function replyFrom(OllamaStreamedReply $reply): ChatReply
    {
        return new ChatReply(
            content: trim($reply->content),
            toolCalls: $this->toolCallsFrom($reply->toolCalls),
        );
    }

    /**
     * @param  list<mixed>  $toolCalls
     * @return list<ToolCall>
     */
    private function toolCallsFrom(array $toolCalls): array
    {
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
